<?php
/**
 * سرعتِ پیشخوان و سبک کردنِ پایگاه داده.
 *
 * گزارشِ `/perf` (مهر ۱۴۰۵): بالا آمدنِ وردپرس در هر درخواست ~۰٫۹ ثانیه، ۴٬۴۷۹
 * گزینه‌ی autoload (۵۴۶ کیلوبایت) که در **هر** درخواست خوانده می‌شوند و بیشترشان
 * جامانده‌ی افزونه‌هایی‌اند که دیگر نصب نیستند (UberMenu، Hide My WP، Revolution
 * Slider، WP Rocket، Newsletter…)، ۶۲۹ ترنزینت، و داشبوردی پر از ویجت‌هایی که هر
 * بار چند درخواستِ بیرونی می‌زنند.
 *
 * ─── چه می‌کند ───
 * ۱. داشبورد: ویجت‌های خبر/پیش‌نویس/فعالیت/ووکامرس/Yoast/المنتور برداشته می‌شوند.
 * ۲. ووکامرس: بخش‌های تبلیغاتی و «شروعِ کار» و اعلان‌های دوردست خاموش
 *    (تحلیل‌ها و پنلِ فعالیت می‌مانند).
 * ۳. پایگاه داده، **یک بار برای هر نسخه**، وقتی مدیر وارد پیشخوان می‌شود:
 *    • گزینه‌های جامانده‌ی افزونه‌های غیرفعال → `autoload = no` (پاک **نمی‌شوند**؛
 *      برگشت‌پذیر است و فهرستشان در `stlh_autoload_off` می‌ماند).
 *    • `mnsjay_jaayegah_locales` (۶۱ کیلوبایت، فقط در پرداخت لازم) → `autoload = no`.
 *    • ترنزینت‌های منقضی پاک می‌شوند (کارِ خودِ هسته، فقط زودتر).
 *
 * ⛔ هیچ گزینه‌ای حذف نمی‌شود. چیزی که مالِ افزونه‌ی فعال است (جز مورد بالا) دست نمی‌خورد.
 */

defined( 'ABSPATH' ) || exit;

/* ۱. داشبورد */
add_action( 'wp_dashboard_setup', static function (): void {
	foreach ( [
		[ 'dashboard_primary', 'side' ],
		[ 'dashboard_quick_press', 'side' ],
		[ 'dashboard_activity', 'normal' ],
		[ 'woocommerce_dashboard_status', 'normal' ],
		[ 'woocommerce_dashboard_recent_reviews', 'normal' ],
		[ 'wc_admin_dashboard_setup', 'normal' ],
		[ 'wpseo-dashboard-overview', 'normal' ],
		[ 'wpseo-wincher-dashboard-overview', 'normal' ],
		[ 'e-dashboard-overview', 'normal' ],
		[ 'dashboard_php_nag', 'normal' ],
	] as [ $id, $ctx ] ) {
		remove_meta_box( $id, 'dashboard', $ctx );
	}
}, 99 );

/* ۲. ووکامرس */
add_filter( 'woocommerce_admin_features', static function ( array $features ): array {
	$off = [ 'marketing', 'onboarding', 'onboarding-tasks', 'remote-inbox-notifications', 'remote-free-extensions', 'wc-pay-promotion', 'wc-pay-welcome-page', 'shipping-label-banner', 'mobile-app-banner', 'launch-your-store', 'customer-effort-score-tracks', 'core-profiler', 'payment-gateway-suggestions', 'product-block-editor', 'printful' ];
	return array_values( array_filter( $features, static fn( $f ) => ! in_array( $f, $off, true ) ) );
} );
add_filter( 'woocommerce_allow_marketplace_suggestions', '__return_false' );
add_filter( 'woocommerce_helper_suppress_admin_notices', '__return_true' );
add_filter( 'woocommerce_show_marketplace_suggestions', static fn() => 'no' );

/* ۳. پایگاه داده — یک بار برای هر نسخه */
function stlh_db_tune_leftovers(): array {
	/*
	 * پیشوندِ گزینه ← تکه‌ای از نامِ پوشه‌ی افزونه‌اش. اگر هیچ افزونه‌ی فعالی
	 * آن تکه را در نام ندارد، گزینه جامانده است و لازم نیست در هر درخواست بار شود.
	 */
	return [
		'ubermenu'           => 'ubermenu',
		'_ubermenu'          => 'ubermenu',
		'hide_my_wp'         => 'hide-my-wp',
		'revslider'          => 'revslider',
		'wp_rocket'          => 'wp-rocket',
		'newsletter'         => 'newsletter',
		'berocket'           => 'berocket',
		'br_'                => 'berocket',
		'yit_'               => 'yith',
		'yith_'              => 'yith',
		'googlefonts'        => 'google-font',
		'wpforms'            => 'wpforms',
		'elementor_pro_'     => 'elementor-pro',
		'rank_math'          => 'seo-by-rank-math',
		'wordfence'          => 'wordfence',
		'wp_mail_smtp'       => 'wp-mail-smtp',
		'jet_'               => 'jet-',
		'woodmart'           => 'woodmart',
		'wpcf7'              => 'contact-form-7',
		'duplicator'         => 'duplicator',
		'updraft'            => 'updraftplus',
		'wc_pb_'             => 'woocommerce-product-bundles',
		'dokan'              => 'dokan',
		'litespeed'          => 'litespeed-cache',
		// img-audit?db=1 (۲۳ مهر ۱۴۰۵): ~۱۵۰۰ گزینه‌ی دیگر از افزونه‌هایی که دیگر نیستند
		'wcj_'               => 'woocommerce-jetpack',
		'yith-'              => 'yith',
		'ywmmq_'             => 'yith',
		'ywpar_'             => 'yith',
		'wsl_'               => 'wordpress-social-login',
		'uap_'               => 'indeed-affiliate-pro',
		'nabik_'             => 'nabik',
		'dgwt_wcas'          => 'ajax-search-for-woocommerce',
		'onesignal'          => 'onesignal',
		'bigiseller'         => 'bigiseller',
		'pnfpb'              => 'push-notification',
		'dupli_opt'          => 'duplicator',
		'tp_eg'              => 'essential-grid',
		'wp-optimize'        => 'wp-optimize',
		'wpo_'               => 'wp-optimize',
		'sucuriscan'         => 'sucuri',
		'pws_'               => 'persian-woocommerce-shipping',
		'wcbloat'            => 'wc-bloat',
		// ۲۷ آذر ۱۴۰۵: جت‌پک غیرفعال شد؛ گزینه‌هایش (~۶۰ کیلوبایت) هنوز در هر درخواست بار می‌شد
		'jetpack'            => 'jetpack',
	];
}

function stlh_db_tune(): array {
	global $wpdb;
	$active   = array_map( 'dirname', (array) get_option( 'active_plugins', [] ) );
	$is_on    = static fn( string $needle ): bool => (bool) array_filter( $active, static fn( $d ) => str_contains( $d, $needle ) );
	$autoload = "autoload IN ('yes','on','auto','auto-on')";
	$changed  = [];

	foreach ( stlh_db_tune_leftovers() as $prefix => $dir ) {
		if ( $is_on( $dir ) ) {
			continue;
		}
		$like = $wpdb->esc_like( $prefix ) . '%';
		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND $autoload", $like ) );
		foreach ( $rows as $name ) {
			$changed[] = $name;
		}
	}
	// سنگین ولی فقط در پرداخت لازم: شهرها و استان‌های «جایگاه»
	foreach ( [ 'mnsjay_jaayegah_locales' ] as $name ) {
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->options} WHERE option_name = %s AND $autoload", $name ) ) ) {
			$changed[] = $name;
		}
	}
	$changed = array_values( array_unique( $changed ) );
	$bytes   = 0;
	if ( $changed ) {
		$in    = implode( ',', array_fill( 0, count( $changed ), '%s' ) );
		$bytes = (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE option_name IN ($in)", ...$changed ) );
		$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET autoload = 'no' WHERE option_name IN ($in)", ...$changed ) );
		wp_cache_delete( 'alloptions', 'options' );
		$prev = (array) get_option( 'stlh_autoload_off', [] );
		update_option( 'stlh_autoload_off', array_values( array_unique( array_merge( $prev, $changed ) ) ), false );
	}

	$before = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_%' OR option_name LIKE '\\_site\\_transient\\_%'" );
	delete_expired_transients( true );
	$after = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_%' OR option_name LIKE '\\_site\\_transient\\_%'" );

	return [
		'version'            => STLH_VER,
		'at'                 => gmdate( 'c' ),
		'autoload_off'       => count( $changed ),
		'autoload_off_kb'    => (int) round( $bytes / 1024 ),
		'transients_removed' => max( 0, $before - $after ),
		'transients_left'    => $after,
	];
}

add_action( 'admin_init', static function (): void {
	if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	$done = (array) get_option( 'stlh_db_tune', [] );
	if ( ( $done['version'] ?? '' ) === STLH_VER ) {
		return;
	}
	update_option( 'stlh_db_tune', stlh_db_tune(), false );
} );

/** برگشت: همه‌ی گزینه‌هایی که autoload‌شان خاموش شد، دوباره روشن (برای وقتی چیزی عجیب شد) */
function stlh_db_tune_revert(): int {
	global $wpdb;
	$names = (array) get_option( 'stlh_autoload_off', [] );
	if ( ! $names ) {
		return 0;
	}
	$in = implode( ',', array_fill( 0, count( $names ), '%s' ) );
	$n  = (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET autoload = 'yes' WHERE option_name IN ($in)", ...$names ) );
	wp_cache_delete( 'alloptions', 'options' );
	delete_option( 'stlh_autoload_off' );
	return $n;
}

/*
 * ۲۷ آذر ۱۴۰۵ (۱.۸۴.۱۱۴): گزارشِ `/perf` → `slow_http` نشان داد افزونه‌ی دیجی‌پی در **هر** بازشدنِ صفحه‌ی
 * پیشخوان یک درخواستِ «بررسیِ به‌روزرسانی» به سرورش می‌زند که ۷ تا ۱۰ ثانیه طول می‌کشد (یک بار هم تا
 * timeout). همین پیشخوان را کند می‌کرد. فقط این درخواست در پیشخوان بی‌درنگ شکست می‌خورد؛ درگاهِ
 * پرداخت و بقیه‌ی درخواست‌های دیجی‌پی دست‌نخورده می‌مانند.
 */
add_filter( 'pre_http_request', static function ( $pre, array $args, string $url ) {
	if ( false !== $pre || ! is_admin() || wp_doing_ajax() ) {
		return $pre;
	}
	$p = wp_parse_url( $url );
	if ( 'www.mydigipay.com' === ( $p['host'] ?? '' ) && false !== strpos( (string) ( $p['path'] ?? '' ), '/wp-plugin/check-update' ) ) {
		return new WP_Error( 'stlh_skipped', 'update check skipped (slow host)' );
	}
	return $pre;
}, 10, 3 );

/*
 * ۲۷ آذر ۱۴۰۵ (۱.۸۴.۱۱۵): روی این سرور مسیرِ IPv6 به بیرون قطع است (اتاقِ فرمان هم برای تلگرام همین را
 * دیده)؛ وردپرس برای api.wordpress.org و دانلودِ افزونه‌ها اول IPv6 را امتحان می‌کرد و تا timeout می‌ماند
 * (`slow_http`: «Connection timed out after 4001 ms») ⇒ به‌روزرسانیِ افزونه‌ها دانلود نمی‌شد و پیشخوان کند بود.
 * همه‌ی درخواست‌های بیرونیِ وردپرس فقط از IPv4 می‌روند.
 */
add_action( 'http_api_curl', static function ( $handle ): void {
	if ( defined( 'CURLOPT_IPRESOLVE' ) && defined( 'CURL_IPRESOLVE_V4' ) ) {
		curl_setopt( $handle, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4 );
	}
}, 10, 1 );

/*
 * ۲۷ آذر ۱۴۰۵ (۱.۸۴.۱۱۶، دستورِ صاحب فروشگاه): برنامه‌ی «WooCommerce Admin» (تجزیه‌وتحلیل، بازاریابی، پنل
 * فعالیتِ بالای صفحه، صفحه‌ی خانه‌ی ووکامرس) در هر صفحه‌ی پیشخوان چند مگابایت اسکریپت و چند درخواستِ REST
 * می‌آورد و پیشخوان را روی گوشی کند می‌کرد. سفارش‌ها، محصولات، کوپن‌ها و تنظیمات دست‌نخورده‌اند.
 * برگشت: این بلوک را بردارید.
 */
add_filter( 'woocommerce_admin_disabled', '__return_true' );

/*
 * ۲۷ آذر ۱۴۰۵ (۱.۸۴.۱۱۹): صفحه‌ی «تنظیماتِ قالب باکالا» (Redux) روی گوشی چیدمانِ دو ستونیِ رایانه را نگه می‌داشت
 * (منو ۲۷٪ + محتوا ۶۵٪)؛ منو و محتوا روی هم می‌افتادند و هدر (آرم، نسخه، «موجودی توکن») درهم می‌شد.
 * فقط در عرضِ گوشی: منو بالا و تمام‌عرض، محتوا زیرش، هدر بدونِ ارتفاعِ ثابت. رایانه دست‌نخورده.
 */
add_action( 'admin_head', static function (): void {
	echo '<style id="stlh-redux-mobile">@media (max-width:782px){'
		. '.redux-container .redux-sidebar{float:none!important;position:static!important;width:auto!important;margin:8px 10px!important;max-width:none!important}'
		. '.redux-container .redux-sidebar .redux-group-menu{display:flex!important;flex-wrap:wrap;gap:6px;margin:0!important;padding:0!important;position:static!important;width:auto!important}'
		. '.redux-container .redux-sidebar .redux-group-menu>li{flex:1 1 44%;min-width:0;margin:0!important}'
		. '.redux-container .redux-sidebar .redux-group-tab-link-a span.group_title{padding:5px 8px!important;font-size:13px!important}'
		. '.redux-container .redux-sidebar .redux-group-tab-link-a i{display:none!important}'
		. '.redux-container .redux-main{float:none!important;width:auto!important;margin:8px 10px!important;padding:10px!important;box-sizing:border-box}'
		. '.redux-container .redux-main .form-table,.redux-container .redux-main .form-table tbody,.redux-container .redux-main .form-table tr,.redux-container .redux-main .form-table th,.redux-container .redux-main .form-table td{display:block!important;width:auto!important;box-sizing:border-box}'
		. '#redux-header,.wp-customizer #redux-header{height:auto!important;min-height:0!important;padding-bottom:12px!important}'
		. '.redux-container #redux-header .display_header{margin:14px 12px!important}'
		. '.redux-container .redux-action_bar{float:none!important;display:flex;flex-wrap:wrap;gap:6px;margin:6px 10px!important}'
		. '.redux-container input[type=text],.redux-container select,.redux-container textarea{max-width:100%!important;box-sizing:border-box}'
		. '}</style>';
} );

/*
 * ─── ۲ دی ۱۴۰۵ (صاحب فروشگاه: «سرعت پیشخوان رو بالا ببر») ───
 *
 * ۱. حافظه‌ی موقتِ سرور (Redis) برای پیشخوان خاموش بود (`object-admin`ِ لایت‌اسپید): هر صفحه‌ی پیشخوان همه‌ی گزینه‌ها، کاربر،
 *    دسته‌ها و محصول‌ها را از نو از پایگاه داده می‌خواند. نوشتن از قبل هم به همان حافظه می‌رفت (`_store` بی‌شرط است)، پس خواندنش
 *    در پیشخوان همان داده‌ی سایت را می‌دهد. یک بار، از راهِ رسمیِ خودِ لایت‌اسپید. برگشت: «کشِ شیء ← Cache WP-Admin».
 */
add_action( 'wp_loaded', static function (): void {
	if ( get_option( 'stlh_oc_admin' ) || 'cli' === PHP_SAPI || ! defined( 'LSCWP_V' ) || ! get_option( 'litespeed.conf.object' ) ) {
		return;
	}
	update_option( 'stlh_oc_admin', gmdate( 'c' ), false );
	do_action( 'litespeed_save_conf', [ 'object-admin' => true ] );
}, 20 );

/* ۲. پرسشِ «نسخه‌ی تازه هست؟» از wordpress.org وسطِ باز شدنِ صفحه نه؛ همان کار را cronِ سرور روزی دو بار می‌کند */
add_action( 'admin_init', static function (): void {
	global $pagenow;
	if ( ! defined( 'DISABLE_WP_CRON' ) || in_array( $pagenow, [ 'update-core.php', 'plugins.php', 'themes.php' ], true ) ) {
		return;
	}
	foreach ( [ '_maybe_update_core', '_maybe_update_plugins', '_maybe_update_themes' ] as $f ) {
		remove_action( 'admin_init', $f );
	}
}, 0 );

/*
 * ۳. فایل‌هایی که در همه‌ی صفحه‌های پیشخوان می‌آیند ولی فقط در یکی دو صفحه لازم‌اند. از `/perf` ← `admin_times` (۲ دی ۱۴۰۵):
 *    فهرستِ سفارش‌ها ۲۶۶ فایل بار می‌کرد؛ «جعبه‌ی فرمانِ» خودِ وردپرس (Ctrl+K) به‌تنهایی کلِ ویرایشگرِ بلوکی، ~۳ مگابایت کد.
 */
// روی `current_screen` نه خودِ `admin_enqueue_scripts`: ثبتِ زمان (`perf.php`) کال‌بک‌های آن هوک را در اولین لحظه‌اش می‌پیچد و دیگر پیدا نمی‌شوند
add_action( 'current_screen', static function (): void {
	global $pagenow;
	if ( in_array( $pagenow, [ 'site-editor.php', 'widgets.php', 'customize.php' ], true ) || ( in_array( $pagenow, [ 'post.php', 'post-new.php' ], true ) && ! in_array( stlh_admin_type(), [ 'product', 'shop_order' ], true ) ) ) {
		return;
	}
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_command_palette_assets' );
	// نسخه‌ی خودِ ووکامرس از همان جعبه، که وابستگی‌هایش (داده و اجزای ویرایشگر) را دوباره می‌آورد
	stlh_drop_hook( 'admin_enqueue_scripts', '/WC_Admin_Assets::enqueue_command_palette_assets$/' );
	// `wc-entities` (۲ کیلوبایت) در همه‌ی صفحه‌ها می‌آید و پشتِ سرش `wp-core-data` ⇒ کلِ ویرایشگرِ بلوکی
	if ( ! in_array( sanitize_key( (string) ( $_GET['page'] ?? '' ) ), [ 'wc-admin', 'wc-settings' ], true ) ) {
		stlh_drop_hook( 'admin_enqueue_scripts', '/AssetsController::enqueue_wc_entities$/' );
	}
}, 0 );

/** کال‌بک‌هایی از یک هوک را برمی‌دارد که «کلاس::متد»شان با الگو می‌خواند (شیءِ افزونه در دسترسِ ما نیست). تعدادِ برداشته‌شده. */
function stlh_drop_hook( string $hook, string $re, array &$dropped = [] ): int {
	$n = 0;
	foreach ( isset( $GLOBALS['wp_filter'][ $hook ] ) ? $GLOBALS['wp_filter'][ $hook ]->callbacks : [] as $prio => $list ) {
		foreach ( $list as $cb ) {
			$f = $cb['function'];
			if ( is_array( $f ) && preg_match( $re, ( is_object( $f[0] ) ? get_class( $f[0] ) : $f[0] ) . '::' . $f[1] ) ) {
				$n        += (int) remove_filter( $hook, $f, $prio );
				$dropped[] = $f;
			}
		}
	}
	return $n;
}

/** نوعِ نوشته‌ی صفحه‌ی فعلیِ پیشخوان («» = ندارد) */
function stlh_admin_type(): string {
	return (string) ( get_current_screen()->post_type ?? '' );
}

add_action( 'admin_enqueue_scripts', static function (): void {
	global $pagenow;
	$page   = sanitize_key( (string) ( $_GET['page'] ?? '' ) );
	$type   = stlh_admin_type();
	$editor = in_array( $pagenow, [ 'post.php', 'post-new.php' ], true );
	$light  = (bool) preg_match( '/^(stland|stlh|wc)-/', $page ) // صفحه‌های خودمان و ووکامرس
		|| ( '' === $page && ! $editor && in_array( $pagenow, [ 'index.php', 'edit.php', 'edit-tags.php', 'upload.php', 'edit-comments.php', 'users.php', 'user-edit.php', 'profile.php', 'plugins.php', 'update-core.php', 'update.php', 'nav-menus.php', 'options-general.php', 'options-reading.php', 'options-permalink.php', 'tools.php' ], true ) );
	$drop   = [];
	// «تازه‌های باکالا»: پنجره و فهرستش فقط در تنظیماتِ خودِ قالب
	if ( ! str_starts_with( $page, 'bakala' ) && ! isset( $_GET['bakala_wn'] ) ) {
		$drop[] = 'bakala-wn-popup';
	}
	// select2ِ قالب فقط برای «محصولاتِ مرتبط» در ویرایشِ محصول
	if ( $light || 'shop_order' === $type ) {
		$drop[] = 'bakala-admin-select2';
		$drop[] = 'bakala-select2';
	}
	// صفحه‌ساز: قالب‌های خودش و نوع‌هایی که با آن ساخته می‌شوند می‌مانند
	$el    = ! str_contains( $type, 'elementor' ) && ! str_starts_with( $type, 'e-' ) && ( $light || ( $editor && ! in_array( $type, (array) get_option( 'elementor_cpt_support', [ 'page', 'post' ] ), true ) ) );
	$yoast = $light || 'shop_order' === $type;
	foreach ( [ wp_scripts(), wp_styles() ] as $deps ) {
		foreach ( $deps->queue as $h ) {
			$bar = str_contains( $h, 'admin-bar' ) || str_contains( $h, 'adminbar' );
			if ( in_array( $h, $drop, true ) || ( ! $bar && ( ( $el && preg_match( '/^(elementor|e-)/', $h ) ) || ( $yoast && preg_match( '/^(yoast-seo|wp-seo)/', $h ) ) ) ) ) {
				$deps->dequeue( $h );
			}
		}
	}
}, PHP_INT_MAX );

/*
 * ─── تبلیغِ افزونه‌ها در پیشخوان (صاحب فروشگاه، ۲ دی ۱۴۰۵: «این پیشنهادات از کجا میاد، نمی‌خوام هی بیان») ───
 * «پینوا»، «گیت‌لند»، «حمل‌ونقل»… را خودِ «پیامک حرفه‌ای» و «ووکامرس فارسی» می‌سازند و هر ساعت فهرستِ تازه‌اش را از سایتِ خودشان
 * می‌گیرند؛ المنتور هم پیشنهادِ افزونه‌های دیگرش را. بستنِ ضربدر فقط چند ماه خاموششان می‌کرد. فقط همان کلاسِ اعلان برداشته می‌شود؛
 * هشدارهای واقعیِ وردپرس، ووکامرس و درگاه‌ها می‌مانند.
 */
const STLH_AD_NOTICES = '/^(PW\\\\PWSMS\\\\Notice|Persian_Woocommerce_Notice|Elementor\\\\Core\\\\Admin\\\\Admin_Notices)::/';

add_action( 'wp_loaded', static function (): void {
	if ( ! is_admin() ) {
		return;
	}
	stlh_drop_hook( 'admin_init', '/^(PW\\\\PWSMS\\\\Notice|Persian_Woocommerce_Notice)::schedule_update_notice_cron$/' );
	if ( wp_next_scheduled( 'hourly_update_notice' ) ) {
		wp_clear_scheduled_hook( 'hourly_update_notice' );
	}
}, 0 );
add_action( 'in_admin_header', static fn() => stlh_drop_hook( 'admin_notices', STLH_AD_NOTICES ), PHP_INT_MAX );

/* کارت‌های تبلیغ و خبرخوانِ همین افزونه‌ها و ژاکت در داشبورد (خبرخوان هر بار ۳ ثانیه منتظرِ سایتِ خودش می‌ماند) */
add_action( 'wp_dashboard_setup', static function (): void {
	foreach ( $GLOBALS['wp_meta_boxes']['dashboard'] ?? [] as $ctx => $prios ) {
		foreach ( $prios as $boxes ) {
			foreach ( $boxes as $id => $box ) {
				if ( is_array( $box ) && ( preg_match( '/zhaket|persian_woocommerce|woocommerce_persian/i', $id ) || preg_match( '/ژاکت|zhaket/iu', wp_strip_all_tags( (string) $box['title'] ) ) ) ) {
					remove_meta_box( $id, 'dashboard', $ctx );
				}
			}
		}
	}
}, PHP_INT_MAX );
add_filter( 'pre_http_request', static function ( $pre, array $args, string $url ) {
	return false === $pre && is_admin() && preg_match( '#^https?://(www\.)?woocommerce\.ir/feed#', $url ) ? new WP_Error( 'stlh_skipped', 'dashboard feed skipped' ) : $pre;
}, 10, 3 );

add_action( 'admin_bar_menu', static function ( $bar ): void {
	if ( is_admin() && ! str_starts_with( (string) ( $_GET['page'] ?? '' ), 'bakala' ) ) {
		$bar->remove_node( 'bakala_whats_new' ); // بی فایلِ بالا دکمه‌اش کاری نمی‌کرد؛ در تنظیماتِ قالب هست
	}
}, 999 );

/* ۴. تپشِ پس‌زمینه: بیرون از ویرایشِ نوشته و محصول هر دو دقیقه یک بار، نه هر ۱۵ تا ۶۰ ثانیه */
add_filter( 'heartbeat_settings', static function ( array $s ): array {
	global $pagenow;
	if ( is_admin() && ! in_array( $pagenow, [ 'post.php', 'post-new.php' ], true ) ) {
		$s['interval'] = 120;
	}
	return $s;
}, 99 );

/* ۵. منوی پیشخوان: با رفتنِ موس (یا لمس) روی پیوند، صفحه‌اش از همان لحظه گرفته می‌شود تا کلیک فوری باشد. فقط پیوندِ ساده، نه «کار» */
add_action( 'admin_footer', static function (): void {
	$not = ':not([href*="action="]):not([href*="nonce"]):not([href*="update-core"]):not([href*="do="]):not([target])';
	echo '<script type="speculationrules">' . wp_json_encode( [
		'prefetch' => [ [
			'source'    => 'document',
			'where'     => [ 'selector_matches' => '#adminmenu a[href$=".php"]' . $not . ',#adminmenu a[href*=".php?"]' . $not . ',.stlh-hub a[href*="/wp-admin/"]' . $not ],
			'eagerness' => 'moderate',
		] ],
	], JSON_UNESCAPED_SLASHES ) . '</script>';
} );

/*
 * ─── ۲ دی ۱۴۰۵: پیشخوان منتظرِ سایت‌های دیگر نمی‌ماند ───
 * `/perf` ← `admin_times`: داشبورد ۴٫۰ ثانیه، ۳٫۳ ثانیه‌اش جوابِ هشت سایتِ بیرونی (بررسیِ مجوز و موجودیِ توکنِ باکالا، جایگاه، ووکامرس،
 * نسخه‌ی مرورگر/PHP، گیت‌هاب) که افزونه‌ها هر چند ساعت یک بار وسطِ باز شدنِ صفحه می‌پرسند. حالا آخرین جوابِ درستِ **همان** پرسش بی‌درنگ
 * داده می‌شود و پرسشِ تازه بعد از رسیدنِ صفحه به مدیر می‌رود (`fastcgi_finish_request`)، پس بارِ بعد جوابِ تازه هست.
 * فقط باز کردنِ صفحه (GET)، فقط همین میزبان‌ها؛ صفحه‌ی به‌روزرسانی‌ها و تنظیماتِ خودِ آن افزونه‌ها، ذخیره، ajax، cron و درگاه‌های پرداخت هرگز.
 */
const STLH_HT_HOSTS = [ 'api.github.com', 'packages.translationspress.com', 'designcore.shop', 'api.designcore.shop', 'api.wordpress.org', 'api-iran.hoomanmns.com', 'public-api.wordpress.com', 'my.elementor.com', 'my.yoast.com' ];

/** کلیدِ ذخیره‌ی یک پرسش، یا '' وقتی این پرسش مشمول نیست */
function stlh_ht_key( string $url, array $args ): string {
	$p = wp_parse_url( $url );
	if ( ! empty( $args['stream'] ) || ! in_array( strtolower( (string) ( $p['host'] ?? '' ) ), (array) apply_filters( 'stlh_ht_hosts', STLH_HT_HOSTS ), true ) || str_contains( (string) ( $p['path'] ?? '' ), 'update-check' ) ) {
		return '';
	}
	// امضای یک‌بارمصرفِ جت‌پک (زمان و عددِ تصادفی) در نشانی است و هر بار کلید را عوض می‌کرد؛ جوابش مالِ همان کاربر است
	$sig = str_ends_with( (string) $p['host'], 'wordpress.com' );
	return 'stlh_ht_' . md5( strtoupper( (string) ( $args['method'] ?? 'GET' ) ) . '|' . ( $sig ? remove_query_arg( [ 'token', 'timestamp', 'nonce', 'signature', 'body-hash' ], $url ) . '|' . get_current_user_id() : $url ) . '|' . maybe_serialize( $args['body'] ?? '' ) );
}

/** یک بازدیدِ ساده‌ی صفحه‌ی پیشخوان؟ */
function stlh_ht_page(): bool {
	global $pagenow;
	return is_admin() && ! wp_doing_ajax() && ! wp_doing_cron() && empty( $GLOBALS['stlh_ht_now'] ) && 'GET' === ( $_SERVER['REQUEST_METHOD'] ?? '' )
		&& ! isset( $_GET['_wpnonce'] ) && ! in_array( $pagenow, [ 'update-core.php', 'update.php', 'plugins.php', 'plugin-install.php', 'admin-post.php' ], true )
		&& ! preg_match( '/^(bakala|mns|litespeed|elementor|wpseo|stland-updater)/', sanitize_key( (string) ( $_GET['page'] ?? '' ) ) );
}

add_filter( 'pre_http_request', static function ( $pre, array $args, string $url ) {
	if ( false !== $pre || ! stlh_ht_page() ) {
		return $pre;
	}
	$key = stlh_ht_key( $url, $args );
	$rec = $key ? get_option( $key ) : null;
	if ( ! is_array( $rec ) || empty( $rec['r'] ) || time() - (int) $rec['t'] > 14 * DAY_IN_SECONDS ) {
		return $pre;
	}
	if ( time() - (int) $rec['t'] > 10 * MINUTE_IN_SECONDS ) {
		if ( empty( $GLOBALS['stlh_ht_todo'] ) ) {
			add_action( 'shutdown', 'stlh_ht_refresh', PHP_INT_MAX ); // این‌جا ثبت می‌شود تا بعد از ثبتِ زمانِ صفحه اجرا شود
		}
		$GLOBALS['stlh_ht_todo'][ $key ] = [ $url, $args ];
	}
	$rec['r']['headers'] = new \WpOrg\Requests\Utility\CaseInsensitiveDictionary( (array) $rec['r']['headers'] ); // همان نوعی که وردپرس می‌دهد
	return $rec['r'];
}, 50, 3 );

add_filter( 'http_response', static function ( $res, array $args, string $url ) {
	if ( ! is_array( $res ) || ! ( is_admin() || wp_doing_cron() ) || (int) wp_remote_retrieve_response_code( $res ) !== 200 || strlen( (string) $res['body'] ) > 200000 ) {
		return $res;
	}
	$key = stlh_ht_key( $url, $args );
	if ( $key ) {
		$h = $res['headers'] ?? [];
		update_option( $key, [ 't' => time(), 'r' => [ 'headers' => is_object( $h ) && method_exists( $h, 'getAll' ) ? $h->getAll() : (array) $h, 'body' => (string) $res['body'], 'response' => $res['response'], 'cookies' => [], 'filename' => null ] ], false );
		// پرسش‌هایی که هر بار متنشان عوض می‌شود جمع نشوند: فقط ۳۰ جوابِ آخر
		$idx = array_values( array_diff( (array) get_option( 'stlh_ht_index', [] ), [ $key ] ) );
		array_unshift( $idx, $key );
		foreach ( array_splice( $idx, 30 ) as $old ) {
			delete_option( (string) $old );
		}
		update_option( 'stlh_ht_index', $idx, false );
	}
	return $res;
}, 10, 3 );

/* المنتور گاهی وسطِ باز شدنِ صفحه خودِ صفحه‌ی اصلیِ سایت را می‌خواند تا «اطلاعاتِ کسب‌وکار» بسازد (~۳ ثانیه)؛ همان کار، بعد از رسیدنِ صفحه */
add_action( 'wp_loaded', static function (): void {
	if ( ! is_admin() || wp_doing_ajax() || ! function_exists( 'fastcgi_finish_request' ) ) {
		return;
	}
	$cbs = [];
	if ( stlh_drop_hook( 'admin_init', '/Webmcp_Browser_Tools::warm_business_info$/', $cbs ) && is_user_logged_in() ) {
		add_action( 'shutdown', static function () use ( $cbs ): void {
			fastcgi_finish_request();
			array_map( 'call_user_func', $cbs );
		}, PHP_INT_MAX );
	}
} );

/** بعد از رسیدنِ صفحه به مدیر، پرسش‌های کهنه دوباره پرسیده می‌شوند */
function stlh_ht_refresh(): void {
	$todo = (array) ( $GLOBALS['stlh_ht_todo'] ?? [] );
	if ( ! function_exists( 'fastcgi_finish_request' ) ) {
		array_map( 'delete_option', array_keys( $todo ) ); // نمی‌شود پشتِ صحنه پرسید ⇒ بارِ بعد مثلِ قبل مستقیم
		return;
	}
	if ( PHP_SESSION_ACTIVE === session_status() ) {
		session_write_close();
	}
	fastcgi_finish_request();
	$GLOBALS['stlh_ht_now'] = true;
	foreach ( array_slice( $todo, 0, 12, true ) as [ $url, $args ] ) {
		$args['timeout'] = min( 8, (float) ( $args['timeout'] ?? 5 ) );
		wp_remote_request( $url, $args );
	}
}
