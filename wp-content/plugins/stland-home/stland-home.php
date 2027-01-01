<?php
/**
 * Plugin Name:       استوک لند — فروشگاه
 * Description:       صفحه اصلی داینامیک استوک لند — بنر، دسته‌ها، ردیف محصولات، پیشنهاد ویژه، شبکه‌ها، سوالات متداول و مقالات. شورت‌کد: [stl_home]
 * Version:           1.84.216
 * Requires at least: 6.3
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Text Domain:       stland-home
 */

defined( 'ABSPATH' ) || exit;

define( 'STLH_VER', '1.84.216' );
// نسخه‌ی قرارداد با حسابداری (contract/card-meta.json) — پنلِ سلامتِ حسابداری با آن می‌سنجد
define( 'STLH_CONTRACT', 10 );
define( 'STLH_DIR', plugin_dir_path( __FILE__ ) );
define( 'STLH_URL', plugin_dir_url( __FILE__ ) );
define( 'STLH_OPT', 'stland_home' );

require_once STLH_DIR . 'includes/inflight.php';
require_once STLH_DIR . 'includes/helpers.php';
require_once STLH_DIR . 'includes/cache.php';
require_once STLH_DIR . 'includes/settings.php';
require_once STLH_DIR . 'includes/settings-page.php';
require_once STLH_DIR . 'includes/render.php';
require_once STLH_DIR . 'includes/shortcodes.php';
require_once STLH_DIR . 'includes/schema.php';
require_once STLH_DIR . 'includes/status.php';
require_once STLH_DIR . 'includes/seo-bridge.php';
require_once STLH_DIR . 'includes/theme-files.php';
require_once STLH_DIR . 'includes/product-page.php';
require_once STLH_DIR . 'includes/catalog-cards.php';
require_once STLH_DIR . 'includes/stock-order.php';
require_once STLH_DIR . 'includes/sold-twins.php';
require_once STLH_DIR . 'includes/card-badges.php';
require_once STLH_DIR . 'includes/perf.php';
require_once STLH_DIR . 'includes/profiler.php';
require_once STLH_DIR . 'includes/login.php';
require_once STLH_DIR . 'includes/speed.php';
require_once STLH_DIR . 'includes/admin-speed.php';
require_once STLH_DIR . 'includes/warm.php';
require_once STLH_DIR . 'includes/page-cache.php';
require_once STLH_DIR . 'includes/ai-seo.php';
require_once STLH_DIR . 'includes/store-content.php';
require_once STLH_DIR . 'includes/offsite-backup.php';
require_once STLH_DIR . 'includes/theme-guard.php';
require_once STLH_DIR . 'includes/theme-settings.php';
require_once STLH_DIR . 'includes/disk.php';
require_once STLH_DIR . 'includes/cleanup.php';
require_once STLH_DIR . 'includes/checkout-probe.php';
require_once STLH_DIR . 'includes/checkout-reply.php';
require_once STLH_DIR . 'includes/sep-relay.php';
require_once STLH_DIR . 'includes/contact-page.php';
require_once STLH_DIR . 'includes/sep-guard.php';
require_once STLH_DIR . 'includes/menu-compact.php';
require_once STLH_DIR . 'includes/mail.php';
require_once STLH_DIR . 'includes/checkout-skin.php';
require_once STLH_DIR . 'includes/payment-guards.php';
require_once STLH_DIR . 'includes/img-audit.php';
require_once STLH_DIR . 'includes/site-fix.php';
require_once STLH_DIR . 'includes/posts.php';
require_once STLH_DIR . 'includes/app-list.php';
require_once STLH_DIR . 'includes/mobile-menu-icons.php';
require_once STLH_DIR . 'includes/live-menu.php';
require_once STLH_DIR . 'includes/blog-sidebar.php';
require_once STLH_DIR . 'includes/preloads.php';
require_once STLH_DIR . 'includes/cache-tune.php';
require_once STLH_DIR . 'includes/jump-debug.php';
require_once STLH_DIR . 'includes/faq-schema.php';
require_once STLH_DIR . 'includes/product-ask.php';
require_once STLH_DIR . 'includes/trade-in.php';
require_once STLH_DIR . 'includes/tradein-feed.php';
require_once STLH_DIR . 'includes/orders-feed.php';
require_once STLH_DIR . 'includes/compare.php';
require_once STLH_DIR . 'includes/home-warm.php';
require_once STLH_DIR . 'includes/site-card.php';
require_once STLH_DIR . 'includes/phone-ltr.php';
require_once STLH_DIR . 'includes/cat-thumbs.php';
require_once STLH_DIR . 'includes/product-alert.php';
require_once STLH_DIR . 'includes/cat-intro.php';
require_once STLH_DIR . 'includes/indexnow.php';
require_once STLH_DIR . 'includes/analytics.php';
require_once STLH_DIR . 'includes/health-report.php';
require_once STLH_DIR . 'includes/design-system.php';
require_once STLH_DIR . 'includes/sale-timer.php';
require_once STLH_DIR . 'includes/admin-sale-timer.php';
require_once STLH_DIR . 'includes/sms-check.php';
require_once STLH_DIR . 'includes/sms-settings.php';
require_once STLH_DIR . 'includes/cart-button.php';
require_once STLH_DIR . 'includes/ui-fixes.php';
require_once STLH_DIR . 'includes/seo-boost.php';
require_once STLH_DIR . 'includes/seo-llm.php';
require_once STLH_DIR . 'includes/payment-bank.php';
require_once STLH_DIR . 'includes/bank-receipt.php';
require_once STLH_DIR . 'includes/shipping-local.php';
require_once STLH_DIR . 'includes/finder.php';
require_once STLH_DIR . 'includes/inquiry.php';
require_once STLH_DIR . 'includes/shop-filters.php';
require_once STLH_DIR . 'includes/ua-device.php';
require_once STLH_DIR . 'includes/css-purge.php';
require_once STLH_DIR . 'includes/css-critical.php';
require_once STLH_DIR . 'includes/ui-polish.php';
require_once STLH_DIR . 'includes/home-extras.php';
require_once STLH_DIR . 'includes/loc-debug.php';
require_once STLH_DIR . 'includes/loc-fix.php';
require_once STLH_DIR . 'includes/price-display.php';
require_once STLH_DIR . 'includes/color-prices.php';
require_once STLH_DIR . 'includes/waitlist.php';
require_once STLH_DIR . 'includes/iphone-tools.php';
require_once STLH_DIR . 'includes/ipt-links.php';
require_once STLH_DIR . 'includes/wheel.php';
require_once STLH_DIR . 'includes/software.php';
require_once STLH_DIR . 'includes/software-shop.php';
require_once STLH_DIR . 'includes/software-price.php';
require_once STLH_DIR . 'includes/software-seed.php';
require_once STLH_DIR . 'includes/software-admin.php';
require_once STLH_DIR . 'includes/admin-clean.php';
require_once STLH_DIR . 'includes/admin-menu.php';
require_once STLH_DIR . 'includes/admin-hub.php';
require_once STLH_DIR . 'includes/webp-upload.php';

add_action( 'wp_enqueue_scripts', function (): void {
	wp_register_style( 'stland-home-vars', false, [], STLH_VER );
	wp_add_inline_style( 'stland-home-vars', stlh_inline_css() );
	wp_register_style( 'stland-home', STLH_URL . 'assets/css/home.css', [ 'stland-home-vars' ], STLH_VER );
	wp_register_script( 'stland-home', STLH_URL . 'assets/js/home.js', [], STLH_VER, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	// حرکتِ خودکارِ کراسول (ثانیه؛ ۰ = خاموش) — home.js می‌خواند
	wp_add_inline_script( 'stland-home', 'window.stlhAuto=' . (int) stlh_opt( 'carousel_auto' ) . ';', 'before' );

	// روی صفحه اصلی از اول در <head> لود شود تا صفحه بدون استایل دیده نشود.
	if ( is_front_page() || apply_filters( 'stlh_force_enqueue', false ) ) {
		stlh_assets();
	} elseif ( '1' === stlh_opt( 'font_sitewide' ) ) {
		wp_enqueue_style( 'stland-home-vars' );
	}
} );

// پیش‌بارگذاری فونت برای جلوگیری از پرش متن
add_action( 'wp_head', function (): void {
	if ( ! stlh_font_active() ) {
		return;
	}
	if ( is_front_page() || '1' === stlh_opt( 'font_sitewide' ) ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( stlh_font_url() ) );
	}
}, 1 );

/*
 * ۱.۳۱ — یک بار: وزیرمتن خاموش. صاحب فروشگاه (مهر ۱۴۰۵) برای سرعت پذیرفت که بخش‌های
 * صفحه‌ی اصلی با فونتِ خودِ قالب نوشته شوند؛ سه خانواده‌ی فونت در هر صفحه زیاد بود.
 * `--st-font` تعریف نمی‌شود و `home.css` به `inherit` می‌افتد. از تنظیمات برگشت‌پذیر است.
 */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_font_off_131' ) ) {
		return;
	}
	$o = (array) get_option( STLH_OPT, [] );
	if ( '' !== (string) ( $o['font_enable'] ?? '' ) || '' !== (string) ( $o['font_sitewide'] ?? '' ) ) {
		$o['font_enable']   = '';
		$o['font_sitewide'] = '';
		update_option( STLH_OPT, $o );
	}
	update_option( 'stlh_font_off_131', 1, false );
}, 5 );

register_activation_hook( __FILE__, function (): void {
	if ( false === get_option( STLH_OPT ) ) {
		add_option( STLH_OPT, stlh_defaults() );
	}
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( array $links ): array {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=stland-home' ) ) . '">تنظیمات</a>' );
	return $links;
} );

// نمایش خودکار در صفحه اصلی — بدون نیاز به المنتور یا شورت‌کد
add_filter( 'template_include', function ( string $template ): string {
	if ( is_admin() || ! is_front_page() || '1' !== stlh_opt( 'takeover' ) || isset( $_GET['elementor-preview'] ) ) {
		return $template;
	}
	return STLH_DIR . 'templates/front-page.php';
}, 99 );
