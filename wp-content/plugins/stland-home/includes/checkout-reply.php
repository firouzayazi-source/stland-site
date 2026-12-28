<?php
/**
 * جوابِ «ثبت سفارش» همیشه به مرورگر برسد (۷ دی ۱۴۰۵).
 *
 * صاحب فروشگاه: «این خطا در هر درگاهی که می‌زنی ایجاد می‌شود». گزارشِ فروشگاه‌ساز نشان می‌داد سفارش ساخته و پرداخت آماده می‌شود، ولی
 * مرورگر «خطایی در پردازش سفارش» نشان می‌داد؛ همین پیام با جوابِ ۵۰۲ عیناً بازسازی شد (با جوابِ سالم صفحه درست می‌رود).
 *
 *  ۱) سرآیندهای `X-LiteSpeed-*` (برچسب‌های پاک‌سازی بعد از تغییرِ موجودی) روی Nginx بی‌مصرف‌اند و می‌توانند از سقفِ سرآیندِ آن بگذرند؛
 *     از جوابِ همین یک درخواست برداشته می‌شوند. خودِ پاک‌سازی (هوک‌ها) دست نمی‌خورد.
 *  ۲) نشانیِ مرحله‌ی بعد در نشستِ همان مشتری می‌ماند؛ اگر جواب خراب رسید، مرورگر همان را می‌گیرد و می‌رود — نه سفارشِ دوم.
 *  ۳) اندازه‌ی سرآیند و سلامتِ جواب ثبت می‌شود (`stlh_co_reply`، بی نام، رمز یا نشانیِ مشتری).
 *
 * سفارش‌های ۴۵۷۲۲ و ۴۵۷۲۳ نشان دادند سرآیند کوتاه بود (۸۴۶ و ۱۴۴۳ بایت) و باز خطا آمد؛ پس بندِ ۱ علت نبود، بندِ ۲ مشتری را جلو برد.
 */
defined( 'ABSPATH' ) || exit;

const STLH_CO_RESUME_TTL = 180;

/*
 * هشدارهای PHP وقتی `error_log` تعیین نشده از راهِ stderr به خودِ Nginx می‌روند و در همان بافرِ کوچکِ سرآیند (حدود ۴ کیلوبایت) می‌نشینند؛
 * چند هشدارِ یک افزونه یعنی جوابِ سالم با ۵۰۲ برمی‌گردد. پس به فایلی بیرون از ریشه‌ی سایت می‌روند (خواندن: `disk?errors=1`).
 */
function stlh_php_log_file(): string {
	return rtrim( sys_get_temp_dir(), '/' ) . '/stlh-php-' . substr( md5( ABSPATH ), 0, 10 ) . '.log';
}
if ( '' === (string) ini_get( 'error_log' ) && ! isset( $_GET['stlh_stderr'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	$stlh_log = stlh_php_log_file();
	if ( @filesize( $stlh_log ) > 2 * MB_IN_BYTES ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		@unlink( $stlh_log ); // phpcs:ignore
	}
	if ( @touch( $stlh_log ) ) { // phpcs:ignore
		@chmod( $stlh_log, 0600 ); // phpcs:ignore
		ini_set( 'error_log', $stlh_log ); // phpcs:ignore WordPress.PHP.IniSet
	}
}

function stlh_co_is_submit(): bool {
	return 'checkout' === ( $_GET['wc-ajax'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
}

/** [اندازه‌ی کلِ سرآیندها، اندازه‌ی سرآیندهای LiteSpeed] */
function stlh_co_header_sizes( array $headers ): array {
	$all = $ls = 0;
	foreach ( $headers as $h ) {
		$n    = strlen( $h ) + 2;
		$all += $n;
		if ( 0 === stripos( $h, 'x-litespeed-' ) ) {
			$ls += $n;
		}
	}
	return [ $all, $ls ];
}

add_action( 'init', static function (): void {
	if ( ! stlh_co_is_submit() ) {
		return;
	}
	$log  = [ 'at' => gmdate( 'c' ), 'admin' => current_user_can( 'manage_options' ), 'warn' => 0, 'warn_bytes' => 0 ];
	$prev = set_error_handler( static function ( $no, $str, $file = '', $line = 0 ) use ( &$log, &$prev ) {
		if ( error_reporting() & $no ) {
			++$log['warn'];
			$log['warn_bytes'] += strlen( $str . $file ) + 60;
		}
		return is_callable( $prev ) ? $prev( $no, $str, $file, $line ) : false;
	} );
	if ( false !== stripos( (string) ( $_SERVER['SERVER_SOFTWARE'] ?? '' ), 'nginx' ) ) {
		header_register_callback( static function () use ( &$log ): void {
			[ $log['headers'], $log['litespeed'] ] = stlh_co_header_sizes( headers_list() );
			foreach ( headers_list() as $h ) {
				if ( 0 === stripos( $h, 'x-litespeed-' ) ) {
					header_remove( strtok( $h, ':' ) );
				}
			}
		} );
	}
	ob_start( static function ( string $body, int $phase ) use ( &$log ): string {
		if ( $phase & PHP_OUTPUT_HANDLER_START ) {
			$log['json'] = '{' === substr( ltrim( $body ), 0, 1 );
			$log['body'] = strlen( $body );
			if ( ! $log['json'] ) {
				$log['starts'] = mb_substr( wp_strip_all_tags( $body ), 0, 160 );
			}
		}
		return $body;
	} );
	register_shutdown_function( static function () use ( &$log ): void {
		$log['code'] = http_response_code();
		$e           = error_get_last();
		if ( $e && in_array( $e['type'], [ E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR ], true ) ) {
			$log['fatal'] = mb_substr( str_replace( ABSPATH, '', $e['message'] . ' @ ' . $e['file'] . ':' . $e['line'] ), 0, 300 );
		}
		// بافرها پس از کارهای پایانی خالی می‌شوند؛ آن‌ها را ببند تا اندازه‌ها پیش از ثبت معلوم باشد
		while ( ob_get_level() > 0 && @ob_end_flush() ) { // phpcs:ignore
			continue;
		}
		$rows   = (array) get_option( 'stlh_co_reply', [] );
		$rows[] = $log;
		update_option( 'stlh_co_reply', array_slice( $rows, -20 ), false );
	} );
}, 0 );

/* نشانیِ مرحله‌ی بعد، همان لحظه ذخیره می‌شود تا قطعِ جواب آن را نبرد */
add_filter( 'woocommerce_payment_successful_result', static function ( $result, $order_id = 0 ) {
	if ( is_array( $result ) && 'success' === ( $result['result'] ?? '' ) && ! empty( $result['redirect'] ) && WC()->session ) {
		WC()->session->set( 'stlh_co_next', [ 'url' => (string) $result['redirect'], 'at' => time() ] );
		WC()->session->save_data();
	}
	return $result;
}, 999, 2 );

add_action( 'wc_ajax_stlh_co_resume', static function (): void {
	// گزارشِ مرورگر: جواب چه بود (کد و آغازِ متن؛ بی کلیدِ سفارش)
	$seen = sanitize_text_field( wp_unslash( $_POST['seen'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' !== $seen && WC()->session && WC()->session->get( 'stlh_co_next' ) ) {
		$rows   = (array) get_option( 'stlh_co_reply', [] );
		$rows[] = [ 'at' => gmdate( 'c' ), 'browser' => mb_substr( preg_replace( '/wc_order_\w+/', '***', $seen ), 0, 240 ) ];
		update_option( 'stlh_co_reply', array_slice( $rows, -20 ), false );
	}
	$next = WC()->session ? WC()->session->get( 'stlh_co_next' ) : null;
	if ( ! is_array( $next ) || time() - (int) ( $next['at'] ?? 0 ) > STLH_CO_RESUME_TTL ) {
		wp_send_json( [ 'url' => '' ] );
	}
	WC()->session->set( 'stlh_co_next', null );
	wp_send_json( [ 'url' => esc_url_raw( (string) $next['url'] ) ] );
} );

add_action( 'wp_footer', static function (): void {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	$url = wp_json_encode( WC_AJAX::get_endpoint( 'stlh_co_resume' ) );
	echo '<script id="stlh-co-resume" data-no-optimize="1" data-no-defer="1">(function(){function go(){var $=window.jQuery;'
		. 'if(!$)return setTimeout(go,200);$(document).ajaxError(function(e,x,s,t){'
		. 'if(!/wc-ajax=checkout(&|$)/.test((s&&s.url)||""))return;'
		. 'var f=$("form.checkout"),n=$(".woocommerce-NoticeGroup-checkout").hide();f.addClass("processing");'
		. 'function back(){f.removeClass("processing");n.show();}'
		. '$.ajax({url:' . $url . ',type:"POST",dataType:"json",data:{seen:[x&&x.status,String(t||"").slice(0,80),String((x&&x.responseText)||"").slice(0,120)].join(" | ")}})'
		. '.done(function(r){if(r&&r.url)window.location=r.url;else back();}).fail(back);'
		. '});}go();})();</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 99 );
