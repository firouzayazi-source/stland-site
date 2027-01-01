<?php
/**
 * هر عکسِ JPG یا PNG هنگامِ آپلود وب‌پی می‌شود (صاحب فروشگاه، ۱۱ دی ۱۴۰۵: «هر پسوندی آمد وب‌پی شود، حجم کم و کیفیت حفظ»).
 * کتابخانه‌ی رسانه، آپلود از Novo و دانلود از نشانی همه از همین فیلتر می‌گذرند. فیشِ واریز دست نمی‌خورد (سندِ مشتری)،
 * GIF (متحرک) و SVG هم نه. اگر تبدیل نشد یا سبک‌تر نشد، همان فایلِ اصلی می‌ماند.
 */
defined( 'ABSPATH' ) || exit;

const STLH_WEBP_QUALITY = 85;

function stlh_upload_to_webp( $up ) {
	$file = (string) ( $up['file'] ?? '' );
	if ( ! in_array( $up['type'] ?? '', [ 'image/jpeg', 'image/png' ], true ) || str_contains( $file, '/stlh-receipts/' )
		|| ! wp_image_editor_supports( [ 'mime_type' => 'image/webp' ] ) ) {
		return $up;
	}
	wp_raise_memory_limit( 'image' );
	$ed = wp_get_image_editor( $file );
	if ( is_wp_error( $ed ) ) {
		return $up;
	}
	$ed->maybe_exif_rotate(); // عکسِ گوشی: چرخش در EXIF است و وب‌پی آن را نگه نمی‌دارد
	// وردپرس هنگامِ عوض کردنِ قالب کیفیت را به پیش‌فرض برمی‌گرداند؛ با فیلتر نگه داشته می‌شود
	$q = static fn() => STLH_WEBP_QUALITY;
	add_filter( 'wp_editor_set_quality', $q, 99 );
	$ed->set_quality( STLH_WEBP_QUALITY );
	$dir   = dirname( $file );
	$saved = $ed->save( $dir . '/' . wp_unique_filename( $dir, pathinfo( $file, PATHINFO_FILENAME ) . '.webp' ), 'image/webp' );
	remove_filter( 'wp_editor_set_quality', $q, 99 );
	if ( is_wp_error( $saved ) ) {
		return $up;
	}
	clearstatcache();
	$new = (int) @filesize( $saved['path'] );
	if ( $new <= 0 || $new >= (int) filesize( $file ) ) {
		wp_delete_file( $saved['path'] );
		return $up;
	}
	$up['url']  = trailingslashit( dirname( $up['url'] ) ) . basename( $saved['path'] );
	$up['file'] = $saved['path'];
	$up['type'] = 'image/webp';
	wp_delete_file( $file );
	return $up;
}
add_filter( 'wp_handle_upload', 'stlh_upload_to_webp' );
