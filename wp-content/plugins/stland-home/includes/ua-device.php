<?php
/**
 * یک تعریف از «گوشی» برای سرور و قالب (۲ دی ۱۴۰۵). کلیدِ کشِ Nginx و قالبِ باکالا دو تشخیصِ جدا دارند؛ رباتی مثلِ
 * Googlebot-Mobile برای Nginx گوشی و برای قالب رایانه بود، صفحه‌ی رایانه‌اش در کشِ گوشی می‌نشست و مشتریِ گوشی همان را می‌گرفت.
 */
defined( 'ABSPATH' ) || exit;

( static function (): void {
	$ua = (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' );
	if ( preg_match( '/mobile|android|iphone|ipad|ipod/i', $ua ) ) {
		if ( ! preg_match( '/iPhone|iPad|iPod|Android/', $ua ) ) {
			$_SERVER['HTTP_USER_AGENT'] = $ua . ' (iPhone) Mobile';
		}
	} elseif ( preg_match( '/webos|tizen|symbian|smarttv|smart-tv/i', $ua ) ) {
		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)';
	}
} )();
