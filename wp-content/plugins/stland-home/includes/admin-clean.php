<?php
/**
 * فهرستِ محصولاتِ پیشخوان و اعلان‌های قالب (صاحب فروشگاه، ۳ دی ۱۴۰۵، با عکس): ستون‌های افزوده‌ی قالب و افزونه‌ها جدول را آن‌قدر
 * تنگ کرده بود که نوشته‌ها حرف‌به‌حرف عمودی می‌شدند و هر ردیف یک صفحه بود. کدِ قالب رمزگذاری شده، پس به‌جای نامِ آن ستون‌ها
 * فقط ستون‌های اصلی نگه داشته می‌شوند.
 */
defined( 'ABSPATH' ) || exit;

const STLH_PRODUCT_COLS = [ 'cb', 'thumb', 'name', 'sku', 'is_in_stock', 'price', 'product_cat', 'featured', 'date' ];
/** دو اعلانِ همیشگیِ قالب؛ اعلان‌های دیگر دست نمی‌خورند */
const STLH_HIDE_NOTICE = '/Rank\s*Math فعال نیست|دسته‌?\s?بندی ویژگی‌?\s?ها اکنون داخل قالب/u';

add_filter( 'manage_edit-product_columns', static function ( $cols ) {
	return is_array( $cols ) ? array_intersect_key( $cols, array_flip( STLH_PRODUCT_COLS ) ) : $cols;
}, PHP_INT_MAX );

add_action( 'admin_head-edit.php', static function (): void {
	if ( 'product' === ( get_current_screen()->post_type ?? '' ) ) {
		echo '<style>.post-type-product .wp-list-table{table-layout:auto}.post-type-product .wp-list-table th{white-space:nowrap}'
			. '.post-type-product .wp-list-table td.column-price,.post-type-product .wp-list-table td.column-sku,.post-type-product .wp-list-table td.column-is_in_stock,.post-type-product .wp-list-table td.column-date{white-space:nowrap}'
			. '@media(min-width:783px){.post-type-product .wp-list-table th.column-name{width:30%}}</style>';
	}
} );

/** هر اعلان اجرا می‌شود و فقط اگر متنش یکی از آن دو بود چاپ نمی‌شود */
function stlh_mute_notices( string $hook ): void {
	global $wp_filter;
	foreach ( $wp_filter[ $hook ]->callbacks ?? [] as $prio => $cbs ) {
		foreach ( $cbs as $key => $cb ) {
			$fn = $cb['function'];
			$wp_filter[ $hook ]->callbacks[ $prio ][ $key ]['function'] = static function ( ...$args ) use ( $fn ): void {
				ob_start();
				call_user_func_array( $fn, $args );
				$html = (string) ob_get_clean();
				if ( ! preg_match( STLH_HIDE_NOTICE, $html ) ) {
					echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- همان خروجیِ خودِ اعلان
				}
			};
		}
	}
}
add_action( 'in_admin_header', static function (): void {
	stlh_mute_notices( 'admin_notices' );
	stlh_mute_notices( 'all_admin_notices' );
}, PHP_INT_MAX );

// نوارِ «هسته طراحی AI: توکن» و «خرید توکن» از نوارِ بالا (صفحه‌ی خودش در منو می‌ماند)
add_action( 'wp_before_admin_bar_render', static function (): void {
	global $wp_admin_bar;
	foreach ( (array) ( $wp_admin_bar ? $wp_admin_bar->get_nodes() : [] ) as $id => $node ) {
		if ( preg_match( '/توکن|هسته طراحی/u', wp_strip_all_tags( (string) $node->title ) ) ) {
			$wp_admin_bar->remove_node( $id );
		}
	}
}, PHP_INT_MAX );
