<?php
/**
 * فرمِ فروش یا معاوضه (`includes/trade-in.php`): شماره با رقمِ فارسی و عربی پذیرفته شود (۱۰ دی ۱۴۰۵).
 *
 *   php tests/php/trade-in.php     (check.sh هم اجرا می‌کند)
 */
define( 'ABSPATH', __DIR__ . '/' );
function add_action( ...$a ) {}
function add_shortcode( ...$a ) {}
require dirname( __DIR__, 2 ) . '/wp-content/plugins/stland-home/includes/trade-in.php';

foreach ( [ '09121234567', '۰۹۱۲۱۲۳۴۵۶۷', '٠٩١٢١٢٣٤٥٦٧' ] as $in ) {
	if ( '09121234567' !== stlh_tradein_digits( $in ) ) {
		echo "trade-in: رقم تبدیل نشد: $in\n";
		exit( 1 );
	}
}
echo "trade-in: ok\n";
