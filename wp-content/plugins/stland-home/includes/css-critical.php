<?php
/**
 * CSSِ لازمِ هر صفحه داخلِ خودِ صفحه، فایلِ کامل پشتِ سرش — بی حذفِ هیچ قاعده‌ای.
 *
 * صاحب فروشگاه (۲ دی ۱۴۰۵): «سرعت را در بالاترین حالتِ ممکن ببر بالا، بدونِ تخریبِ امکانات». فایلِ ترکیبیِ LiteSpeed
 * ~۱٫۷ مگابایت است (~۲۷۰ کیلوبایت فشرده) و تا کامل نرسد هیچ چیز روی صفحه دیده نمی‌شد. این‌جا قاعده‌هایی که کلاسشان در
 * HTMLِ همین صفحه هست (به‌علاوه‌ی کلاس‌های حالت مثلِ active/show/swiper-*) داخلِ صفحه می‌آیند و خودِ فایلِ کامل بی آن‌که
 * نمایش را نگه دارد بار می‌شود. فرقش با css-purge.php: چیزی کم نمی‌شود؛ هر چه جا بماند با رسیدنِ فایلِ کامل درست است.
 *
 * خاموش: گزینه‌ی `stlh_css_critical` = `0`؛ آزمایشِ یک صفحه: `?stlh_nocrit=1`.
 */
defined( 'ABSPATH' ) || exit;

const STLH_CRIT_VER   = 1;
/** نویسه‌های `assets/fonts/*-mini.woff2` (ساخته با fonttools از قلم‌های خودِ قالب) */
const STLH_CRIT_ICONS = [
	'fa' => 'U+f002,U+f004,U+f005,U+f007,U+f00c,U+f00d,U+f015,U+f017,U+f025,U+f02b,U+f053,U+f054,U+f057,U+f058,U+f05a,U+f060,U+f061,U+f067,U+f068,U+f06a,U+f06e,U+f070,U+f071,U+f077,U+f078,U+f07a,U+f095,U+f0a8,U+f0a9,U+f0c9,U+f0d1,U+f0e0,U+f104,U+f105,U+f106,U+f107,U+f110,U+f111,U+f129,U+f1ad,U+f1f8,U+f290,U+f2ed,U+f2f1,U+f3c5,U+f3ce',
	'bk' => 'U+e009,U+e019,U+e01f,U+e025,U+e035,U+e037,U+e03a,U+e045,U+e046,U+e04c,U+e050,U+e055,U+e05e,U+e06c,U+e07c,U+e080,U+e08e,U+e092,U+e099,U+e09a,U+e09b,U+e09c,U+e09e,U+e0a5,U+e0b3,U+e0ba,U+e0bc,U+e0bf,U+e0c1,U+e0cd,U+e0dc,U+e0f5,U+e0fb,U+e108,U+e119,U+e12a,U+e134,U+e136,U+e139,U+e149,U+e15f,U+e161,U+e163,U+e16b,U+e175,U+e17a,U+e17e,U+e180,U+e182,U+e185,U+e189,U+e18b,U+e18d,U+e191,U+e193,U+e1d5,U+e1d8,U+e1e3,U+e1ed',
];
/**
 * فایلِ کامل بعد از بالا آمدنِ صفحه و در لحظه‌ی بیکاریِ گوشی اعمال می‌شود: محاسبه‌ی دوباره‌ی همه‌ی قاعده‌ها روی گوشیِ ضعیف
 * ~۳۰۰ میلی‌ثانیه است و پیش از این وسطِ راه افتادنِ اسکریپت‌ها می‌افتاد.
 * سقفِ ۴ ثانیه: نشانِ بیرونی (اینماد) که دیر بیاید رویدادِ load را عقب می‌اندازد.
 */
const STLH_CRIT_SWAP  = "var l=this,d=0;l.onload=null;function f(){l.media='all'}function a(){if(d++)return;setTimeout(function(){window.requestIdleCallback?window.requestIdleCallback(f,{timeout:2000}):f()},300)}if(document.readyState=='complete')a();else{window.addEventListener('load',a);setTimeout(a,4000)}";
/** کلاس‌هایی که اسکریپت‌ها بعداً می‌گذارند؛ قاعده‌هایشان همیشه می‌ماند */
const STLH_CRIT_STATE = '/^(?:active|show|shown|open|opened|close|closed|loaded|loading|hidden|hide|in|out|fade|collapse|collapsing|collapsed|current|selected|disabled|sticky|fixed|js|lazy\w*|is-[\w-]+|has-[\w-]+|no-[\w-]+|swiper[\w-]*|flickity[\w-]*|slick[\w-]*|litespeed-loaded|entered|woocommerce-js|stlh[\w-]*|st-[\w-]+|noUi[\w-]*|bk-spa[\w-]*|readmore\w*|exit-zoom)$/i';

/** CSS ← درخت: [ 'r', انتخابگرها, بدنه ] | [ 'm', پیش‌درآمد, فرزندان ] | [ 'x', متنِ خام ]؛ null یعنی نشد (فایل دست نخورد) */
function stlh_crit_parse( string $css, int &$i = 0, int $depth = 0 ): ?array {
	$out  = [];
	$n    = strlen( $css );
	$skip = '"(?:[^"\\\\]++|\\\\.)*+"|\'(?:[^\'\\\\]++|\\\\.)*+\'|url\((?!\s*["\'])[^)]*+\)|/\*.*?\*/|\\\\.';
	while ( $i < $n ) {
		if ( ! preg_match( '~\G((?:[^{};"\'/u\\\\]++|' . $skip . '|[/u])*+)([{};]|$)~s', $css, $m, 0, $i ) ) {
			return null;
		}
		$i  += strlen( $m[0] );
		$pre = trim( (string) preg_replace( '~/\*.*?\*/~s', '', $m[1] ) );
		if ( '}' === $m[2] ) {
			return $depth ? $out : null;
		}
		if ( '{' !== $m[2] ) {
			if ( '' !== $pre ) {
				$out[] = [ 'x', $pre . ';' ];
			}
			if ( '' === $m[2] ) {
				break;
			}
			continue;
		}
		if ( preg_match( '/^@(?:media|supports|layer|container)\b/i', $pre ) ) {
			$kids = stlh_crit_parse( $css, $i, $depth + 1 );
			if ( null === $kids ) {
				return null;
			}
			$out[] = [ 'm', $pre, $kids ];
			continue;
		}
		$start = $i;
		$open  = 1;
		while ( $open ) {
			if ( ! preg_match( '~\G(?:[^{}"\'/u\\\\]++|' . $skip . '|[/u])*+([{}])~s', $css, $b, 0, $i ) ) {
				return null;
			}
			$i    += strlen( $b[0] );
			$open += '{' === $b[1] ? 1 : -1;
		}
		$body  = substr( $css, $start, $i - $start - 1 );
		$out[] = '@' === ( $pre[0] ?? '' ) ? [ 'x', $pre . '{' . $body . '}' ] : [ 'r', stlh_crit_selectors( $pre ), $body ];
	}
	return $depth ? null : $out;
}

/** «a, b» ← [ [ متن, کلاس‌ها, شناسه‌ها ], … ] */
function stlh_crit_selectors( string $list ): array {
	$out = [];
	foreach ( preg_split( '/,(?![^()]*(?:\([^()]*\)[^()]*)*\))/', $list ) ?: [] as $s ) {
		$s    = trim( $s );
		$bare = $s;
		do { // داخلِ :not/:is/:where/:has شرط حساب نمی‌شود (بیشتر نگه داشتن بی‌خطر است)
			$bare = (string) preg_replace( '/:[a-z-]+\([^()]*\)|\[[^\]]*\]/i', '', $bare, -1, $c );
		} while ( $c );
		preg_match_all( '/([.#])((?:[\w-]|[^\x00-\x7F]|\\\\.)+)/', $bare, $m, PREG_SET_ORDER );
		$cls = $ids = [];
		foreach ( $m as $x ) {
			$name = str_replace( '\\', '', $x[2] );
			if ( preg_match( STLH_CRIT_STATE, $name ) ) {
				continue;
			}
			if ( '#' === $x[1] ) {
				$ids[] = $name;
			} else {
				$cls[] = $name;
			}
		}
		$out[] = [ $s, $cls, $ids ];
	}
	return $out;
}

/** فقط قاعده‌هایی که کلاس و شناسه‌شان در صفحه هست */
function stlh_crit_pick( array $tree, array $cls, array $ids ): string {
	$css = '';
	foreach ( $tree as $n ) {
		if ( 'm' === $n[0] ) {
			if ( ! preg_match( '/^@media\s+print\b/i', $n[1] ) && '' !== ( $in = stlh_crit_pick( $n[2], $cls, $ids ) ) ) {
				$css .= $n[1] . '{' . $in . '}';
			}
			continue;
		}
		if ( 'x' === $n[0] ) {
			$css .= $n[1];
			continue;
		}
		$keep = [];
		foreach ( $n[1] as [ $s, $c, $i ] ) {
			foreach ( $c as $x ) {
				if ( ! isset( $cls[ $x ] ) ) {
					continue 2;
				}
			}
			foreach ( $i as $x ) {
				if ( ! isset( $ids[ $x ] ) ) {
					continue 2;
				}
			}
			$keep[] = $s;
		}
		if ( $keep ) {
			$css .= implode( ',', $keep ) . '{' . $n[2] . '}';
		}
	}
	return $css;
}

/** کلاس‌ها و شناسه‌های HTML: [ کلاس => 1 ], [ شناسه => 1 ] */
function stlh_crit_tokens( string $html ): array {
	preg_match_all( '/\bclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $html, $c );
	preg_match_all( '/\bid\s*=\s*["\']([^"\']+)["\']/i', $html, $d );
	$cls = [];
	foreach ( array_merge( $c[1], $c[2] ) as $v ) {
		foreach ( preg_split( '/\s+/', html_entity_decode( $v ), -1, PREG_SPLIT_NO_EMPTY ) as $x ) {
			$cls[ $x ] = 1;
		}
	}
	return [ $cls, array_fill_keys( $d[1], 1 ) ];
}

/** انیمیشن‌ها و قلم‌هایی که در نتیجه به کار نرفته‌اند داخلِ صفحه نمی‌آیند (در فایلِ کامل هستند) */
function stlh_crit_trim( string $css ): string {
	$re   = '~@(?:-webkit-)?keyframes\s+([\w-]+)\s*\{(?:[^{}]++|\{[^{}]*+\})*+\}|@font-face\s*\{[^{}]*+\}~i';
	$rest = (string) preg_replace( $re, '', $css );
	return (string) preg_replace_callback( $re, static function ( array $m ) use ( $rest ): string {
		if ( ! empty( $m[1] ) ) {
			return preg_match( '/animation[^;}]*\b' . preg_quote( $m[1], '/' ) . '\b/i', $rest ) ? $m[0] : '';
		}
		return preg_match( '/font-family\s*:\s*["\']?([^;"\'}]+)/i', $m[0], $f ) && false !== stripos( $rest, trim( $f[1] ) ) ? $m[0] : '';
	}, $css );
}

/** HTMLِ نهایی: CSSِ لازم درون‌خط، فایلِ کامل بی توقفِ نمایش */
function stlh_crit_apply( string $html, string $css, string $icons = '' ): string {
	if ( ! preg_match( '#<link\b[^>]*data-optimized="2"[^>]*rel="stylesheet"[^>]*href="([^"]+/litespeed/css/[^"]+)"[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE )
		|| $m[0][1] > (int) stripos( $html, '</head>' ) ) {
		return $html;
	}
	$i    = 0;
	$tree = stlh_crit_parse( $css, $i );
	if ( ! $tree ) {
		return $html;
	}
	[ $cls, $ids ] = stlh_crit_tokens( $html );
	$in = stlh_crit_trim( stlh_crit_pick( $tree, $cls, $ids ) );
	if ( strlen( $in ) < 20000 || strlen( $in ) > 600000 || false !== stripos( $in, '</style' ) ) {
		return $html; // نتیجه‌ی غیرعادی: همان رفتارِ قبلی
	}
	$href = $m[1][0];
	// media=print نمایش را نگه نمی‌دارد؛ با رسیدنِ فایل all می‌شود. قاعده‌ها همان و به همان ترتیب‌اند، پس ظاهر عوض نمی‌شود.
	$new = '<style id="stlh-crit">' . $in . '</style>'
		. '<link data-optimized="2" rel="stylesheet" href="' . $href . '" media="print" onload="' . STLH_CRIT_SWAP . '">'
		. '<noscript><link rel="stylesheet" href="' . $href . '"></noscript>' . $icons;
	return substr_replace( $html, $new, $m[0][1], strlen( $m[0][0] ) );
}

/** آیکن‌های پرکاربرد در فایلِ کوچک؛ آیکنی که در آن نیست مثلِ قبل از قلمِ کامل می‌آید (unicode-range) */
function stlh_crit_icons(): string {
	$css = '';
	foreach ( [ 'fa' => [ '"Font Awesome 5 Free";font-weight:900', '"Font Awesome 6 Free";font-weight:900', 'FontAwesome' ], 'bk' => [ 'bakala;font-weight:400' ] ] as $k => $fams ) {
		foreach ( $fams as $f ) {
			$css .= '@font-face{font-family:' . $f . ';font-style:normal;font-display:swap;src:url(' . STLH_URL . 'assets/fonts/' . $k . '-mini.woff2?v=' . STLH_CRIT_VER . ') format("woff2");unicode-range:' . STLH_CRIT_ICONS[ $k ] . '}';
		}
	}
	return '<style id="stlh-icons">' . $css . '</style>';
}

function stlh_crit_on(): bool {
	return '0' !== (string) get_option( 'stlh_css_critical', '1' ) && ! isset( $_GET['stlh_nocrit'] ) && ! isset( $_GET['elementor-preview'] ) && ! is_admin();
}

add_filter( 'litespeed_buffer_after', static function ( $html ) {
	// صفحه‌ای که هم‌زمان با پاک شدنِ کش ساخته شود گاهی بی فایلِ ترکیبی بیرون می‌آید (سالم ولی کند، ۳۷ فایلِ جدا)؛ ذخیره نشود
	if ( is_string( $html ) && stlh_crit_on() && ! empty( $GLOBALS['stlh_pc']['store'] ) && '1' === (string) get_option( 'litespeed.conf.optm-css_comb' ) && ! str_contains( $html, '/litespeed/css/' ) ) {
		$GLOBALS['stlh_pc']['store'] = false;
	}
	if ( ! is_string( $html ) || ! stlh_crit_on() || ! preg_match( '#/wp-content(/litespeed/css/[\w-]+\.css)#', $html, $m ) || ! is_readable( WP_CONTENT_DIR . $m[1] ) ) {
		return $html;
	}
	return stlh_crit_apply( $html, (string) file_get_contents( WP_CONTENT_DIR . $m[1] ), stlh_crit_icons() );
}, 30 );

/* همان قلم، شش فایلِ وزنِ جدا (۱۶۵ کیلوبایت) در صفحه‌ی اصلی؛ قالب خودش یک فایلِ متغیر با همه‌ی وزن‌ها دارد (نام یکی است) */
add_action( 'wp_enqueue_scripts', static function () {
	if ( stlh_crit_on() && 'bakala' === get_template() ) {
		wp_dequeue_style( 'custom-elementor-editor-font' );
	}
}, 9999 );

/* پیش‌خواندنِ صفحه‌ی بعد همین که انگشت/موس روی پیوند رفت (کروم/اندروید) */
add_filter( 'wp_speculation_rules_configuration', static fn( $c ) => is_array( $c ) ? array_merge( $c, [ 'mode' => 'prefetch', 'eagerness' => 'moderate' ] ) : $c );
