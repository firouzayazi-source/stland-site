<?php
/**
 * کشِ صفحه روی خودِ سرور — «صفحه باید همان ثانیه‌ی اول باز شود».
 *
 * صاحب فروشگاه (مهر ۱۴۰۵): «صفحه‌ی محصولی که تا حالا باز نشده ۵–۶ ثانیه طول
 * می‌کشد.» سنجش از داخلِ سرور: سرور Apache است و کشِ صفحه‌ی LiteSpeed فقط روی لبه‌ی
 * QUIC.cloud (خارج) کار می‌کند؛ هیچ پاسخی سرآیندِ `x-litespeed-cache` نداشت و همان صفحه
 * یک دقیقه بعد از گرم کردن دوباره ۳ ثانیه ساخته شد. یعنی هر بازدیدی که به لبه‌ای
 * می‌خورد که آن صفحه را ندارد، کلِ وردپرس را از صفر اجرا می‌کرد.
 *
 * ─── چطور ───
 * • `wp-content/advanced-cache.php` (از `includes/dropin-advanced-cache.php` کپی می‌شود؛
 *   `WP_CACHE` از قبل در wp-config روشن است): پیش از بار شدنِ وردپرس، فایلِ ذخیره‌شده را
 *   می‌فرستد؛ اگر نبود، خروجیِ **نهایی** (بعد از بهینه‌سازیِ LiteSpeed) را ذخیره می‌کند.
 * • این فایل تصمیم می‌گیرد چه چیزی ذخیره شود: فقط مهمان، فقط صفحه‌های عمومی (نه سبد،
 *   پرداخت، حساب، جستجو، ۴۰۴، پیش‌نمایش)؛ و صفحه‌ای که کوکی بگذارد هرگز.
 * • هر تغییری که کشِ بخش‌ها را پاک می‌کند (محصول، موجودی، دسته، تنظیمات — `stlh_cache_flush`)
 *   و هر ذخیره‌ی برگه/مقاله/منو/تنظیماتِ قالب، کلِ کش را پاک می‌کند؛ گرم‌کن (`warm.php`)
 *   ۲۰ ثانیه بعد صفحه‌ها را دوباره می‌سازد. عمرِ هر فایل حداکثر ۱۰ ساعت (nonceها معتبر بمانند).
 * ⛔ advanced-cache.phpِ کسِ دیگری را هرگز بازنویسی نمی‌کند. کلیدِ «کشِ صفحه» در تنظیمات
 *    خاموشش می‌کند (فایل برداشته و کش پاک می‌شود).
 */

defined( 'ABSPATH' ) || exit;

const STLH_PC_MARK = 'STLH-PAGE-CACHE';

function stlh_pc_dir(): string {
	return WP_CONTENT_DIR . '/cache/stlh-page/';
}

/**
 * وب‌سرورِ LiteSpeed دارد؟ آن‌وقت کشِ خودِ سرور (LSCache) پیش از PHP جواب می‌دهد و از این
 * کش سریع‌تر است؛ دو کشِ روی هم فقط پاک‌کردن را پیچیده می‌کند. انتقال به پارس‌پک (مهر ۱۴۰۵).
 */
function stlh_pc_lsws(): bool {
	/*
	 * ⛔ فقط SERVER_SOFTWARE. هاستِ نت‌افراز هم X-LSCACHE می‌فرستد (LSAPI پشتِ Apache) ولی
	 *    کشِ سرورش کار نمی‌کند؛ ۱.۴۵ با همان نشانه کشِ صفحه‌ی سایتِ زنده را خاموش کرد.
	 */
	$sw = (string) ( $_SERVER['SERVER_SOFTWARE'] ?? '' );
	return stripos( $sw, 'litespeed' ) !== false;
}

function stlh_pc_on(): bool {
	return '1' === (string) stlh_opt( 'page_cache' ) && ! stlh_pc_lsws();
}

/** وضعیتِ فعلیِ advanced-cache.php: ours | foreign | none */
function stlh_pc_dropin_state(): string {
	$f = WP_CONTENT_DIR . '/advanced-cache.php';
	if ( ! is_file( $f ) ) {
		return 'none';
	}
	return str_contains( (string) file_get_contents( $f, false, null, 0, 400 ), STLH_PC_MARK ) ? 'ours' : 'foreign';
}

/** نصب/به‌روزرسانی یا برداشتنِ فایل‌ها مطابقِ کلید؛ یک بار برای هر نسخه یا تغییرِ کلید */
function stlh_pc_sync( bool $force = false ): array {
	$want  = stlh_pc_on() && defined( 'WP_CACHE' ) && WP_CACHE;
	$stamp = STLH_VER . '|' . ( $want ? 1 : 0 );
	if ( ! $force && get_option( 'stlh_pc_state' ) === $stamp ) {
		return [ 'skipped' => true ];
	}
	$state = stlh_pc_dropin_state();
	$dest  = WP_CONTENT_DIR . '/advanced-cache.php';
	$out   = [ 'want' => $want, 'before' => $state ];
	if ( $want ) {
		if ( 'foreign' !== $state ) {
			wp_mkdir_p( stlh_pc_dir() );
			$ok = @copy( STLH_DIR . 'includes/dropin-advanced-cache.php', $dest . '.tmp' ) && @rename( $dest . '.tmp', $dest );
			$out['installed'] = $ok;
			if ( $ok ) {
				@file_put_contents( stlh_pc_dir() . '.on', '1' );
				@file_put_contents( stlh_pc_dir() . '.htaccess', "Require all denied\nDeny from all\n" );
				@file_put_contents( stlh_pc_dir() . 'index.html', '' );
			}
		}
	} else {
		@unlink( stlh_pc_dir() . '.on' );
		if ( 'ours' === $state ) {
			@unlink( $dest );
		}
		stlh_pc_purge();
	}
	stlh_pc_purge();
	$out['after'] = stlh_pc_dropin_state();
	update_option( 'stlh_pc_state', $stamp, true );
	update_option( 'stlh_pc_install', $out + [ 'at' => gmdate( 'c' ) ], false );
	return $out;
}
add_action( 'init', static fn() => stlh_pc_sync(), 5 );

/** کلِ کشِ صفحه را پاک می‌کند (فقط فایل‌های html خودمان) */
function stlh_pc_purge(): int {
	$n = 0;
	foreach ( (array) glob( stlh_pc_dir() . '*.html' ) as $f ) {
		if ( 'index.html' !== basename( (string) $f ) && @unlink( (string) $f ) ) {
			$n++;
		}
	}
	// هر پاک شدن (به‌روزرسانیِ افزونه، ذخیره‌ی برگه، تنظیمات…) = همه‌ی صفحه‌ها دوباره ساخته شوند؛
	// وگرنه اولین مشتریِ هر صفحه ساختِ سرد را می‌دید (روی سایتِ زنده تا ۳۰ ثانیه از راهِ CDN)
	if ( $n && function_exists( 'stlh_warm_queue' ) && did_action( 'init' ) ) {
		stlh_warm_queue( stlh_warm_all_urls() );
	}
	return $n;
}

/** نام‌های فایلِ یک نشانی (هر دو طرح × گوشی/دسکتاپ) — همان کلیدِ advanced-cache */
function stlh_pc_files_for( string $url ): array {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$path = rawurldecode( (string) ( wp_parse_url( $url, PHP_URL_PATH ) ?: '/' ) );
	$pre  = preg_match( '#^/product/#i', $path ) ? 'p-' : 'l-';
	$out  = [];
	foreach ( [ 'https', 'http' ] as $scheme ) {
		foreach ( [ '-m', '-d' ] as $dev ) {
			$out[] = stlh_pc_dir() . $pre . md5( $scheme . '://' . $host . $path ) . $dev . '.html';
		}
	}
	return $out;
}

/**
 * فهرست‌ها پاک شوند (صفحه‌ی اصلی، فروشگاه، دسته‌ها، برگه‌ها — هر چه صفحه‌ی محصول نیست)؛
 * صفحه‌های محصول می‌مانند. این برای هر تغییرِ موجودی/قیمت/دسته/تنظیماتِ صفحه‌ی اصلی است:
 * پیش از این هر ارسال از حسابداری **همه‌ی** صفحه‌ها را پاک می‌کرد و صفحه‌ی محصولی که
 * مشتری باز می‌کرد تا رسیدنِ گرم‌کن سرد بود.
 */
function stlh_pc_purge_listings(): int {
	/*
	 * مقاله‌ها قیمت و موجودی ندارند (جز نشانی‌های `stlh_live_urls`) و می‌مانند. ۲ دی ۱۴۰۵: Novo هر چند دقیقه کالا
	 * می‌فرستد و هر بار همه‌ی مقاله‌ها — ورودیِ گوگل — هم سرد می‌شدند (۱۱۰ صفحه‌ی آماده ← ۴۷).
	 */
	static $keep = null;
	if ( null === $keep ) {
		$keep = [];
		$live = array_map( 'untrailingslashit', array_map( 'strval', (array) apply_filters( 'stlh_live_urls', [] ) ) );
		foreach ( get_posts( [ 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 200, 'fields' => 'ids' ] ) as $id ) {
			$link = (string) get_permalink( $id );
			if ( ! in_array( untrailingslashit( $link ), $live, true ) ) {
				$keep += array_fill_keys( stlh_pc_files_for( $link ), 1 );
			}
		}
		// صفحه‌های «نرم‌افزارها» هم قیمت و موجودیِ کالا ندارند
		if ( function_exists( 'stlh_soft_all' ) && '1' === stlh_soft_opt( 'live' ) ) {
			$keep += array_fill_keys( stlh_pc_files_for( home_url( '/software/' ) ), 1 );
			foreach ( stlh_soft_all() as $p ) {
				$keep += array_fill_keys( stlh_pc_files_for( home_url( '/software/' . $p->post_name . '/' ) ), 1 );
			}
		}
	}
	$n = 0;
	foreach ( (array) glob( stlh_pc_dir() . 'l-*.html' ) as $f ) {
		if ( ! isset( $keep[ $f ] ) ) {
			$n += (int) @unlink( (string) $f );
		}
	}
	if ( function_exists( 'stlh_warm_queue' ) && did_action( 'init' ) ) {
		stlh_warm_queue( stlh_warm_listing_urls() );
	}
	return $n;
}

/** یک محصول: صفحه‌ی خودش + فهرست‌ها */
function stlh_pc_purge_product( $product ): void {
	$id = is_object( $product ) && method_exists( $product, 'get_id' ) ? (int) $product->get_id() : (int) $product;
	if ( $id && 'product_variation' === get_post_type( $id ) ) {
		$id = (int) wp_get_post_parent_id( $id );
	}
	if ( ! $id ) {
		return;
	}
	$link = get_permalink( $id );
	if ( $link ) {
		foreach ( stlh_pc_files_for( $link ) as $f ) {
			@unlink( $f );
		}
	}
	stlh_pc_purge_listings();
	if ( function_exists( 'stlh_warm_queue' ) && did_action( 'init' ) && $link && 'publish' === get_post_status( $id ) ) {
		stlh_warm_queue( [ $link ] );
	}
}
foreach ( [ 'woocommerce_new_product', 'woocommerce_update_product', 'woocommerce_delete_product', 'woocommerce_trash_product', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock', 'woocommerce_product_set_stock_status', 'woocommerce_variation_set_stock_status' ] as $stlh_h ) {
	add_action( $stlh_h, 'stlh_pc_purge_product', 99, 1 );
}
unset( $stlh_h );

/* ─── چه چیزی ذخیره شود ─── */
add_action( 'template_redirect', static function (): void {
	if ( empty( $GLOBALS['stlh_pc'] ) ) {
		return; // advanced-cache این درخواست را از اول مناسب ندانست
	}
	$ok = stlh_pc_on()
		&& ! is_user_logged_in()
		&& ! is_admin()
		&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		&& ! wp_doing_ajax()
		&& ! is_404() && ! is_search() && ! is_feed() && ! is_preview() && ! is_trackback() && ! is_robots()
		&& ! post_password_required()
		&& ! ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) )
		&& ! ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url() )
		&& ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->session->has_session() );
	$GLOBALS['stlh_pc']['store'] = $ok;
	if ( $ok ) {
		header( 'X-STLH-Cache: miss' );
	}
}, PHP_INT_MAX );

/* ─── چه چیزی کش را پاک می‌کند ─── */
add_action( 'stlh_cache_flushed', 'stlh_pc_purge_listings' );
add_action( 'litespeed_purge_all', 'stlh_pc_purge' );
add_action( 'litespeed_purged_all', 'stlh_pc_purge' );
add_action( 'save_post', static function ( $id, $post ): void {
	if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || 'auto-draft' === $post->post_status ) {
		return;
	}
	if ( in_array( $post->post_type, [ 'product', 'product_variation', 'stlh_soft' ], true ) ) {
		return; // محصول: فقط خودش و فهرست‌ها (stlh_pc_purge_product)؛ نرم‌افزارها: `stlh_soft_purge`
	}
	if ( is_post_type_viewable( $post->post_type ) || 'wp_template' === $post->post_type || 'elementor_library' === $post->post_type ) {
		stlh_pc_purge();
		if ( function_exists( 'stlh_warm_queue' ) ) {
			stlh_warm_queue( stlh_warm_base() );
		}
	}
}, 99, 2 );
foreach ( [ 'deleted_post', 'trashed_post', 'wp_update_nav_menu', 'switch_theme', 'customize_save_after', 'update_option_bakala_options', 'update_option_sidebars_widgets', 'comment_post', 'transition_comment_status', 'upgrader_process_complete', 'activated_plugin', 'deactivated_plugin', 'woocommerce_settings_saved' ] as $stlh_h ) {
	add_action( $stlh_h, 'stlh_pc_purge', 99, 0 );
}
unset( $stlh_h );

/* برداشتنِ advanced-cache اگر افزونه غیرفعال شد — وگرنه کشِ کهنه بی‌صاحب می‌ماند */
register_deactivation_hook( STLH_DIR . 'stland-home.php', static function (): void {
	@unlink( stlh_pc_dir() . '.on' );
	if ( 'ours' === stlh_pc_dropin_state() ) {
		@unlink( WP_CONTENT_DIR . '/advanced-cache.php' );
	}
	stlh_pc_purge();
	delete_option( 'stlh_pc_state' );
} );

/** برای /perf */
function stlh_pc_report(): array {
	$files = (array) glob( stlh_pc_dir() . '*.html' );
	$files = array_filter( $files, static fn( $f ) => 'index.html' !== basename( (string) $f ) );
	return [
		'on'      => stlh_pc_on(),
		'wp_cache' => defined( 'WP_CACHE' ) && WP_CACHE,
		'dropin'  => stlh_pc_dropin_state(),
		'flag'    => is_file( stlh_pc_dir() . '.on' ),
		'pages'   => count( $files ),
		'kb'      => (int) round( array_sum( array_map( 'filesize', $files ) ) / 1024 ),
		'install' => get_option( 'stlh_pc_install', null ),
		'why_not' => is_file( stlh_pc_dir() . '.why' ) ? array_slice( (array) file( stlh_pc_dir() . '.why', FILE_IGNORE_NEW_LINES ), -25 ) : [],
		'files'   => array_map( static fn( $f ) => basename( (string) $f ) . ' ' . gmdate( 'H:i:s', (int) filemtime( (string) $f ) ), array_slice( array_values( $files ), 0, 60 ) ),
	];
}

/*
 * ─── «۴۰۴ِ ایستا» در .htaccess (روزِ جابه‌جایی به پارس‌پک، مهر ۱۴۰۵) ───
 * فایلِ جاافتاده‌ی `wp-content` (مثلاً `uploads/product-placeholder-1.png`) وردپرس را کامل بالا
 * می‌آورد تا صفحه‌ی ۴۰۴ بسازد؛ همان صفحه دوباره آن عکس را از خودِ سایت می‌خواست ⇒ چرخه‌ی
 * بی‌پایان، ۲۲۶ درخواستِ هم‌زمان، CPU و رمِ ۱۰۰٪. روی نت‌افراز drop-inِ ما همین ۴۰۴ را بی‌وردپرس
 * می‌داد؛ روی LiteSpeedِ واقعی drop-in نیست، پس قاعده باید در .htaccess و **پیش از** قاعده‌های
 * وردپرس باشد (insert_with_markers آن را ته فایل می‌گذاشت که بی‌اثر است).
 * webp/avif بیرون‌اند: افزونه‌ی webp ممکن است نبودشان را خودش جواب دهد.
 */
const STLH_STATIC404_MARK = 'STLH static 404';

function stlh_static404_block(): string {
	return '# BEGIN ' . STLH_STATIC404_MARK . "\n<IfModule mod_rewrite.c>\nRewriteEngine On\n"
		. "RewriteCond %{REQUEST_URI} ^/wp-content/.+\\.(jpe?g|png|gif|svg|ico|css|js|woff2?|ttf|eot|map)$ [NC]\n"
		. "RewriteCond %{REQUEST_FILENAME} !-f\nRewriteRule .* - [R=404,L]\n</IfModule>\n# END " . STLH_STATIC404_MARK . "\n";
}

/** اگر بلوک نیست، اولِ .htaccess می‌گذارد؛ نتیجه در گزینه‌ی `stlh_static404` */
function stlh_static404_ensure(): string {
	$file = ABSPATH . '.htaccess';
	if ( ! is_file( $file ) || ! is_writable( $file ) ) {
		return 'no-file';
	}
	$txt = (string) file_get_contents( $file );
	if ( str_contains( $txt, '# BEGIN ' . STLH_STATIC404_MARK ) ) {
		return 'present';
	}
	return false !== file_put_contents( $file, stlh_static404_block() . $txt, LOCK_EX ) ? 'added' : 'write-failed';
}

/*
 * ─── xmlrpc.php بسته (۲۱ مهر ۱۴۰۵) ───
 * رباتِ حدسِ رمز `POST /xmlrpc.php` می‌زد (در `/perf` → `inflight` دیده شد)؛ هر بار وردپرسِ کامل بالا
 * می‌آید. سایت از آن استفاده نمی‌کند (نه اپِ وردپرس، نه Jetpack، نه pingback) — حسابداری REST می‌زند.
 * `Deny` پیش از PHP جواب می‌دهد؛ LiteSpeed هر دو نحو را می‌فهمد.
 */
const STLH_XMLRPC_MARK = 'STLH xmlrpc';

function stlh_xmlrpc_block(): string {
	return '# BEGIN ' . STLH_XMLRPC_MARK . "\n<Files \"xmlrpc.php\">\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
		. "<IfModule !mod_authz_core.c>\nOrder Allow,Deny\nDeny from all\n</IfModule>\n</Files>\n# END " . STLH_XMLRPC_MARK . "\n";
}

function stlh_xmlrpc_ensure(): string {
	$file = ABSPATH . '.htaccess';
	if ( ! is_file( $file ) || ! is_writable( $file ) ) {
		return 'no-file';
	}
	$txt = (string) file_get_contents( $file );
	if ( str_contains( $txt, '# BEGIN ' . STLH_XMLRPC_MARK ) ) {
		return 'present';
	}
	return false !== file_put_contents( $file, stlh_xmlrpc_block() . $txt, LOCK_EX ) ? 'added' : 'write-failed';
}

add_filter( 'xmlrpc_enabled', '__return_false' );

add_action( 'init', static function (): void {
	if ( ! stlh_pc_lsws() || get_transient( 'stlh_static404_checked' ) ) {
		return;
	}
	set_transient( 'stlh_static404_checked', 1, HOUR_IN_SECONDS );
	update_option( 'stlh_static404', [ 'at' => gmdate( 'c' ), 'result' => stlh_static404_ensure(), 'xmlrpc' => stlh_xmlrpc_ensure() ], false );
}, 99 );
