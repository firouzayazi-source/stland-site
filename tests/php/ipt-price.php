<?php
/**
 * موتورِ قیمتِ ابزارِ آیفون (`includes/iphone-tools.php`) — بی وردپرس:
 *  ۱. نمونه‌ی قرارداد با ربات و Novo همان می‌ماند (۱۵ پرو مکس ۲۵۶، پایه ۳۲۰ م → ۲۴۳٬۲۰۰٬۰۰۰).
 *  ۲. «کسریِ مبلغی» (۱۰ آذر ۱۴۰۵): هزینه‌ی رجیستریِ سری/مدل و مبلغِ ثابتِ یک ضریب همان تومان را کم می‌کنند، مستقل از حافظه؛
 *     مبلغِ مدل بر سری مقدم است و بی مبلغ همان درصدِ قبلی به کار می‌رود.
 *  ۳. بازه‌ی قیمت فقط با `range_pct`.
 *
 *   php tests/php/ipt-price.php     (check.sh هم اجرا می‌کند)
 */
define( 'ABSPATH', __DIR__ . '/' );
// پیکربندی یک بار در هر فرایند خوانده می‌شود؛ بخشِ «مبلغی» در فرایندِ دوم (`IPT_CASE=amt`) با ارسالِ Novo اجرا می‌شود
$amt_case            = 'amt' === getenv( 'IPT_CASE' );
$GLOBALS['ipt_push'] = ! $amt_case ? [] : [
	'modifiers' => [
		[ 'dim' => 'registry', 'scope' => 'series', 'name' => 'iPhone 13', 'key' => 'registry_unregistered', 'pct' => 0, 'amt' => -50000000 ],
		[ 'dim' => 'registry', 'scope' => 'model', 'name' => 'iPhone 13 Pro', 'key' => 'registry_unregistered', 'pct' => 0, 'amt' => -60000000 ],
	],
	'coefficients' => [
		[ 'category' => 'registry', 'option_key' => 'registry_unregistered', 'option_label' => 'بدون رجیستر', 'percent' => -20, 'sort_order' => 1, 'active' => 1 ],
		[ 'category' => 'battery', 'option_key' => 'batt_under_85', 'option_label' => 'باتری زیر ۸۵٪', 'percent' => -12, 'amount' => -3000000, 'sort_order' => 2, 'active' => 1 ],
		[ 'category' => 'cosmetic', 'option_key' => 'cosmetic_minor', 'option_label' => 'خط و خش جزئی', 'percent' => -3, 'sort_order' => 3, 'active' => 1 ],
	],
	'settings' => [ 'range_pct' => 2, 'buy_pct' => 90 ],
];
function add_action( ...$a ) {}
function add_filter( ...$a ) {}
function add_shortcode( ...$a ) {}
function get_option( $k, $d = false ) { return 'stlh_ipt_config' === $k || ( defined( 'STLH_IPT_OPT' ) && STLH_IPT_OPT === $k ) ? $GLOBALS['ipt_push'] : $d; }
$plugin = dirname( __DIR__, 2 ) . '/wp-content/plugins/stland-home/';
define( 'STLH_DIR', $plugin );
define( 'STLH_URL', 'https://stland.ir/wp-content/plugins/stland-home/' );
define( 'STLH_VER', 'test' );
require $plugin . 'includes/iphone-tools.php';

$fail = [];
$eq   = static function ( $got, $want, string $what ) use ( &$fail ): void {
	if ( $got !== $want ) {
		$fail[] = $what . "\n    got:  " . json_encode( $got, JSON_UNESCAPED_UNICODE ) . "\n    want: " . json_encode( $want, JSON_UNESCAPED_UNICODE );
	}
};
$model = static function ( string $name ): array {
	foreach ( stlh_ipt_catalog()['models'] as $m ) {
		if ( $m['name'] === $name ) {
			return $m;
		}
	}
	throw new RuntimeException( "model $name" );
};
$cap = static fn( int $base ): array => [ 'base' => $base, 'fx_ref' => 0.0, 'market' => 0.0, 'demand' => 0.0 ];

if ( $amt_case ) {
	// ۲. مبلغِ سری: همان ۵۰ م از ۱۲۸ و از ۵۱۲ — حافظه فرقی نمی‌کند؛ درصدِ قدیمیِ مدل (unregistered_pct) دیگر به کار نمی‌رود
	$m13 = $model( 'iPhone 13' );
	$eq( stlh_ipt_price( $m13, $cap( 100000000 ), [ 'registry' => 'registry_unregistered' ], '', '' )['fair_price'], 50000000, 'مبلغِ سری از ۱۰۰ م' );
	$eq( stlh_ipt_price( $m13, $cap( 150000000 ), [ 'registry' => 'registry_unregistered' ], '', '' )['fair_price'], 100000000, 'مبلغِ سری از ۱۵۰ م' );
	// مبلغِ مدل بر سری مقدم
	$eq( stlh_ipt_price( $model( 'iPhone 13 Pro' ), $cap( 200000000 ), [ 'registry' => 'registry_unregistered' ], '', '' )['fair_price'], 140000000, 'مبلغِ مدل' );
	// سریِ بی مبلغ: همان درصد
	$eq( stlh_ipt_price( $model( 'iPhone 12' ), $cap( 100000000 ), [ 'registry' => 'registry_unregistered' ], '', '' )['fair_price'], stlh_r1000( 100000000 * ( 1 + stlh_ipt_modifier( 'registry', 'registry_unregistered', $model( 'iPhone 12' ) ) / 100 ) ), 'سریِ بی مبلغ' );
	// ضریبِ مبلغی + درصدی با هم: ۱۰۰ م − ۳٪ − ۳ م − ۵۰ م
	$r = stlh_ipt_price( $m13, $cap( 100000000 ), [ 'registry' => 'registry_unregistered', 'battery' => 'batt_under_85', 'cosmetic' => 'cosmetic_minor' ], '', '' );
	$eq( $r['fair_price'], 44000000, 'مبلغی و درصدی با هم' );
	$eq( $r['buy_price'], 39600000, 'پیشنهادِ نقدی از قیمتِ منصفانه' );
	$eq( [ $r['price_low'], $r['price_high'] ], [ 43100000, 44900000 ], 'بازه‌ی ۲٪ گرد به صد هزار' );
	$fixed = array_values( array_filter( $r['contributions'], static fn( $c ) => ! empty( $c['fixed'] ) ) );
	$eq( array_column( $fixed, 'amount' ), [ -50000000, -3000000 ], 'سهم‌های مبلغی با مبلغِ خودشان' );
	$eq( stlh_ipt_registry_matters( 'iPhone 12', '2020' ), false, 'رجیستری: ۱۲ نه' );
	$eq( stlh_ipt_registry_matters( 'iPhone 13', '2021' ), true, 'رجیستری: ۱۳ بله' );
	$eq( stlh_ipt_registry_matters( 'iPhone SE', '2020' ), false, 'رجیستری: SE ۲۰۲۰ نه' );
	$eq( stlh_ipt_registry_matters( 'iPhone Duo', '2026' ), true, 'رجیستری: Duo بله' );
	echo $fail ? "FAIL\n" . implode( "\n", $fail ) . "\n" : "ok\n";
	exit( $fail ? 1 : 0 );
}

// ۱. نمونه‌ی قرارداد
$sel = [ 'condition' => 'cond_used', 'battery' => 'batt_85_89', 'cosmetic' => 'cosmetic_minor', 'cable' => 'cable_original', 'box' => 'box_none' ];
$r   = stlh_ipt_price( $model( 'iPhone 15 Pro Max' ), $cap( 320000000 ), $sel, '', '' );
$eq( $r['fair_price'], 243200000, 'نمونه‌ی قرارداد' );
$eq( $r['price_low'], 243200000, 'بی range_pct بازه همان یک عدد است' );

// ۲. بی مبلغ: درصدِ بی‌رجیسترِ همان مدل (رفتارِ قبلی)
$m13   = $model( 'iPhone 13' );
$pct   = stlh_ipt_modifier( 'registry', 'registry_unregistered', $m13 );
$r     = stlh_ipt_price( $m13, $cap( 100000000 ), [ 'registry' => 'registry_unregistered' ], '', '' );
$eq( $r['fair_price'], stlh_r1000( 100000000 * ( 1 + $pct / 100 ) ), 'بی مبلغ، درصد' );

// بخشِ مبلغی در فرایندِ جدا
$out = [];
$rc  = 0;
exec( 'IPT_CASE=amt ' . escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __FILE__ ) . ' 2>&1', $out, $rc );
if ( 0 !== $rc ) {
	$fail[] = "بخشِ مبلغی:\n" . implode( "\n", $out );
}

if ( $fail ) {
	echo "ipt-price: FAIL\n" . implode( "\n", $fail ) . "\n";
	exit( 1 );
}
echo "ipt-price: ok\n";
