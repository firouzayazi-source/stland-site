<?php
/**
 * فیلترهای کنارِ صفحه‌ی فروشگاه و دسته‌ها (دسکتاپ) — مثلِ دیجی‌کالا: ستونِ راست، گروه‌های بازوبسته‌شو.
 *
 * صاحب فروشگاه (۲۷ آذر ۱۴۰۵): «فیلتر قیمت را بالا برده بودیم؛ سایت‌های حرفه‌ای کنارِ صفحه می‌گذارند و گزینه‌های دیگر
 * (حافظه، رجیستر، سلامت باتری…) را هم می‌شود انتخاب کرد». ابزارکِ قیمتِ خودِ قالب می‌ماند؛ این ابزارک گزینه‌های بعدی را
 * از متای محصول می‌سازد (قراردادِ Novo: `storage`، `registry`، `battery`، `condition`) — مقدارها از خودِ کالاهای همان دسته
 * خوانده می‌شود (ترنزینتِ ۱۰ دقیقه‌ای)، پس چیزِ دستی لازم نیست. فقط می‌خواند؛ داده را عوض نمی‌کند.
 *
 * پارامترها: `stlf_stock=1`، `stlf_storage[]`، `stlf_registry[]`، `stlf_condition[]`، `stlf_battery=<حداقل>`.
 */
defined( 'ABSPATH' ) || exit;

const STLH_FILTER_KEYS = [ 'storage' => 'حافظه', 'registry' => 'رجیستر', 'condition' => 'وضعیت' ];

/** مقدارهای موجود در کالاهای دسته‌ی جاری (یا همه‌ی کالاها) + بیشینه/کمینه‌ی باتری */
function stlh_filter_options(): array {
	$term = is_product_category() ? get_queried_object_id() : 0;
	$key  = 'stlh_flt_' . $term;
	$c    = get_transient( $key );
	if ( is_array( $c ) ) {
		return $c;
	}
	$args = [ 'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 400, 'no_found_rows' => true ];
	if ( $term ) {
		$args['tax_query'] = [ [ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $term ] ];
	}
	$out = [ 'storage' => [], 'registry' => [], 'condition' => [], 'battery' => 0, 'n' => 0 ];
	foreach ( get_posts( $args ) as $id ) {
		++$out['n'];
		foreach ( [ 'storage', 'registry', 'condition' ] as $k ) {
			$v = trim( (string) get_post_meta( $id, $k, true ) );
			if ( '' !== $v ) {
				$out[ $k ][ $v ] = ( $out[ $k ][ $v ] ?? 0 ) + 1;
			}
		}
		$b = (int) get_post_meta( $id, 'battery', true );
		if ( $b > 0 ) {
			++$out['battery'];
		}
	}
	uksort( $out['storage'], static fn( $a, $b ) => (int) $a <=> (int) $b );
	set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
	return $out;
}

function stlh_filter_first_page( string $url ): string {
	return (string) preg_replace( '~/page/\d+(?=/|\?|$)~', '', $url );
}

// صفحه‌ی ذخیره‌شده‌ی قدیمی یا پیوندِ نشان‌شده هنوز فیلتر را روی `/page/N/` می‌فرستد؛ به‌جای ۴۰۴، صفحه‌ی اولِ همان فیلتر
add_action( 'template_redirect', static function (): void {
	$uri = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	if ( is_404() && preg_grep( '/^stlf_/', array_keys( $_GET ) ) && stlh_filter_first_page( $uri ) !== $uri ) {
		wp_safe_redirect( stlh_filter_first_page( $uri ), 302 );
		exit;
	}
}, 0 );

/** اعمالِ فیلترها روی پرسشِ اصلیِ فروشگاه/دسته */
add_action( 'woocommerce_product_query', static function ( WP_Query $q ): void {
	$mq = (array) $q->get( 'meta_query' );
	if ( ! empty( $_GET['stlf_stock'] ) ) {
		$mq[] = [ 'key' => '_stock_status', 'value' => 'instock' ];
	}
	foreach ( [ 'storage', 'registry', 'condition' ] as $k ) {
		$v = array_filter( array_map( 'sanitize_text_field', array_map( 'wp_unslash', (array) ( $_GET[ 'stlf_' . $k ] ?? [] ) ) ) );
		if ( $v ) {
			$mq[] = [ 'key' => $k, 'value' => array_values( $v ), 'compare' => 'IN' ];
		}
	}
	$bat = (int) ( $_GET['stlf_battery'] ?? 0 );
	if ( $bat >= 50 && $bat <= 100 ) {
		$mq[] = [ 'key' => 'battery', 'value' => $bat, 'compare' => '>=', 'type' => 'NUMERIC' ];
	}
	$q->set( 'meta_query', $mq );
} );

class STLH_Shop_Filters_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct( 'stlh_shop_filters', 'استوک لند — فیلترهای فروشگاه', [ 'description' => 'حافظه، رجیستر، وضعیت، سلامت باتری و فقط کالاهای موجود' ] );
	}

	public function widget( $args, $inst ): void {
		if ( ! ( is_shop() || is_product_taxonomy() ) ) {
			return;
		}
		$o = stlh_filter_options();
		if ( $o['n'] < 2 ) {
			return;
		}
		// فیلتر همیشه از صفحه‌ی اول: با `/page/2/` در نشانی، نتیجه‌ی کم‌تعداد ۴۰۴ می‌شد (۱۱ دی ۱۴۰۵)
		$base = stlh_filter_first_page( remove_query_arg( [ 'stlf_stock', 'stlf_storage', 'stlf_registry', 'stlf_condition', 'stlf_battery', 'paged' ] ) );
		$keep = '';
		foreach ( $_GET as $k => $v ) { // سایرِ پارامترها (ترتیب، قیمت) هنگامِ اعمال حفظ شوند
			if ( 0 === strpos( (string) $k, 'stlf_' ) || is_array( $v ) ) {
				continue;
			}
			$keep .= '<input type="hidden" name="' . esc_attr( (string) $k ) . '" value="' . esc_attr( wp_unslash( (string) $v ) ) . '">';
		}
		$active = ! empty( $_GET['stlf_stock'] ) || ! empty( $_GET['stlf_battery'] ) || array_filter( [ $_GET['stlf_storage'] ?? [], $_GET['stlf_registry'] ?? [], $_GET['stlf_condition'] ?? [] ] );
		$sel    = static fn( string $k ): array => array_map( 'sanitize_text_field', array_map( 'wp_unslash', (array) ( $_GET[ 'stlf_' . $k ] ?? [] ) ) );
		echo $args['before_widget']; // phpcs:ignore
		echo '<form class="stlh-flt" method="get" action="' . esc_url( strtok( $base, '?' ) ) . '">' . $keep; // phpcs:ignore
		echo '<div class="stlh-flt__head"><b>فیلترها</b>' . ( $active ? ' <a href="' . esc_url( $base ) . '">پاک کردن همه</a>' : '' ) . '</div>';
		echo '<label class="stlh-flt__sw"><span>فقط کالاهای موجود</span><input type="checkbox" name="stlf_stock" value="1"' . checked( ! empty( $_GET['stlf_stock'] ), true, false ) . ' onchange="this.form.submit()"><i></i></label>';
		foreach ( STLH_FILTER_KEYS as $k => $label ) {
			if ( count( $o[ $k ] ) < 2 ) {
				continue;
			}
			$chosen = $sel( $k );
			echo '<details class="stlh-flt__g"' . ( $chosen || 'storage' === $k ? ' open' : '' ) . '><summary>' . esc_html( $label ) . '</summary><div>';
			foreach ( $o[ $k ] as $val => $n ) {
				echo '<label><input type="checkbox" name="stlf_' . esc_attr( $k ) . '[]" value="' . esc_attr( (string) $val ) . '"' . checked( in_array( (string) $val, $chosen, true ), true, false ) . ' onchange="this.form.submit()"><span>' . esc_html( (string) $val ) . '</span><em>' . esc_html( stlh_fa( (string) $n ) ) . '</em></label>';
			}
			echo '</div></details>';
		}
		if ( $o['battery'] > 1 ) {
			$cur = (int) ( $_GET['stlf_battery'] ?? 0 );
			echo '<details class="stlh-flt__g"' . ( $cur ? ' open' : '' ) . '><summary>سلامت باتری</summary><div>';
			foreach ( [ 0 => 'همه', 95 => '۹۵٪ و بالاتر', 90 => '۹۰٪ و بالاتر', 85 => '۸۵٪ و بالاتر', 80 => '۸۰٪ و بالاتر' ] as $v => $t ) {
				echo '<label><input type="radio" name="stlf_battery" value="' . (int) $v . '"' . checked( $cur === $v, true, false ) . ' onchange="this.form.submit()"><span>' . esc_html( $t ) . '</span></label>';
			}
			echo '</div></details>';
		}
		echo '<noscript><button type="submit">اعمال</button></noscript></form>';
		echo $args['after_widget']; // phpcs:ignore
	}
}
add_action( 'widgets_init', static function (): void {
	register_widget( 'STLH_Shop_Filters_Widget' );
} );

/** یک بار: ابزارک را به ستونِ کناریِ فروشگاه اضافه کن (بعد از ابزارکِ قیمت) */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_flt_placed' ) ) {
		return;
	}
	update_option( 'stlh_flt_placed', 1, false );
	$w = (array) get_option( 'widget_stlh_shop_filters', [] );
	$w[1]          = [ 'title' => '' ];
	$w['_multiwidget'] = 1;
	update_option( 'widget_stlh_shop_filters', $w );
	$sb = (array) get_option( 'sidebars_widgets', [] );
	$cur = array_values( (array) ( $sb['shop-sidebar'] ?? [] ) );
	if ( ! in_array( 'stlh_shop_filters-1', $cur, true ) ) {
		array_splice( $cur, 1, 0, [ 'stlh_shop_filters-1' ] );
		$sb['shop-sidebar'] = $cur;
		update_option( 'sidebars_widgets', $sb );
	}
}, 30 );

/** ظاهر: کارتِ سفید و گروه‌های بازوبسته‌شو (سمتِ راستِ دسکتاپ، مثلِ دیجی‌کالا) */
add_action( 'wp_head', static function (): void {
	if ( ! ( is_shop() || is_product_taxonomy() ) ) {
		return;
	}
	echo '<style id="stlh-flt-css">'
		. '.stlh-flt{font-size:14px;line-height:1.7;margin:0;padding:0}.stlh-flt__head,.stlh-flt .stlh-flt__sw,.stlh-flt__g{padding-inline:2px}'
		. '.stlh-flt__head{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}.stlh-flt__head b{font-size:16px}.stlh-flt__head a{font-size:12px;color:#ef394e}'
		. '.stlh-flt__sw{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-top:1px solid #eef0f4;border-bottom:1px solid #eef0f4;cursor:pointer;position:relative}'
		. '.stlh-flt__sw input{position:absolute;opacity:0}.stlh-flt__sw i{width:40px;height:22px;border-radius:12px;background:#d4d8e0;position:relative;transition:.2s;flex:none}.stlh-flt__sw i:after{content:"";position:absolute;top:2px;right:2px;width:18px;height:18px;border-radius:50%;background:#fff;transition:.2s}.stlh-flt__sw input:checked+i{background:#2f6df0}.stlh-flt__sw input:checked+i:after{right:20px}'
		. '.stlh-flt__g{border-bottom:1px solid #eef0f4;padding:2px 0}.stlh-flt__g summary{cursor:pointer;font-weight:700;padding:10px 0;list-style:none;display:flex;justify-content:space-between}.stlh-flt__g summary::-webkit-details-marker{display:none}.stlh-flt__g summary:after{content:"›";transform:rotate(90deg);color:#8a94a6;transition:.2s}.stlh-flt__g[open] summary:after{transform:rotate(-90deg)}'
		. '.stlh-flt__g>div{padding:0 0 8px;max-height:260px;overflow-y:auto;overflow-x:hidden}.stlh-flt__g label{display:flex;align-items:center;gap:8px;padding:5px 0;cursor:pointer}.stlh-flt__g label span{flex:1 1 auto;min-width:0}.stlh-flt__g label em{flex:none;font-style:normal;color:#8a94a6;font-size:12px;padding-inline-start:6px}.stlh-flt__g input{flex:none;width:18px;height:18px;margin:0}'
		. '@media (min-width:992px){.shop-page.row>.filters-panel{position:sticky;top:96px;align-self:flex-start;flex:0 0 23%;max-width:23%}.shop-page.row>.col-md-10{flex:0 0 77%;max-width:77%}}'
		. '</style>';
}, 99 );
