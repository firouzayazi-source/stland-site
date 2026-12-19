<?php
/**
 * ردیف‌های صفحه‌ی اصلی (۲۳ آذر ۱۴۰۵) — بی وردپرس:
 *  • «آیفون نو» مثلِ «آک» یک ردیف است (خودکار)، نه «تازه / قدیمی‌تر» با عنوانِ «کارکرده»؛
 *  • انتخابِ صاحب فروشگاه در تنظیمات (`cat_split`) بر خودکار مقدم است؛
 *  • Air، Duo و 17e نسل دارند و «قدیمی‌تر» نمی‌روند.
 *
 *   php tests/php/home-rows.php     (check.sh هم اجرا می‌کند)
 */
define( 'ABSPATH', __DIR__ . '/' );
// `stlh_opt` یک بار می‌خواند: انتخاب‌های صاحب فروشگاه از اول (دسته‌های 4000 و 4001 فقط برای همین آزمون)
$GLOBALS['stlh_test_opts'] = [ 'cat_split' => [ 4000 => 'one', 4001 => 'two' ] ];
function add_action( ...$a ) {}
function add_filter( ...$a ) {}
function add_shortcode( ...$a ) {}
function get_option( $k, $d = false ) { return 'stland_home' === $k ? $GLOBALS['stlh_test_opts'] : $d; }
function wp_parse_args( $a, $d ) { return array_merge( $d, (array) $a ); }
class WP_Term { public $term_id; public $name; public $slug; public $parent = 0; public $count = 0; public function __construct( $id, $n, $s ) { $this->term_id = $id; $this->name = $n; $this->slug = $s; } }
define( 'STLH_OPT', 'stland_home' );
$plugin = dirname( __DIR__, 2 ) . '/wp-content/plugins/stland-home/includes/';
require $plugin . 'helpers.php';
$src = file_get_contents( $plugin . 'render.php' );
preg_match( '/function stlh_model_number.*?\n}\n/s', $src, $m );
eval( $m[0] );

$fail = [];
$eq   = static function ( $got, $want, string $what ) use ( &$fail ): void {
	if ( $got !== $want ) {
		$fail[] = $what . "\n    got:  " . json_encode( $got, JSON_UNESCAPED_UNICODE ) . "\n    want: " . json_encode( $want, JSON_UNESCAPED_UNICODE );
	}
};

$new  = new WP_Term( 3166, 'آیفون نو', 'iphone' );
$ak   = new WP_Term( 3167, 'آک', '%d8%a2%da%a9' );
$used = new WP_Term( 2954, 'آیفون کارکرده', 'iphone-second-hand' );

$eq( stlh_cat_layout( $new ), 'one', '«آیفون نو» خودکار یک ردیف' );
$eq( stlh_cat_layout( $ak ), 'one', '«آک» یک ردیف' );
$eq( stlh_cat_layout( $used ), 'two', 'کارکرده خودکار دو ردیف' );
$eq( stlh_cat_name( $new ), 'آیفون نو', 'نامِ «آیفون نو» همان خودش' );
$eq( stlh_cat_name( $ak ), 'آیفون آک', '«آک» تنها «آیفون آک» خوانده می‌شود' );

$eq( stlh_cat_layout( new WP_Term( 4000, 'آیفون کارکرده', 'used-x' ) ), 'one', 'انتخابِ صاحب فروشگاه: کارکرده یک ردیف' );
$eq( stlh_cat_layout( new WP_Term( 4001, 'آیفون نو', 'new-x' ) ), 'two', 'انتخابِ صاحب فروشگاه: نو دو ردیف' );

foreach ( [ 'آیفون 17e 256 گیگ' => 17, 'iPhone Air 256GB' => 17, 'iPhone Duo 256GB' => 18, 'آیفون 13 پرو مکس' => 13, 'آیفون SE 2022' => 9, 'آیفون XS Max' => 10, 'iPhone 16e 128GB' => 16, 'آیفون ۱۵ پرو' => 15 ] as $n => $g ) {
	$eq( stlh_model_number( $n ), $g, "نسلِ «{$n}»" );
}

if ( $fail ) {
	fwrite( STDERR, "FAIL home-rows:\n  " . implode( "\n  ", $fail ) . "\n" );
	exit( 1 );
}
echo "OK home-rows\n";
