<?php
/**
 * بازبینیِ سئو بر پایه‌ی سرچ‌کنسول و ممیزیِ ۹۱ صفحه (۳۰ آذر ۱۴۰۵):
 *  • برگه‌های بی‌H1 (فروشگاه، درباره، تماس، قوانین… و ابزارها) یک H1 دیده‌نشدنی برای موتور جست‌وجو می‌گیرند؛
 *  • توضیحِ متا برای چهار برگه‌ی ابزار و آرشیو وبلاگ که نداشتند؛
 *  • تصویرِ پیش‌فرضِ اشتراک‌گذاری (og:image) برای صفحه‌هایی که تصویر ندارند.
 * کلیدِ `seo_boost` همه را خاموش می‌کند.
 */
defined( 'ABSPATH' ) || exit;

/** H1 برای برگه‌ها و فروشگاه، فقط اگر خودِ صفحه H1 ندارد */
add_filter( 'the_content', static function ( $content ) {
	if ( ! function_exists( 'stlh_seo_boost_on' ) || ! stlh_seo_boost_on() || is_admin() || ! is_page() || is_front_page() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( false !== stripos( (string) $content, '<h1' ) ) {
		return $content;
	}
	static $done = false;
	if ( $done ) {
		return $content;
	}
	$done = true;
	return '<h1 class="stlh-h1-hidden" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap">' . esc_html( get_the_title() ) . '</h1>' . $content;
}, 5 );

add_action( 'woocommerce_before_shop_loop', static function (): void {
	if ( function_exists( 'stlh_seo_boost_on' ) && stlh_seo_boost_on() && is_shop() && ! is_search() ) {
		echo '<h1 class="stlh-h1-hidden" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap">فروشگاه آیفون و لوازم اپل در قم</h1>';
	}
}, 1 );

/** توضیحِ متا برای برگه‌هایی که نداشتند */
function stlh_seo_missing_desc(): string {
	$q = get_queried_object();
	if ( ! $q instanceof WP_Post ) {
		return '';
	}
	$map = [
		'iphone-price'   => 'کارشناسی قیمت آیفون رایگان: مدل، حافظه و وضعیت گوشی‌تان را بدهید و قیمت منصفانه‌ی خرید یا فروش آن را در چند ثانیه ببینید. استوک لند قم.',
		'iphone-health'  => 'تست سلامت آیفون: باتری، صفحه، دوربین، فیس‌آیدی و قطعه‌ها را مرحله‌به‌مرحله بسنجید و گزارش بگیرید. ابزار رایگان استوک لند قم.',
		'iphone-compare' => 'مقایسه‌ی دو آیفون کنار هم: مشخصات، دوربین، باتری و قیمت. به‌سادگی بفهمید کدام مدل برای شما بهتر است. استوک لند قم.',
		'wheel'          => 'گردونه‌ی شانس استوک لند: هر روز یک بار بچرخانید و کد تخفیف یا جایزه‌ی خرید آیفون و لوازم اپل ببرید.',
	];
	$slug = rawurldecode( (string) $q->post_name );
	if ( isset( $map[ $slug ] ) ) {
		return $map[ $slug ];
	}
	if ( 'آرشیو-بلاگ' === $slug || 'blog' === $slug ) {
		return 'مقاله‌های راهنمای خرید آیفون نو و کارکرده: مقایسه‌ی مدل‌ها، سلامت باتری، رجیستری، آکبند و اکتیو و نکته‌های خرید از استوک لند قم.';
	}
	return '';
}
add_filter( 'wpseo_metadesc', static function ( $desc ) {
	if ( '' !== trim( (string) $desc ) || ! function_exists( 'stlh_seo_boost_on' ) || ! stlh_seo_boost_on() ) {
		return $desc;
	}
	$d = stlh_seo_missing_desc();
	return '' !== $d ? $d : $desc;
}, 40 );
add_action( 'wp_head', static function (): void {
	// اگر افزونه‌ی سئو توضیح نمی‌دهد (برگه‌های ابزار)، خودمان می‌گذاریم
	if ( is_admin() || ! function_exists( 'stlh_seo_boost_on' ) || ! stlh_seo_boost_on() || ! is_page() ) {
		return;
	}
	if ( class_exists( 'WPSEO_Frontend' ) || defined( 'WPSEO_VERSION' ) ) {
		$have = (string) apply_filters( 'wpseo_metadesc', '' );
		if ( '' !== trim( $have ) ) {
			return;
		}
	}
	$d = stlh_seo_missing_desc();
	if ( '' !== $d ) {
		echo '<meta name="description" content="' . esc_attr( $d ) . '">' . "\n";
	}
}, 2 );

/** تصویرِ اشتراک‌گذاریِ پیش‌فرض */
add_filter( 'wpseo_opengraph_image', static function ( $img ) {
	if ( '' !== trim( (string) $img ) || ! function_exists( 'stlh_seo_boost_on' ) || ! stlh_seo_boost_on() ) {
		return $img;
	}
	return STLH_URL . 'assets/img/og-default.webp';
}, 40 );
