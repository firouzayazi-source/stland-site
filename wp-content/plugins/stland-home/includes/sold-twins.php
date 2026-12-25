<?php
/**
 * گوشیِ فروخته‌شده در سایت می‌ماند، ولی هر مدل فقط یک صفحه‌ی «فروخته شد» دارد.
 *
 * صاحب فروشگاه (۴ دی ۱۴۰۵): گوشی‌های فروخته را «برای سئو» روی سایت گذاشته و نباید حذف شوند. از ۳۱ صفحه، ۲۰ تا بی توضیح و
 * چند تا هم‌نام بودند («آیفون 15 128 گیگ» چهار بار) — گوگل صفحه‌ی تکراری و خالی را نشان نمی‌دهد. پس:
 *
 *  ۱. از هر «مدل + حافظه + نو/کارکرده» یک صفحه‌ی فروخته‌شده می‌ماند: آن که توضیح دارد، بعد قدیمی‌ترین. بقیه‌ی هم‌نام‌های فروخته
 *     با ۳۰۱ به گوشیِ **موجودِ** همان مدل می‌روند، و اگر موجود نیست به همان صفحه‌ی مانده؛ از نقشه‌ی سایت هم بیرون می‌روند.
 *  ۲. صفحه‌ی مانده اگر توضیح ندارد، هنگامِ نمایش متن می‌گیرد: مشخصاتِ ثبت‌شده‌ی همان دستگاه و جدولِ مشخصاتِ رسمیِ مدل؛ و هر
 *     صفحه‌ی فروخته‌شده پیوند به گوشی‌های موجودِ شبیه.
 *
 * ⛔ هیچ محصولی حذف، پیش‌نویس یا ویرایش نمی‌شود — همه فقط هنگامِ نمایش. گوشی اگر دوباره موجود شد، صفحه‌اش خودش برمی‌گردد.
 * مدیر، خریدارِ همان گوشی (واردشده) و `?stlh_keep=1` صفحه‌ی اصلی را می‌بینند. کلیدِ `sold_twins` = '0' همه را خاموش می‌کند.
 */
defined( 'ABSPATH' ) || exit;

function stlh_twins_on(): bool {
	return '0' !== (string) stlh_opt( 'sold_twins' );
}

/** کلیدِ «همان گوشی» از نام؛ فقط نامی که با آیفون شروع می‌شود («کابل … iPhone» نه)، وگرنه '' */
function stlh_twin_key( string $name, bool $new ): string {
	$n = strtolower( strtr( trim( $name ), [ '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', "\u{200c}" => ' ', 'ي' => 'ی', 'ك' => 'ک' ] ) );
	$n = strtr( $n, [ 'آیفون' => 'iphone', 'ایفون' => 'iphone', 'پرومکس' => 'pro max', 'پرو' => 'pro', 'مکس' => 'max', 'پلاس' => 'plus', 'مینی' => 'mini', 'گیگابایت' => 'gb', 'گیگ' => 'gb', 'ترابایت' => 'tb' ] );
	$n = trim( (string) preg_replace( [ '/(\d)\s*(gb|tb)/u', '/\s+/u' ], [ '$1$2', ' ' ], $n ) );
	return str_starts_with( $n, 'iphone' ) && preg_match( '/\d+(gb|tb)/', $n ) ? ( $new ? 'new|' : 'used|' ) . $n : '';
}

/**
 * نقشه‌ی هدایت. ورودی: ردیف‌های [id, key, stock, desc]؛ خروجی: [ شناسه‌ی فروخته‌ی تکراری => شناسه‌ی مقصد ].
 * مقصد: تازه‌ترین گوشیِ موجودِ هم‌کلید، وگرنه صفحه‌ی مانده. صفحه‌ی مانده خودش هرگز هدایت نمی‌شود، پس حلقه ممکن نیست.
 */
function stlh_twin_map( array $rows ): array {
	$sold = [];
	$live = [];
	foreach ( $rows as [ $id, $key, $stock, $desc ] ) {
		if ( '' === $key ) {
			continue;
		}
		if ( $stock ) {
			$live[ $key ] = max( $live[ $key ] ?? 0, (int) $id );
		} else {
			$sold[ $key ][] = [ $desc ? 0 : 1, (int) $id ];
		}
	}
	$map = [];
	foreach ( $sold as $key => $list ) {
		sort( $list );
		$keep = array_shift( $list )[1];
		foreach ( $list as [ , $id ] ) {
			$map[ $id ] = $live[ $key ] ?? $keep;
		}
	}
	return $map;
}

function stlh_twin_is_new( WC_Product $p ): bool {
	foreach ( $p->get_category_ids() as $c ) {
		$t = get_term( (int) $c, 'product_cat' );
		if ( $t instanceof WP_Term && stlh_is_ak_term( $t ) ) {
			return true;
		}
	}
	return false;
}

/** نقشه‌ی زنده — در حافظه‌ی موقتِ بخش‌ها، با هر تغییرِ محصول یا موجودی تازه می‌شود */
function stlh_twins(): array {
	static $memo = null;
	if ( null !== $memo ) {
		return $memo;
	}
	if ( ! stlh_twins_on() || ! function_exists( 'wc_get_products' ) ) {
		return $memo = [];
	}
	$json = stlh_cached( 'sold-twins', static function (): string {
		$rows = [];
		foreach ( wc_get_products( [ 'status' => 'publish', 'limit' => -1 ] ) as $p ) {
			$rows[] = [ $p->get_id(), stlh_twin_key( $p->get_name(), stlh_twin_is_new( $p ) ), $p->is_in_stock(), '' !== trim( wp_strip_all_tags( $p->get_description() ) ) ];
		}
		return (string) wp_json_encode( (object) stlh_twin_map( $rows ) );
	} );
	return $memo = array_map( 'intval', (array) json_decode( $json, true ) );
}

add_action( 'template_redirect', static function (): void {
	if ( ! function_exists( 'is_product' ) || ! is_product() || is_preview() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', [ 'GET', 'HEAD' ], true )
		|| isset( $_GET['stlh_keep'] ) || isset( $_GET['stlh_wait'] ) || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$id = (int) get_queried_object_id();
	$to = stlh_twins()[ $id ] ?? 0;
	if ( ! $to || $to === $id || 'publish' !== get_post_status( $to ) || current_user_can( 'edit_products' )
		|| ( is_user_logged_in() && wc_customer_bought_product( '', get_current_user_id(), $id ) ) ) {
		return;
	}
	nocache_headers(); // مقصد با موجودی عوض می‌شود؛ مرورگر آن را برای همیشه به خاطر نسپارد
	wp_safe_redirect( get_permalink( $to ) . '#stlh-twin', 301 );
	exit;
}, 5 );

add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', static fn( $ids ) => array_merge( (array) $ids, array_keys( stlh_twins() ) ) );

/**
 * «آن گوشی فروخته شد؛ این یکی همان مدل است» — پنهان، فقط وقتی نشانی `#stlh-twin` دارد دیده می‌شود (بی اسکریپت). شناور زیرِ نوارِ
 * بالا، نه داخلِ متن: پیوندِ `#` به عنصرِ داخلِ صفحه مشتری را از کنارِ عکس و نام رد می‌کرد. بعد از ۱۲ ثانیه خودش می‌رود.
 */
add_action( 'wp_footer', static function (): void {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! in_array( (int) get_queried_object_id(), stlh_twins(), true ) ) {
		return;
	}
	echo '<style>#stlh-twin{display:none;position:fixed;top:96px;left:12px;right:12px;z-index:9990;max-width:560px;margin:0 auto;padding:12px 14px;border:1px solid #bfdbfe;border-radius:12px;background:#eff6ff;color:#1e3a8a;font-size:14px;line-height:1.9;text-align:right;box-shadow:0 12px 30px -12px rgba(15,23,42,.45);pointer-events:none}'
		. '#stlh-twin:target{display:block;animation:stlhTwin 12s forwards}@keyframes stlhTwin{0%,94%{opacity:1;visibility:visible}100%{opacity:0;visibility:hidden}}</style>'
		. '<p id="stlh-twin" dir="rtl" role="status">' . esc_html( stlh_label( 'twin_notice' ) ) . '</p>';
} );

/* ─── متنِ صفحه‌ی مانده ─── */

/** مدل‌های پیش از ۱۳ در داده‌ی «مقایسه» نیستند — مشخصاتِ رسمیِ اپل: عرضه، صفحه، تراشه، دوربین، پخشِ ویدیو */
const STLH_SOLD_SPECS = [
	'iPhone XS'         => [ '2018', '5.8 اینچ OLED', 'A12 Bionic', 'دوگانه 12MP', 'تا 14 ساعت' ],
	'iPhone XS Max'     => [ '2018', '6.5 اینچ OLED', 'A12 Bionic', 'دوگانه 12MP', 'تا 15 ساعت' ],
	'iPhone XR'         => [ '2018', '6.1 اینچ LCD', 'A12 Bionic', 'تکی 12MP', 'تا 16 ساعت' ],
	'iPhone 11'         => [ '2019', '6.1 اینچ LCD', 'A13 Bionic', 'دوگانه 12MP', 'تا 17 ساعت' ],
	'iPhone 11 Pro'     => [ '2019', '5.8 اینچ OLED', 'A13 Bionic', 'سه‌گانه 12MP', 'تا 18 ساعت' ],
	'iPhone 11 Pro Max' => [ '2019', '6.5 اینچ OLED', 'A13 Bionic', 'سه‌گانه 12MP', 'تا 20 ساعت' ],
	'iPhone 12 mini'    => [ '2020', '5.4 اینچ OLED', 'A14 Bionic', 'دوگانه 12MP', 'تا 15 ساعت' ],
	'iPhone 12'         => [ '2020', '6.1 اینچ OLED', 'A14 Bionic', 'دوگانه 12MP', 'تا 17 ساعت' ],
	'iPhone 12 Pro'     => [ '2020', '6.1 اینچ OLED', 'A14 Bionic', 'سه‌گانه 12MP', 'تا 17 ساعت' ],
	'iPhone 12 Pro Max' => [ '2020', '6.7 اینچ OLED', 'A14 Bionic', 'سه‌گانه 12MP', 'تا 20 ساعت' ],
	'iPhone SE 2'       => [ '2020', '4.7 اینچ LCD', 'A13 Bionic', 'تکی 12MP', 'تا 13 ساعت' ],
	'iPhone SE 3'       => [ '2022', '4.7 اینچ LCD', 'A15 Bionic', 'تکی 12MP', 'تا 15 ساعت' ],
];

/** [ عنوان => مقدار ] برای مدلِ این نام؛ ناشناخته = [] — چیزی حدس زده نمی‌شود */
function stlh_sold_specs( string $name ): array {
	$en = stlh_iphone_name_en( $name );
	if ( 'iPhone SE' === $en ) {
		$en .= preg_match( '/3rd|2022|نسل سوم/u', $name ) ? ' 3' : ( preg_match( '/2nd|2020|نسل دوم/u', $name ) ? ' 2' : '' );
	}
	$s = (array) ( stlh_ipt_json( 'specs' )['specs'][ $en ] ?? [] );
	$v = $s ? [ $s['release'] ?? '', trim( ( $s['display_size'] ?? '' ) . ' ' . ( $s['display_type'] ?? '' ) ), $s['chip'] ?? '', $s['rear_camera'] ?? '', $s['battery_video'] ?? '' ] : ( STLH_SOLD_SPECS[ $en ] ?? [] );
	return $v ? array_filter( array_combine( [ 'سال عرضه', 'صفحه‌نمایش', 'تراشه', 'دوربین پشت', 'پخش ویدیو با باتری' ], $v ), 'strlen' ) : [];
}

/** تا سه گوشیِ موجود: اول همین مدل، بعد نزدیک‌ترین نسل و نزدیک‌ترین قیمت‌ها */
function stlh_sold_similar( WC_Product $p ): array {
	$en  = stlh_iphone_name_en( $p->get_name() );
	$gen = stlh_model_number( $p->get_name() );
	$all = array_filter( stlh_finder_items(), static fn( $i ) => ! stlh_twin_is_new( $i[0] ) );
	usort( $all, static fn( $a, $b ) => [ $en === stlh_iphone_name_en( $a[0]->get_name() ) ? 0 : 1, abs( $a[1] - $gen ), $a[2] ] <=> [ $en === stlh_iphone_name_en( $b[0]->get_name() ) ? 0 : 1, abs( $b[1] - $gen ), $b[2] ] );
	$out = []; // از هر «مدل + حافظه» یکی
	foreach ( $all as $i ) {
		$out += [ stlh_twin_key( $i[0]->get_name(), false ) ?: 'id' . $i[0]->get_id() => $i[0] ];
	}
	return array_slice( array_values( $out ), 0, 3 );
}

function stlh_sold_text( WC_Product $p ): string {
	$name = $p->get_name();
	$out  = '';
	if ( '' === trim( wp_strip_all_tags( $p->get_description() ) ) ) {
		$bits = [];
		if ( '' !== ( $line = stlh_spec_line( $p ) ) ) {
			$bits[] = str_replace( ' · ', '، ', $line );
		}
		$bat = (int) preg_replace( '/\D+/', '', stlh_ai_en_digits( (string) $p->get_meta( 'battery' ) ) );
		if ( $bat > 0 && $bat <= 100 ) {
			$bits[] = stlh_label( 'seo_battery', [ '{n}' => stlh_fa( (string) $bat ) ] );
		}
		$out .= '<h2>' . esc_html( stlh_fa( stlh_label( 'sold_about', [ '{نام}' => $name ] ) ) ) . '</h2><p>' . esc_html( stlh_fa( stlh_label( 'sold_intro', [ '{نام}' => $name ] ) ) )
			. ( $bits ? ' ' . esc_html( stlh_label( 'sold_device', [ '{مشخصات}' => implode( '، ', $bits ) ] ) ) : '' ) . '</p>';
		if ( $specs = stlh_sold_specs( $name ) ) {
			$out .= '<h3>' . esc_html( stlh_label( 'sold_specs', [ '{مدل}' => stlh_iphone_name_en( $name ) ] ) ) . '</h3><dl>';
			foreach ( $specs as $k => $v ) {
				$out .= '<div><dt>' . esc_html( $k ) . '</dt><dd dir="auto">' . esc_html( preg_match( '/[a-z]/i', $v ) ? $v : stlh_fa( $v ) ) . '</dd></div>';
			}
			$out .= '</dl>';
		}
	}
	$links = '';
	foreach ( stlh_sold_similar( $p ) as $s ) {
		$spec   = stlh_spec_line( $s );
		$links .= '<li><a href="' . esc_url( get_permalink( $s->get_id() ) ) . '">' . esc_html( stlh_fa( $s->get_name() ) . ( '' !== $spec ? ' — ' . $spec : '' ) ) . '</a></li>';
	}
	$cat = get_term_by( 'slug', (string) stlh_opt( 'finder_cat' ), 'product_cat' );
	if ( $cat instanceof WP_Term ) {
		$links .= '<li><a href="' . esc_url( get_term_link( $cat ) ) . '">' . esc_html( stlh_label( 'sold_all' ) ) . '</a></li>';
	}
	if ( '' !== $links ) {
		$out .= '<h3>' . esc_html( stlh_label( 'sold_similar' ) ) . '</h3><ul>' . $links . '</ul>';
	}
	return '' === $out ? '' : '<style>.stlh-st{margin:16px 0 8px;padding:16px;border:1px solid #eef0f3;border-radius:16px;background:#fff;color:#334155;font-size:14px;line-height:2;text-align:right;box-sizing:border-box;width:100%}'
		. '.stlh-st h2,.stlh-st h3{margin:0 0 6px;font-size:16px;font-weight:800;color:#0f172a;line-height:1.8}.stlh-st h3{margin-top:14px;font-size:15px}.stlh-st p{margin:0}.stlh-st dl{margin:0}'
		. '.stlh-st dl>div{display:flex;gap:12px;padding:7px 0;border-bottom:1px solid #f1f5f9}.stlh-st dt{flex:0 0 38%;font-weight:500;color:#64748b}.stlh-st dd{flex:1;min-width:0;margin:0;overflow-wrap:anywhere;text-align:right}'
		. '.stlh-st ul{list-style:none;margin:0;padding:0}.stlh-st li{margin:0}.stlh-st li a{display:flex;align-items:center;min-height:44px;color:#1d4ed8;font-weight:700}</style><section class="stlh-st" dir="rtl">' . $out . '</section>';
}

add_action( 'woocommerce_single_product_end', static function (): void {
	static $done = false;
	$p = ! $done && stlh_twins_on() && is_product() ? wc_get_product( get_queried_object_id() ) : null;
	if ( ! $p instanceof WC_Product || $p->is_in_stock() || '' === stlh_twin_key( $p->get_name(), false ) || '' === stlh_iphone_name_en( $p->get_name() ) ) {
		return;
	}
	$done = true;
	echo stlh_sold_text( $p ); // phpcs:ignore WordPress.Security.EscapeOutput -- داخلِ تابع
}, 8 );
