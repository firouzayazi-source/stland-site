<?php
/**
 * سرعت — رژیمِ فایل‌ها در صفحه‌های فروشگاه، و سبک کردنِ هر درخواست.
 *
 * صاحب فروشگاه (مهر ۱۴۰۵): «تمام زورت را بزن سرعتِ سایت در بالاترین سطح باشد.»
 * اندازه‌گیری با مرورگرِ واقعی: قالبِ باکالا در **هر** صفحه ۳۰ فایلِ CSS و ۳۵
 * فایلِ JS می‌فرستد، از جمله چیزهایی که آن صفحه اصلاً ندارد — آیکن‌فونتِ
 * المنتور (۳۵۴ کیلوبایت برای صفر آیکن)، دو تقویمِ شمسی، اسلایدرِ قیمت، کیف پول،
 * استوری، شمارش‌معکوس، select2 و… روی گوشی همین‌ها چند ثانیه صفحه‌ی سفید است.
 *
 * ─── قاعده ───
 * هر صفحه فقط چیزی را می‌گیرد که روی همان صفحه استفاده می‌شود. فهرست‌ها از
 * بررسیِ markupِ واقعیِ هر صفحه درآمده‌اند (نه حدس) و پیش از انتشار با مسدود
 * کردنِ همین فایل‌ها در مرورگر سنجیده شده‌اند: بی‌خطای JS، جستجو و افزودن به
 * سبد سالم، عکسِ صفحه یکسان. سبد، پرداخت و حساب دست نمی‌خورند.
 *
 * ⛔ `wp_dequeue_*` کافی نیست: اگر فایلِ دیگری یکی از این‌ها را «وابستگی» اعلام
 *    کرده باشد، وردپرس باز هم چاپش می‌کند. پس تگِ خروجی هم خالی می‌شود
 *    (`style_loader_tag`/`script_loader_tag`). و `wp_deregister` هرگز — وابسته‌هایش
 *    هم می‌پرند.
 * ⛔ یک کلید در تنظیمات («رژیمِ فایل‌ها») خاموشش می‌کند؛ اگر چیزی شکست، اول آن.
 */

defined( 'ABSPATH' ) || exit;

/** چه چیزی در کدام صفحه لازم نیست — کلید: دسته‌ی صفحه، مقدار: [css => [...], js => [...]] */
function stlh_diet_lists(): array {
	// در هیچ صفحه‌ی فروشگاهی استفاده نمی‌شود (markup هیچ‌کدام را صدا نمی‌زند)
	$never_css = [ 'mega-theme-icon', 'pDate-style', 'bakala-story-style', 'bakala-wallet-frontend' ];
	// ۵ آبان ۱۴۰۵: `megatheme-font` (پوشه‌ی megatheme در المنتور پرو) با `@import` فایلِ ۱۴۴ کیلوبایتیِ ۷۹۲ قلمِ تجاری را
	// می‌آورد (انجمن، آریا، دانا، پیدا…) که هیچ‌جا به کار نمی‌روند؛ قلمِ سایت IRANYekanX از `custom-elementor-editor-font` می‌آید
	// و می‌ماند. `bk-gsap-style` فقط کلاس‌های `bk-gsap-*`/`lenis` است که GSAP و Lenisشان پایین‌تر کنار رفته‌اند. هر دو با
	// مسدود کردن در مرورگر (`?LSCWP_CTRL=before_optm`) روی صفحه‌ی اصلی، محصول و دسته در گوشی آزموده شد: بی خطا، بی فرقِ ظاهر.
	$never_css = array_merge( $never_css, [ 'megatheme-font', 'bk-gsap-style' ] );
	// vanilla-tilt می‌ماند: قالب روی دسکتاپ `VanillaTilt` را همه‌جا صدا می‌زند
	$never_js  = [ 'pDate', 'pDatepicker', 'pDatepickerLoader', 'bakala-story-script', 'bakala-wallet-frontend', 'jquery-flipclock', 'jquery-lif', 'matrix-wolfoffer-countdown', 'matrix-wolfoffer-easing', 'flipdown' ];
	// GSAP + Lenis (~۲۴۵ کیلوبایت، ۵ فایل): فقط اسکرولِ نرم، نوارِ پیشرفتِ اسکرول و «دکمه‌ی مغناطیسی». هر
	// ارجاعِ قالب به آن‌ها محافظت‌شده است (`typeof gsap`، `window.bkLenis &&`) — بی‌آن‌ها اسکرولِ عادیِ
	// مرورگر می‌ماند که روی گوشی روان‌تر است. در صفحه‌ی اصلی، محصول (کامپیوتر و گوشی) بی خطا دیده شد (۲۲ مهر ۱۴۰۵).
	$never_js  = array_merge( $never_js, [ 'gsap-core', 'gsap-scroll-trigger', 'gsap-draggable', 'lenis-smooth-scroll', 'bk-gsap-init' ] );
	// صفحه‌ی اصلی (قالبِ خودِ افزونه): نه المنتور، نه اسلایدر، نه فیلتر، نه فرم
	$front_css = [ 'elementor-frontend', 'elementor-post-42615', 'elementor-post-12643', 'nouislider', 'slick.css', 'slick.theme', 'select2', 'swatches-and-photos', 'jcaa-core', 'persian-datepicker' ];
	// flickity می‌ماند: general.jsِ قالب روی صفحه‌ی اصلی `$.fn.flickity` را صدا می‌زند و بی‌آن خطا می‌دهد
	$front_js  = [ 'elementor-frontend', 'elementor-frontend-modules', 'elementor-webpack-runtime', 'nouislider', 'slick.min.js', 'my_loadmore', 'bakala-select2', 'swatches-and-photos', 'jcaa-product', 'tippy', 'popper', 'persian-datepicker' ];
	// صفحه‌ی محصول: فیلترِ قیمت و «بیشتر بارگذاری کن» ندارد. المنتور می‌ماند — کاروسلِ
	// «محصولات مرتبط» از Swiperِ داخلِ المنتور (CSS و JS) استفاده می‌کند؛ بی‌آن کارت‌ها له می‌شوند.
	$product_css = [ 'nouislider', 'persian-datepicker', 'slick.css', 'slick.theme', 'select2' ];
	// تقویمِ شمسیِ قالب (`jalaliDatepicker`) فقط در فروشگاه صدا زده می‌شود، پس آنجا می‌ماند.
	// slick فقط اگر `.slick_carousel` باشد و select2 فقط برای `.bakala_serach_field` صدا زده می‌شوند (general.js) —
	// هیچ‌کدام در صفحه‌ی محصول نیست. flipclock و فایل‌های متغیر در `stlh_diet_current` شرطی‌اند.
	$product_js  = [ 'nouislider', 'my_loadmore', 'tippy', 'persian-datepicker', 'slick.min.js', 'bakala-select2', 'flipclock', 'swatches-and-photos', 'wc-add-to-cart-variation' ];
	// ۳ آذر ۱۴۰۵: CSSِ بلوک‌های ویرایشگر (`wp-block-library`، ~۱۴۰ کیلوبایت) در محصول و دسته هیچ بلوکی را نمی‌آراید (توضیحِ
	// محصول از کادرهای قالب است). با مسدود کردن در مرورگرِ آزمون (`?LSCWP_CTRL=before_optm`، گوشی) روی گوشیِ ۱۴ پرو و دسته‌ی
	// آیفون: عکسِ کاملِ صفحه همان (جز ثانیه‌شمار) و بی خطای تازه. در مقاله‌ها می‌ماند — متنشان بلوکی است.
	$product_css[] = 'wp-block-library';
	// فروشگاه/دسته/جستجو: فیلترِ قیمت و «بیشتر» لازم است؛ المنتور نه
	$shop_css = [ 'elementor-frontend', 'elementor-post-12643', 'wp-block-library' ];
	$shop_js  = [ 'elementor-frontend', 'elementor-frontend-modules', 'elementor-webpack-runtime' ];
	// مقاله‌ی وبلاگ (روزِ ۲۸ برنامه‌ی محتوا، ۲۵ آبان ۱۴۰۵): تا حالا هیچ رژیمی نداشت و GSAP/Lenis (~۲۴۵ کیلوبایت) و select2
	// (۷۷ کیلوبایت) را هم می‌گرفت. با مسدود کردنشان در مرورگرِ آزمون روی «۱۲ کار برای عمر باتری» در گوشی: بی خطای JS و
	// عکسِ صفحه همان. Swiper (کاروسلِ مقاله‌های مرتبط) و sweetalert (پنجره‌ی سبد) می‌مانند.
	$post_js = [ 'bakala-select2' ];
	return [
		'post'    => [ 'css' => $never_css, 'js' => array_merge( $never_js, $post_js ) ],
		'front'   => [ 'css' => array_merge( $never_css, $front_css ), 'js' => array_merge( $never_js, $front_js ) ],
		'product' => [ 'css' => array_merge( $never_css, $product_css ), 'js' => array_merge( $never_js, $product_js ) ],
		'shop'    => [ 'css' => array_merge( $never_css, $shop_css ), 'js' => array_merge( $never_js, $shop_js ) ],
	];
}

/** این درخواست کدام دسته است؟ null یعنی دست نزن (سبد، پرداخت، حساب، برگه‌ها…) */
function stlh_diet_context(): ?string {
	if ( is_admin() || is_customize_preview() || isset( $_GET['elementor-preview'] ) || is_user_logged_in() && isset( $_GET['stlh_nodiet'] ) ) {
		return null;
	}
	if ( is_front_page() && '1' === stlh_opt( 'takeover' ) ) {
		return 'front';
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		return 'product';
	}
	if ( is_singular( 'post' ) || ( function_exists( 'stlh_soft_page' ) && stlh_soft_page() ) ) {
		return 'post';
	}
	if ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) || ( is_search() && 'product' === ( $_GET['post_type'] ?? '' ) ) ) {
		return 'shop';
	}
	return null;
}

function stlh_diet_on(): bool {
	return '1' === (string) stlh_opt( 'speed_diet' );
}

/** فهرستِ همین درخواست؛ یک بار حساب می‌شود */
function stlh_diet_current(): array {
	static $cur = null;
	if ( null !== $cur ) {
		return $cur;
	}
	$ctx = stlh_diet_on() ? stlh_diet_context() : null;
	$cur = $ctx ? stlh_diet_lists()[ $ctx ] : [ 'css' => [], 'js' => [] ];
	if ( 'product' === $ctx ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;
		$keep    = [];
		// محصولِ متغیر (رنگ/حافظه) به فرمِ انتخاب و نمونه‌رنگ‌ها نیاز دارد
		if ( ! $product || ! $product->is_type( 'simple' ) ) {
			$keep = [ 'swatches-and-photos', 'wc-add-to-cart-variation' ];
		}
		// شمارشِ معکوسِ «فروش ویژه» فقط وقتی پایانِ تخفیف زمان‌دار است
		if ( ! $product || $product->get_date_on_sale_to() ) {
			$keep[] = 'flipclock';
		}
		$cur['js'] = array_values( array_diff( $cur['js'], $keep ) );
	}
	return $cur;
}

add_action( 'wp_enqueue_scripts', static function (): void {
	$d = stlh_diet_current();
	foreach ( $d['css'] as $h ) {
		wp_dequeue_style( $h );
	}
	foreach ( $d['js'] as $h ) {
		wp_dequeue_script( $h );
	}
}, 999 );

add_filter( 'style_loader_tag', static function ( string $tag, string $handle ): string {
	return in_array( $handle, stlh_diet_current()['css'], true ) ? '' : $tag;
}, 999, 2 );

add_filter( 'script_loader_tag', static function ( string $tag, string $handle ): string {
	return in_array( $handle, stlh_diet_current()['js'], true ) ? '' : $tag;
}, 999, 2 );

/*
 * ─── سبک کردنِ هر درخواست (همه‌ی صفحه‌ها، پیشخوان هم) ───
 * شکلک‌های وردپرس (یک JS + CSS در هر صفحه برای چیزی که مرورگرها خودشان دارند)،
 * oEmbed (JS + دو مسیرِ REST در head)، و آدرس‌های RSD/wlwmanifest.
 */
add_action( 'init', static function (): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_generator' );
}, 20 );

add_filter( 'tiny_mce_plugins', static fn( $p ) => is_array( $p ) ? array_diff( $p, [ 'wpemoji' ] ) : $p );
add_action( 'wp_enqueue_scripts', static fn() => wp_dequeue_script( 'wp-embed' ), 100 );

/*
 * ضربانِ وردپرس (heartbeat): پیش‌فرض هر ۱۵ ثانیه یک درخواستِ کامل به سرور — روی
 * هاستِ اشتراکی یعنی پیشخوانِ باز، سرور را مدام مشغول نگه می‌دارد. هر ۶۰ ثانیه
 * کافی است (قفلِ ویرایشِ هم‌زمان همچنان کار می‌کند)، و روی خودِ داشبورد اصلاً نه.
 */
add_filter( 'heartbeat_settings', static function ( array $s ): array {
	$s['interval'] = 60;
	return $s;
} );
add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
	if ( 'index.php' === $hook ) {
		wp_dequeue_script( 'heartbeat' );
	}
}, 99 );

/*
 * ─── متایِ برگه‌های منو در هر صفحه خوانده نشود ───
 * پروفایلِ سایتِ زنده (مهر ۱۴۰۵): سنگین‌ترین کوئری‌های هر صفحه‌ی محصول/دسته (۱۵۰ تا ۳۵۰
 * میلی‌ثانیه، ۱۰ کوئری) خواندنِ **همه‌ی** متایِ برگه‌هایی است که در منوهای هدر و فوتر
 * لینک شده‌اند (درباره‌ی ما، تماس، راهنمای خرید، روش‌های پرداخت، حریم خصوصی، پرسش‌ها…).
 * این برگه‌ها با المنتور ساخته شده‌اند و متایشان (`_elementor_data`) ده‌ها کیلوبایت
 * است؛ منو فقط عنوان و لینکشان را لازم دارد. هسته (`wp_get_nav_menu_items`) آن‌ها را با
 * `get_posts( include, nopaging, update_post_term_cache=false )` می‌گیرد که به‌طورِ
 * پیش‌فرض متا را هم بار می‌کند. این‌جا فقط برای همان الگو `update_post_meta_cache` خاموش
 * می‌شود؛ اگر کدی بعداً متایِ یکی از آن برگه‌ها را بخواهد، همان لحظه و فقط برای همان
 * برگه خوانده می‌شود (درستی عوض نمی‌شود، فقط کارِ بیهوده حذف می‌شود).
 */
add_action( 'pre_get_posts', static function ( WP_Query $q ): void {
	if ( is_admin() || ! stlh_diet_on() ) {
		return;
	}
	if ( $q->get( 'include' ) && $q->get( 'nopaging' ) && false === $q->get( 'update_post_term_cache' ) && 'nav_menu_item' !== $q->get( 'post_type' ) && ! $q->is_main_query() ) {
		$q->set( 'update_post_meta_cache', false );
	}
}, 1 );

/*
 * ─── قالب در هر درخواست قواعدِ نشانی را از نو نسازد ───
 * ردیابِ ۱.۳۶ روی سایتِ زنده (مهر ۱۴۰۵): `bakala_add_rewrite_rules` (قالب، روی `init`)
 * قاعده‌های خودش (لینک‌های کوتاهِ `Product/BKP-…`) را اضافه می‌کند و بعد `flush_rewrite_rules()`
 * می‌زند — در **هر** بازدید. نتیجه: همه‌ی ۱٬۳۶۱ قاعده از نو ساخته و در پایگاه داده
 * (و ‎.htaccess‎) نوشته می‌شوند؛ ۳۰ تا ۸۰ میلی‌ثانیه و یک نوشتنِ بزرگ در هر درخواست، و
 * روی هاستِ اشتراکی قفلِ جدول برای درخواست‌های هم‌زمان.
 *
 * درمان: تابعِ قالب همان‌طور اجرا می‌شود (قاعده‌هایش ثبت می‌شوند)، ولی اگر همه‌ی
 * قاعده‌های اضافه‌شده **از قبل** در قواعدِ ذخیره‌شده هستند، بازسازیِ زمان‌بندی‌شده برداشته
 * می‌شود. اگر یکی کم باشد (قالب قاعده‌ی تازه آورد)، بازسازی یک بار انجام می‌شود و بعد دیگر نه.
 * بازسازی‌های دیگر (ذخیره‌ی پیوندهای یکتا، نصبِ افزونه) دست نمی‌خورند.
 */
function stlh_rewrite_covered(): bool {
	global $wp_rewrite;
	$stored = get_option( 'rewrite_rules' );
	if ( ! is_array( $stored ) || ! $stored ) {
		return false;
	}
	foreach ( array_merge( (array) $wp_rewrite->extra_rules_top, (array) $wp_rewrite->extra_rules ) as $regex => $query ) {
		if ( ! isset( $stored[ $regex ] ) || $stored[ $regex ] !== $query ) {
			return false;
		}
	}
	return true;
}

add_action( 'after_setup_theme', static function (): void {
	$prio = has_action( 'init', 'bakala_add_rewrite_rules' );
	if ( false === $prio || ! stlh_diet_on() ) {
		return;
	}
	remove_action( 'init', 'bakala_add_rewrite_rules', $prio );
	add_action( 'init', static function () use ( $prio ): void {
		global $wp_rewrite;
		$was = (bool) has_action( 'wp_loaded', [ $wp_rewrite, 'flush_rules' ] );
		bakala_add_rewrite_rules();
		if ( ! $was && has_action( 'wp_loaded', [ $wp_rewrite, 'flush_rules' ] ) ) {
			// قاعده‌هایی که بقیه بعد از قالب در init اضافه می‌کنند هم باید سنجیده شوند، پس آخرِ init
			add_action( 'init', static function () use ( $wp_rewrite ): void {
				if ( stlh_rewrite_covered() ) {
					remove_action( 'wp_loaded', [ $wp_rewrite, 'flush_rules' ] );
					$GLOBALS['stlh_rewrite_skipped'] = true;
				}
			}, PHP_INT_MAX );
		}
	}, $prio );
}, PHP_INT_MAX );
