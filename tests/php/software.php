<?php
/**
 * «نرم‌افزارها» (`includes/software.php`، `software-admin.php`) — بی وردپرس: چه چیزی دکمه‌ی دانلود می‌شود و چه چیزی «به‌زودی»،
 * و پاک‌سازیِ ردیف‌های فرم.   php tests/php/software.php   (check.sh هم اجرا می‌کند)
 */
define( 'ABSPATH', __DIR__ . '/' );
function add_action( ...$a ) {}
function add_filter( ...$a ) {}
function esc_url_raw( $u, $p = [] ) { return preg_match( '#^https?://#', $u ) ? $u : ''; }
function wp_kses_post( $s ) { return $s; }
function sanitize_text_field( $s ) { return trim( strip_tags( $s ) ); }
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $s ) ); }
function absint( $n ) { return abs( (int) $n ); }
function wp_generate_password( $n, $x = true ) { return substr( str_repeat( 'Ab12cd34', 9 ), 0, $n ); }
function wp_upload_dir() { return [ 'basedir' => '/tmp/none', 'baseurl' => 'https://stland.ir/wp-content/uploads' ]; }
function wc_get_product( $id ) { return null; }
$GLOBALS['opt'] = [];
$GLOBALS['http'] = null;
function get_option( $k, $d = false ) { return $GLOBALS['opt'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['opt'][ $k ] = $v; return true; }
function wp_remote_get( $u, $a = [] ) { return $GLOBALS['http']; }
function is_wp_error( $r ) { return null === $r; }
function wp_remote_retrieve_response_code( $r ) { return $r[0]; }
function wp_remote_retrieve_body( $r ) { return $r[1]; }
$plugin = dirname( __DIR__, 2 ) . '/wp-content/plugins/stland-home/includes/';
require $plugin . 'software.php';
require $plugin . 'software-shop.php';
require $plugin . 'software-admin.php';
require $plugin . 'software-price.php';

$fail = [];
$eq   = static function ( $got, $want, string $what ) use ( &$fail ): void {
	$got === $want || $fail[] = $what . ' — got ' . json_encode( $got, JSON_UNESCAPED_UNICODE );
};
$mode = static fn( array $d ) => stlh_soft_mode( $d );
$eq( $mode( [ 'mode' => 'free', 'src' => 'url', 'url' => 'https://a/x.apk' ] ), 'free', 'رایگان با پیوند' );
$eq( $mode( [ 'mode' => 'free', 'src' => 'file', 'url' => 'https://a/x.apk', 'file' => '' ] ), 'soon', 'رایگان بی فایل' );
$eq( $mode( [ 'mode' => 'soon', 'src' => 'url', 'url' => 'https://a/x.apk' ] ), 'soon', 'به‌زودی حتی با پیوند' );
$eq( $mode( [ 'mode' => 'paid', 'src' => 'url', 'url' => 'https://a/x', 'price' => 0, 'wc' => 5 ] ), 'soon', 'پولی بی قیمت' );
$eq( $mode( [ 'mode' => 'paid', 'src' => 'url', 'url' => 'https://a/x', 'price' => 9, 'wc' => 0 ] ), 'soon', 'پولی بی محصولِ ووکامرس' );
$eq( $mode( [ 'mode' => 'paid', 'src' => 'url', 'url' => 'https://a/x', 'price' => 9, 'wc' => 5 ] ), 'paid', 'پولیِ کامل' );

$r = stlh_soft_clean_rows( 'downs', [
	[ 'label' => 'ویندوز', 'mode' => 'paid', 'price' => '۲۵۰,۰۰۰', 'src' => 'url', 'url' => 'https://a/x.exe', 'id' => 'abcd1234', 'wc' => '7' ],
	[ 'label' => '', 'mode' => 'free' ],
	[ 'label' => 'بد', 'mode' => 'هک', 'src' => 'file', 'file' => 'https://evil.test/x.zip', 'id' => '../x', 'url' => 'javascript:alert(1)' ],
] );
$eq( count( $r ), 2, 'ردیفِ خالی می‌افتد' );
$eq( [ $r[0]['price'], $r[0]['id'], $r[0]['wc'] ], [ 250000, 'abcd1234', 7 ], 'قیمتِ فارسی و شناسه‌ی ثابت' );
$eq( [ $r[1]['file'], $r[1]['url'], strlen( $r[1]['id'] ) ], [ '', '', 8 ], 'فایلِ بیرونی، پیوندِ خطرناک و شناسه‌ی ساختگی رد می‌شود' );
$eq( stlh_soft_path( 'https://stland.ir/wp-content/uploads/stlh-software/../../../wp-config.php' ), '', 'مسیر از پوشه بیرون نمی‌زند' );

// قیمت از حساب‌لند
$real = '{"currency":"IRT","currency_label":"تومان","trial_days":14,"plans":[]}';
$eq( [ stlh_soft_price_parse( $real ), stlh_soft_price_trial( $real ) ], [ [], 14 ], 'شکلِ واقعیِ store-plans.php' );
$eq( stlh_soft_price_parse( '{"currency":"IRR","plans":[{"name":"ماهانه","price":1000000}]}' ), [ [ 'title' => 'ماهانه', 'price' => 100000, 'period' => '' ] ], 'ریال ⇒ تومان؛ name' );
$eq( stlh_soft_price_parse( '{"currency":"USD","plans":[{"price":5}]}' ), [], 'واحدِ ناشناخته' );
$eq( stlh_soft_price_parse( '{"plans":[{"title":"یک‌ماهه","price":"۱۰۰,۰۰۰","period":"ماهانه"},{"price":0}]}' ), [ [ 'title' => 'یک‌ماهه', 'price' => 100000, 'period' => 'ماهانه' ] ], 'طرح‌ها؛ قیمتِ صفر می‌افتد' );
$eq( stlh_soft_price_parse( '250000' )[0]['price'], 250000, 'عددِ ساده' );
$eq( [ stlh_soft_price_parse( '' ), stlh_soft_price_parse( '{"plans":[]}' ), stlh_soft_price_parse( '<html>login 2026</html>' ), stlh_soft_price_parse( '{"price":"رایگان"}' ) ], [ [], [], [], [] ], 'بی قیمت' );
$u = 'https://hesab.example/price';
$GLOBALS['http'] = [ 200, '{"price":90000}' ];
$eq( [ stlh_soft_price_fetch( $u ), count( stlh_soft_plans( $u ) ) ], [ true, 1 ], 'خوانده و نگه داشته می‌شود' );
$GLOBALS['http'] = null;
$eq( [ stlh_soft_price_fetch( $u ), count( stlh_soft_plans( $u ) ) ], [ false, 1 ], 'قطعیِ کوتاه: قیمتِ آخر' );
$eq( stlh_soft_plans( $u, time() + STLH_SOFT_PRICE_TTL + 5 ), [], 'قطعیِ بلند: به‌زودی' );
$GLOBALS['http'] = [ 500, 'x' ];
$eq( stlh_soft_price_fetch( $u ), false, 'خطای ۵۰۰ = بی‌جواب' );
$GLOBALS['http'] = [ 200, '{"plans":[]}' ];
stlh_soft_price_fetch( $u );
$eq( stlh_soft_plans( $u ), [], 'جوابِ خالی: همان لحظه به‌زودی' );
$blank = stlh_soft_blank();
$pay   = [ 'show' => 'price' ];
$trial = [ 'show' => 'noprice' ];
$store = [ 'price_src' => 'remote', 'price_url' => $u ] + $blank;
$eq( [ stlh_soft_button_on( $pay, $store ), stlh_soft_button_on( $trial, $store ), stlh_soft_button_on( [], $store ) ], [ false, true, true ], 'بی قیمت: پرداخت پنهان، آزمایشی پیدا' );
$GLOBALS['http'] = [ 200, '{"price":90000}' ];
stlh_soft_price_fetch( $u );
$eq( [ stlh_soft_button_on( $pay, $store ), stlh_soft_button_on( $trial, $store ) ], [ true, false ], 'با قیمت: برعکس' );

echo $fail ? "software FAIL:\n  " . implode( "\n  ", $fail ) . "\n" : "software ok\n";
exit( $fail ? 1 : 0 );
