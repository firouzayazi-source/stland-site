<?php
// آپلودِ عکس در وردپرسِ واقعی: PNG ← وب‌پی، فیشِ واریز دست‌نخورده
$_SERVER['HTTP_HOST'] ??= 'localhost';
require getenv( 'WP_DIR' ) . '/wp-load.php';
if ( ! function_exists( 'stlh_upload_to_webp' ) ) {
	require getenv( 'WP_DIR' ) . '/wp-content/plugins/stland-home/includes/webp-upload.php';
}
require_once ABSPATH . 'wp-admin/includes/file.php';

$make = static function ( string $name ): array {
	$tmp = wp_tempnam( $name );
	$im  = imagecreatetruecolor( 900, 600 );
	for ( $x = 0; $x < 900; $x++ ) {
		imageline( $im, $x, 0, 899 - $x, 599, imagecolorallocate( $im, $x % 256, ( $x * 7 ) % 256, 120 ) );
	}
	imagepng( $im, $tmp, 0 );
	return [ 'name' => $name, 'tmp_name' => $tmp, 'type' => 'image/png', 'error' => 0, 'size' => filesize( $tmp ) ];
};
$fail = static function ( string $m ): void {
	fwrite( STDERR, "webp-upload: $m\n" );
	exit( 1 );
};

$f  = $make( 'stlh-webp-test.png' );
$up = wp_handle_sideload( $f, [ 'test_form' => false ] );
if ( ! empty( $up['error'] ) || 'image/webp' !== $up['type'] || ! str_ends_with( $up['url'], '.webp' ) ) {
	$fail( 'not converted: ' . wp_json_encode( $up ) );
}
if ( 'image/webp' !== ( wp_getimagesize( $up['file'] )['mime'] ?? '' ) || filesize( $up['file'] ) >= $f['size'] || file_exists( preg_replace( '/webp$/', 'png', $up['file'] ) ) ) {
	$fail( 'bad output file' );
}
wp_delete_file( $up['file'] );

$keep = stlh_upload_to_webp( [ 'file' => '/x/stlh-receipts/a.png', 'url' => '', 'type' => 'image/png' ] );
if ( '/x/stlh-receipts/a.png' !== $keep['file'] ) {
	$fail( 'receipt touched' );
}
echo "webp-upload OK\n";
