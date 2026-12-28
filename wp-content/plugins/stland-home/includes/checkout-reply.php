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
 * علت (سفارشِ ۴۵۷۲۴، گزارشِ خودِ مرورگر): Nginx با ۵۰۲ جواب داد با اینکه PHP جوابِ سالم فرستاده بود. فایلِ خطای PHP برای سایت نوشتنی نیست،
 * پس هشدارها از همان راهِ جواب (stderr) به Nginx می‌روند؛ ۲۳ هشدار (~۴٫۰ کیلوبایت) که سرآیند را روی مرزِ بافرِ ۴ کیلوبایتی ببرد = ۵۰۲.
 */
defined( 'ABSPATH' ) || exit;

const STLH_CO_RESUME_TTL = 180;

function stlh_php_log_file(): string {
	return rtrim( sys_get_temp_dir(), '/' ) . '/stlh-php-' . substr( md5( ABSPATH ), 0, 10 ) . '.log';
}

/*
 * وقتی فایلِ خطای سرور نوشتنی نیست: اول فایلِ خودمان (بیرون از ریشه‌ی سایت، خواندن: `disk?errors=1`)؛ اگر سرور اجازه‌ی عوض کردنش را
 * ندهد، هشدار و یادداشت گزارش نمی‌شوند و فقط خطای کشنده می‌ماند. `set_error_handler` کافی نبود: افزونه‌ی دیگری برش می‌داشت (سنجیده شد).
 */
function stlh_quiet_log(): void {
	$cur = (string) ini_get( 'error_log' );
	if ( 'cli' === PHP_SAPI || ( '' !== $cur && @is_writable( $cur ) ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return;
	}
	$own = stlh_php_log_file();
	if ( @filesize( $own ) > 2 * 1048576 ) { // phpcs:ignore
		@unlink( $own ); // phpcs:ignore
	}
	if ( @touch( $own ) && @chmod( $own, 0600 ) ) { // phpcs:ignore
		@ini_set( 'error_log', $own ); // phpcs:ignore
		if ( ini_get( 'error_log' ) === $own ) {
			return;
		}
	}
	error_reporting( error_reporting() & ( E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR ) ); // phpcs:ignore
}
stlh_quiet_log();
add_action( 'init', 'stlh_quiet_log', PHP_INT_MIN );
add_action( 'wp_loaded', 'stlh_quiet_log', PHP_INT_MAX );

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
	$log  = [ 'id' => wp_generate_password( 8, false ), 'at' => gmdate( 'c' ), 'admin' => current_user_can( 'manage_options' ), 'warn' => 0, 'warn_bytes' => 0 ];
	$prev = set_error_handler( static function ( $no, $str, $file = '', $line = 0 ) use ( &$log, &$prev ) {
		++$log['warn'];
		$log['warn_bytes'] += strlen( $str . $file ) + 60;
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
	/*
	 * جواب پیش از کارهای پایانی (پیامک، پاک‌سازی، گزارش) فرستاده شود: سایت هر بار جوابِ سالم می‌ساخت ولی به مرورگر نمی‌رسید، پس قطع
	 * شدن بعد از ساختِ جواب و پیش از ارسالِ آن است. نشستِ مشتری در ادامه‌ی همین `shutdown` ذخیره می‌شود و دست نمی‌خورد.
	 */
	add_action( 'shutdown', static function () use ( &$log ): void {
		while ( ob_get_level() > 0 && @ob_end_flush() ) { // phpcs:ignore
			continue;
		}
		$log['sent'] = function_exists( 'fastcgi_finish_request' ) && fastcgi_finish_request();
		$log['ms']   = (int) round( ( microtime( true ) - (float) ( $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime( true ) ) ) * 1000 );
	}, -999 );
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
		$log['end'] = false;
		$save       = static function () use ( &$log ): void {
			$rows = array_values( array_filter( (array) get_option( 'stlh_co_reply', [] ), static fn( $r ) => ( $r['id'] ?? '' ) !== $log['id'] ) );
			$rows[] = $log;
			update_option( 'stlh_co_reply', array_slice( $rows, -20 ), false );
		};
		$save();
		// آخرین کارِ درخواست: اگر `end` درست نشد، چیزی در کارهای پایانیِ دیگر PHP را قطع کرده
		register_shutdown_function( static function () use ( &$log, $save ): void {
			$log['end'] = true;
			$save();
		} );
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
