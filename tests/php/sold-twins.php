<?php
/**
 * صفحه‌های تکراریِ گوشیِ فروخته‌شده (`includes/sold-twins.php`) — بی وردپرس: کدام می‌ماند، بقیه کجا می‌روند.
 *   php tests/php/sold-twins.php     (check.sh هم اجرا می‌کند)
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'STLH_DIR', dirname( __DIR__, 2 ) . '/wp-content/plugins/stland-home/' );
function add_action( ...$a ) {}
function add_filter( ...$a ) {}
function stlh_ipt_json( string $n ): array { return json_decode( file_get_contents( STLH_DIR . "assets/ipt/data/$n.json" ), true ); }
$src = file_get_contents( STLH_DIR . 'includes/ipt-links.php' );
preg_match( '/function stlh_iphone_name_en.*?\n}\n/s', $src, $m );
eval( $m[0] );
require STLH_DIR . 'includes/sold-twins.php';

$fail = [];
$eq   = static function ( $got, $want, string $what ) use ( &$fail ): void {
	if ( $got !== $want ) {
		$fail[] = $what . "\n    got:  " . json_encode( $got, JSON_UNESCAPED_UNICODE ) . "\n    want: " . json_encode( $want, JSON_UNESCAPED_UNICODE );
	}
};
$k = static fn( string $n, bool $new = false ) => stlh_twin_key( $n, $new );

$eq( $k( 'آیفون ۱۵ ۱۲۸ گیگ' ), $k( 'iPhone 15 128GB' ), 'دو نوشتارِ یک گوشی یکی‌اند' );
$eq( $k( 'آیفون 15 128 گیگ' ) === $k( 'آیفون 15 256 گیگ' ), false, 'حافظه‌ی دیگر گوشیِ دیگری است' );
$eq( $k( 'آیفون 15 128 گیگ' ) === $k( 'آیفون 15 پرو 128 گیگ' ), false, 'پرو مدلِ دیگری است' );
$eq( $k( 'iPhone Air 256GB', true ) === $k( 'iPhone Air 256GB' ), false, 'نو و کارکرده جدا' );
$eq( $k( 'آیفون SE 64 گیگ (2nd gen)' ) === $k( 'آیفون SE 64 گیگ (3rd gen)' ), false, 'نسلِ SE جدا' );
$eq( [ $k( 'کابل PD iPhone' ), $k( 'گلس پک فلزی iPhone 17 Pro Max' ), $k( 'Apple Watch Series 6 44mm 16GB' ), $k( 'آیفون 15' ) ], [ '', '', '', '' ], 'لوازم، ساعت و نامِ بی‌حافظه هرگز هدایت نمی‌شوند' );

$row = static fn( int $id, string $n, bool $stock, bool $desc ) => [ $id, $k( $n ), $stock, $desc ];
$map = stlh_twin_map( [
	$row( 44738, 'آیفون 15 128 گیگ', false, true ), $row( 45076, 'آیفون 15 128 گیگ', false, false ), $row( 45092, 'آیفون 15 128 گیگ', false, false ), $row( 45670, 'آیفون 15 128 گیگ', true, true ),
	$row( 45071, 'آیفون 12 پرو مکس 256 گیگ', false, false ), $row( 45066, 'آیفون 12 پرو مکس 256 گیگ', false, true ),
	$row( 45082, 'آیفون 13 پرو مکس 256 گیگ', false, false ), $row( 45087, 'آیفون 13 پرو مکس 256 گیگ', false, false ),
	$row( 45103, 'آیفون 12 128 گیگ', false, false ), $row( 45204, 'آیفون SE 64 گیگ (2nd gen)', false, false ), $row( 45194, 'آیفون SE 64 گیگ (2nd gen)', true, false ),
	$row( 45277, 'آیفون 13 128 گیگ', true, false ), $row( 45675, 'آیفون 13 128 گیگ', true, false ),
] );
ksort( $map );
$eq( $map, [ 45071 => 45066, 45076 => 45670, 45087 => 45082, 45092 => 45670 ], 'نقشه: صفحه‌ی توضیح‌دار می‌ماند، بقیه به موجود یا به همان؛ تک‌ها و موجودها دست نمی‌خورند' );
$eq( array_intersect( array_keys( $map ), $map ), [], 'هیچ مقصدی خودش هدایت نمی‌شود (حلقه نیست)' );

$eq( stlh_sold_specs( 'آیفون SE 64 گیگ (2nd gen)' )['تراشه'], 'A13 Bionic', 'SE نسلِ دوم' );
$eq( stlh_sold_specs( 'آیفون 13 پرو مکس 256 گیگ' )['سال عرضه'], '2021', '۱۳ پرو مکس از داده‌ی مقایسه' );
$eq( stlh_sold_specs( 'آیفون SE 64 گیگ' ), [], 'نسلِ نامعلوم حدس زده نمی‌شود' );

if ( $fail ) {
	echo "FAIL\n- " . implode( "\n- ", $fail ) . "\n";
	exit( 1 );
}
echo "OK\n";
