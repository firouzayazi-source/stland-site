<?php
/**
 * «قیمتِ هر رنگ» (`includes/color-prices.php`، قرارداد ۹) — بی وردپرس: خواندنِ متای `stl_color_prices` از Novo.
 * دادهٔ خراب هرگز صفحه را نمی‌شکند: JSON بد، رنگِ بی‌نام، قیمتِ صفر/منفی و هگزِ نامعتبر.
 *
 *   php tests/php/color-prices.php     (check.sh هم اجرا می‌کند)
 */
define( 'ABSPATH', __DIR__ . '/' );
class WC_Product {
	public function __construct( public int $id ) {}
	public function get_id(): int { return $this->id; }
	public function get_parent_id(): int { return 0; }
}
$GLOBALS['stlh_meta'] = '';
function get_post_meta( $id, $k, $s = false ) { return $GLOBALS['stlh_meta']; }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wc_get_product( $id ) { return new WC_Product( (int) $id ); }
function add_action( ...$a ) {}
function add_filter( ...$a ) {}
require dirname( __DIR__, 2 ) . '/wp-content/plugins/stland-home/includes/color-prices.php';

$fail = [];
$eq   = static function ( $got, $want, string $what ) use ( &$fail ): void {
	if ( $got !== $want ) {
		$fail[] = $what . "\n    got:  " . json_encode( $got, JSON_UNESCAPED_UNICODE ) . "\n    want: " . json_encode( $want, JSON_UNESCAPED_UNICODE );
	}
};
$p = new WC_Product( 5 );

$GLOBALS['stlh_meta'] = '';
$eq( stlh_color_prices( $p ), [], 'خالی = بی‌دایره' );
$GLOBALS['stlh_meta'] = 'not json{';
$eq( stlh_color_prices( $p ), [], 'JSON خراب' );
$GLOBALS['stlh_meta'] = '{"n":"x"}';
$eq( stlh_color_prices( $p ), [], 'شیء به‌جای آرایه' );

$GLOBALS['stlh_meta'] = json_encode( [
	[ 'n' => 'مشکی', 'h' => '#2b2d30', 'p' => 435000000 ],
	[ 'n' => '', 'h' => '#ffffff', 'p' => 1 ],
	[ 'n' => 'صفر', 'h' => '#ffffff', 'p' => 0 ],
	[ 'n' => 'منفی', 'h' => '#ffffff', 'p' => -3 ],
	[ 'n' => '<b>سفید</b>', 'h' => 'red', 'p' => 440000000.4 ],
	'junk',
], JSON_UNESCAPED_UNICODE );
$eq(
	stlh_color_prices( $p ),
	[ [ 'n' => 'مشکی', 'h' => '#2b2d30', 'p' => 435000000 ], [ 'n' => 'سفید', 'h' => '#9ca3af', 'p' => 440000000 ] ],
	'ردیفِ بد رد، تگ پاک، هگزِ نامعتبر خاکستری'
);

$many = [];
for ( $i = 0; $i < 25; $i++ ) {
	$many[] = [ 'n' => "c$i", 'h' => '#000000', 'p' => 1000 + $i ];
}
$GLOBALS['stlh_meta'] = json_encode( $many );
$eq( count( stlh_color_prices( $p ) ), 16, 'سقفِ ۱۶ رنگ' );

if ( $fail ) {
	fwrite( STDERR, "✗ color-prices:\n  " . implode( "\n  ", $fail ) . "\n" );
	exit( 1 );
}
echo "OK color-prices\n";
