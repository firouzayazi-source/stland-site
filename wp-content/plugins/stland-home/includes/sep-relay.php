<?php
/**
 * واسطه‌ی درگاهِ سامان (۵ دی ۱۴۰۵، صاحب فروشگاه: «هاست ایران خریدم، درگاه را بالا بیاور»).
 * از آلمان اتصال به `sep.shaparak.ir` تایم‌اوت می‌شود. افزونه‌ی سامان با همین نشانی‌ها درخواست می‌فرستد؛ اینجا همان
 * درخواست به فایلِ واسطه روی هاستِ ایران فرستاده می‌شود. صفحه‌ی پرداختِ مشتری (مرورگر) دست نمی‌خورد.
 * نشانیِ واسطه و رمز فقط در پایگاه داده‌اند (`stlh_sep_relay`)؛ رمز را خودِ سایت می‌سازد و داخلِ فایلِ دانلودی می‌گذارد.
 * نشانیِ خالی = خاموش و رفتارِ قبلی.
 */
defined( 'ABSPATH' ) || exit;

function stlh_sep_relay(): array {
	$o = (array) get_option( 'stlh_sep_relay', [] );
	return [ 'url' => (string) ( $o['url'] ?? '' ), 'secret' => (string) ( $o['secret'] ?? '' ) ];
}

/** نشانیِ سامان → نشانیِ همان مسیر روی واسطه؛ خالی یعنی دست نزن */
function stlh_sep_relay_target( string $url, string $relay ): string {
	$u = wp_parse_url( $url );
	if ( '' === $relay || 'sep.shaparak.ir' !== strtolower( (string) ( $u['host'] ?? '' ) ) || empty( $u['path'] ) ) {
		return '';
	}
	return rtrim( $relay, '/' ) . $u['path'];
}

add_filter( 'pre_http_request', static function ( $pre, array $args, string $url ) {
	$o  = stlh_sep_relay();
	$to = stlh_sep_relay_target( $url, $o['url'] );
	if ( false !== $pre || '' === $to || 'POST' !== strtoupper( (string) ( $args['method'] ?? 'GET' ) ) ) {
		return $pre;
	}
	$args['headers']                   = (array) ( $args['headers'] ?? [] );
	$args['headers']['X-Relay-Secret'] = $o['secret'];
	$args['timeout']                   = max( 20, (int) ( $args['timeout'] ?? 0 ) );
	return wp_remote_request( $to, $args );
}, 10, 3 );

add_action( 'admin_menu', static function (): void {
	add_submenu_page( 'stland-hub', 'واسطه‌ی سامان', 'واسطه‌ی سامان', 'manage_options', 'stlh-sep-relay', 'stlh_sep_relay_page' );
}, 20 );

add_action( 'admin_post_stlh_sep_relay', static function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'forbidden', '', 403 );
	}
	check_admin_referer( 'stlh_sep_relay' );
	$o = stlh_sep_relay();
	if ( '' === $o['secret'] ) {
		$o['secret'] = bin2hex( random_bytes( 32 ) );
	}
	if ( isset( $_POST['download'] ) ) {
		update_option( 'stlh_sep_relay', $o, false );
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="index.php"' );
		echo str_replace( '__SECRET__', $o['secret'], (string) file_get_contents( STLH_DIR . 'includes/sep-relay-host.txt' ) ); // phpcs:ignore
		exit;
	}
	$o['url'] = esc_url_raw( trim( (string) wp_unslash( $_POST['url'] ?? '' ) ), [ 'https' ] );
	update_option( 'stlh_sep_relay', $o, false );
	$msg = 'saved';
	if ( isset( $_POST['test'] ) && $o['url'] ) {
		$r = wp_remote_post( 'https://sep.shaparak.ir/OnlinePG/OnlinePG', [ 'timeout' => 20, 'headers' => [ 'Content-Type' => 'application/json' ], 'body' => '{}' ] );
		if ( is_wp_error( $r ) ) {
			$msg = 'خطا: ' . $r->get_error_message();
		} else {
			$msg = 'پاسخ ' . (int) wp_remote_retrieve_response_code( $r ) . ' — آی‌پیِ خروجیِ هاست: ' . ( wp_remote_retrieve_header( $r, 'x-relay-ip' ) ?: '؟' )
				. ' — ' . mb_substr( wp_strip_all_tags( (string) wp_remote_retrieve_body( $r ) ), 0, 200 );
		}
	}
	set_transient( 'stlh_sep_relay_msg', $msg, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=stlh-sep-relay' ) );
	exit;
} );

function stlh_sep_relay_page(): void {
	$o   = stlh_sep_relay();
	$msg = (string) get_transient( 'stlh_sep_relay_msg' );
	delete_transient( 'stlh_sep_relay_msg' );
	echo '<div class="wrap" dir="rtl"><h1>واسطه‌ی درگاهِ سامان</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-info"><p>' . esc_html( 'saved' === $msg ? 'ذخیره شد.' : $msg ) . '</p></div>';
	}
	echo '<p>۱. فایل را دانلود کنید و روی هاستِ ایران در پوشه‌ی <code>public_html/sep-relay</code> بگذارید. این فایل رمز دارد؛ برای کسی نفرستید.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="stlh_sep_relay">';
	wp_nonce_field( 'stlh_sep_relay' );
	echo '<p><button class="button" name="download" value="1">دانلودِ فایلِ واسطه</button></p>';
	echo '<p>۲. نشانیِ همان فایل را بنویسید (باید با <code>https</code> باز شود و به <code>index.php</code> ختم شود). خالی = خاموش.</p>';
	echo '<p><input type="url" dir="ltr" class="regular-text" style="max-width:100%" name="url" value="' . esc_attr( $o['url'] ) . '" placeholder="https://.../sep-relay/index.php"></p>';
	echo '<p><button class="button button-primary" name="save" value="1">ذخیره</button> <button class="button" name="test" value="1">ذخیره و آزمایش</button></p></form>';
	echo '<p>۳. آزمایشِ درست: پاسخی از خودِ سامان (حتی خطای پارامتر). <code>403</code> یعنی فایلِ قدیمی روی هاست است؛ دوباره دانلود و بارگذاری کنید.</p></div>';
}
