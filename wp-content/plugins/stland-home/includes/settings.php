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
	wp_enqueue_script( 'stlh-admin-ui', STLH_URL . 'assets/js/admin-ui.js', [ 'stlh-admin' ], STLH_VER, true );
	wp_enqueue_style( 'stlh-admin', STLH_URL . 'assets/css/admin.css', [], STLH_VER );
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
	$prev = (array) get_option( STLH_OPT, [] );
	$keep = [ 'banner_alt', 'banner_link', 'banner_desktop', 'banner_mobile', 'contact_photo', 'big_pay_from', 'cart_button_fix', 'finder_cat', 'seo_boost', 'sold_twins', 'shipping_local_word' ];
	foreach ( stlh_defaults() as $k => $def ) {
		// کلیدی که در صفحه‌ی تنظیمات خانه ندارد با ذخیره به پیش‌فرض برنگردد
		$v         = $in[ $k ] ?? ( in_array( $k, $keep, true ) ? ( $prev[ $k ] ?? $def ) : $def );
		$out[ $k ] = match ( true ) {
			in_array( $k, [ 'banner_desktop', 'banner_mobile', 'contact_photo', 'flash_product', 'posts_count', 'group_limit', 'recent_span', 'recent_from' ], true ) => absint( $v ),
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
			in_array( $k, [ 'font_enable', 'font_sitewide', 'takeover', 'speed_diet', 'warm', 'page_cache', 'co_skin', 'menu_live', 'menu_live_empty', 'menu_compact' ], true )            => empty( $in[ $k ] ) ? '' : '1',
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
		. '<p class="description">تیک = روشن؛ با کشیدن ترتیبِ نمایش عوض می‌شود. برای هر بنر جایش را انتخاب کنید — مثلاً دوتا در جایگاهِ اول و دوتا زیرِ ردیفِ «آیفون کارکرده». «جایگاهِ دوم» را در «چیدمانِ صفحه» روشن کنید و هر جا خواستید بکشید. ابزاری که در Novo خاموش است هیچ‌جا نشان داده نمی‌شود.</p></td></tr>';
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
		. '<p class="description">رایانه <b>۱۹۲۰×۶۴۰</b>، گوشی <b>۱۰۸۰×۱۰۸۰</b>، کمتر از ۳۰۰ کیلوبایت. یک بنر = ثابت؛ دو تا و بیشتر = خودکار ورق می‌خورد.</p>'
		. '<details class="stlh-tip"><summary>راهنما</summary><p>همه‌ی بنرها بهتر است هم‌اندازه باشند؛ اندازه‌ی اولین بنر قابِ همه است. نوشته و چیزِ مهم را وسطِ عکس بگذارید، نه لبه‌ها. اگر عکسِ گوشی نگذارید، همان عکسِ رایانه روی گوشی هم نشان داده می‌شود. با لمس یا رفتنِ موس روی بنر، ورق خوردن مکث می‌کند.</p></details>'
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
	if ( '' === $help ) {
		return '';
	}
	return mb_strlen( $help ) > 120
		? '<details class="stlh-tip"><summary>راهنما</summary><p>' . esc_html( $help ) . '</p></details>'
		: '<p class="description">' . esc_html( $help ) . '</p>';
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
	$dev   = (array) stlh_opt( 'sec_dev' );
	foreach ( $keys as $k ) {
		$sel = '';
		foreach ( [ '' => 'گوشی و رایانه', 'm' => 'فقط گوشی', 'd' => 'فقط رایانه' ] as $v => $l ) {
			$sel .= '<option value="' . $v . '"' . selected( (string) ( $dev[ $k ] ?? '' ), $v, false ) . '>' . $l . '</option>';
		}
		// «(…)» و «— …»ِ نام، توضیحِ کم‌رنگ می‌شود
		[ $name, $note ] = preg_match( '/^(.+?)\s*(?:\((.+)\)|— (.+))$/u', $all[ $k ], $m ) ? [ $m[1], $m[2] ?: ( $m[3] ?? '' ) ] : [ $all[ $k ], '' ];
		$items .= sprintf(
			'<li class="stlh-sec" data-key="%1$s"><span class="stlh-grip" aria-hidden="true">☰</span><label><input type="checkbox" %2$s><span class="stlh-sec-t"><b>%3$s</b>%4$s</span></label><select name="%5$s" aria-label="%6$s">%7$s</select></li>',
			esc_attr( $k ), checked( in_array( $k, $on, true ), true, false ), esc_html( $name ), '' !== $note ? '<small>' . esc_html( $note ) . '</small>' : '',
			esc_attr( STLH_OPT . '[sec_dev][' . $k . ']' ), esc_attr( 'کجا دیده شود: ' . $name ), $sel
		);
	}
	printf(
		'<tr><th scope="row">ترتیب بخش‌ها</th><td><ul class="stlh-sections" data-target="%s">%s</ul><input type="hidden" name="%s" value="%s">%s</td></tr>',
		esc_attr( STLH_OPT . '-order' ), $items, esc_attr( STLH_OPT . '[order]' ), esc_attr( $order ),
		stlh_help( 'با کشیدن (یا ▲▼) جابه‌جا کنید؛ خاموش = در صفحه نیست.' )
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
		'home'    => [ 'صفحه‌ی اصلی و ردیف‌ها', '/^(older_|recent_|more|menu_all|out$|sale_|timer_|sold|call$|posts_more|banner_|cat_|follow|home_seo)/' ],
		'list'    => [ 'لیستِ آک و کارکرده', '/^list_/' ],
		'ask'     => [ 'استعلام، تماس و «خبرم کن»', '/^(ask_|inquiry_|hamta_|wait_)/' ],
		'trade'   => [ 'معاوضه و مقایسه', '/^(tradein|compare_)/' ],
		'tools'   => [ 'ابزارهای آیفون و گردونه', '/^(ipt_|tools_|tb_|wheel_|menu_tools|hr_|health_)/' ],
		'finder'  => [ '«آیفونِ من را پیدا کن»', '/^finder_/' ],
		'price'   => [ 'رنگ و قیمت روی کارت', '/^(color_|price_)/' ],
		'soft'    => [ 'نرم‌افزارها', '/^(soft_|menu_soft)/' ],
		'pay'     => [ 'پرداخت، واریز و سفارش', '/^(pay_|bank_|bacs_|ship_|order_)/' ],
		'seo'     => [ 'گوگل و سئو', '/^(seo_|login_)/' ],
		'other'   => [ 'سایر', '/./' ],
	];
}

function stlh_row_labels( array $current ): void {
	$groups = stlh_label_groups();
	$rows   = array_fill_keys( array_keys( $groups ), [] );
	foreach ( stlh_label_defaults() as $key => [ $def, $where ] ) {
		if ( 'banner_btn' === $key ) {
			continue; // کنارِ خودِ دکمه، در «بنر»
		}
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
