<?php
// هر رسیدِ سامان فقط یک بار و برای همان سفارش
define( 'ABSPATH', __DIR__ );
function add_action() {}
$GLOBALS['opt'] = [];
function get_option( $k, $d = false ) { return $GLOBALS['opt'][ $k ] ?? $d; }
function wc_get_orders( $a ) { return 'OLD' === $a['transaction_id'] ? [ 7 ] : []; }
require __DIR__ . '/../../wp-content/plugins/stland-home/includes/sep-guard.php';
$GLOBALS['opt'][ 'stlh_sepref_' . md5( 'USED' ) ] = 100;
$cases = [
	[ '', [ 'NEW', '100', '100' ] ],
	[ '', [ 'USED', '100', '100' ] ], // بازگشتِ دوباره‌ی همان سفارش
	[ 'x', [ 'USED', '101', '101' ] ],
	[ 'x', [ 'OLD', '101', '' ] ],   // سفارشِ پیش از این محافظ
	[ 'x', [ 'NEW', '100', '101' ] ],
	[ '', [ '', '', '101' ] ],
];
foreach ( $cases as $i => [ $want, $args ] ) {
	$got = stlh_sep_reject( ...$args );
	if ( ( '' === $want ) !== ( '' === $got ) ) { echo "FAIL sep-guard $i: $got\n"; exit( 1 ); }
}
echo "OK sep-guard\n";
