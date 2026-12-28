<?php
/**
 * ایمیلِ سایت از صندوقِ خودِ دامنه (۷ دی ۱۴۰۵، صاحب فروشگاه: «ایمیل را فعال کنیم»). سرورِ سایت `mail()` ندارد؛ همه‌ی نامه‌ها با SMTPِ
 * صندوقِ روی هاستِ ایمیل می‌روند.
 * ⛔ رمزِ صندوق فقط در «استوک لند ← ایمیلِ سایت» وارد و رمزگذاری‌شده در `stlh_mail` ذخیره می‌شود؛ نه در مخزن، نه در پاسخِ هیچ نشانی.
 * نامه‌ها بعد از رسیدنِ جواب به مشتری فرستاده می‌شوند تا هاستِ ایمیلِ کند «ثبت سفارش» را معطل نکند.
 */
defined( 'ABSPATH' ) || exit;

/** میزبان‌ها به ترتیبِ امتحان؛ هر دو همان هاستِ ایمیل‌اند و دومی گواهیِ معتبرِ آزموده دارد */
const STLH_MAIL_HOSTS = [ [ 'mail.stland.ir', 465 ], [ 'relay.stland.ir', 465 ], [ 'mail.stland.ir', 587 ], [ 'relay.stland.ir', 587 ] ];

function stlh_mail_opt(): array {
	return (array) get_option( 'stlh_mail', [] ) + [ 'user' => 'info@stland.ir', 'pass' => '', 'host' => '', 'port' => 0 ];
}

function stlh_mail_seal( string $plain ): string {
	$iv  = random_bytes( 12 );
	$tag = '';
	$out = openssl_encrypt( $plain, 'aes-256-gcm', hash( 'sha256', wp_salt( 'auth' ) . 'stlh-mail', true ), OPENSSL_RAW_DATA, $iv, $tag );
	return false === $out ? '' : base64_encode( $iv . $tag . $out ); // phpcs:ignore
}

function stlh_mail_unseal( string $sealed ): string {
	$raw = (string) base64_decode( $sealed, true ); // phpcs:ignore
	return strlen( $raw ) < 29 ? '' : (string) openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', hash( 'sha256', wp_salt( 'auth' ) . 'stlh-mail', true ), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
}

function stlh_mail_setup( $m, string $host, int $port, string $user, string $pass ): void {
	$m->isSMTP();
	$m->Host       = $host;
	$m->Port       = $port;
	$m->SMTPSecure = 465 === $port ? 'ssl' : 'tls';
	$m->SMTPAuth   = true;
	$m->Username   = $user;
	$m->Password   = $pass;
	$m->Timeout    = 10;
	$m->Hostname   = 'stland.ir';
}

function stlh_mail_on(): bool {
	$o = stlh_mail_opt();
	return '' !== $o['host'] && '' !== $o['pass'];
}

add_action( 'phpmailer_init', static function ( $m ): void {
	$o = stlh_mail_opt();
	if ( ! stlh_mail_on() ) {
		return;
	}
	stlh_mail_setup( $m, (string) $o['host'], (int) $o['port'], (string) $o['user'], stlh_mail_unseal( (string) $o['pass'] ) );
	// فرستنده همیشه خودِ صندوق، وگرنه گیرنده (جیمیل…) نامه را هرزنامه می‌داند
	$name = in_array( $m->FromName, [ '', 'WordPress' ], true ) ? wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) : $m->FromName;
	$m->setFrom( (string) $o['user'], $name );
}, 999 );

function stlh_mail_log( bool $ok, string $subject, string $err = '' ): void {
	$log   = (array) get_option( 'stlh_mail_log', [] );
	$log[] = [ 'at' => gmdate( 'c' ), 'ok' => $ok, 'subject' => mb_substr( $subject, 0, 80 ), 'err' => mb_substr( preg_replace( '/[^\s@<>]+@/', '***@', wp_strip_all_tags( $err ) ), 0, 200 ) ];
	update_option( 'stlh_mail_log', array_slice( $log, -15 ), false );
}
add_action( 'wp_mail_failed', static fn( $e ) => stlh_mail_log( false, (string) ( $e->get_error_data()['subject'] ?? '' ), $e->get_error_message() ) );
add_action( 'wp_mail_succeeded', static fn( $d ) => stlh_mail_log( true, (string) ( $d['subject'] ?? '' ) ) );

/* صف: نامه در `shutdown` و بعد از بسته شدنِ جواب می‌رود */
add_filter( 'pre_wp_mail', static function ( $pre, $atts ) {
	if ( null !== $pre || ! empty( $GLOBALS['stlh_mail_now'] ) || ! stlh_mail_on() || ! function_exists( 'fastcgi_finish_request' ) ) {
		return $pre;
	}
	// نوعِ متن را بعضی افزونه‌ها با فیلترِ موقت می‌دهند که تا `shutdown` برداشته شده
	$GLOBALS['stlh_mail_queue'][] = [ $atts, (string) apply_filters( 'wp_mail_content_type', 'text/plain' ) ];
	return true;
}, 999, 2 );

add_action( 'shutdown', static function (): void {
	$queue = $GLOBALS['stlh_mail_queue'] ?? [];
	if ( ! $queue ) {
		return;
	}
	fastcgi_finish_request();
	ignore_user_abort( true );
	set_time_limit( 120 );
	$GLOBALS['stlh_mail_now'] = true;
	foreach ( $queue as [ $a, $type ] ) {
		$set = static fn( $t ) => 'text/plain' === $t ? $type : $t;
		add_filter( 'wp_mail_content_type', $set, 1 );
		wp_mail( $a['to'], $a['subject'], $a['message'], $a['headers'], $a['attachments'] );
		remove_filter( 'wp_mail_content_type', $set, 1 );
	}
}, 50 );

/** وارد شدن به صندوق با اولین میزبانی که جواب بدهد؛ رمزِ غلط فقط یک بار امتحان می‌شود (قفلِ هاست) */
function stlh_mail_connect( string $user, string $pass ): array {
	require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
	require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
	require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
	$errs = [];
	foreach ( STLH_MAIL_HOSTS as [ $host, $port ] ) {
		$m = new PHPMailer\PHPMailer\PHPMailer( true );
		stlh_mail_setup( $m, $host, $port, $user, $pass );
		try {
			if ( $m->smtpConnect() ) {
				$m->smtpClose();
				return [ 'host' => $host, 'port' => $port, 'err' => '' ];
			}
			$errs[] = "$host:$port";
		} catch ( Throwable $e ) {
			$code = (string) ( $m->getSMTPInstance()->getError()['smtp_code'] ?? '' );
			if ( in_array( $code, [ '535', '534', '530' ], true ) ) {
				return [ 'host' => '', 'port' => 0, 'err' => 'نام یا رمزِ صندوق درست نیست (۵۳۵).' ];
			}
			$errs[] = "$host:$port " . mb_substr( wp_strip_all_tags( $e->getMessage() ), 0, 90 );
		}
	}
	return [ 'host' => '', 'port' => 0, 'err' => 'به هاستِ ایمیل نرسید: ' . implode( ' | ', $errs ) ];
}

/** وضعیت بی رمز: رکوردهای دامنه، رسیدن به درگاه‌های هاست، آخرین ارسال‌ها */
add_action( 'rest_api_init', static function (): void {
	register_rest_route( 'stland/v1', '/mail-check', [
		'methods'             => 'GET',
		'permission_callback' => static fn() => current_user_can( 'manage_options' ),
		'callback'            => static function (): array {
			$o   = stlh_mail_opt();
			$out = [ 'on' => stlh_mail_on(), 'has_pass' => '' !== $o['pass'], 'host' => $o['host'], 'port' => $o['port'], 'queue' => function_exists( 'fastcgi_finish_request' ), 'dns' => [], 'reach' => [] ];
			foreach ( [ [ 'stland.ir', DNS_MX ], [ 'stland.ir', DNS_TXT ], [ 'default._domainkey.stland.ir', DNS_TXT ], [ '_dmarc.stland.ir', DNS_TXT ], [ 'mail.stland.ir', DNS_A ], [ 'relay.stland.ir', DNS_A ] ] as [ $n, $t ] ) {
				foreach ( (array) @dns_get_record( $n, $t ) as $r ) { // phpcs:ignore
					$out['dns'][] = $n . ' ' . ( $r['type'] ?? '' ) . ' ' . ( $r['target'] ?? $r['txt'] ?? $r['ip'] ?? '' );
				}
			}
			foreach ( STLH_MAIL_HOSTS as [ $h, $p ] ) {
				$t0 = microtime( true );
				$s  = @stream_socket_client( ( 465 === $p ? 'ssl://' : 'tcp://' ) . "$h:$p", $no, $er, 8 ); // phpcs:ignore
				if ( $s ) {
					stream_set_timeout( $s, 5 );
				}
				$out['reach'][ "$h:$p" ] = [ 'ok' => (bool) $s, 'ms' => (int) ( ( microtime( true ) - $t0 ) * 1000 ), 'say' => $s ? trim( (string) fgets( $s, 200 ) ) : "$no $er" . ( $no ? '' : ' ' . ( error_get_last()['message'] ?? '' ) ) ];
				if ( $s ) {
					fclose( $s ); // phpcs:ignore
				}
			}
			$out['log'] = (array) get_option( 'stlh_mail_log', [] );
			return $out;
		},
	] );
} );

add_action( 'admin_menu', static function (): void {
	add_submenu_page( 'stland-hub', 'ایمیلِ سایت', 'ایمیلِ سایت', 'manage_options', 'stlh-mail', 'stlh_mail_page' );
}, 20 );

add_action( 'admin_post_stlh_mail', static function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'forbidden', '', 403 );
	}
	check_admin_referer( 'stlh_mail' );
	$o    = stlh_mail_opt();
	$user = sanitize_email( (string) wp_unslash( $_POST['user'] ?? '' ) );
	$new  = (string) wp_unslash( $_POST['pass'] ?? '' ); // phpcs:ignore -- رمز دست‌نخورده
	$pass = '' !== $new ? $new : stlh_mail_unseal( (string) $o['pass'] );
	$to   = sanitize_email( (string) wp_unslash( $_POST['to'] ?? '' ) );
	if ( ! $user || '' === $pass ) {
		$msg = 'نشانیِ صندوق و رمزش را بنویسید.';
	} else {
		$c = stlh_mail_connect( $user, $pass );
		if ( '' === $c['host'] ) {
			$msg = $c['err'] . ' چیزی ذخیره نشد.';
		} else {
			update_option( 'stlh_mail', [ 'user' => $user, 'pass' => stlh_mail_seal( $pass ), 'host' => $c['host'], 'port' => $c['port'] ], false );
			if ( isset( $_POST['admin'] ) ) {
				update_option( 'admin_email', $user );
			}
			$GLOBALS['stlh_mail_now'] = true;
			$sent = wp_mail( array_values( array_unique( array_filter( [ $user, $to ] ) ) ), 'آزمایشِ ایمیلِ استوک لند', "این نامه را سایتِ stland.ir فرستاده است. اگر آن را می‌بینید، ایمیلِ سایت کار می‌کند." );
			$msg  = $sent ? 'وصل شد و نامه‌ی آزمایشی رفت. صندوق و پوشه‌ی هرزنامه را ببینید.' : 'رمز درست بود و ذخیره شد، ولی نامه‌ی آزمایشی نرفت؛ علت در جدولِ پایین است.';
		}
	}
	set_transient( 'stlh_mail_msg', $msg, 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=stlh-mail' ) );
	exit;
} );

function stlh_mail_page(): void {
	$o   = stlh_mail_opt();
	$msg = (string) get_transient( 'stlh_mail_msg' );
	delete_transient( 'stlh_mail_msg' );
	echo '<div class="wrap" dir="rtl"><h1>ایمیلِ سایت</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<p>وضعیت: <strong>' . ( stlh_mail_on() ? 'وصل' : 'هنوز وصل نیست' ) . '</strong></p>';
	echo '<form method="post" autocomplete="off" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="stlh_mail">';
	wp_nonce_field( 'stlh_mail' );
	$in = 'dir="ltr" class="regular-text" style="max-width:100%"';
	echo '<p><label>نشانیِ صندوق<br><input type="email" required ' . $in . ' name="user" value="' . esc_attr( $o['user'] ) . '"></label></p>'; // phpcs:ignore
	echo '<p><label>رمزِ همین صندوق' . ( $o['pass'] ? ' (ذخیره شده؛ خالی = همان قبلی)' : '' ) . '<br><input type="password" autocomplete="new-password" ' . $in . ' name="pass" value=""></label></p>'; // phpcs:ignore
	echo '<p><label>نامه‌ی آزمایشی به این نشانی هم برود (مثلاً جیمیلِ خودتان)<br><input type="email" ' . $in . ' name="to" value=""></label></p>'; // phpcs:ignore
	echo '<p><label><input type="checkbox" name="admin" value="1"' . checked( get_option( 'admin_email' ) !== $o['user'], true, false ) . '> خبرهای سایت (فرم‌ها، پیام‌های وردپرس) هم به همین صندوق بیاید. الان می‌رود به: <code dir="ltr">' . esc_html( (string) get_option( 'admin_email' ) ) . '</code></label></p>';
	echo '<p><button class="button button-primary">ذخیره و آزمایش</button></p></form>';
	$log = array_reverse( (array) get_option( 'stlh_mail_log', [] ) );
	if ( $log ) {
		echo '<h2>آخرین ارسال‌ها</h2><ul>';
		foreach ( $log as $r ) {
			echo '<li>' . ( $r['ok'] ? '✅ ' : '❌ ' ) . esc_html( wp_date( 'H:i', strtotime( $r['at'] ) ) . ' — ' . $r['subject'] . ( $r['err'] ? ' — ' . $r['err'] : '' ) ) . '</li>';
		}
		echo '</ul>';
	}
	echo '</div>';
}
