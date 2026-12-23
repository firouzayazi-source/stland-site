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
$plugin = dirname( __DIR__, 2 ) . '/wp-content/plugins/stland-home/includes/';
require $plugin . 'software.php';
require $plugin . 'software-shop.php';
require $plugin . 'software-admin.php';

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

echo $fail ? "software FAIL:\n  " . implode( "\n  ", $fail ) . "\n" : "software ok\n";
exit( $fail ? 1 : 0 );
