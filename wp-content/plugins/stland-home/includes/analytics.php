<?php
/**
 * گوگل آنالیتیکس (GA4) — صاحب فروشگاه ۲۰ آذر ۱۴۰۵ ساخت (پراپرتی «stland.ir»، جریانِ وبِ «استوک لند»).
 * شناسه‌ی اندازه‌گیری راز نیست (در کدِ هر صفحه دیده می‌شود). مدیرِ واردشده شمرده نمی‌شود تا آمار را آلوده نکند.
 * گزارش‌ها از راهِ GSC Wizard خوانده می‌شوند.
 */

defined( 'ABSPATH' ) || exit;

const STLH_GA4_ID = 'G-1F1TDMXLZV';

add_action( 'wp_head', static function (): void {
	if ( is_admin() || ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) ) {
		return;
	}
	$id = esc_js( STLH_GA4_ID );
	echo "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$id}\"></script>\n";
	echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$id}');</script>\n";
}, 1 );
