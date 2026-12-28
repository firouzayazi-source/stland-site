<?php
/**
 * واسطه‌ی درگاهِ سامان (۵ دی ۱۴۰۵، صاحب فروشگاه: «هاست ایران خریدم، درگاه را بالا بیاور»).
 * از آلمان اتصال به `sep.shaparak.ir` تایم‌اوت می‌شود. نشانیِ دو درخواستِ سرور در `.env`ِ افزونه‌ی سامان
 * به فایلِ واسطه روی هاستِ ایران عوض می‌شود. صفحه‌ی پرداختِ مشتری (مرورگر) دست نمی‌خورد.
 * نشانیِ واسطه و رمز فقط در پایگاه داده‌اند (`stlh_sep_relay`)؛ رمز را خودِ سایت می‌سازد و داخلِ فایلِ دانلودی می‌گذارد.
 * نشانیِ خالی = خاموش و رفتارِ قبلی.
 */
defined( 'ABSPATH' ) || exit;

function stlh_sep_relay(): array {
	$o = (array) get_option( 'stlh_sep_relay', [] );
	return [ 'url' => (string) ( $o['url'] ?? '' ), 'secret' => (string) ( $o['secret'] ?? '' ), 'secret_next' => (string) ( $o['secret_next'] ?? '' ), 'secret_bot' => (string) ( $o['secret_bot'] ?? '' ) ];
}

/** درخواستِ خالی به واسطه با این رمز؛ ۴۰۳ = رمز مالِ فایلِ روی هاست نیست */
function stlh_sep_relay_ping( string $url, string $secret ) {
	return wp_remote_post( rtrim( $url, '/' ) . '/k/' . $secret . '/OnlinePG/OnlinePG', [ 'timeout' => 20, 'headers' => [ 'Content-Type' => 'application/json' ], 'body' => '{}' ] );
}

/** خط‌های `.env`ِ افزونه‌ی سامان: `TOKEN_URL` و `PAYMENT_VERIFY` به واسطه، یا (نشانیِ خالی) برگشت به خودِ سامان */
function stlh_sep_env_rewrite( string $env, string $relay, string $secret ): string {
	$bank = 'https://sep.shaparak.ir';
	$base = '' === $relay ? $bank : rtrim( $relay, '/' ) . '/k/' . $secret;
	return (string) preg_replace_callback(
		'#^(TOKEN_URL|PAYMENT_VERIFY)=.*?(/OnlinePG/OnlinePG|/verifyTxnRandomSessionkey/[A-Za-z/]+)(?=[ \t]*\r?$)#m',
		static fn( $m ) => $m[1] . '=' . $base . $m[2],
		$env
	);
}

/** افزونه‌ی سامان با cURLِ خودش درخواست می‌فرستد؛ تنها جای عوض کردنِ مقصد همان `.env` اوست (بیرون از دسترسِ وب: ۴۰۳) */
function stlh_sep_env_sync(): string {
	$file = WP_PLUGIN_DIR . '/zhaket-woo-sep/.env';
	if ( ! is_readable( $file ) ) {
		return 'missing';
	}
	$o   = stlh_sep_relay();
	$old = (string) file_get_contents( $file );
	$new = stlh_sep_env_rewrite( $old, $o['url'], $o['secret'] );
	if ( $new === $old ) {
		return 'same';
	}
	return is_writable( $file ) && false !== file_put_contents( $file, $new, LOCK_EX ) ? 'written' : 'readonly';
}
// به‌روز شدنِ افزونه‌ی سامان `.env` را برمی‌گرداند؛ با اولین بازدیدِ پیشخوان دوباره تنظیم می‌شود
add_action( 'admin_init', static function (): void {
	if ( stlh_sep_relay()['url'] ) {
		stlh_sep_env_sync();
	}
} );

function stlh_sep_relay_is_self( string $url ): bool {
	return '' !== $url && strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
}

/** رمزِ در انتظار را امتحان می‌کند و اگر فایلِ تازه جواب داد جایش می‌نشاند؛ برمی‌گرداند: [ تنظیم، پاسخ، توضیح ] */
function stlh_sep_relay_try( array $o ): array {
	$note = '';
	if ( $o['secret_next'] ) {
		$r = stlh_sep_relay_ping( $o['url'], $o['secret_next'] );
		// فقط جوابی که از خودِ فایلِ تازه آمده (سرآیندِ واسطه) رمز را عوض می‌کند
		if ( ! is_wp_error( $r ) && wp_remote_retrieve_header( $r, 'x-relay-ip' ) ) {
			$o['secret']      = $o['secret_next'];
			$o['secret_next'] = '';
			return [ $o, $r, 'فایلِ تازه جواب داد و رمز عوض شد. ' ];
		}
		$note = 'فایلِ تازه هنوز روی هاست نیست؛ رمزِ قبلی ماند. ';
	}
	return [ $o, stlh_sep_relay_ping( $o['url'], $o['secret'] ), $note ];
}

/* یک بار: برگرداندنِ نشانیِ واسطه از نشانیِ خودِ سایت به هاستِ ایران و پذیرفتنِ فایلِ تازه اگر بارگذاری شده */
add_action( 'init', static function (): void {
	if ( wp_doing_ajax() || get_option( 'stlh_sep_relay_fix' ) || ! stlh_sep_relay_is_self( stlh_sep_relay()['url'] ) ) {
		return;
	}
	update_option( 'stlh_sep_relay_fix', time(), false );
	$o        = stlh_sep_relay();
	$o['url'] = 'https://relay.stland.ir/sep-relay/index.php';
	[ $o ]    = stlh_sep_relay_try( $o );
	update_option( 'stlh_sep_relay', $o, false );
	stlh_sep_env_sync();
}, 20 );

add_action( 'admin_menu', static function (): void {
	add_submenu_page( 'stland-hub', 'واسطه‌ی سامان', 'واسطه‌ی سامان', 'manage_options', 'stlh-sep-relay', 'stlh_sep_relay_page' );
}, 20 );

add_action( 'admin_post_stlh_sep_relay', static function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'forbidden', '', 403 );
	}
	check_admin_referer( 'stlh_sep_relay' );
	$o = stlh_sep_relay();
	if ( isset( $_POST['download'] ) ) {
		// رمزِ تازه تا وقتی فایلش روی هاست جواب نداده «در انتظار» می‌ماند؛ درگاه در این فاصله با رمزِ قبلی کار می‌کند
		$o['secret_next'] = $o['secret_next'] ?: bin2hex( random_bytes( 32 ) );
		$o['secret_bot']  = $o['secret_bot'] ?: bin2hex( random_bytes( 32 ) );
		update_option( 'stlh_sep_relay', $o, false );
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="index.php"' );
		echo strtr( (string) file_get_contents( STLH_DIR . 'includes/sep-relay-host.txt' ), [ '__SECRET__' => $o['secret_next'], '__BOT__' => $o['secret_bot'] ] ); // phpcs:ignore
		exit;
	}
	$o['url'] = esc_url_raw( trim( (string) wp_unslash( $_POST['url'] ?? '' ) ), [ 'https' ] );
	$r        = null;
	$note     = '';
	if ( stlh_sep_relay_is_self( $o['url'] ) ) { // ۷ دی ۱۴۰۵: نشانیِ خودِ سایت ذخیره شد و درگاه از کار افتاد
		$o['url'] = stlh_sep_relay()['url'];
		$note     = 'نشانیِ خودِ سایت واسطه نیست؛ نشانیِ قبلی ماند. ';
	}
	if ( isset( $_POST['test'] ) && $o['url'] ) {
		[ $o, $r, $n ] = stlh_sep_relay_try( $o );
		$note         .= $n;
	}
	update_option( 'stlh_sep_relay', $o, false );
	$msg  = 'saved';
	$sync = stlh_sep_env_sync();
	if ( 'readonly' === $sync || 'missing' === $sync ) {
		$msg = 'ذخیره شد، ولی فایلِ تنظیمِ افزونه‌ی سامان عوض نشد (' . $sync . ').';
	}
	if ( null !== $r ) {
		if ( is_wp_error( $r ) ) {
			$msg = $note . 'خطا: ' . str_replace( $o['secret'], '***', $r->get_error_message() );
		} else {
			$msg = $note . 'پاسخ ' . (int) wp_remote_retrieve_response_code( $r ) . ' — آی‌پیِ خروجیِ هاست: ' . ( wp_remote_retrieve_header( $r, 'x-relay-ip' ) ?: '؟' )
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
	echo '<p>۳. آزمایشِ درست: پاسخی از خودِ سامان (حتی خطای پارامتر). <code>403</code> یعنی فایلِ قدیمی روی هاست است؛ دوباره دانلود و بارگذاری کنید.</p>';
	if ( $o['secret_bot'] ) {
		echo '<h2>برای ربات</h2><p>در پنلِ ربات ← درگاه‌های پرداخت ← سامان، نشانیِ بالا را در «آدرس رلهٔ داخل ایران» و این رمز را در «راز مشترک رله» بگذارید. از این بخش عکس نفرستید.</p>'
			. '<p><input type="password" readonly dir="ltr" id="stlh-bot-key" class="regular-text" style="max-width:100%" autocomplete="off" value="' . esc_attr( $o['secret_bot'] ) . '"> '
			. '<button type="button" class="button" onclick="var b=this;navigator.clipboard.writeText(document.getElementById(\'stlh-bot-key\').value).then(function(){b.textContent=\'کپی شد\'})">کپیِ رمزِ ربات</button></p>';
	}
	echo '</div>';
}
