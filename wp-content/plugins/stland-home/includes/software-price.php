<?php
/**
 * قیمتِ اشتراک از نشانیِ عمومیِ حساب‌لند — در وردپرس تایپ نمی‌شود (صاحب فروشگاه، ۳ دی ۱۴۰۵). قرارداد: `docs/hesabland-price.md`.
 *
 * هر نیم ساعت (کارِ زمان‌بندی‌شده) و با هر «ذخیره» خوانده و در `stlh_soft_price` نگه داشته می‌شود؛ بازدیدکننده هیچ‌وقت منتظرِ حساب‌لند نمی‌ماند.
 *   • جواب آمد ولی قیمتی در آن نبود ⇒ همان لحظه «قیمت به‌زودی».
 *   • جوابی نیامد (قطعی یا خطای ۵۰۰) ⇒ قیمتِ آخر حداکثر `STLH_SOFT_PRICE_TTL` می‌ماند، بعد «قیمت به‌زودی».
 * وقتی نتیجه عوض شود فقط صفحه‌های «نرم‌افزارها» از حافظه‌ی موقت پاک می‌شوند.
 */
defined( 'ABSPATH' ) || exit;

const STLH_SOFT_PRICE     = 'stlh_soft_price';
const STLH_SOFT_PRICE_TTL = 6 * 3600;

function stlh_soft_int( mixed $v ): int {
	if ( is_int( $v ) || is_float( $v ) ) {
		return max( 0, (int) $v );
	}
	$s = strtr( (string) ( is_string( $v ) ? $v : '' ), [ '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', ',' => '', '٬' => '' ] );
	return preg_match( '/^\s*(\d{1,12})\s*$/', $s, $m ) ? (int) $m[1] : 0;
}

/** متنِ جواب ⇒ طرح‌ها [title, price (تومان), period]؛ آرایه‌ی خالی = قیمتی نیست */
function stlh_soft_price_parse( string $body ): array {
	$j = json_decode( trim( $body ), true );
	if ( ! is_array( $j ) ) {
		$n = stlh_soft_int( trim( $body ) ); // متنِ ساده: فقط خودِ عدد
		return $n ? [ [ 'title' => '', 'price' => $n, 'period' => '' ] ] : [];
	}
	$cur  = strtoupper( (string) ( is_string( $j['currency'] ?? '' ) ? ( $j['currency'] ?? '' ) : '?' ) );
	if ( ! in_array( $cur, [ '', 'IRT', 'IRR' ], true ) ) {
		return []; // واحدِ ناشناخته: قیمتِ غلط نشان ندهیم
	}
	$rows = isset( $j['plans'] ) && is_array( $j['plans'] ) ? $j['plans'] : [ $j ];
	$out  = [];
	foreach ( array_slice( $rows, 0, 8 ) as $r ) {
		$price = is_array( $r ) ? stlh_soft_int( $r['price'] ?? $r['amount'] ?? null ) : 0;
		$price = 'IRR' === $cur ? intdiv( $price, 10 ) : $price; // صفحه همیشه تومان
		if ( $price ) {
			$name  = $r['title'] ?? $r['name'] ?? $r['label'] ?? '';
			$out[] = [
				'title'  => mb_substr( sanitize_text_field( (string) ( is_scalar( $name ) ? $name : '' ) ), 0, 40 ),
				'price'  => $price,
				'period' => mb_substr( sanitize_text_field( (string) ( is_scalar( $r['period'] ?? '' ) ? ( $r['period'] ?? '' ) : '' ) ), 0, 20 ),
			];
		}
	}
	return $out;
}

/** روزهای آزمایشی که حساب‌لند اعلام کرده (۰ = نگفته) */
function stlh_soft_price_trial( string $body ): int {
	$j = json_decode( trim( $body ), true );
	$n = is_array( $j ) ? stlh_soft_int( $j['trial_days'] ?? 0 ) : 0;
	return $n <= 366 ? $n : 0;
}

/** روزهای آزمایشیِ تازه‌خوانده‌شده */
function stlh_soft_trial_days( string $url ): int {
	$r = '' === $url ? [] : stlh_soft_price_rec( $url );
	return time() - (int) ( $r['ok_at'] ?? 0 ) <= STLH_SOFT_PRICE_TTL ? (int) ( $r['trial'] ?? 0 ) : 0;
}

function stlh_soft_price_rec( string $url ): array {
	return (array) ( ( (array) get_option( STLH_SOFT_PRICE, [] ) )[ $url ] ?? [] );
}

/** طرح‌هایی که الان می‌شود نشان داد */
function stlh_soft_plans( string $url, ?int $now = null ): array {
	$r = '' === $url ? [] : stlh_soft_price_rec( $url );
	return ( $now ?? time() ) - (int) ( $r['ok_at'] ?? 0 ) <= STLH_SOFT_PRICE_TTL ? (array) ( $r['plans'] ?? [] ) : [];
}

/** یک بار خواندن از حساب‌لند؛ false = جوابی نیامد */
function stlh_soft_price_fetch( string $url ): bool {
	$res  = wp_remote_get( $url, [ 'timeout' => 6, 'redirection' => 2, 'limit_response_size' => 65536, 'headers' => [ 'Accept' => 'application/json' ] ] );
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	$all  = (array) get_option( STLH_SOFT_PRICE, [] );
	$rec  = (array) ( $all[ $url ] ?? [] );
	$rec['tried_at'] = time();
	$rec['code']     = $code;
	if ( $code > 0 && $code < 500 ) {
		$body         = 200 === $code ? (string) wp_remote_retrieve_body( $res ) : '';
		$rec['plans'] = stlh_soft_price_parse( $body );
		$rec['trial'] = stlh_soft_price_trial( $body );
		$rec['ok_at'] = time();
	}
	$all[ $url ] = $rec;
	update_option( STLH_SOFT_PRICE, $all, false );
	return $code > 0 && $code < 500;
}

/** @return string[] نشانی‌های قیمتی که محصولی از آن می‌خواند */
function stlh_soft_price_urls(): array {
	$urls = [];
	foreach ( stlh_soft_all() as $p ) {
		$d = stlh_soft_data( $p->ID );
		if ( 'remote' === $d['price_src'] && '' !== $d['price_url'] ) {
			$urls[] = $d['price_url'];
		}
	}
	return array_values( array_unique( $urls ) );
}

/** همه‌ی نشانی‌ها را بخوان؛ اگر چیزی که دیده می‌شود عوض شد، صفحه‌ها تازه شوند */
function stlh_soft_price_refresh(): void {
	$shown = [];
	foreach ( stlh_soft_price_urls() as $u ) {
		stlh_soft_price_fetch( $u );
		$shown[ $u ] = [ stlh_soft_plans( $u ), stlh_soft_trial_days( $u ) ];
	}
	$sig = md5( (string) wp_json_encode( $shown ) );
	if ( get_option( 'stlh_soft_price_sig' ) !== $sig ) {
		update_option( 'stlh_soft_price_sig', $sig, false );
		stlh_soft_purge();
	}
}

add_filter( 'cron_schedules', static function ( $s ) {
	$s['stlh_half_hour'] = [ 'interval' => 1800, 'display' => 'هر نیم ساعت' ];
	return $s;
} );
add_action( 'stlh_soft_price_cron', 'stlh_soft_price_refresh' );
add_action( 'init', static function (): void {
	if ( ! wp_next_scheduled( 'stlh_soft_price_cron' ) ) {
		wp_schedule_event( time() + 120, 'stlh_half_hour', 'stlh_soft_price_cron' );
	}
}, 70 );
