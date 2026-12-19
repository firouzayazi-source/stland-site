<?php
/**
 * سبک کردنِ CSSِ قالب — فقط قاعده‌های «استفاده‌شده».
 *
 * صاحب فروشگاه (۲۷ آذر ۱۴۰۵): «حجمِ CSS کم شود». پنج فایلِ بزرگِ قالب/ووکامرس ~۱٫۳ مگابایت‌اند و کمتر از ۱۰٪شان
 * در یک صفحه به‌کار می‌رود. نسخه‌ی سبک‌شده (PurgeCSS؛ ساخته‌شده از HTMLِ ۶۶ صفحه‌ی واقعیِ سایت در رایانه و گوشی +
 * همه‌ی اسکریپت‌ها و قالب‌های PHPِ قالب) در `assets/css/purged/` است و به‌جای فایلِ اصلی بارگذاری می‌شود.
 *
 * ایمنی:
 *  • فقط وقتی نسخه‌ی قالب و ووکامرس **دقیقاً** همان نسخه‌ای باشد که فایل‌ها از آن ساخته شده‌اند
 *    (`purged/manifest.json`)؛ با به‌روزرسانیِ قالب/ووکامرس خودکار فایلِ اصلی برمی‌گردد.
 *  • پیش‌نمایشِ المنتور/سفارشی‌ساز و پیشخوان دست‌نخورده‌اند.
 *  • پیش‌فرض خاموش (۲۸ آذر ۱۴۰۵: «کالاهایی که دیده‌اید» بی‌استایل و عکسِ غول‌پیکر شد — قاعده‌های ویجتِ بازدیدهای اخیر که فقط برای بازدیدکننده‌ی دارای سابقه دیده می‌شود پاک شده بود). روشن: گزینه‌ی `stlh_css_purge` = `1`؛ آزمایش: `?stlh_nopurge=1`.
 * بازسازی: `scripts/purge-css/README.md`.
 */
defined( 'ABSPATH' ) || exit;

/** بخشِ مسیرِ فایلِ اصلی ← نامِ فایلِ سبک‌شده */
const STLH_PURGE_FILES = [
	'themes/bakala/assets/css/plus-rtl.min.css'              => 'd-plus-rtl.min.css',
	'themes/bakala/assets/css/bootstrap.min.css'             => 'd-bootstrap.min.css',
	'themes/bakala/assets/css/all.min.css'                   => 'd-all.min.css',
	'themes/bakala/assets-mobile/css/plus-rtl.min.css'       => 'm-plus-rtl.min.css',
	'themes/bakala/assets-mobile/css/bootstrap.min.css'      => 'm-bootstrap.min.css',
	'themes/bakala/assets-mobile/css/all.min.css'            => 'm-all.min.css',
	'themes/bakala/assets-mobile/css/mobile-filters.css'     => 'm-mobile-filters.css',
	'plugins/woocommerce/assets/css/woocommerce-rtl.css'     => 'woocommerce-rtl.css',
	'plugins/woocommerce/assets/css/woocommerce-layout-rtl.css'      => 'woocommerce-layout-rtl.css',
	'plugins/woocommerce/assets/css/woocommerce-smallscreen-rtl.css' => 'woocommerce-smallscreen-rtl.css',
];

function stlh_purge_active(): bool {
	static $on = null;
	if ( null !== $on ) {
		return $on;
	}
	$on = false;
	if ( is_admin() || '1' !== (string) get_option( 'stlh_css_purge', '0' ) ) {
		return $on;
	}
	foreach ( [ 'stlh_nopurge', 'elementor-preview', 'preview', 'customize_changeset_uuid' ] as $q ) {
		if ( isset( $_GET[ $q ] ) ) {
			return $on;
		}
	}
	$f = STLH_DIR . 'assets/css/purged/manifest.json';
	if ( ! is_readable( $f ) ) {
		return $on;
	}
	$m = json_decode( (string) file_get_contents( $f ), true );
	if ( ! is_array( $m ) || 'bakala' !== get_template() || ! defined( 'WC_VERSION' ) ) {
		return $on;
	}
	$on = ( $m['theme'] ?? '' ) === (string) wp_get_theme( 'bakala' )->get( 'Version' ) && ( $m['wc'] ?? '' ) === WC_VERSION;
	$GLOBALS['stlh_purge_build'] = (string) ( $m['build'] ?? '1' );
	return $on;
}

add_filter( 'style_loader_src', static function ( $src ) {
	if ( ! is_string( $src ) || ! str_contains( $src, '/assets' ) || ! stlh_purge_active() ) {
		return $src;
	}
	$path = (string) strtok( $src, '?' );
	foreach ( STLH_PURGE_FILES as $needle => $name ) {
		if ( str_ends_with( $path, '/wp-content/' . $needle ) ) {
			return STLH_URL . 'assets/css/purged/' . $name . '?ver=' . ( $GLOBALS['stlh_purge_build'] ?? '1' );
		}
	}
	return $src;
}, 20 );
