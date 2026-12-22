<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function (): void {
	add_submenu_page( 'stland-hub', 'تنظیماتِ صفحه‌ی اصلی', 'تنظیماتِ صفحه‌ی اصلی', 'manage_options', 'stland-home', 'stlh_settings_page' );
} );

add_action( 'admin_init', function (): void {
	register_setting( 'stlh', STLH_OPT, [
		'type'              => 'array',
		'sanitize_callback' => 'stlh_sanitize',
		'default'           => stlh_defaults(),
	] );
} );

add_action( 'admin_enqueue_scripts', function ( string $hook ): void {
	if ( ! str_ends_with( $hook, '_page_stland-home' ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'stlh-admin', STLH_URL . 'assets/js/admin.js', [ 'jquery', 'jquery-ui-sortable', 'jquery-touch-punch' ], STLH_VER, true );
} );

add_action( 'admin_post_stlh_font', function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'forbidden', 403 );
	}
	check_admin_referer( 'stlh_font' );
	$ok = stlh_download_font();
	wp_safe_redirect( add_query_arg( 'stlh_font', $ok ? 'ok' : 'fail', admin_url( 'admin.php?page=stland-home' ) ) );
	exit;
} );

function stlh_row_check( string $label, string $key, string $val, string $text, string $help = '' ): void {
	printf(
		'<tr><th scope="row">%s</th><td><label><input type="checkbox" name="%s" value="1" %s> %s</label>%s</td></tr>',
		esc_html( $label ), esc_attr( STLH_OPT . '[' . $key . ']' ), checked( $val, '1', false ), esc_html( $text ), stlh_help( $help )
	);
}

/** گزارش هر ردیف: دسته پیدا شد؟ چند محصول قابل نمایش دارد؟ */
function stlh_rows_report( string $rows ): string {
	if ( ! stlh_woo() ) {
		return '';
	}
	$out = '';
	foreach ( stlh_lines( $rows ) as $row ) {
		[ $cats, $limit, $title, , $models ] = array_pad( array_map( 'trim', explode( '|', $row ) ), 5, '' );
		$refs  = array_filter( array_map( 'trim', explode( ',', $cats ) ) );
		$count = count( stlh_row_items( $refs, (int) $limit ?: 8, $models ) );
		$out  .= '<li style="font-weight:600;margin-top:6px">ردیف «' . esc_html( $title ?: $cats ) . '»' . ( $models ? ' — مدل ' . esc_html( $models ) : '' ) . ': ' . stlh_fa( $count ) . ' محصول نمایش داده می‌شود</li>';
		foreach ( array_filter( array_map( 'trim', explode( ',', $cats ) ) ) as $ref ) {
			$t = stlh_resolve_cat( $ref );
			if ( ! $t ) {
				$out .= '<li style="color:#b32d2e">✖ دسته «' . esc_html( $ref ) . '» پیدا نشد — نامک را از جدول زیر کپی کنید.</li>';
				continue;
			}
			$visible = count( stlh_query_products( [ $t->slug ], 24 ) );
			$color   = $visible ? '#008a20' : '#b32d2e';
			$hint    = ( ! $visible && $t->count ) ? ' — محصولات این دسته منتشر نشده‌اند، «پنهان از فروشگاه» هستند یا ناموجودند و ووکامرس ناموجودها را مخفی می‌کند.' : ( $t->count ? '' : ' — هیچ محصولی در این دسته نیست.' );
			$out    .= '<li style="color:' . $color . '">' . ( $visible ? '✔' : '✖' ) . ' ' . esc_html( $t->name ) . ' — ' . stlh_fa( $visible ) . ' محصول قابل نمایش' . esc_html( $hint ) . '</li>';
		}
	}
	$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false ] );
	$table = '';
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $t ) {
			$table .= '<tr><td>' . esc_html( $t->name ) . '</td><td><code style="user-select:all">' . esc_html( rawurldecode( $t->slug ) ) . '</code></td><td>' . stlh_fa( $t->count ) . '</td></tr>';
		}
	}
	return '<ul style="margin:0 0 10px">' . $out . '</ul>'
		. '<details><summary style="cursor:pointer">نامک همه دسته‌ها (برای کپی)</summary><table class="widefat striped" style="max-width:600px;margin-top:8px"><thead><tr><th>نام</th><th>نامک</th><th>تعداد</th></tr></thead><tbody>' . $table . '</tbody></table></details>';
}

function stlh_sanitize( mixed $in ): array {
	$in  = is_array( $in ) ? $in : [];
	$out = [];
	foreach ( stlh_defaults() as $k => $def ) {
		$v         = $in[ $k ] ?? $def;
		$out[ $k ] = match ( true ) {
			in_array( $k, [ 'banner_desktop', 'banner_mobile', 'flash_product', 'posts_count', 'group_limit', 'recent_span', 'recent_from' ], true ) => absint( $v ),
			'band_colors' === $k                                                                         => stlh_sanitize_band_colors( (array) $v ),
			'tb_style' === $k                                                                            => 'compact' === $v ? 'compact' : 'banner',
			'tb_order' === $k                                                                            => implode( "\n", array_values( array_intersect( array_unique( stlh_lines( (string) $v ) ), [ 'price', 'health', 'compare', 'wheel' ] ) ) ),
			'tb_place' === $k                                                                            => array_filter( array_map( static fn( $x ) => preg_match( '/^(a|b|row:\d+)$/', (string) $x ) ? (string) $x : '', array_intersect_key( (array) $v, array_flip( [ 'price', 'health', 'compare', 'wheel' ] ) ) ) ),
			'tb_desk' === $k                                                                             => '4' === (string) $v ? '4' : '2',
			'tb_mob' === $k                                                                              => 'stack' === $v ? 'stack' : 'slide',
			'slides' === $k                                                                              => stlh_sanitize_slides( (array) $v ),
			'slide_secs' === $k                                                                          => max( 3, min( 15, absint( $v ) ?: 5 ) ),
			'banner_link' === $k                                                                         => esc_url_raw( (string) $v ),
			in_array( $k, [ 'categories', 'product_rows', 'faq', 'address', 'trust', 'card_badges', 'opening_hours', 'store_facts', 'payment_methods' ], true ) => sanitize_textarea_field( (string) $v ),
			'order' === $k                                                                               => implode( "\n", array_values( array_intersect( array_unique( stlh_lines( sanitize_textarea_field( (string) $v ) ) ), array_keys( stlh_sections() ) ) ) ),
			in_array( $k, [ 'font_enable', 'font_sitewide', 'takeover', 'speed_diet', 'warm', 'page_cache', 'co_skin', 'menu_live', 'menu_live_empty' ], true )            => empty( $in[ $k ] ) ? '' : '1',
			// کلیدهای تازه: نبودن در فرم یعنی «دست نخورده»، نه خاموش
			in_array( $k, [ 'cta_on', 'cta_arrow', 'notice_on' ], true )                                 => in_array( (string) $v, [ '', '0' ], true ) ? '' : '1',
			in_array( $k, [ 'cta_link', 'notice_link' ], true )                                          => esc_url_raw( (string) $v ),
			'cta_style' === $k                                                                           => in_array( $v, [ 'glass', 'glassdark', 'white', 'accent' ], true ) ? $v : 'glass',
			in_array( $k, [ 'cta_size', 'cat_size' ], true )                                             => in_array( $v, [ 's', 'm', 'l' ], true ) ? $v : 'm',
			in_array( $k, [ 'cta_pos_d', 'cta_pos_m' ], true )                                           => preg_match( '/^(100|\d{1,2}),(100|\d{1,2})$/', (string) $v ) ? (string) $v : $def,
			'cat_mobile' === $k                                                                          => 'grid' === $v ? 'grid' : 'row',
			'notice_color' === $k                                                                        => (string) sanitize_hex_color( (string) $v ) ?: $def,
			'notice_until' === $k                                                                        => preg_match( '/^\d{4}-\d\d-\d\d$/', (string) $v ) ? (string) $v : '',
			'sec_dev' === $k                                                                             => array_filter( array_map( static fn( $x ) => in_array( $x, [ 'm', 'd' ], true ) ? $x : '', array_intersect_key( (array) $v, stlh_sections() ) ) ),
			'co_accent' === $k                                                                           => (string) sanitize_hex_color( (string) $v ),
			'zp_cap' === $k                                                                              => absint( preg_replace( '/[^0-9]/', '', strtr( (string) $v, array_combine( mb_str_split( '۰۱۲۳۴۵۶۷۸۹' ), str_split( '0123456789' ) ) ) ) ),
			'cat_style' === $k                                                                           => 'photo' === $v ? 'photo' : 'icon',
			in_array( $k, [ 'cat_source', 'rows_source' ], true )                                        => 'manual' === $v ? 'manual' : 'auto',
			'hide_cats' === $k                                                                           => array_values( array_filter( array_map( 'absint', (array) $v ) ) ),
			'lines' === $k                                                                               => stlh_sanitize_lines( $in ),
			'labels' === $k                                                                              => array_filter( array_map( 'sanitize_text_field', array_intersect_key( (array) $v, stlh_label_defaults() ) ) ),
			'cat_split' === $k                                                                           => array_filter( array_map( static fn( $x ) => in_array( $x, [ 'one', 'two' ], true ) ? $x : '', array_combine( array_map( 'absint', array_keys( (array) $v ) ), array_values( (array) $v ) ) ?: [] ) ),
			'cat_names' === $k                                                                           => array_filter( array_map( 'sanitize_text_field', array_combine( array_map( 'absint', array_keys( (array) $v ) ), array_values( (array) $v ) ) ?: [] ) ),
			'carousel_mode' === $k                                                                       => in_array( $v, [ 'page', 'smooth', 'free' ], true ) ? $v : 'page',
			'carousel_auto' === $k                                                                       => min( 30, absint( $v ) ),
			'accent' === $k                                                                              => sanitize_hex_color( (string) $v ) ?: '#007bff',
			'flash_mode' === $k                                                                          => in_array( $v, [ 'featured', 'manual', 'off' ], true ) ? $v : 'featured',
			default                                                                                      => sanitize_text_field( (string) $v ),
		};
	}
	if ( '' === $out['order'] ) {
		$out['order'] = stlh_defaults()['order']; // خالی یعنی اشتباه، نه «هیچ بخشی»
	}
	$out['posts_count'] = min( 12, $out['posts_count'] );
	$out['group_limit'] = max( 1, min( 24, $out['group_limit'] ) );
	$out['recent_span'] = max( 1, min( 20, $out['recent_span'] ?: 5 ) );
	$out['recent_from'] = min( 40, $out['recent_from'] );
	return $out;
}

/** رنگِ کراسول‌ها: هر ردیف «رنگی» تیک خورده باشد رنگش، وگرنه خالی (= سفید) */
function stlh_sanitize_band_colors( array $in ): array {
	$out = [];
	foreach ( $in as $key => $row ) {
		$key = (string) $key;
		if ( ! preg_match( '/^(sale|finder|tools|best|group|cat:\d+)$/', $key ) || ! is_array( $row ) ) {
			continue;
		}
		$out[ $key ] = empty( $row['on'] ) ? '' : (string) sanitize_hex_color( (string) ( $row['c'] ?? '' ) );
	}
	return $out;
}

function stlh_row_band_colors( array $o ): void {
	$rows = [ 'sale' => 'فروش ویژه', 'finder' => 'آیفونِ مناسبِ خودت را پیدا کن', 'tools' => 'ابزارهای رایگانِ آیفون' ];
	foreach ( function_exists( 'stlh_lines_effective' ) ? stlh_lines_effective() : [] as $l ) {
		$t = get_term( (int) ( $l['cat'] ?? 0 ), 'product_cat' );
		if ( $t instanceof WP_Term ) {
			$rows[ 'cat:' . $t->term_id ] = 'ردیفِ ' . ( trim( (string) ( $l['title'] ?? '' ) ) ?: stlh_cat_name( $t ) );
		}
	}
	$rows['best']  = 'پرفروش‌ها';
	$rows['group'] = 'لوازم جانبی (اگر جدا نشان داده شود)';
	$html = '';
	foreach ( $rows as $key => $label ) {
		$c    = stlh_band_color( $key );
		$name = STLH_OPT . '[band_colors][' . $key . ']';
		$html .= sprintf(
			'<tr><th scope="row">%s</th><td><label style="margin-inline-end:14px"><input type="checkbox" name="%s[on]" value="1"%s> رنگی</label><input type="color" name="%s[c]" value="%s" style="width:56px;height:32px;padding:0;vertical-align:middle"> <span class="description">%s</span></td></tr>',
			esc_html( $label ), esc_attr( $name ), checked( '' !== $c, true, false ), esc_attr( $name ), esc_attr( $c ?: ( 'sale' === $key ? '#ef394e' : '#2563eb' ) ), 'sale' === $key ? 'پیش‌فرض: قرمز' : 'پیش‌فرض: سفید (بی تیک)'
		);
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	echo '<tr><td colspan="2"><p class="description" style="margin:0">بی تیکِ «رنگی» کراسول سفید و هماهنگ با قالب است. رنگِ نوشته خودکار انتخاب می‌شود: روی رنگِ تیره سفید، روی رنگِ روشن تیره. کارت‌های کالا همیشه سفید می‌مانند.</p></td></tr>';
}

/** بنرهای ابزارها: روشن/خاموش و ترتیب با کشیدن، جایگاهِ هر بنر، ستون‌های رایانه و حالتِ گوشی */
function stlh_row_tool_banners( array $o ): void {
	$names = [ 'price' => stlh_label( 'ipt_price_title' ), 'health' => stlh_label( 'ipt_health_title' ), 'compare' => stlh_label( 'ipt_compare_title' ), 'wheel' => stlh_label( 'wheel_title' ) ];
	$on    = array_values( array_intersect( stlh_lines( (string) $o['tb_order'] ), array_keys( $names ) ) );
	$keys  = array_merge( $on, array_values( array_diff( array_keys( $names ), $on ) ) );
	$slots = [ 'a' => 'جایگاهِ اول (بخشِ «ابزارهای رایگانِ آیفون»)', 'b' => 'جایگاهِ دوم (بخشِ «بنرهای ابزارها — جایگاه دوم»)' ];
	foreach ( function_exists( 'stlh_lines_effective' ) ? stlh_lines_effective() : [] as $l ) {
		$t = get_term( (int) ( $l['cat'] ?? 0 ), 'product_cat' );
		if ( $t instanceof WP_Term ) {
			$slots[ 'row:' . $t->term_id ] = 'زیرِ ردیفِ «' . ( trim( (string) ( $l['title'] ?? '' ) ) ?: stlh_cat_name( $t ) ) . '»';
		}
	}
	$place = (array) $o['tb_place'];
	$items = '';
	foreach ( $keys as $k ) {
		$cur = (string) ( $place[ $k ] ?? 'a' );
		$opt = '';
		foreach ( $slots as $sv => $sl ) {
			$opt .= '<option value="' . esc_attr( $sv ) . '"' . selected( $cur, $sv, false ) . '>' . esc_html( $sl ) . '</option>';
		}
		$items .= sprintf(
			'<li class="stlh-sec" data-key="%1$s" style="flex-wrap:wrap"><span class="stlh-grip" aria-hidden="true">☰</span><label><input type="checkbox" %2$s> %3$s</label><select name="%4$s" style="max-width:100%%">%5$s</select></li>',
			esc_attr( $k ), checked( in_array( $k, $on, true ), true, false ), esc_html( $names[ $k ] ), esc_attr( STLH_OPT . '[tb_place][' . $k . ']' ), $opt
		);
	}
	$n = esc_attr( STLH_OPT );
	echo '<tr><th scope="row">ظاهر</th><td><label style="margin-inline-end:14px"><input type="radio" name="' . $n . '[tb_style]" value="banner"' . checked( 'banner', (string) $o['tb_style'], false ) . '> بنرِ مستطیلیِ تصویری</label>'
		. '<label><input type="radio" name="' . $n . '[tb_style]" value="compact"' . checked( 'compact', (string) $o['tb_style'], false ) . '> کارتِ کوچکِ شیشه‌ای (قبلی)</label></td></tr>';
	echo '<tr><th scope="row">بنرها و جایگاهشان</th><td><ul class="stlh-sections" style="max-width:640px">' . $items . '</ul><input type="hidden" name="' . $n . '[tb_order]" value="' . esc_attr( (string) $o['tb_order'] ) . '">'
		. '<p class="description">تیک = روشن؛ با کشیدن ترتیبِ نمایش عوض می‌شود. برای هر بنر جایش را انتخاب کنید — مثلاً دوتا در جایگاهِ اول و دوتا زیرِ ردیفِ «آیفون کارکرده». «جایگاهِ دوم» را در زبانه‌ی «کلی و سرعت» ← «ترتیب بخش‌ها» تیک بزنید و هر جا خواستید بکشید. ابزاری که در Novo خاموش است هیچ‌جا نشان داده نمی‌شود.</p></td></tr>';
	$sel = static fn( string $key, array $choices ) => '<select name="' . $n . '[' . $key . ']">' . implode( '', array_map( static fn( $v, $l ) => '<option value="' . esc_attr( (string) $v ) . '"' . selected( (string) $o[ $key ], (string) $v, false ) . '>' . esc_html( $l ) . '</option>', array_keys( $choices ), $choices ) ) . '</select>';
	echo '<tr><th scope="row">چیدمانِ رایانه</th><td>' . $sel( 'tb_desk', [ '2' => 'دوتا کنارِ هم (دو در دو)', '4' => 'چهارتا کنارِ هم در یک ردیف' ] ) . '<p class="description">یک بنرِ تنها همیشه تمام‌عرض است.</p></td></tr>';
	echo '<tr><th scope="row">چیدمانِ گوشی</th><td>' . $sel( 'tb_mob', [ 'slide' => 'اسلایدی (کشیدنِ افقی)', 'stack' => 'زیرِ هم' ] ) . '</td></tr>';
}

/** بنرهای اسلایدی: هر کدام عکسِ رایانه، عکسِ گوشی (اختیاری)، پیوند و متنِ جایگزین؛ حداکثر ۸ */
function stlh_sanitize_slides( array $in ): array {
	$out = [];
	foreach ( $in as $s ) {
		$d = absint( $s['d'] ?? 0 );
		$m = absint( $s['m'] ?? 0 );
		if ( ! $d && ! $m ) {
			continue;
		}
		$out[] = [ 'd' => $d, 'm' => $m, 'link' => esc_url_raw( (string) ( $s['link'] ?? '' ) ), 'alt' => sanitize_text_field( (string) ( $s['alt'] ?? '' ) ) ];
	}
	return array_slice( $out, 0, 8 );
}

function stlh_slide_media( string $name, int $id, string $label ): string {
	$img = $id ? wp_get_attachment_image( $id, 'medium', false, [ 'style' => 'max-width:220px;height:auto;border-radius:8px' ] ) : '';
	return sprintf( '<div class="stlh-media stlh-slide-media"><b>%s</b><input type="hidden" data-f="%s" value="%d"><div class="stlh-prev">%s</div><p><button type="button" class="button stlh-pick">انتخاب تصویر</button> <button type="button" class="button-link-delete stlh-clear">حذف</button></p></div>', esc_html( $label ), esc_attr( $name ), $id, $img );
}

function stlh_slide_item( array $s ): string {
	return '<li class="stlh-slide"><span class="stlh-grip" aria-hidden="true" title="بکشید">☰</span><div class="stlh-slide-body"><div class="stlh-slide-imgs">'
		. stlh_slide_media( 'd', (int) ( $s['d'] ?? 0 ), 'رایانه' ) . stlh_slide_media( 'm', (int) ( $s['m'] ?? 0 ), 'گوشی (اختیاری)' )
		. '</div><p><label>پیوند (اختیاری) <input data-f="link" type="url" dir="ltr" class="regular-text" value="' . esc_attr( (string) ( $s['link'] ?? '' ) ) . '" placeholder="https://stland.ir/..."></label></p>'
		. '<p><label>متنِ جایگزین (برای گوگل و نابینایان) <input data-f="alt" type="text" class="regular-text" value="' . esc_attr( (string) ( $s['alt'] ?? '' ) ) . '"></label></p>'
		. '</div><button type="button" class="button-link-delete stlh-slide-del" aria-label="حذفِ این بنر" title="حذف">✕</button></li>';
}

/** فهرستِ بنرها با کشیدن و رها کردن؛ اگر خالی است، بنرِ تکیِ قدیمی اولین بنر نشان داده می‌شود تا با «ذخیره» منتقل شود */
function stlh_row_slides( array $o ): void {
	$slides = $o['slides'] ?: ( ( (int) $o['banner_desktop'] || (int) $o['banner_mobile'] ) ? [ [ 'd' => (int) $o['banner_desktop'], 'm' => (int) $o['banner_mobile'], 'link' => (string) $o['banner_link'], 'alt' => (string) $o['banner_alt'] ] ] : [] );
	$secs   = '';
	foreach ( [ 3, 4, 5, 6, 7, 8, 10, 12, 15 ] as $n ) {
		$secs .= sprintf( '<option value="%d"%s>%s ثانیه</option>', $n, selected( (int) $o['slide_secs'], $n, false ), esc_html( stlh_fa( (string) $n ) ) );
	}
	printf(
		'<tr><th scope="row">بنرها، به همین ترتیب</th><td>'
		. '<ul class="stlh-slides" data-base="%1$s">%2$s</ul><template class="stlh-slide-tpl">%3$s</template>'
		. '<p><button type="button" class="button stlh-slide-add">+ افزودنِ بنر</button></p>'
		. '<p class="description">اندازه‌ی استاندارد: <b>رایانه ۱۹۲۰×۶۴۰</b> (نسبتِ ۳ به ۱) و <b>گوشی ۱۰۸۰×۱۰۸۰</b> (مربع)، با فرمتِ WebP و کمتر از ۳۰۰ کیلوبایت. همه‌ی بنرهای یک فهرست بهتر است هم‌اندازه باشند؛ اندازه‌ی اولین بنر قابِ همه است. نوشته و چیزِ مهم را وسطِ عکس بگذارید، نه لبه‌ها. اگر عکسِ گوشی نگذارید، همان عکسِ رایانه روی گوشی هم نشان داده می‌شود. یک بنر = بی حرکت؛ دو بنر و بیشتر = خودکار ورق می‌خورد، با انگشت هم کشیده می‌شود و با لمس یا رفتنِ موس روی آن مکث می‌کند.</p>'
		. '</td></tr><tr><th scope="row">زمانِ هر بنر</th><td><select name="%4$s">%5$s</select></td></tr>',
		esc_attr( STLH_OPT . '[slides]' ), implode( '', array_map( 'stlh_slide_item', $slides ) ), stlh_slide_item( [] ), esc_attr( STLH_OPT . '[slide_secs]' ), $secs
	);
}

/**
 * ردیف‌ها فقط وقتی ذخیره می‌شوند که صاحب فروشگاه دستشان زده باشد
 * (`lines_touched` را اسکریپت می‌گذارد). وگرنه ذخیره‌ی یک تنظیمِ دیگر،
 * فهرستِ خودکار را برای همیشه ثابت می‌کرد و دسته‌ی تازه دیگر خودش نمی‌آمد.
 * «برگرداندن به خودکار» فهرست را خالی می‌کند.
 */
function stlh_sanitize_lines( array $in ): array {
	if ( ! empty( $in['lines_reset'] ) ) {
		return [];
	}
	if ( empty( $in['lines_touched'] ) ) {
		$prev = get_option( STLH_OPT, [] );
		return is_array( $prev['lines'] ?? null ) ? $prev['lines'] : [];
	}
	$out = [];
	foreach ( (array) ( $in['lines'] ?? [] ) as $l ) {
		$cat = absint( $l['cat'] ?? 0 );
		if ( ! $cat ) {
			continue;
		}
		$mode  = (string) ( $l['mode'] ?? 'all' );
		$out[] = [
			'cat'   => $cat,
			'mode'  => isset( stlh_line_modes()[ $mode ] ) ? $mode : 'all',
			'title' => sanitize_text_field( (string) ( $l['title'] ?? '' ) ),
			'sub'   => sanitize_text_field( (string) ( $l['sub'] ?? '' ) ),
			'limit' => max( 1, min( 24, absint( $l['limit'] ?? 8 ) ?: 8 ) ),
		];
	}
	return $out;
}

function stlh_help( string $help ): string {
	return $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '';
}

function stlh_row_text( string $label, string $key, string $val, string $help = '', string $type = 'text' ): void {
	printf(
		'<tr><th scope="row">%s</th><td><input type="%s" class="regular-text" name="%s" value="%s" dir="auto">%s</td></tr>',
		esc_html( $label ), esc_attr( $type ), esc_attr( STLH_OPT . '[' . $key . ']' ), esc_attr( $val ), stlh_help( $help )
	);
}

function stlh_row_radio( string $label, string $key, string $val, array $choices, string $help = '' ): void {
	$html = '';
	foreach ( $choices as $v => $text ) {
		$html .= sprintf( '<label style="display:block;margin-bottom:4px"><input type="radio" name="%s" value="%s" %s> %s</label>', esc_attr( STLH_OPT . '[' . $key . ']' ), esc_attr( $v ), checked( $val, $v, false ), esc_html( $text ) );
	}
	printf( '<tr><th scope="row">%s</th><td>%s%s</td></tr>', esc_html( $label ), $html, stlh_help( $help ) );
}

/**
 * ترتیبِ بخش‌ها با کشیدن و رها کردن، و روشن/خاموشِ هر بخش با تیک.
 * صاحب فروشگاه: «نامک‌ها نوشتاری نباشند… بتوانم دراگ‌اند‌دراپ کنم… که خطای
 * املایی نداشته باشم.» مقدارِ واقعی همان `order` است (یک کلید در هر خط) که
 * اسکریپت از روی فهرست می‌سازد.
 */
function stlh_row_sections( string $order ): void {
	$on    = stlh_lines( $order );
	$all   = stlh_sections();
	$keys  = array_merge( array_values( array_intersect( $on, array_keys( $all ) ) ), array_values( array_diff( array_keys( $all ), $on ) ) );
	$items = '';
	foreach ( $keys as $k ) {
		$items .= sprintf(
			'<li class="stlh-sec" data-key="%1$s"><span class="stlh-grip" aria-hidden="true">☰</span><label><input type="checkbox" %2$s> %3$s</label></li>',
			esc_attr( $k ), checked( in_array( $k, $on, true ), true, false ), esc_html( $all[ $k ] )
		);
	}
	printf(
		'<tr><th scope="row">ترتیب بخش‌ها</th><td><ul class="stlh-sections" data-target="%s">%s</ul><input type="hidden" name="%s" value="%s">%s</td></tr>',
		esc_attr( STLH_OPT . '-order' ), $items, esc_attr( STLH_OPT . '[order]' ), esc_attr( $order ),
		stlh_help( 'بخش‌ها را با کشیدن جابه‌جا کنید؛ تیک را بردارید تا آن بخش در صفحه نیاید. بعد «ذخیره تغییرات».' )
	);
}

/** همه‌ی دسته‌های ووکامرس به ترتیبِ درخت (menu_order)، با عمق */
function stlh_term_rows(): array {
	$all = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'menu_order' => 'ASC' ] );
	if ( is_wp_error( $all ) ) {
		return [];
	}
	$kids = [];
	foreach ( $all as $t ) {
		$kids[ $t->parent ][] = $t;
	}
	$out  = [];
	$walk = static function ( int $parent, int $depth ) use ( &$walk, &$out, $kids ): void {
		foreach ( $kids[ $parent ] ?? [] as $t ) {
			$out[] = [ $t, $depth, ! empty( $kids[ $t->term_id ] ) ];
			$walk( $t->term_id, $depth + 1 );
		}
	};
	$walk( 0, 0 );
	return $out;
}

/** انتخابِ دسته از فهرست، به‌جای تایپِ نامک */
function stlh_row_cat_select( string $label, string $key, string $val, string $help = '' ): void {
	$cur  = stlh_resolve_cat( $val );
	$opts = '<option value="">— هیچ (بخش پنهان) —</option>';
	foreach ( stlh_term_rows() as [ $t, $depth ] ) {
		$slug  = rawurldecode( $t->slug );
		$opts .= sprintf(
			'<option value="%s" %s>%s%s (%s)</option>',
			esc_attr( $slug ), selected( $cur && $cur->term_id === $t->term_id, true, false ),
			str_repeat( '— ', $depth ), esc_html( $t->name ), esc_html( stlh_fa( (int) $t->count ) )
		);
	}
	printf(
		'<tr><th scope="row">%s</th><td><select name="%s">%s</select>%s</td></tr>',
		esc_html( $label ), esc_attr( STLH_OPT . '[' . $key . ']' ), $opts, stlh_help( $help )
	);
}

/**
 * درختِ دسته‌ها همان‌طور که صفحه‌ی اصلی می‌بیند — هر برگ یک کارت (صاحب فروشگاه، ۲۳ آذر ۱۴۰۵: «تو هم و قاطی است؛ گرافیکی‌تر،
 * یک‌دست‌تر و راحت‌تر»): نامِ صفحه‌ی اصلی، «یک ردیف / دو ردیف» با دکمه، و «پنهان». ترتیب و نامِ اصلی از حسابداری می‌آید
 * («دسته‌بندی‌ها» ← کشیدن)؛ اینجا فقط دیده و تنظیم می‌شود. نامِ فیلدها همان قبلی است (`cat_names`، `cat_split`، `hide_cats`).
 */
function stlh_row_tree( array $hidden, array $names = [], array $split = [] ): void {
	$default = (int) get_option( 'default_product_cat' );
	$leaves  = array_map( static fn( WP_Term $t ) => $t->term_id, stlh_leaf_categories( false ) );
	$html    = '';
	$open    = false;
	foreach ( stlh_term_rows() as [ $t, $depth, $has_kids ] ) {
		$is_leaf  = in_array( $t->term_id, $leaves, true );
		$is_hid   = in_array( $t->term_id, $hidden, true );
		$name_in  = sprintf(
			'<input class="stlh-catname" name="%s" value="%s" placeholder="%s" aria-label="%s">',
			esc_attr( STLH_OPT . '[cat_names][' . $t->term_id . ']' ),
			esc_attr( (string) ( $names[ $t->term_id ] ?? '' ) ),
			esc_attr( 'نام در صفحه‌ی اصلی: ' . $t->name ),
			esc_attr( 'نامِ ' . $t->name . ' در صفحه‌ی اصلی' )
		);
		if ( $has_kids && ! $is_leaf ) {
			// دسته‌ی مادر: سرتیترِ گروه، کارت‌های برگ زیرش
			$html .= ( $open ? '</div>' : '' ) . sprintf(
				'<div class="stlh-catgroup" style="--d:%d"><span class="stlh-catgroup-t">📂 %s</span><span class="stlh-muted">%s محصول</span>%s</div><div class="stlh-catgrid">',
				$depth, esc_html( $t->name ), esc_html( stlh_fa( (int) $t->count ) ), $name_in
			);
			$open  = true;
			continue;
		}
		if ( ! $open ) {
			$html .= '<div class="stlh-catgrid">';
			$open  = true;
		}
		$note = '';
		if ( $t->term_id === $default ) {
			$note = '<span class="stlh-pill stlh-pill-warn">پیش‌فرضِ ووکامرس</span>';
		} elseif ( ! $is_leaf ) {
			$note = '<span class="stlh-pill">خالی — در صفحه نیست</span>';
		}
		$seg = '';
		if ( $is_leaf ) {
			$cur  = (string) ( $split[ $t->term_id ] ?? '' );
			$auto = stlh_is_ak_term( $t ) ? 'یک ردیف' : 'دو ردیف';
			foreach ( [ '' => [ 'خودکار', $auto ], 'one' => [ 'یک ردیف', 'همه با هم' ], 'two' => [ 'دو ردیف', 'تازه / قدیمی‌تر' ] ] as $val => [ $lab, $sub ] ) {
				$seg .= sprintf(
					'<label><input type="radio" name="%s" value="%s" %s><span><b>%s</b><small>%s</small></span></label>',
					esc_attr( STLH_OPT . '[cat_split][' . $t->term_id . ']' ), esc_attr( $val ), checked( $cur, $val, false ), esc_html( $lab ), esc_html( $sub )
				);
			}
			$seg = '<div class="stlh-seg" role="radiogroup" aria-label="' . esc_attr( 'ردیفِ ' . $t->name ) . '">' . $seg . '</div>';
		}
		$box = ( $is_leaf || $is_hid )
			? sprintf(
				'<label class="stlh-switch"><input type="checkbox" name="%s[]" value="%d" %s><span></span>پنهان در صفحه‌ی اصلی</label>',
				esc_attr( STLH_OPT . '[hide_cats]' ), $t->term_id, checked( $is_hid, true, false )
			)
			: '';
		$html .= sprintf(
			'<div class="stlh-cat%s"><div class="stlh-cat-h"><span class="stlh-cat-ico">🏷️</span><b>%s</b><span class="stlh-muted">%s محصول</span>%s</div>%s%s%s</div>',
			$is_hid ? ' is-hidden' : '', esc_html( $t->name ), esc_html( stlh_fa( (int) $t->count ) ), $note, $name_in, $seg, $box
		);
	}
	$html .= $open ? '</div>' : '';
	printf(
		'<tr><th scope="row">دسته‌ها در صفحه‌ی اصلی</th><td><div class="stlh-cats">%s</div>%s</td></tr>',
		$html,
		stlh_help( 'هر کارت یک دسته است و صفحه‌ی اصلی از همین‌ها ساخته می‌شود، به همین ترتیب. «نام در صفحه‌ی اصلی» فقط همان‌جا دیده می‌شود (خالی = نامِ خودِ دسته). «یک ردیف» همه‌ی گوشی‌های دسته را در یک ردیف می‌آورد؛ «دو ردیف» نسل‌های تازه را جدا از قدیمی‌ترها (مرزش در «ردیف‌های محصول» پایین‌تر)؛ «خودکار» = آیفونِ نو یک ردیف، کارکرده دو ردیف. نامِ اصلی، جایگاه و ترتیب را در حسابداری (کالاها ← دسته‌بندی‌ها) عوض کنید.' )
	);
}

/** «۸ محصول» یا «۳ ردیف» — آنچه این ردیف الان روی صفحه می‌آورد */
function stlh_line_summary( array $line ): string {
	if ( ! stlh_woo() ) {
		return '';
	}
	[ $t, $blocks ] = stlh_line_blocks( $line );
	if ( ! $t ) {
		return '<span style="color:#b32d2e">دسته پیدا نشد</span>';
	}
	if ( ! $blocks ) {
		return '<span style="color:#b32d2e">الان محصولی ندارد — دیده نمی‌شود</span>';
	}
	if ( 'children' === ( $line['mode'] ?? '' ) ) {
		return '<span style="color:#008a20">' . esc_html( stlh_fa( count( $blocks ) ) ) . ' ردیف: ' . esc_html( implode( '، ', array_column( $blocks, 'title' ) ) ) . '</span>';
	}
	$b = $blocks[0];
	return '<span style="color:#008a20">«' . esc_html( $b['title'] ) . '» — ' . esc_html( stlh_fa( count( $b['items'] ) ) ) . ' محصول' . ( $b['sub'] ? ' (' . esc_html( $b['sub'] ) . ')' : '' ) . '</span>';
}

/** یک ردیف در فهرستِ ردیف‌ها؛ $i = -1 یعنی الگوی خالی برای «افزودن» */
function stlh_line_item( array $line, int $i, string $cat_opts ): string {
	$name  = static fn( string $f ) => esc_attr( STLH_OPT . '[lines][' . max( 0, $i ) . '][' . $f . ']' );
	$cat   = (int) ( $line['cat'] ?? 0 );
	// جای خالیِ عنوان همان عنوانی را نشان می‌دهد که الان روی سایت است — تا معلوم باشد چه را عوض می‌کنید
	$auto  = [ 'title' => 'عنوانِ ردیف — خالی: نامِ دسته', 'sub' => 'زیرعنوان — خالی: خودکار' ];
	if ( $i >= 0 && stlh_woo() ) {
		[ , $blocks ] = stlh_line_blocks( array_merge( $line, [ 'title' => '', 'sub' => '' ] ) );
		if ( $blocks && 'children' !== ( $line['mode'] ?? '' ) ) {
			$auto = [ 'title' => $blocks[0]['title'], 'sub' => $blocks[0]['sub'] ?: $auto['sub'] ];
		}
	}
	$opts  = preg_replace( '/value="' . $cat . '"/', 'value="' . $cat . '" selected', $cat_opts, 1 );
	$modes = '';
	foreach ( stlh_line_modes() as $k => $label ) {
		$modes .= sprintf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $line['mode'] ?? 'all', $k, false ), esc_html( $label ) );
	}
	return sprintf(
		'<li class="stlh-line"><span class="stlh-grip" aria-hidden="true" title="بکشید">☰</span>'
		. '<div class="stlh-line-body"><div class="stlh-line-fields">'
		. '<select data-f="cat" name="%1$s" aria-label="دسته">%2$s</select>'
		. '<select data-f="mode" name="%3$s" aria-label="چه چیزی">%4$s</select>'
		. '<input data-f="title" name="%5$s" value="%6$s" placeholder="%12$s" aria-label="عنوانِ ردیف">'
		. '<input data-f="sub" name="%10$s" value="%11$s" placeholder="%13$s" aria-label="زیرعنوان">'
		. '<label class="stlh-line-limit">تعداد <input data-f="limit" type="number" min="1" max="24" name="%7$s" value="%8$d"></label>'
		. '</div><div class="stlh-line-info">%9$s</div></div>'
		. '<button type="button" class="button-link-delete stlh-line-del" aria-label="حذفِ این ردیف" title="حذف">✕</button></li>',
		$name( 'cat' ), $opts, $name( 'mode' ), $modes, $name( 'title' ), esc_attr( (string) ( $line['title'] ?? '' ) ),
		$name( 'limit' ), (int) ( $line['limit'] ?? 8 ) ?: 8, $i >= 0 ? stlh_line_summary( $line ) : '',
		$name( 'sub' ), esc_attr( (string) ( $line['sub'] ?? '' ) ), esc_attr( $auto['title'] ), esc_attr( $auto['sub'] )
	);
}

/**
 * ردیف‌های محصول: ساختن، کشیدن، حذف — بی‌تایپِ نامک.
 * صاحب فروشگاه: «لاین‌بندی‌ها مثلِ آیفون آک، کارکرده یک، کارکرده دو،
 * لوازم جانبی به صورتِ درست روی سایت بیاد.»
 */
function stlh_row_lines( array $stored ): void {
	$cat_opts = '<option value="0">— دسته را انتخاب کنید —</option>';
	foreach ( stlh_term_rows() as [ $t, $depth ] ) {
		$cat_opts .= sprintf( '<option value="%d">%s%s (%s)</option>', $t->term_id, str_repeat( '— ', $depth ), esc_html( $t->name ), esc_html( stlh_fa( (int) $t->count ) ) );
	}
	$lines = $stored ?: stlh_auto_lines();
	$items = '';
	foreach ( array_values( $lines ) as $i => $l ) {
		$items .= stlh_line_item( $l, $i, $cat_opts );
	}
	$note = $stored
		? 'این ردیف‌ها را خودتان چیده‌اید. دسته‌ی تازه خودش اضافه نمی‌شود — با «افزودنِ ردیف» بیاوریدش، یا «برگرداندن به خودکار».'
		: 'الان خودکار از درختِ دسته‌ها ساخته می‌شود (همین فهرست). هر چیزی را جابه‌جا، اضافه یا حذف کنید و «ذخیره» بزنید تا همین چیدمان ثابت شود.';
	printf(
		'<tr><th scope="row">ردیف‌ها، به همین ترتیب</th><td>'
		. '<p class="description" style="margin-top:0">%1$s</p>'
		. '<ul class="stlh-lines">%2$s</ul>'
		. '<template class="stlh-line-tpl">%3$s</template>'
		. '<input type="hidden" class="stlh-lines-touched" name="%4$s" value="">'
		. '<p><button type="button" class="button stlh-line-add">+ افزودنِ ردیف</button> '
		. '%5$s</p>'
		. '<p class="description">هر ردیف: یک دسته + اینکه چه چیزی از آن بیاید. «همه در یک ردیف» محصولاتِ زیرمجموعه‌ها را هم در همان کراسول می‌آورد (مثلِ لوازم جانبی، با دکمه‌ی هر زیردسته بالایش). «کارکرده ۱» نسل‌های تازه است و «کارکرده ۲» بقیه. عنوان و زیرعنوانِ هر ردیف را همین‌جا عوض کنید؛ خالی یعنی خودکار. نامِ خودِ دسته‌ها در حسابداری عوض می‌شود.</p>'
		. '</td></tr>',
		esc_html( $note ), $items, stlh_line_item( [], -1, $cat_opts ), esc_attr( STLH_OPT . '[lines_touched]' ),
		$stored ? sprintf( '<button type="submit" class="button-link stlh-line-reset" name="%s" value="1">برگرداندن به خودکار</button>', esc_attr( STLH_OPT . '[lines_reset]' ) ) : ''
	);
}

function stlh_row_textarea( string $label, string $key, string $val, string $help = '', int $rows = 6 ): void {
	printf(
		'<tr><th scope="row">%s</th><td><textarea class="large-text" rows="%d" name="%s" dir="auto">%s</textarea>%s</td></tr>',
		esc_html( $label ), $rows, esc_attr( STLH_OPT . '[' . $key . ']' ), esc_textarea( $val ), stlh_help( $help )
	);
}

function stlh_row_media( string $label, string $key, int $id, string $help = '' ): void {
	$img = $id ? wp_get_attachment_image( $id, 'medium', false, [ 'style' => 'max-width:320px;height:auto;border-radius:8px' ] ) : '';
	printf(
		'<tr><th scope="row">%s</th><td><div class="stlh-media"><input type="hidden" name="%s" value="%d"><div class="stlh-prev">%s</div><p><button type="button" class="button stlh-pick">انتخاب تصویر</button> <button type="button" class="button-link-delete stlh-clear">حذف</button></p>%s</div></td></tr>',
		esc_html( $label ), esc_attr( STLH_OPT . '[' . $key . ']' ), $id, $img, stlh_help( $help )
	);
}

/**
 * «نام‌ها و متن‌ها» گروه‌بندی‌شده با جست‌وجو (صاحب فروشگاه، ۲۳ آذر ۱۴۰۵: «خیلی تو هم و شلوغ است، متوجه نمی‌شوم»): ۲۰۰ متن در چند
 * گروهِ بسته با شمارِ «عوض‌شده»، جست‌وجو در متن و «کجا دیده می‌شود»، و «پیش‌فرض» کنارِ هر خانه. نامِ فیلدها همان قبلی است.
 */
function stlh_label_groups(): array {
	return [
		'home'    => [ '🏠 صفحه‌ی اصلی و ردیف‌ها', '/^(older_|recent_|more|menu_all|out$|sale_|timer_|sold|call$|posts_more|banner_|cat_|follow|home_seo)/' ],
		'list'    => [ '📋 لیستِ آک و کارکرده', '/^list_/' ],
		'ask'     => [ '💬 استعلام، تماس و «خبرم کن»', '/^(ask_|inquiry_|hamta_|wait_)/' ],
		'trade'   => [ '🔄 معاوضه و مقایسه', '/^(tradein|compare_)/' ],
		'tools'   => [ '🧰 ابزارهای آیفون و گردونه', '/^(ipt_|tools_|tb_|wheel_|menu_tools|hr_|health_)/' ],
		'finder'  => [ '🔎 «آیفونِ من را پیدا کن»', '/^finder_/' ],
		'price'   => [ '🎨 رنگ و قیمت روی کارت', '/^(color_|price_)/' ],
		'pay'     => [ '💳 پرداخت، واریز و سفارش', '/^(pay_|bank_|bacs_|ship_|order_)/' ],
		'seo'     => [ '🌐 گوگل و سئو', '/^(seo_|login_)/' ],
		'other'   => [ '⋯ سایر', '/./' ],
	];
}

function stlh_row_labels( array $current ): void {
	$groups = stlh_label_groups();
	$rows   = array_fill_keys( array_keys( $groups ), [] );
	foreach ( stlh_label_defaults() as $key => [ $def, $where ] ) {
		foreach ( $groups as $g => [ , $re ] ) {
			if ( preg_match( $re, (string) $key ) ) {
				$rows[ $g ][] = [ $key, $def, $where ];
				break;
			}
		}
	}
	echo '<div class="stlh-labels">';
	echo '<p class="description">هر متنی که سایت خودش می‌سازد. خانه‌ی خالی = همان متنِ پیش‌فرض (کم‌رنگ). <code>{دسته}</code>، <code>{از}</code> و <code>{تا}</code> خودشان پر می‌شوند. عنوانِ هر ردیف را در «ردیف‌های محصول» و نامِ هر دسته را در «دسته‌ها» هم می‌شود عوض کرد.</p>';
	echo '<input type="search" class="stlh-lsearch" placeholder="جست‌وجو در متن‌ها… (مثلاً «استعلام» یا «باتری»)" aria-label="جست‌وجو در متن‌ها">';
	foreach ( $groups as $g => [ $title ] ) {
		if ( ! $rows[ $g ] ) {
			continue;
		}
		$changed = count( array_filter( $rows[ $g ], static fn( $r ) => '' !== trim( (string) ( $current[ $r[0] ] ?? '' ) ) ) );
		printf(
			'<details class="stlh-lgroup" data-g="%s"><summary><b>%s</b><span class="stlh-muted">%s متن</span>%s</summary><div class="stlh-lrows">',
			esc_attr( $g ), esc_html( $title ), esc_html( stlh_fa( count( $rows[ $g ] ) ) ),
			$changed ? '<span class="stlh-pill stlh-pill-on">' . esc_html( stlh_fa( $changed ) ) . ' عوض‌شده</span>' : ''
		);
		foreach ( $rows[ $g ] as [ $key, $def, $where ] ) {
			$val = (string) ( $current[ $key ] ?? '' );
			printf(
				'<div class="stlh-lrow%s" data-s="%s"><label><span class="stlh-lwhere">%s</span><input name="%s" value="%s" placeholder="%s" dir="auto"></label><small class="stlh-ldef">پیش‌فرض: %s</small><button type="button" class="button-link stlh-lreset"%s>برگرداندن به پیش‌فرض</button></div>',
				'' !== trim( $val ) ? ' is-set' : '',
				esc_attr( mb_strtolower( $where . ' ' . $def . ' ' . $val ) ),
				esc_html( $where ), esc_attr( STLH_OPT . '[labels][' . $key . ']' ), esc_attr( $val ), esc_attr( $def ),
				esc_html( $def ), '' === trim( $val ) ? ' hidden' : ''
			);
		}
		echo '</div></details>';
	}
	echo '</div>';
	?>
	<script>
	(function(){
		var box=document.querySelector('.stlh-labels'); if(!box) return;
		var q=box.querySelector('.stlh-lsearch');
		q.addEventListener('input',function(){
			var t=q.value.trim().toLowerCase();
			box.querySelectorAll('.stlh-lgroup').forEach(function(g){
				var n=0; g.querySelectorAll('.stlh-lrow').forEach(function(r){ var hit=!t||r.dataset.s.indexOf(t)>-1; r.hidden=!hit; if(hit)n++; });
				g.hidden = t && !n; if (t) g.open = n>0;
			});
		});
		box.addEventListener('input',function(e){ var r=e.target.closest('.stlh-lrow'); if(!r||e.target===q) return; var set=e.target.value.trim()!==''; r.classList.toggle('is-set',set); r.querySelector('.stlh-lreset').hidden=!set; });
		box.addEventListener('click',function(e){ var b=e.target.closest('.stlh-lreset'); if(!b) return; var r=b.closest('.stlh-lrow'), i=r.querySelector('input'); i.value=''; i.dispatchEvent(new Event('input',{bubbles:true})); i.focus(); });
	})();
	</script>
	<?php
}

function stlh_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o        = wp_parse_args( (array) get_option( STLH_OPT, [] ), stlh_defaults() );
	$products = function_exists( 'wc_get_products' )
		? wc_get_products( [ 'status' => 'publish', 'limit' => 300, 'orderby' => 'date', 'order' => 'DESC' ] )
		: [];
	?>
	<div class="wrap">
		<style>
			.stlh-sections{margin:0;max-width:420px}
			.stlh-sec{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:10px 12px;margin:0 0 6px;}
			.stlh-sec .stlh-grip{cursor:grab;font-size:18px;color:#787c82;touch-action:none;padding:0 4px}
			.stlh-sec.ui-sortable-helper{box-shadow:0 6px 18px rgba(0,0,0,.12)}
			.stlh-slides{margin:0;max-width:760px}.stlh-slide{display:flex;gap:10px;align-items:flex-start;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:10px 12px;margin:0 0 8px}.stlh-slide .stlh-grip{cursor:grab;font-size:18px;color:#787c82;touch-action:none;padding:0 4px}.stlh-slide-body{flex:1;min-width:0}.stlh-slide-imgs{display:flex;gap:16px;flex-wrap:wrap}.stlh-slide-body label{display:block}.stlh-slide-body input.regular-text{width:100%;max-width:100%}.stlh-slide.ui-sortable-helper{box-shadow:0 6px 18px rgba(0,0,0,.12)}
			.stlh-sec label{flex:1}
			.stlh-lines{margin:0;max-width:760px}
			.stlh-line{display:flex;align-items:flex-start;gap:10px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:10px 12px;margin:0 0 6px}
			.stlh-line .stlh-grip{cursor:grab;font-size:18px;color:#787c82;touch-action:none;padding:4px}
			.stlh-line.ui-sortable-helper{box-shadow:0 6px 18px rgba(0,0,0,.12)}
			.stlh-line-body{flex:1;min-width:0}
			.stlh-line-fields{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
			.stlh-line-fields select,.stlh-line-fields input[data-f=title],.stlh-line-fields input[data-f=sub]{flex:1 1 180px;min-width:0;max-width:100%}
			.stlh-line-limit input{width:64px}
			.stlh-line-info{font-size:12px;margin-top:4px}
			.stlh-catname{margin-inline-start:8px;width:220px;max-width:100%;font-size:12px}
			.stlh-line-del{font-size:16px;padding:4px 6px;text-decoration:none}
			/* ۲۳ آذر ۱۴۰۵ — ظاهرِ تازه: هر بخش یک کارت، دسته‌ها کارتی، متن‌ها گروه‌بندی‌شده */
			.stlh-tabbed form>h2{margin:22px 0 8px;font-size:16px;display:flex;align-items:center;gap:8px}
			.stlh-tabbed form>h2::before{content:"";width:4px;height:18px;border-radius:4px;background:#2271b1}
			.stlh-tabbed form>.form-table{background:#fff;border:1px solid #dcdcde;border-radius:14px;box-shadow:0 1px 2px rgba(0,0,0,.04);display:block;padding:4px 16px}
			.stlh-tabbed form>.form-table>tbody{display:block}
			.stlh-tabbed form>.form-table tr{display:grid;grid-template-columns:minmax(160px,220px) 1fr;gap:4px 16px;border-bottom:1px solid #f0f0f1;padding:6px 0}
			.stlh-tabbed form>.form-table tr:last-child{border-bottom:0}
			.stlh-tabbed form>.form-table th{padding:10px 0;width:auto}.stlh-tabbed form>.form-table td{padding:8px 0}
			@media (max-width:782px){.stlh-tabbed form>.form-table tr{grid-template-columns:1fr}}
			.stlh-muted{color:#787c82;font-size:12px;font-weight:400}
			.stlh-pill{display:inline-block;font-size:11px;padding:1px 8px;border-radius:999px;background:#f0f0f1;color:#50575e;font-weight:400}
			.stlh-pill-warn{background:#fcf0e3;color:#8a4b00}.stlh-pill-on{background:#e7f1fa;color:#135e96}
			.stlh-cats{display:flex;flex-direction:column;gap:10px}
			.stlh-catgroup{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:8px 12px;padding-inline-start:calc(12px + var(--d,0) * 14px);background:#f6f7f7;border-radius:10px;margin-top:4px}
			.stlh-catgroup-t{font-weight:700}.stlh-catgroup .stlh-catname{margin-inline-start:auto;width:220px}
			.stlh-catgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px}
			.stlh-cat{background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:12px;display:flex;flex-direction:column;gap:8px;transition:border-color .15s,opacity .15s}
			.stlh-cat:hover{border-color:#2271b1}.stlh-cat.is-hidden{opacity:.6;background:#fbfbfb}
			.stlh-cat-h{display:flex;flex-wrap:wrap;align-items:center;gap:6px}.stlh-cat-h b{font-size:14px}
			.stlh-cat .stlh-catname,.stlh-lrow input,.stlh-labels .stlh-lsearch{box-sizing:border-box}
			.stlh-cat .stlh-catname{margin:0;width:100%;font-size:13px}
			.stlh-seg{display:grid;grid-template-columns:repeat(3,1fr);gap:4px;background:#f0f0f1;border-radius:10px;padding:3px}
			.stlh-seg label{display:block;cursor:pointer;margin:0}.stlh-seg input{position:absolute;opacity:0;pointer-events:none}
			.stlh-seg span{display:flex;flex-direction:column;align-items:center;gap:1px;padding:6px 4px;border-radius:8px;text-align:center;line-height:1.3}
			.stlh-seg b{font-size:12.5px}.stlh-seg small{font-size:10.5px;color:#787c82}
			.stlh-seg input:checked+span{background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.12);color:#135e96}
			.stlh-seg input:focus-visible+span{outline:2px solid #2271b1}
			.stlh-switch{display:flex;align-items:center;gap:8px;cursor:pointer;font-size:12.5px;color:#50575e}
			.stlh-switch input{position:absolute;opacity:0}.stlh-switch span{width:34px;height:20px;border-radius:999px;background:#c3c4c7;position:relative;flex:none;transition:background .15s}
			.stlh-switch span::after{content:"";position:absolute;top:2px;inset-inline-start:2px;width:16px;height:16px;border-radius:50%;background:#fff;transition:transform .15s}
			.stlh-switch input:checked+span{background:#b32d2e}.stlh-switch input:checked+span::after{transform:translateX(-14px)}
			.stlh-switch input:focus-visible+span{outline:2px solid #2271b1}
			.stlh-labels .stlh-lsearch{width:100%;max-width:520px;padding:8px 12px;border-radius:10px;margin:8px 0 12px}
			.stlh-lgroup{background:#fff;border:1px solid #dcdcde;border-radius:12px;margin:0 0 8px;overflow:hidden}
			.stlh-lgroup>summary{cursor:pointer;display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:12px 16px;list-style:none}
			.stlh-lgroup>summary::-webkit-details-marker{display:none}
			.stlh-lgroup>summary::after{content:"▾";margin-inline-start:auto;color:#787c82}.stlh-lgroup[open]>summary::after{content:"▴"}
			.stlh-lrows{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:10px;padding:4px 16px 16px}
			.stlh-lrow{border:1px solid #f0f0f1;border-radius:10px;padding:10px;display:flex;flex-direction:column;gap:4px}
			.stlh-lrow.is-set{border-color:#72aee6;background:#f6fbff}
			.stlh-lrow label{display:flex;flex-direction:column;gap:6px}.stlh-lwhere{font-weight:600;font-size:12.5px}
			.stlh-lrow input{width:100%}.stlh-ldef{color:#787c82;font-size:11px;overflow-wrap:anywhere}
			.stlh-lreset{align-self:flex-start;font-size:11.5px}
			.stlh-labels [hidden],.stlh-lreset[hidden]{display:none!important}
		</style>
		<h1>تنظیماتِ صفحه‌ی اصلی</h1>
		<p class="description">هر بخش را از زبانه‌ی خودش تنظیم کنید؛ دکمه‌ی «ذخیره» پایینِ صفحه همیشه دیده می‌شود و همه‌ی زبانه‌ها را با هم ذخیره می‌کند.</p>
		<details class="stlh-help"><summary>شورت‌کدها (برای صفحه‌ساز — معمولاً لازم نیست)</summary><p>کل صفحه با شورت‌کد <code>[stl_home]</code> نمایش داده می‌شود (در ویجت «کد کوتاه» المنتور). هر بخش جدا هم شورت‌کد دارد:
			<code>[stl_banner]</code> <code>[stl_categories]</code> <code>[stl_products category="iphone" limit="6" title="آیفون‌ها"]</code>
			<code>[stl_flash_deal]</code> <code>[stl_social]</code> <code>[stl_faq]</code> <code>[stl_posts]</code></p></details>

		<?php
		$font_msg = sanitize_key( $_GET['stlh_font'] ?? '' );
		if ( 'ok' === $font_msg ) {
			echo '<div class="notice notice-success is-dismissible"><p>فونت وزیرمتن دانلود و فعال شد.</p></div>';
		} elseif ( 'fail' === $font_msg ) {
			[ $fp ] = stlh_font_path();
			echo '<div class="notice notice-error"><p>دانلود فونت از سرور ممکن نشد (احتمالاً دسترسی خارجی هاست بسته است). فایل <code>Vazirmatn[wght].woff2</code> را از گیت‌هاب rastikerdar/vazirmatn بگیرید و با نام <code>Vazirmatn-wght.woff2</code> در این مسیر آپلود کنید:<br><code>' . esc_html( $fp ) . '</code></p></div>';
		}
		?>

		<h2>ظاهر</h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row">فونت وزیرمتن</th><td>
				<?php if ( stlh_font_ready() ) : ?>
					<span style="color:#008a20">✔ فایل فونت روی هاست موجود است.</span>
				<?php else : ?>
					<span style="color:#b32d2e">فایل فونت هنوز روی هاست نیست.</span>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-inline-start:10px">
					<input type="hidden" name="action" value="stlh_font">
					<?php wp_nonce_field( 'stlh_font' ); ?>
					<button class="button"><?php echo stlh_font_ready() ? 'دانلود دوباره' : 'دانلود و نصب فونت'; ?></button>
				</form>
			</td></tr>
		</table>

		<form method="post" action="options.php">
			<?php settings_fields( 'stlh' ); ?>

			<table class="form-table" role="presentation">
				<tr><th scope="row">رنگ تأکیدی</th><td>
					<input type="color" name="<?php echo esc_attr( STLH_OPT ); ?>[accent]" value="<?php echo esc_attr( (string) $o['accent'] ); ?>">
					<p class="description">فقط یک رنگ برای لینک‌ها، آیکن‌ها و حالت‌های فعال. بقیه صفحه مشکی و خنثی است.</p>
				</td></tr>
				<?php
				?>
				<tr><th scope="row">سبد و پرداخت به سبکِ دیجی‌کالا</th><td>
					<label><input type="checkbox" name="<?php echo esc_attr( STLH_OPT ); ?>[co_skin]" value="1" <?php checked( '1', (string) $o['co_skin'] ); ?>> روشن</label>
					&nbsp; رنگ دکمه‌ها: <input type="color" name="<?php echo esc_attr( STLH_OPT ); ?>[co_accent]" value="<?php echo esc_attr( (string) ( $o['co_accent'] ?: $o['accent'] ) ); ?>">
					<p class="description">فقط ظاهرِ صفحه‌ی سبد خرید و پرداخت عوض می‌شود (کارت‌های سفید، دکمه‌ی یک‌رنگ). خاموش = طرحِ خودِ قالب.</p>
				</td></tr>
				<tr><th scope="row">سقفِ پرداختِ زرین‌پال (تومان)</th><td>
					<input type="text" inputmode="numeric" dir="ltr" name="<?php echo esc_attr( STLH_OPT ); ?>[zp_cap]" value="<?php echo esc_attr( (string) $o['zp_cap'] ); ?>">
					<p class="description">زرین‌پال تراکنشِ بالاتر از این مبلغ را رد می‌کند؛ مشتری به‌جای گیر کردن، پیامِ روشن می‌بیند و درگاهِ دیگر را انتخاب می‌کند. اگر زرین‌پال سقف را بالا برد این عدد را عوض کنید؛ ۰ = بی‌سقف.</p>
				</td></tr>
				<?php
				stlh_row_check( 'نمایش خودکار در صفحه اصلی', 'takeover', (string) $o['takeover'], 'صفحه اصلی سایت را این افزونه می‌سازد', 'روشن: هدر و فوتر از قالب، محتوای وسط از این افزونه؛ نیازی به المنتور نیست. خاموش: فقط جایی که شورت‌کد [stl_home] گذاشته شود.' );
				stlh_row_check( 'استفاده از وزیرمتن', 'font_enable', (string) $o['font_enable'], 'در بخش‌های صفحه اصلی' );
				stlh_row_sections( (string) $o['order'] );
				stlh_row_check( 'وزیرمتن در کل سایت', 'font_sitewide', (string) $o['font_sitewide'], 'فونت همه صفحات سایت هم وزیرمتن شود', 'پیش‌فرض خاموش؛ قبل از روشن کردن، صفحات محصول و سبد خرید را چک کنید.' );
				stlh_row_check( 'رژیمِ فایل‌ها (سرعت)', 'speed_diet', (string) $o['speed_diet'], 'فایل‌هایی که هر صفحه لازم ندارد، فرستاده نشوند', 'صفحه‌ی اصلی، محصول و فروشگاه چند صد کیلوبایت سبک‌تر می‌شوند (آیکن‌فونتِ المنتور، تقویم، کیف پول، استوری…). اگر چیزی در صفحه از کار افتاد، اول این را خاموش کنید.' );
				stlh_row_check( 'کشِ صفحه روی سرور (سرعت)', 'page_cache', (string) $o['page_cache'], 'صفحه‌ها برای مهمان از فایلِ آماده فرستاده شوند، بی اجرای وردپرس', 'صفحه‌ی آماده در چند میلی‌ثانیه به‌جای ۲ تا ۴ ثانیه. فقط مهمان (نه مدیر یا مشتریِ واردشده)؛ سبد، پرداخت، حساب و جستجو هرگز. هر تغییرِ محصول یا تنظیمات کش را پاک می‌کند. اگر صفحه‌ای قدیمی ماند، یک بار خاموش و روشن کنید.' );
				stlh_row_check( 'گرم کردنِ کش (سرعت)', 'warm', (string) $o['warm'], 'بعد از هر تغییرِ محصول، صفحه‌ی اصلی، فروشگاه، محصول و دسته‌اش دوباره در کش بنشینند', 'هر ارسال از حسابداری کشِ این صفحه‌ها را پاک می‌کند و اولین مشتری ۱ تا ۳ ثانیه منتظرِ ساختِ صفحه می‌ماند؛ با این کلید ۲۰ ثانیه بعد از تغییر، خودِ سرور صفحه‌ها را می‌سازد. نتیجه در گزارشِ سرعت (`warm_last`).' );
				?>
			</table>

			<h2>بنر و عنوان صفحه</h2>
			<table class="form-table" role="presentation">
				<?php
				stlh_row_slides( $o );
				stlh_row_text( 'عنوان H1 صفحه', 'h1', (string) $o['h1'], 'برای سئو؛ دیده نمی‌شود. اگر قالب خودش H1 دارد خالی بگذارید.' );
				?>
			</table>

			<h2>رنگِ کراسول‌ها</h2>
			<table class="form-table" role="presentation">
				<?php stlh_row_band_colors( $o ); ?>
			</table>

			<h2>بنرهای ابزارها (کارشناسی، سلامت، مقایسه، گردونه)</h2>
			<table class="form-table" role="presentation">
				<?php stlh_row_tool_banners( $o ); ?>
			</table>

			<h2>نوار اعتماد</h2>
			<table class="form-table" role="presentation">
				<?php stlh_row_textarea( 'آیتم‌ها', 'trust', (string) $o['trust'], 'هر خط: آیکن|عنوان|توضیح — آیکن‌ها: shield, clock, card, store, truck, check. خالی = مخفی', 5 ); ?>
			</table>

			<h2>دسته‌بندی‌ها</h2>
			<table class="form-table" role="presentation">
				<?php
				stlh_row_text( 'عنوان', 'cat_title', (string) $o['cat_title'] );
				stlh_row_text( 'زیرعنوان', 'cat_subtitle', (string) $o['cat_subtitle'] );
				stlh_row_tree( array_map( 'intval', (array) $o['hide_cats'] ), (array) $o['cat_names'], (array) $o['cat_split'] );
				stlh_row_check( 'منوی بالای سایت', 'menu_live', (string) $o['menu_live'], 'زیرمنوی دسته‌ها خودکار از درختِ دسته‌ها (همان که حسابداری می‌سازد)', 'هر دسته‌ی تازه، تغییرِ نام یا ترتیب در حسابداری خودش در منوی رایانه و گوشی می‌نشیند؛ فقط دسته‌های دارای محصول، و نه آن‌هایی که بالا تیکِ «پنهان» خورده‌اند. خاموش: همان فهرستِ ثابتِ «نمایش ← فهرست‌ها» (چیزی از آن پاک نشده).' );
				stlh_row_check( 'دسته‌های خالی در منو', 'menu_live_empty', (string) $o['menu_live_empty'], 'دسته‌ای که الان محصولِ قابلِ نمایش ندارد هم در منو بیاید', 'پیش‌فرض خاموش: مشتری روی دسته‌ی خالی نمی‌رود.' );
				?>
				<tr><th scope="row">نمایش</th><td>
					<label><input type="radio" name="<?php echo esc_attr( STLH_OPT ); ?>[cat_style]" value="icon" <?php checked( $o['cat_style'], 'icon' ); ?>> آیکن</label>&nbsp;&nbsp;
					<label><input type="radio" name="<?php echo esc_attr( STLH_OPT ); ?>[cat_style]" value="photo" <?php checked( $o['cat_style'], 'photo' ); ?>> عکس بندانگشتی دسته (اگر نداشت، آیکن)</label>
				</td></tr>
			</table>

			<h2>ردیف‌های محصول</h2>
			<table class="form-table" role="presentation">
				<?php
				stlh_row_lines( array_values( array_filter( (array) $o['lines'], 'is_array' ) ) );
				stlh_row_text( '«کارکرده ۱» از کدام نسل', 'recent_from', (string) $o['recent_from'], 'ردیفِ بالا از همین نسل به بالا، و «کارکرده ۲» (ردیفِ زیرش) پایین‌تر. ۱۴ یعنی آیفون ۱۴ و بالاتر بالا، ۱۳ و پایین‌تر زیرش. صفر یعنی «چند نسلِ آخر» (کادرِ بعد).', 'number' );
				stlh_row_text( 'نسل‌های تازه در «کارکرده ۱»', 'recent_span', (string) $o['recent_span'], 'فقط وقتی کادرِ بالا صفر است: «کارکرده ۱» این تعداد نسلِ آخر را نشان می‌دهد (نسبت به جدیدترین گوشیِ موجود). مثلاً ۵ و جدیدترین گوشی آیفون ۱۶: کارکرده ۱ = ۱۲ تا ۱۶.', 'number' );
				stlh_row_cat_select( 'دسته‌ی پرفروش‌ها', 'best_cat', (string) $o['best_cat'], 'بخشِ «پرفروش‌ها» محصولاتِ همین دسته را نشان می‌دهد. در حسابداری، از پنلِ انتشارِ هر کالا این دسته را کنارِ دسته‌ی اصلی‌اش بزنید.' );
				stlh_row_textarea( 'نشان‌های کارت', 'card_badges', (string) $o['card_badges'], 'هر خط: کلید ویژگی یا متای محصول|برچسب|پسوند — مثال: battery|باتری|٪ . حداکثر ۲ نشان روی هر کارت؛ اگر محصول آن مقدار را نداشته باشد نمایش داده نمی‌شود.', 3 );
				?>
			</table>

			<h2>کراسول (ردیف‌های اسلایدی)</h2>
			<table class="form-table" role="presentation">
				<?php
				stlh_row_radio( 'نوعِ حرکت', 'carousel_mode', (string) $o['carousel_mode'], [
					'page'   => 'ورق به ورق — هر کشیدن روی یک کارت می‌ایستد',
					'smooth' => 'نرم — آزاد می‌رود و نزدیکِ کارت می‌ایستد',
					'free'   => 'آزاد — با یک کشیدنِ تند تا آخرِ ردیف می‌رود',
				], 'روی گوشی و با کشیدنِ انگشت دیده می‌شود.' );
				stlh_row_text( 'حرکتِ خودکار (ثانیه)', 'carousel_auto', (string) $o['carousel_auto'], 'هر چند ثانیه یک کارت جلو برود. ۰ = خاموش. وقتی مشتری دست می‌زند یا موس رویش است، می‌ایستد؛ به آخر که رسید از اول.', 'number' );
				?>
			</table>

			<h2>نام‌ها و متن‌ها</h2>
			<?php stlh_row_labels( (array) $o['labels'] ); ?>

			<h2>بخش لوازم جانبی (هر زیردسته یک ردیف)</h2>
			<p class="description">ردیفِ «هر زیردسته» در فهرستِ «ردیف‌ها» همین کار را می‌کند؛ این بخشِ جدا فقط وقتی دیده می‌شود که آن دسته در ردیف‌ها نباشد.</p>
			<table class="form-table" role="presentation">
				<?php
				stlh_row_cat_select( 'دسته‌ی مادر', 'group_parent', (string) $o['group_parent'], 'زیردسته‌های این دسته (دارای محصول) هر کدام یک ردیف می‌شوند، به همان ترتیبِ درخت.' );
				stlh_row_text( 'تعداد محصول هر ردیف', 'group_limit', (string) $o['group_limit'], '', 'number' );
				stlh_row_text( 'عنوان', 'group_title', (string) $o['group_title'] );
				stlh_row_text( 'زیرعنوان', 'group_subtitle', (string) $o['group_subtitle'] );
				?>
			</table>

			<!-- «پیشنهاد ویژه» با «فروش ویژه» ادغام شد (۲۸ آذر ۱۴۰۵)؛ مقدارها برای برگشت‌پذیری ذخیره می‌شوند ولی دیده نمی‌شوند -->
			<div style="display:none!important" data-stlh-merged="deal">
			<table class="form-table" role="presentation">
				<tr><th scope="row">حالت</th><td>
					<label><input type="radio" name="<?php echo esc_attr( STLH_OPT ); ?>[flash_mode]" value="featured" <?php checked( $o['flash_mode'], 'featured' ); ?>> خودکار: آخرین محصول «ویژه» (ستاره در ووکامرس)</label><br>
					<label><input type="radio" name="<?php echo esc_attr( STLH_OPT ); ?>[flash_mode]" value="manual" <?php checked( $o['flash_mode'], 'manual' ); ?>> دستی: محصول انتخاب‌شده</label><br>
					<label><input type="radio" name="<?php echo esc_attr( STLH_OPT ); ?>[flash_mode]" value="off" <?php checked( $o['flash_mode'], 'off' ); ?>> خاموش</label>
				</td></tr>
				<tr><th scope="row">محصول (حالت دستی)</th><td>
					<select name="<?php echo esc_attr( STLH_OPT ); ?>[flash_product]" style="max-width:100%">
						<option value="0">—</option>
						<?php foreach ( $products as $p ) : ?>
							<option value="<?php echo (int) $p->get_id(); ?>" <?php selected( (int) $o['flash_product'], $p->get_id() ); ?>><?php echo esc_html( $p->get_name() ); ?></option>
						<?php endforeach; ?>
					</select>
				</td></tr>
				<?php stlh_row_text( 'متن نشان', 'flash_badge', (string) $o['flash_badge'] ); ?>
			</table>
			</div>

			<h2>شبکه‌های اجتماعی و تماس</h2>
			<table class="form-table" role="presentation">
				<?php
				stlh_row_text( 'آیدی اینستاگرام', 'instagram', (string) $o['instagram'], 'بدون @' );
				stlh_row_text( 'آیدی ربات تلگرام', 'telegram_bot', (string) $o['telegram_bot'], 'بدون @' );
				stlh_row_text( 'آیدی کانال تلگرام', 'telegram', (string) $o['telegram'], 'بدون @ — به گوگل و هوش مصنوعی معرفی می‌شود' );
				stlh_row_text( 'شماره تماس', 'phone', (string) $o['phone'], 'با ارقام انگلیسی' );
				stlh_row_textarea( 'آدرس فروشگاه', 'address', (string) $o['address'], '', 2 );
				stlh_row_text( 'شهر', 'city', (string) $o['city'], 'برای گوگل (جستجوی محلی و نقشه). آدرس، تلفن و شهر به‌صورت «فروشگاه موبایل» به گوگل معرفی می‌شوند.' );
				stlh_row_textarea( 'ساعت کاری', 'opening_hours', (string) $o['opening_hours'], 'هر خط: روزها|ساعت شروع|ساعت پایان — مثلاً «شنبه تا پنج‌شنبه|10:00|23:00». برای گوگل و هوش مصنوعی.', 3 );
				stlh_row_text( 'ایمیل فروشگاه', 'store_email', (string) $o['store_email'], '', 'email' );
				stlh_row_textarea( 'روش‌های پرداخت', 'payment_methods', (string) $o['payment_methods'], 'یک جمله، مثلاً «پرداخت آنلاین (زرین‌پال)، اقساطی، حضوری با کارت‌خوان». خالی = نوشته نمی‌شود.', 2 );
				stlh_row_text( 'لینک نقشه (گوگل‌مپ/نشان/بلد)', 'map_url', (string) $o['map_url'], 'اختیاری' , 'url' );
				stlh_row_textarea( 'نکته‌های فروشگاه برای هوش مصنوعی', 'store_facts', (string) $o['store_facts'], 'هر خط یک جمله‌ی واقعی: شرایط اقساط، مهلت تست، گارانتی کارکرده‌ها، ارسال، تعویض… در /llms.txt برای ChatGPT و بقیه نوشته می‌شود.', 6 );
				?>
			</table>

			<h2>سوالات متداول</h2>
			<table class="form-table" role="presentation">
				<?php stlh_row_textarea( 'سوال‌ها', 'faq', (string) $o['faq'], 'خط اول: سوال، خطوط بعد: جواب. بین سوال‌ها یک خط خالی بگذارید.', 14 ); ?>
			</table>

			<h2>مقالات</h2>
			<table class="form-table" role="presentation">
				<?php stlh_row_text( 'تعداد مقالات', 'posts_count', (string) $o['posts_count'], '۰ یعنی مخفی', 'number' ); ?>
			</table>

			<details style="margin:18px 0">
				<summary style="cursor:pointer;font-weight:600">پیشرفته: فهرستِ دستیِ دسته‌ها و ردیف‌ها (معمولاً لازم نیست)</summary>
				<p class="description">پیش‌فرض «خودکار» است: همه‌چیز از درختِ دسته‌ها و ترتیبِ حسابداری می‌آید. فقط اگر صفحه‌ای با ترکیبِ خاص می‌خواهید، این‌ها را روی «فهرست» بگذارید.</p>
				<table class="form-table" role="presentation">
					<?php
					stlh_row_radio( 'کارت‌های دسته', 'cat_source', (string) $o['cat_source'], [ 'auto' => 'خودکار از درخت (پیشنهادی)', 'manual' => 'فقط فهرستِ زیر' ] );
					stlh_row_textarea( 'نامک دسته‌ها', 'categories', (string) $o['categories'], 'هر خط: نامک یا نامک|آیکن.', 4 );
					stlh_row_radio( 'ردیف‌های محصول', 'rows_source', (string) $o['rows_source'], [ 'auto' => 'خودکار از درخت (پیشنهادی)', 'manual' => 'فقط ردیف‌های زیر' ] );
					stlh_row_textarea( 'ردیف‌ها', 'product_rows', (string) $o['product_rows'], 'هر خط: دسته|تعداد|عنوان|زیرعنوان|بازه مدل', 4 );
					echo '<tr><th scope="row">وضعیت ردیف‌ها</th><td>' . stlh_rows_report( (string) $o['product_rows'] ) . '</td></tr>';
					?>
				</table>
			</details>

			<?php submit_button( 'ذخیره تغییرات' ); ?>
		</form>
		<?php stlh_settings_tabs(); ?>
	</div>
	<?php
}

/**
 * زبانه‌های صفحه‌ی تنظیمات (صاحب فروشگاه، ۸ آذر ۱۴۰۵: «دسته‌بندی‌شده با توضیح، بی اسکرولِ پشتِ سرِ هم»).
 * هر سرتیترِ بخش (h2) با بخش‌های بعدش در یک زبانه می‌نشیند؛ فرم یکی است، پس «ذخیره» همه را با هم می‌فرستد.
 * بی جاوااسکریپت همه‌چیز مثلِ قبل پشتِ هم دیده می‌شود.
 */
function stlh_settings_tabs(): void {
	$tabs = [
		'general' => [ 'کلی و سرعت', 'فونت، رنگِ تأکیدی، ترتیبِ بخش‌ها، ظاهرِ سبد و پرداخت، و کلیدهای سرعت (کش و رژیمِ فایل‌ها).' ],
		'banner'  => [ 'بنر و ظاهر', 'بنرهای بالای صفحه، عنوان، رنگِ هر کراسول و نوارِ اعتماد.' ],
		'cats'    => [ 'دسته‌ها و ردیف‌ها', 'کارت‌های دسته، ردیف‌های محصول، کراسول‌ها و لوازمِ جانبی. ترتیب و نامِ خودِ دسته‌ها در حسابداری عوض می‌شود.' ],
		'texts'   => [ 'نام‌ها و متن‌ها', 'هر متنی که صفحه خودش می‌سازد؛ کنارِ هر کدام نوشته کجا دیده می‌شود.' ],
		'contact' => [ 'تماس، سؤال‌ها و مقالات', 'شبکه‌های اجتماعی و تماس، سؤال‌های متداول و تعدادِ مقاله‌ها.' ],
	];
	?>
	<style>
		.stlh-tabnav{display:flex;flex-wrap:wrap;gap:6px;margin:14px 0 4px;position:sticky;top:32px;z-index:5;background:#f0f0f1;padding:8px 0}
		.stlh-tabnav button{border:1px solid #dcdcde;background:#fff;border-radius:999px;padding:7px 14px;font-size:13px;cursor:pointer;color:#1d2327}
		.stlh-tabnav button[aria-selected=true]{background:#2271b1;border-color:#2271b1;color:#fff;font-weight:600}
		.stlh-tabdesc{margin:6px 0 10px;padding:10px 14px;background:#fff;border:1px solid #dcdcde;border-radius:10px;color:#50575e}
		.stlh-tabbed [data-tab].stlh-off{display:none!important}
		.stlh-tabbed form>p.submit{position:sticky;bottom:0;z-index:5;margin:16px 0 0;padding:12px 0;background:#f0f0f1;border-top:1px solid #dcdcde}
		.stlh-help{margin:10px 0;color:#50575e}.stlh-help summary{cursor:pointer}
		@media (max-width:782px){.stlh-tabnav{top:46px}.stlh-tabnav button{flex:1 1 auto}}
	</style>
	<script>
	(function(){
		var tabs = <?php echo wp_json_encode( $tabs ); ?>;
		var wrap = document.querySelector('.wrap'), form = wrap && wrap.querySelector('form[action$="options.php"]');
		if (!form) return;
		var rules = [['ظاهر','general'],['بنر','banner'],['رنگ','banner'],['نوار اعتماد','banner'],['دسته','cats'],['ردیف','cats'],['کراسول','cats'],['بخش لوازم','cats'],['پیشنهاد','deal'],['نام','texts'],['شبکه','contact'],['سوال','contact'],['مقالات','contact']];
		function tabOf(h){ var t=h.textContent.trim(); for (var i=0;i<rules.length;i++){ if (t.indexOf(rules[i][0])===0) return rules[i][1]; } return null; }
		var cur = 'general', els = [];
		function tag(nodes){ nodes.forEach(function(el){
			if (el.nodeType!==1 || el.matches('input[type=hidden],p.submit,.notice,script,style')) return;
			if (el.tagName==='H2'){ cur = tabOf(el) || cur; }
			if (el.tagName==='DETAILS' && !el.classList.contains('stlh-help')) { el.dataset.tab='cats'; els.push(el); return; }
			el.dataset.tab = cur; els.push(el);
		}); }
		var before = [], n = form.previousElementSibling;
		while (n && n.tagName!=='H2') n = n.previousElementSibling;
		while (n && n!==form){ before.push(n); n = n.nextElementSibling; }
		cur = 'general'; tag(before); cur = 'general'; tag(Array.prototype.slice.call(form.children));
		var nav = document.createElement('div'); nav.className='stlh-tabnav'; nav.setAttribute('role','tablist');
		var desc = document.createElement('p'); desc.className='stlh-tabdesc';
		Object.keys(tabs).forEach(function(k){
			var b=document.createElement('button'); b.type='button'; b.setAttribute('role','tab'); b.dataset.k=k; b.textContent=tabs[k][0];
			b.addEventListener('click',function(){ show(k, true); }); nav.appendChild(b);
		});
		var anchor = before[0] || form; anchor.parentNode.insertBefore(nav, anchor); anchor.parentNode.insertBefore(desc, anchor);
		function show(k, scroll){
			if (!tabs[k]) k='general';
			els.forEach(function(el){ el.classList.toggle('stlh-off', el.dataset.tab!==k); });
			nav.querySelectorAll('button').forEach(function(b){ b.setAttribute('aria-selected', b.dataset.k===k ? 'true':'false'); });
			desc.textContent = tabs[k][1];
			try{ localStorage.setItem('stlh-set-tab', k); }catch(e){}
			if (scroll) nav.scrollIntoView({block:'start'});
		}
		wrap.classList.add('stlh-tabbed');
		var start='general'; try{ start = (location.hash||'').slice(1) || localStorage.getItem('stlh-set-tab') || 'general'; }catch(e){}
		show(start, false);
	})();
	</script>
	<?php
}

/*
 * ترتیبِ بخش‌های صفحه‌ی اصلی (صاحب فروشگاه ۲۸ آذر ۱۴۰۵: «فروش ویژه» و «آیفون مناسب خودت را پیدا کن» را جابه‌جا کن؛ نتوانستم).
 * یک بار: «فروش ویژه» و «آیفونِ من را پیدا کن» و «ابزارها» بعد از دسته‌ها می‌آیند (ته صفحه بودند)، بقیه همان ترتیبِ قبلی.
 * بعدش با ▲▼ در «کلی و سرعت ← ترتیب بخش‌ها» عوض می‌شود.
 */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_order_v2' ) ) {
		return;
	}
	$o = get_option( STLH_OPT );
	if ( is_array( $o ) && ! empty( $o['order'] ) ) {
		$cur   = stlh_lines( (string) $o['order'] );
		$front = array_values( array_intersect( [ 'banner', 'categories', 'sale', 'finder', 'tools', 'tools2' ], array_merge( $cur, [ 'sale', 'finder', 'tools2' ] ) ) );
		$rest  = array_values( array_diff( $cur, $front ) );
		$o['order'] = implode( "\n", array_merge( $front, $rest ) );
		update_option( STLH_OPT, $o );
	}
	update_option( 'stlh_order_v2', 1, false );
}, 45 );

/* «پیشنهاد ویژه» ادغام شد در «فروش ویژه» (صاحب فروشگاه ۲۸ آذر ۱۴۰۵): از ترتیبِ ذخیره‌شده یک بار برداشته می‌شود. */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_order_v3' ) ) {
		return;
	}
	$o = get_option( STLH_OPT );
	if ( is_array( $o ) && ! empty( $o['order'] ) ) {
		$o['order'] = implode( "\n", array_values( array_diff( stlh_lines( (string) $o['order'] ), [ 'flash_deal' ] ) ) );
		update_option( STLH_OPT, $o );
	}
	update_option( 'stlh_order_v3', 1, false );
}, 46 );
