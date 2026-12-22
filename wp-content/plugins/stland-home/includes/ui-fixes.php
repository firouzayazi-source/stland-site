<?php
/**
 * دو اصلاحِ کوچکِ ظاهری (صاحب فروشگاه، ۲۵ آبان ۱۴۰۵، با عکس).
 *
 * ۱) «پرداخت موفق.» روزِ بعد بالای صفحه‌ی دسته: درگاهِ سامان بعد از پرداخت این پیام را در جلسه‌ی خریدار می‌گذارد، ولی
 *    برگه‌ی تشکرِ باکالا پیام‌ها را چاپ نمی‌کند؛ پس پیام می‌ماند و در اولین صفحه‌ی فروشگاهِ بعدی (حتی فردا) دیده می‌شد و
 *    مشتری فکر می‌کرد دوباره پول داده. برگه‌ی تشکر خودش «سفارش شما دریافت شد» را می‌گوید، پس پیام‌های موفقیتِ مانده همان‌جا پاک می‌شوند.
 * ۲) نوارِ بالای پیشخوان در گوشی: لوگوی سایت روی نامِ «استوک لند» می‌افتاد. در گوشی فقط آیکن بماند (مثلِ خودِ وردپرس).
 */
defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_thankyou', static function (): void {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	$all = (array) WC()->session->get( 'wc_notices', [] );
	if ( ! empty( $all['success'] ) ) {
		unset( $all['success'] );
		WC()->session->set( 'wc_notices', $all );
	}
}, 1 );

function stlh_adminbar_fix_css(): string {
	return '@media screen and (max-width:782px){'
		. '#wpadminbar #wp-admin-bar-site-name>.ab-item{font-size:0!important;width:52px!important;padding:0!important;overflow:hidden!important;white-space:nowrap!important;text-indent:0!important;display:flex!important;align-items:center;justify-content:center}'
		. '#wpadminbar #wp-admin-bar-site-name>.ab-item img{position:static!important;width:26px!important;height:26px!important;margin:0!important;border-radius:6px}'
		. '#wpadminbar #wp-admin-bar-site-name>.ab-item::before{font-size:32px!important;margin:0!important}'
		. '#wpadminbar #wp-admin-bar-site-name>.ab-item:has(img)::before{display:none!important}'
		. '}';
}
add_action( 'admin_head', static function (): void {
	echo '<style id="stlh-adminbar">' . stlh_adminbar_fix_css() . "</style>\n"; // phpcs:ignore -- CSSِ ثابت
} );
add_action( 'wp_head', static function (): void {
	if ( is_admin_bar_showing() ) {
		echo '<style id="stlh-adminbar">' . stlh_adminbar_fix_css() . "</style>\n"; // phpcs:ignore -- CSSِ ثابت
	}
} );

/*
 * گوشی (۲ دی ۱۴۰۵): ۱) فهرستِ «نوشته‌های تازه»ی کنارِ مقاله صفحه را ۱۳۴۳ پیکسل پهن می‌کرد؛ ۲) کادرِ دیدگاه‌ها ۳ پیکسل
 * بیرون می‌زد؛ ۳) عکسِ محصول با راه افتادنِ اسلایدر می‌پرید (CLS ۰٫۲) چون عکس‌های بعدی کنارش چیده شده بودند.
 */
add_action( 'wp_head', static function (): void {
	echo '<style id="stlh-fit">@media(max-width:991px){.bk-blog-aside,.bk-blog-widgets,.bk-blog-widgets>*{min-width:0!important;max-width:100%!important}.scale-reviews-compact{box-sizing:border-box;max-width:100%}}'
		. '.swiper-responsive-product-slider:not(.swiper-initialized) .swiper-slide:not(:first-child){display:none}'
		. STLH_COOKIE_CSS . '</style>';
}, 99 );

/* عکسِ بالای مقاله بزرگ‌ترین چیزِ صفحه است: بارگذاریِ تنبل نداشته باشد */
add_filter( 'wp_get_attachment_image_attributes', static function ( $attr, $att ) {
	static $done = false;
	if ( ! $done && is_singular( 'post' ) && in_the_loop() && $att instanceof WP_Post && (int) $att->ID === (int) get_post_thumbnail_id( get_queried_object_id() ) ) {
		$done = true;
		$attr = array_merge( (array) $attr, [ 'data-no-lazy' => '1', 'loading' => 'eager', 'fetchpriority' => 'high' ] );
	}
	return $attr;
}, 20, 2 );

/*
 * اعلانِ کوکی: نوارِ کوچکِ پایینِ صفحه، نه پرده‌ی تاریک (صاحب فروشگاه تأیید کرد، ۲ دی ۱۴۰۵) — پیش از آن تا مشتری جواب نمی‌داد
 * هیچ دکمه‌ای (حتی «افزودن به سبد») کار نمی‌کرد. دکمه‌ها و ثبتِ انتخاب همان کدِ قالب است؛ متنِ کوتاه در `STLH_BAKALA_SET`.
 */
const STLH_COOKIE_CSS = '#gdpr-notice.bk-gdpr-wrapper{width:auto!important;height:auto!important;inset:auto 0 calc(86px + env(safe-area-inset-bottom)) 0!important;padding:0 12px!important;background:none!important;pointer-events:none;z-index:9990!important}'
	. '#gdpr-notice .bk-gdpr-container{position:static!important;pointer-events:auto;flex-direction:row!important;gap:10px!important;width:auto!important;max-width:560px!important;padding:8px 12px!important;border-radius:12px!important;box-shadow:0 6px 20px rgba(0,0,0,.25)}'
	. '#gdpr-notice .bk-gdpr-content>i{display:none}#gdpr-notice .bk-gdpr-text{margin:0!important;padding:0!important;font-size:12.5px!important;line-height:1.7!important;letter-spacing:0!important}#gdpr-notice .bk-gdpr-link{font-size:12.5px!important;white-space:nowrap;text-decoration:underline;letter-spacing:0!important}'
	. '#gdpr-notice .bk-gdpr-buttons{gap:6px!important;flex:none}#gdpr-notice .bk-gdpr-buttons button{width:auto!important;min-width:52px;height:36px!important;padding:0 12px!important;font-size:13px!important}'
	. '@media(min-width:992px){#gdpr-notice.bk-gdpr-wrapper{inset:auto auto 18px 18px!important}}';
