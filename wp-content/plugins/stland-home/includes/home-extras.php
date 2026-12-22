<?php
/**
 * امکاناتِ تازه‌ی صفحه‌ی اصلی (صاحب فروشگاه، ۲ دی ۱۴۰۵): دکمه‌ی شیشه‌ای و جابه‌جاشدنیِ روی بنر، دسته‌ها در یک ردیفِ
 * کشیدنی روی گوشی، نوارِ اطلاعیه، و دیده‌شدنِ هر بخش فقط در گوشی یا فقط در رایانه. همه از «تنظیماتِ صفحه‌ی اصلی».
 *
 * سبک‌ها داخلِ خودِ خروجی‌اند (CSSِ ترکیبیِ سایت قاعده‌ی تازه را دیر می‌آورد).
 */
defined( 'ABSPATH' ) || exit;

/** «۵۰,۹۳» => left/top درصدی؛ جابه‌جاییِ هم‌اندازه تا دکمه در هیچ جایی از بنر بیرون نزند */
function stlh_cta_place( string $pos ): string {
	[ $x, $y ] = array_map( 'intval', explode( ',', $pos ) + [ 50, 90 ] );
	$x = max( 0, min( 100, $x ) );
	$y = max( 0, min( 100, $y ) );
	return "left:{$x}%;top:{$y}%;transform:translate(-{$x}%,-{$y}%)";
}

/** سبکِ دکمه — صفحه‌ی تنظیمات هم برای پیش‌نمایشِ زنده همین را چاپ می‌کند */
function stlh_cta_css(): string {
	return '.stlh-cta{position:absolute;z-index:3;display:inline-flex!important;width:auto!important;margin:0!important;align-items:center;justify-content:center;gap:9px;white-space:nowrap;text-decoration:none!important;font-weight:800;line-height:1.2;border-radius:999px;border:1px solid transparent;box-sizing:border-box;transition:background-color .2s,box-shadow .2s}'
		. '.stlh-cta svg{width:1.15em;height:1.15em;flex:0 0 auto}'
		. '.stlh-cta--s{min-height:40px;padding:0 18px;font-size:13px}.stlh-cta--m{min-height:48px;padding:0 24px;font-size:15px}.stlh-cta--l{min-height:56px;padding:0 32px;font-size:17px}'
		. '.stlh-cta--glass,.stlh-cta--glassdark{color:#fff!important;-webkit-backdrop-filter:blur(16px) saturate(180%);backdrop-filter:blur(16px) saturate(180%);text-shadow:0 1px 3px rgba(0,0,0,.45);border-color:rgba(255,255,255,.42)}'
		. '.stlh-cta--glass{background:linear-gradient(135deg,rgba(255,255,255,.34),rgba(255,255,255,.12) 55%,rgba(255,255,255,.22));box-shadow:0 10px 30px rgba(0,0,0,.3),inset 0 1px 0 rgba(255,255,255,.65),inset 0 -1px 0 rgba(255,255,255,.16)}'
		. '.stlh-cta--glassdark{background:linear-gradient(135deg,rgba(10,14,24,.5),rgba(10,14,24,.3));border-color:rgba(255,255,255,.24);box-shadow:0 10px 30px rgba(0,0,0,.35),inset 0 1px 0 rgba(255,255,255,.28)}'
		. '.stlh-cta--white{background:#fff;color:#0f172a!important;box-shadow:0 10px 26px rgba(0,0,0,.25)}'
		. '.stlh-cta--accent{background:var(--stlh-cta-c,#007bff);color:#fff!important;box-shadow:0 10px 26px rgba(0,0,0,.28)}'
		. '.stlh-cta:focus-visible{outline:3px solid #fff;outline-offset:3px}'
		. '@media(hover:hover){.stlh-cta--glass:hover{background-color:rgba(255,255,255,.2)}.stlh-cta--glassdark:hover{background-color:rgba(10,14,24,.25)}}';
}

function stlh_cta_arrow(): string {
	return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="M11 18l-6-6 6-6"/></svg>';
}

function stlh_banner_cta(): string {
	$text = trim( stlh_label( 'banner_btn' ) );
	$url  = (string) stlh_opt( 'cta_link' ) ?: ( function_exists( 'stlh_app_list_url' ) ? (string) stlh_app_list_url() : '' );
	if ( ! stlh_opt( 'cta_on' ) || '' === $text || '' === $url ) {
		return '';
	}
	return '<style>' . stlh_cta_css() . '.stlh-cta{--stlh-cta-c:' . esc_attr( (string) stlh_opt( 'accent' ) ) . ';' . stlh_cta_place( (string) stlh_opt( 'cta_pos_d' ) ) . '}'
		. '@media(max-width:767px){.stlh-cta{' . stlh_cta_place( (string) stlh_opt( 'cta_pos_m' ) ) . '}}</style>'
		. '<a class="stlh-cta stlh-cta--' . esc_attr( (string) stlh_opt( 'cta_style' ) ) . ' stlh-cta--' . esc_attr( (string) stlh_opt( 'cta_size' ) ) . '" href="' . esc_url( $url ) . '"><span>' . esc_html( $text ) . '</span>'
		. ( stlh_opt( 'cta_arrow' ) ? stlh_cta_arrow() : '' ) . '</a>';
}

/* ─── دسته‌ها روی گوشی ─── */
add_action( 'wp_head', static function (): void {
	if ( ! is_front_page() ) {
		return;
	}
	$w = [ 's' => [ 84, 44, 11 ], 'm' => [ 98, 52, 12 ], 'l' => [ 118, 62, 13 ] ][ (string) stlh_opt( 'cat_size' ) ] ?? [ 98, 52, 12 ];
	$c = '.st-category-card{height:auto!important;min-height:0!important;padding:14px 5px 12px!important;align-items:center;box-sizing:border-box}'
		. ".st-category-card .st-icon-box{width:{$w[1]}px!important;height:{$w[1]}px!important;margin:0 auto 9px!important;border-radius:16px!important}.st-category-card .st-icon-box svg{width:62%!important;height:62%!important}"
		. ".st-category-card .st-cat-name{font-size:{$w[2]}px!important;line-height:1.5!important;text-align:center}";
	$c .= 'grid' === stlh_opt( 'cat_mobile' )
		? ".st-category-grid{display:flex!important;flex-wrap:wrap!important;justify-content:center!important;overflow:visible!important;gap:8px!important;padding:2px 0!important}.st-category-card{flex:0 0 calc((100% - 24px)/4)!important;width:auto!important;min-width:0!important}"
		// یک ردیف تا لبه‌ی صفحه؛ کارتِ آخر نیمه پیدا می‌ماند تا معلوم باشد کشیده می‌شود
		: ".st-category-grid{display:flex!important;flex-wrap:nowrap!important;justify-content:flex-start!important;overflow-x:auto!important;overflow-y:hidden!important;gap:10px!important;margin:0 -12px!important;padding:4px 14px 12px!important;scroll-padding:0 14px;scroll-snap-type:x proximity;scrollbar-width:none;overscroll-behavior-x:contain;-webkit-overflow-scrolling:touch}.st-category-grid::-webkit-scrollbar{display:none}.st-category-card{flex:0 0 {$w[0]}px!important;width:{$w[0]}px!important;min-width:0!important;scroll-snap-align:start}";
	echo '<style id="stlh-cats-m">@media(max-width:576px){' . $c . '}</style>'; // phpcs:ignore — عدد و متنِ ثابت
}, 99 );

/* ─── نوارِ اطلاعیه ─── */
function stlh_notice_bar(): string {
	$text = trim( (string) stlh_opt( 'notice_text' ) );
	$till = (string) stlh_opt( 'notice_until' );
	if ( ! stlh_opt( 'notice_on' ) || '' === $text || ( '' !== $till && wp_date( 'Y-m-d' ) > $till ) ) {
		return '';
	}
	$bg   = (string) stlh_opt( 'notice_color' ) ?: '#0f172a';
	[ $r, $g, $b ] = array_map( 'hexdec', str_split( substr( strlen( $bg ) === 4 ? preg_replace( '/([0-9a-f])/i', '$1$1', $bg ) : $bg, 1 ), 2 ) );
	$fg   = ( $r * 299 + $g * 587 + $b * 114 ) / 1000 > 150 ? '#0f172a' : '#fff';
	$url  = (string) stlh_opt( 'notice_link' );
	$tag  = '' !== $url ? 'a' : 'div';
	// صفحه تا چند ساعت از کش می‌آید؛ پایانش را خودِ مرورگر هم می‌سنجد
	$js   = '' !== $till ? '<script data-no-optimize="1">(function(){var n=document.querySelector(".stlh-notice");if(n&&Date.now()>Date.parse("' . esc_js( $till ) . 'T23:59:59+03:30"))n.remove()})();</script>' : '';
	return '<' . $tag . ' class="stlh-notice" style="display:flex;align-items:center;justify-content:center;gap:8px;padding:10px 16px;text-align:center;font-size:14px;font-weight:700;line-height:1.7;text-decoration:none;background:' . esc_attr( $bg ) . ';color:' . $fg . '"' . ( '' !== $url ? ' href="' . esc_url( $url ) . '"' : '' ) . '>'
		. esc_html( $text ) . ( '' !== $url ? stlh_cta_arrow() : '' ) . '</' . $tag . '>' . $js;
}

/** بخشی که فقط برای گوشی یا فقط برای رایانه روشن است */
function stlh_on_device( string $key, string $html ): string {
	$d = (string) ( ( (array) stlh_opt( 'sec_dev' ) )[ $key ] ?? '' );
	if ( '' === $html || ! in_array( $d, [ 'm', 'd' ], true ) ) {
		return $html;
	}
	static $css = [];
	$style = isset( $css[ $d ] ) ? '' : '<style>.stlh-only-' . $d . '{display:contents}@media(' . ( 'm' === $d ? 'min-width:768px' : 'max-width:767px' ) . '){.stlh-only-' . $d . '{display:none}}</style>';
	$css[ $d ] = 1;
	return $style . '<div class="stlh-only-' . $d . '">' . $html . '</div>';
}
