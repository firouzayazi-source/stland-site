<?php
/**
 * هر رسیدِ سامان (`RefNum`) فقط یک بار و برای همان سفارش (صاحب فروشگاه، ۱۱ دی ۱۴۰۵؛ ترمینال با ربات مشترک است).
 * افزونه‌ی سامان فقط `ResultCode=0` را موفق می‌داند (تأییدِ دوباره ۲ می‌دهد)؛ این لایه‌ی دوم پیش از آن می‌ایستد
 * و به فایلِ آن افزونه دست نمی‌زند.
 */
defined( 'ABSPATH' ) || exit;

/** سفارشی که این رسید قبلاً پرداختش کرده؛ صفر = استفاده نشده */
function stlh_sep_ref_owner( string $ref ): int {
	$id = (int) get_option( 'stlh_sepref_' . md5( $ref ), 0 );
	if ( ! $id && function_exists( 'wc_get_orders' ) ) {
		$found = wc_get_orders( [ 'transaction_id' => $ref, 'limit' => 1, 'return' => 'ids', 'status' => 'any' ] );
		$id    = (int) ( $found[0] ?? 0 );
	}
	return $id;
}

/** دلیلِ ردِ کال‌بک؛ خالی = بگذار افزونه‌ی سامان ادامه دهد */
function stlh_sep_reject( string $ref, string $res_num, string $wc_order ): string {
	if ( '' !== $wc_order && '' !== $res_num && $wc_order !== $res_num ) {
		return 'رسیدِ سامان مالِ سفارشِ ' . (int) $res_num . ' است، نه این سفارش';
	}
	$target = (int) ( '' !== $wc_order ? $wc_order : $res_num );
	$owner  = '' !== $ref ? stlh_sep_ref_owner( $ref ) : 0;
	return $owner && $owner !== $target ? 'این رسیدِ بانک قبلاً سفارشِ ' . $owner . ' را پرداخت کرده' : '';
}

add_action( 'woocommerce_api_wc_sep_payment_gateway', static function (): void {
	$get  = static fn( array $a, string $k ) => isset( $a[ $k ] ) && is_scalar( $a[ $k ] ) ? sanitize_text_field( wp_unslash( (string) $a[ $k ] ) ) : '';
	$ref  = $get( $_POST, 'RefNum' ); // phpcs:ignore — کال‌بکِ بانک
	$why  = stlh_sep_reject( $ref, $get( $_POST, 'ResNum' ), $get( $_GET, 'wc_order' ) ); // phpcs:ignore
	if ( '' === $why ) {
		return;
	}
	$order = wc_get_order( (int) ( $get( $_GET, 'wc_order' ) ?: $get( $_POST, 'ResNum' ) ) ); // phpcs:ignore
	if ( $order ) {
		$order->add_order_note( 'پرداخت پذیرفته نشد: ' . $why . '. رسید: ' . $ref );
	}
	wc_add_notice( stlh_label( 'sep_ref_used' ), 'error' );
	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}, 1 );

add_action( 'woocommerce_payment_complete', static function ( $order_id, $ref = '' ): void {
	$order = wc_get_order( $order_id );
	if ( $order && 'WC_Sep_Payment_Gateway' === $order->get_payment_method() ) {
		$ref = (string) ( $ref ?: $order->get_transaction_id() );
		if ( '' !== $ref ) {
			add_option( 'stlh_sepref_' . md5( $ref ), (int) $order_id, '', false ); // اولین مالک می‌ماند
		}
	}
}, 10, 2 );
