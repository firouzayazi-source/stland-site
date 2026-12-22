<?php
/**
 * کش بخش‌های صفحه اصلی.
 *
 * هر بخش (ردیف محصولات، گروه لوازم جانبی، مقالات…) چند کوئری سنگین
 * ووکامرس می‌زند؛ روی هاست اشتراکی این یعنی صفحه‌ی اصلی دیر شروع می‌شود.
 * پس HTML هر بخش در transient می‌نشیند.
 *
 * ⛔ کهنه نشدن مهم‌تر از سرعت است: قیمت و موجودی را حسابداری مدام عوض
 *    می‌کند و گوشیِ فروخته‌شده نباید روی صفحه اصلی بماند. پس به‌جای حدس
 *    زدن زمان انقضا، هر تغییری در محصول، دسته، مقاله یا تنظیمات یک «نسل»
 *    تازه می‌سازد و همه‌ی کلیدهای قبلی بی‌اعتبار می‌شوند. انقضای ۶ ساعته
 *    فقط تورِ ایمنی است (مثلاً حراجِ زمان‌دار).
 */
defined( 'ABSPATH' ) || exit;

const STLH_CACHE_TTL = 6 * HOUR_IN_SECONDS;

function stlh_cache_gen(): int {
	return (int) get_option( 'stlh_cache_gen', 1 );
}

function stlh_cache_flush(): void {
	// ⛔ autoload نه: نوشتنِ گزینه‌ی autoload کلِ «alloptions»ِ همین درخواست را در Redis می‌نشاند و تنظیمی را که درخواستِ دیگری
	// هم‌زمان عوض کرده بود به مقدارِ قبلی برمی‌گرداند (۲ دی ۱۴۰۵: نوارِ اعتماد از پایگاه داده رفته بود ولی در سایت مانده بود)
	update_option( 'stlh_cache_gen', stlh_cache_gen() + 1, false );
	/*
	 * کشِ صفحه‌ی LiteSpeed (مهر ۱۴۰۵): کلِ HTMLِ صفحه‌ی اصلی را نگه می‌دارد و از نسلِ
	 * ما خبر ندارد؛ بی این، گوشیِ فروخته‌شده یا تنظیمِ تازه تا انقضای کش روی صفحه‌ی
	 * اصلی می‌ماند. بی‌افزونه این هوک کاری نمی‌کند؛ LiteSpeed تکرار در یک درخواست را یکی می‌کند.
	 */
	do_action( 'litespeed_purge_url', home_url( '/' ) );
	// برگه‌ها و مقاله‌هایی که فهرستِ زنده‌ی کالا دارند (مثلِ پستِ جمعه سیاه با [stl_sale]؛ ۲ آذر ۱۴۰۵)
	foreach ( (array) apply_filters( 'stlh_live_urls', [] ) as $url ) {
		do_action( 'litespeed_purge_url', $url );
	}
	// گرم کردنِ دوباره (includes/warm.php) — چند ثانیه بعد، نه همین حالا
	do_action( 'stlh_cache_flushed' );
}

function stlh_cache_off(): bool {
	return is_customize_preview() || isset( $_GET['elementor-preview'] ) || isset( $_GET['stlh_nocache'] );
}

/** خروجیِ $render را با کلید $key کش می‌کند */
function stlh_cached( string $key, callable $render ): string {
	if ( stlh_cache_off() ) {
		return (string) $render();
	}
	$tkey = 'stlh_' . md5( $key . '|' . stlh_cache_gen() . '|' . STLH_VER . '|' . get_locale() );
	$html = get_transient( $tkey );
	if ( is_string( $html ) ) {
		return $html;
	}
	$html = (string) $render();
	set_transient( $tkey, $html, STLH_CACHE_TTL );
	return $html;
}

// ─── هر چیزی که روی صفحه اصلی دیده می‌شود، نسل را عوض می‌کند ───
foreach ( [
	'woocommerce_new_product',
	'woocommerce_update_product',
	'woocommerce_delete_product',
	'woocommerce_trash_product',
	'woocommerce_product_set_stock',
	'woocommerce_variation_set_stock',
	'woocommerce_product_set_stock_status',
	'woocommerce_variation_set_stock_status',
	'created_product_cat',
	'edited_product_cat',
	'delete_product_cat',
	'update_option_' . STLH_OPT,
	'update_option_woocommerce_hide_out_of_stock_items',
	'update_option_default_product_cat',
] as $hook ) {
	add_action( $hook, 'stlh_cache_flush', 10, 0 );
}

// ترتیبِ دسته‌ها (`order`) — کشیدن در وردپرس یا `menu_order` از حسابداری — فقط متای ترم است
foreach ( [ 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ] as $hook ) {
	add_action( $hook, static function ( $mid, $term_id, string $key ): void {
		if ( 'order' === $key ) {
			stlh_cache_flush();
		}
	}, 10, 3 );
}

// مقاله یا محصولی منتشر، پیش‌نویس یا حذف شد
add_action( 'transition_post_status', function ( string $new, string $old, WP_Post $post ): void {
	if ( in_array( $post->post_type, [ 'post', 'product' ], true ) && ( 'publish' === $new || 'publish' === $old ) ) {
		stlh_cache_flush();
	}
}, 10, 3 );
add_action( 'save_post_post', 'stlh_cache_flush', 10, 0 );

/*
 * پاک کردنِ کشِ LiteSpeed از درونِ کارِ زمان‌بندی‌شده بی‌اثر است (۱۷ آبان ۱۴۰۵): `wp-cron.php` جوابِ HTTP را پیش از اجرای کارها
 * می‌فرستد و سرآیندِ `X-LiteSpeed-Purge` دیگر به سرور نمی‌رسد. صفحه‌ی محصول بعد از دو انتشار و تایمرِ تخفیف هنوز نسخه‌ی پیش از
 * همه‌شان را از کش می‌داد. پس هر «پاک کردنِ کل» در کارِ زمان‌بندی‌شده (به‌روزرسانِ خودکار، تایمر، …) یادداشت می‌شود و نخستین
 * درخواستِ عادیِ بعدی که PHP را اجرا می‌کند (پیشخوان، سبدِ خرید، `wc-ajax`، صفحه‌ای که در کش نیست) همان را دوباره می‌فرستد.
 */
add_action( 'litespeed_purge_all', static function (): void {
	if ( wp_doing_cron() ) {
		update_option( 'stlh_purge_pending', time(), false );
	}
}, 1 );
add_action( 'init', static function (): void {
	if ( wp_doing_cron() ) {
		return;
	}
	// یک بار: همین نسخه هم در کارِ زمان‌بندی‌شده نصب می‌شود و کدِ قبلی این یادداشت را نداشت — صفحه‌های کهنه‌ی تا امروز پاک شوند
	if ( '1' !== get_option( 'stlh_purge_once_1822' ) ) {
		update_option( 'stlh_purge_once_1822', '1', false );
		update_option( 'stlh_purge_pending', time(), false );
	}
	if ( ! get_option( 'stlh_purge_pending' ) ) {
		return;
	}
	delete_option( 'stlh_purge_pending' );
	do_action( 'litespeed_purge_all' );
	update_option( 'stlh_purge_replayed', gmdate( 'c' ), false );
}, 99 );

/* ─── تنظیماتِ ما بیرون از «alloptions»، و درست‌کردنِ خودکار اگر حافظه‌ی موقت از پایگاه داده عقب ماند ─── */
function stlh_opts_heal(): bool {
	global $wpdb;
	$healed = false;
	foreach ( [ STLH_OPT, 'stlh_cache_gen' ] as $name ) {
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT option_value, autoload FROM {$wpdb->options} WHERE option_name = %s", $name ) );
		if ( ! $row ) {
			continue;
		}
		if ( ! in_array( $row->autoload, [ 'no', 'off', 'auto-off' ], true ) ) {
			$wpdb->update( $wpdb->options, [ 'autoload' => 'off' ], [ 'option_name' => $name ] );
			$healed = true;
		}
		$all = wp_load_alloptions();
		if ( isset( $all[ $name ] ) || (string) maybe_serialize( get_option( $name ) ) !== (string) $row->option_value ) {
			$healed = true;
		}
		if ( $healed ) {
			wp_cache_delete( $name, 'options' );
		}
	}
	if ( $healed ) {
		wp_cache_delete( 'alloptions', 'options' );
		stlh_cache_flush();
		if ( function_exists( 'stlh_pc_purge' ) ) {
			stlh_pc_purge();
		}
	}
	return $healed;
}
// هر اجرای cronِ سرور (هر یکی دو دقیقه) و یک بار بعد از هر نسخه؛ دو پرسشِ سبک
add_action( 'wp_loaded', static function (): void {
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || 'cli' === PHP_SAPI || wp_doing_cron() || STLH_VER !== get_option( 'stlh_heal_ver' ) ) {
		if ( STLH_VER !== get_option( 'stlh_heal_ver' ) ) {
			update_option( 'stlh_heal_ver', STLH_VER, false );
		}
		stlh_opts_heal();
	}
}, 5 );
