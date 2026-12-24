<?php
/**
 * پیوندِ ابزارهای آیفون در سایت (صاحب فروشگاه، ۶ آذر ۱۴۰۵: «باید در جای مناسب و به صورت حرفه‌ای پیوند بخورد»).
 *
 *   • بخشِ صفحه‌ی اصلی `tools` («ابزارهای رایگانِ آیفون»، سه کارت) — در «ترتیبِ بخش‌ها» جابه‌جا یا برداشته می‌شود؛ یک بار بعد از
 *     «آیفونِ من را پیدا کن» نشانده می‌شود و اگر صاحب فروشگاه برش داشت، دیگر برنمی‌گردد.
 *   • منوی بالا (رایانه و گوشی): گروهِ «ابزارهای آیفون» با سه زیرمنو، کنارِ گروه‌های دسته (`stlh_live_menu_apply`؛ فقط با منوی زنده).
 *   • صفحه‌ی هر آیفون (فقط دسته‌ی گوشی‌ها): زیرِ «گوشیِ قبلی‌ات را چند می‌خریم؟» دو پیوندِ «مقایسه با مدلِ دیگر» (همین مدل از پیش
 *     انتخاب‌شده، `?a=`) و «تستِ سلامتِ آیفون».
 *   • برگه‌ی معاوضه: بالای فرم، «اول قیمتِ منصفانه را خودت ببین» → کارشناسی.
 *   • گردونه‌ی شانس (اگر روشن است) کارتِ چهارمِ بخش و آخرین موردِ منو است (نه در صفحه‌ی گوشی).
 * ابزارِ خاموش در Novo (`settings.price|health|compare`) هیچ‌جا پیوند نمی‌گیرد. متن‌ها از `stlh_label()`.
 */
defined( 'ABSPATH' ) || exit;

const STLH_IPT_TOOLS = [ 'price', 'health', 'compare' ];

/** ابزارهای روشن: ابزار => [عنوان، توضیح، نشانی] */
function stlh_ipt_links(): array {
	$out = [];
	if ( ! function_exists( 'stlh_ipt_cfg' ) ) {
		return $out;
	}
	$set = (array) stlh_ipt_cfg()['settings'];
	foreach ( STLH_IPT_TOOLS as $t ) {
		if ( ! empty( $set[ $t ] ) ) {
			$out[ $t ] = [ stlh_label( 'ipt_' . $t . '_title' ), stlh_label( 'tools_' . $t . '_desc' ), stlh_ipt_url( $t ) ];
		}
	}
	// گردونه‌ی شانس (`includes/wheel.php`) — کنارِ ابزارها، وقتی روشن است
	if ( function_exists( 'stlh_wheel_cfg' ) && stlh_wheel_cfg()['settings']['enabled'] ) {
		$out['wheel'] = [ stlh_label( 'wheel_title' ), stlh_label( 'tools_wheel_desc' ), stlh_wheel_url() ];
	}
	return $out;
}

/** آیکنِ هر ابزار — اندازه در خودِ برچسب (قاعده‌ی LiteSpeed) */
function stlh_ipt_icon( string $tool, int $s = 24 ): string {
	$p = [
		'price'   => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
		'health'  => '<path d="M19 14c1.5-1.5 3-3.3 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/><path d="M3.2 12h4.3l2-3 3 6 2-3h6.3"/>',
		'compare' => '<rect x="3" y="3" width="7" height="18" rx="2"/><rect x="14" y="3" width="7" height="18" rx="2"/><path d="M6.5 7h0M17.5 7h0"/>',
		'wheel'   => '<circle cx="12" cy="12" r="9"/><path d="M12 3v18M3 12h18M5.6 5.6l12.8 12.8M18.4 5.6 5.6 18.4"/><circle cx="12" cy="12" r="2.2" fill="currentColor"/>',
	][ $tool ] ?? '';
	return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/* ───── بخشِ صفحه‌ی اصلی ───── */

function stlh_tools(): string {
	return stlh_tools_slot( 'a' );
}

/** جایگاهِ دومِ بنرها — بخشی جدا در «ترتیبِ بخش‌ها» */
function stlh_tools2(): string {
	return stlh_tools_slot( 'b' );
}

/** ابزارهای روشن به ترتیبِ تنظیمات (`tb_order`) که جایشان `$slot` است */
function stlh_tools_for( string $slot ): array {
	$links = stlh_ipt_links();
	$place = (array) stlh_opt( 'tb_place' );
	$out   = [];
	foreach ( stlh_lines( (string) stlh_opt( 'tb_order' ) ) as $t ) {
		if ( isset( $links[ $t ] ) && ( (string) ( $place[ $t ] ?? 'a' ) ) === $slot ) {
			$out[ $t ] = $links[ $t ];
		}
	}
	return $out;
}

/**
 * یک جایگاهِ بنرها (صاحب فروشگاه، ۹ آذر ۱۴۰۵: «۴ بنرِ شکیلِ مستطیلی و باریک؛ تکی، دوتایی، چهارتا کنارِ هم، دوتا این‌جا دوتا پایین‌تر»).
 * عکسِ هر بنر (`assets/tools/tb-<ابزار>.webp`) فقط تصویرِ سمتِ راست است؛ عنوان/توضیح/دکمه نوشته‌ی واقعی و از `stlh_label()`.
 */
function stlh_tools_slot( string $slot ): string {
	$links = stlh_tools_for( $slot );
	if ( ! $links ) {
		return '';
	}
	$id = 'a' === $slot ? 'stlh-tools' : 'stlh-tools-' . preg_replace( '/[^a-z0-9]/', '', $slot );
	if ( 'compact' === stlh_opt( 'tb_style' ) ) {
		[ $bc, $bs, $bcss ] = stlh_band( 'tools' );
		$cards = '';
		foreach ( $links as $t => [ $title, $desc, $url ] ) {
			$cards .= '<a class="stlh-tl-c stlh-tl-' . $t . '" href="' . esc_url( $url ) . '">'
				. '<span class="stlh-tl-ic">' . stlh_ipt_icon( $t ) . '</span>'
				. '<span class="stlh-tl-tx"><b>' . esc_html( $title ) . '</b><small>' . esc_html( $desc ) . '</small></span>'
				. '<span class="stlh-tl-go">' . esc_html( stlh_label( 'tools_go' ) ) . ' <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></span></a>';
		}
		return '<style>' . stlh_tools_css( $id ) . $bcss . '</style>'
			. '<section class="st-pr-wrapper stlh-tl-band' . $bc . '"' . $bs . ' id="' . esc_attr( $id ) . '"><div class="st-pr-container stlh-tl">'
			. '<h2 class="st-sr-only">' . esc_html( stlh_label( 'tools_title' ) ) . '</h2>'
			. '<div class="stlh-tl-g">' . $cards . '</div></div></section>';
	}
	$n     = count( $links );
	$cols  = 1 === $n ? 1 : ( '4' === stlh_opt( 'tb_desk' ) ? min( 4, $n ) : 2 );
	$cards = '';
	foreach ( $links as $t => [ $title ] ) {
		$cards .= '<a class="stlh-tb stlh-tb-' . $t . '" href="' . esc_url( $links[ $t ][2] ) . '">'
			. '<img class="stlh-tb-art" src="' . esc_url( STLH_URL . 'assets/tools/tb-' . $t . '.webp?v=' . STLH_VER ) . '" width="458" height="307" alt="" data-no-lazy="1" loading="lazy" decoding="async">'
			. '<span class="stlh-tb-tx"><b>' . esc_html( $title ) . '</b><small>' . esc_html( stlh_label( 'tb_' . $t . '_desc' ) ) . '</small>'
			. '<span class="stlh-tb-btn">' . esc_html( stlh_label( 'tb_' . $t . '_btn' ) ) . '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg></span></span></a>';
	}
	return '<style>' . stlh_tb_css() . '</style>'
		. '<section class="st-pr-wrapper stlh-tb-wrap" id="' . esc_attr( $id ) . '"><div class="st-pr-container">'
		. '<h2 class="st-sr-only">' . esc_html( stlh_label( 'tools_title' ) ) . '</h2>'
		. '<div class="stlh-tb-g stlh-tb-c' . $cols . ( 'slide' === stlh_opt( 'tb_mob' ) && $n > 1 ? ' stlh-tb-slide' : '' ) . '">' . $cards . '</div></div></section>';
}

/** سبکِ بنرها — داخلِ خودِ خروجیِ هر جایگاه (قاعده‌ی LiteSpeed؛ هر بخش جدا در حافظه‌ی موقت است) */
function stlh_tb_css(): string {
	return '.stlh-tb-wrap{padding-top:4px!important;padding-bottom:10px!important}'
		. '.stlh-tb-wrap>.st-pr-container{background:transparent!important;border:0!important;padding:0!important;box-shadow:none!important;overflow:visible!important}'
		. '.stlh-tb-g{display:grid;gap:14px;grid-template-columns:repeat(2,minmax(0,1fr))}.stlh-tb-c1{grid-template-columns:1fr}.stlh-tb-c3{grid-template-columns:repeat(3,minmax(0,1fr))}.stlh-tb-c4{grid-template-columns:repeat(4,minmax(0,1fr))}'
		. '.stlh-tb{position:relative;isolation:isolate;display:flex;align-items:center;min-width:0;min-height:168px;padding:20px 24px;border-radius:22px;overflow:hidden;text-decoration:none!important;color:#fff!important;'
		. 'box-shadow:0 18px 34px -22px rgba(2,6,23,.75),inset 0 1px 0 rgba(255,255,255,.12);transition:transform .25s cubic-bezier(.2,.8,.2,1),box-shadow .25s}'
		. '.stlh-tb::after{content:"";position:absolute;inset:0;border-radius:inherit;border:1px solid rgba(255,255,255,.1);pointer-events:none;z-index:3}'
		. '.stlh-tb:hover{transform:translateY(-3px);box-shadow:0 26px 40px -24px rgba(2,6,23,.85),inset 0 1px 0 rgba(255,255,255,.16)}'
		. '.stlh-tb-health{background:linear-gradient(160deg,#1f2f3e 0%,#131f29 52%,#0c1218 100%)}'
		. '.stlh-tb-price{background:linear-gradient(160deg,#2f6450 0%,#16413a 55%,#0e322b 100%)}'
		. '.stlh-tb-compare{background:linear-gradient(160deg,#0f3658 0%,#05203a 55%,#010f1d 100%)}'
		. '.stlh-tb-wheel{background:linear-gradient(155deg,#a65d22 0%,#5c3210 50%,#2a1608 100%)}'
		. '.stlh-tb-art{position:absolute;top:0;right:0;height:100%!important;width:auto!important;max-width:56%!important;object-fit:cover;object-position:72% center;margin:0!important;z-index:0;'
		. '-webkit-mask-image:linear-gradient(to right,transparent 0,#000 34%);mask-image:linear-gradient(to right,transparent 0,#000 34%);transition:transform .5s cubic-bezier(.2,.8,.2,1);transform-origin:right center}'
		. '.stlh-tb:hover .stlh-tb-art{transform:scale(1.04)}'
		. '.stlh-tb-tx{position:relative;z-index:2;display:flex;flex-direction:column;align-items:flex-start;gap:6px;max-width:56%;margin-inline-start:auto;text-align:right}'
		. '.stlh-tb-tx b{font-size:22px;line-height:1.35;font-weight:900;color:#fff;text-shadow:0 2px 12px rgba(0,0,0,.35)}'
		. '.stlh-tb-tx small{font-size:13px;line-height:1.75;font-weight:500;color:rgba(255,255,255,.78)}'
		. '.stlh-tb-btn{display:inline-flex;align-items:center;gap:8px;margin-top:6px;padding:7px 16px;border-radius:999px;font-size:13px;font-weight:700;color:#fff;'
		. 'border:1px solid rgba(255,255,255,.38);background:rgba(255,255,255,.06);transition:background .2s,border-color .2s}'
		. '.stlh-tb-btn svg{width:16px;height:16px;flex:0 0 16px}.stlh-tb:hover .stlh-tb-btn{background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.6)}'
		. '.stlh-tb-c1 .stlh-tb{min-height:190px}.stlh-tb-c1 .stlh-tb-tx{max-width:60%}'
		. '.stlh-tb-c3 .stlh-tb,.stlh-tb-c4 .stlh-tb{min-height:250px;padding:20px 18px;align-items:flex-start}.stlh-tb-c3 .stlh-tb-tx,.stlh-tb-c4 .stlh-tb-tx{max-width:100%;margin-inline-start:0}'
		. '.stlh-tb-c3 .stlh-tb-tx b,.stlh-tb-c4 .stlh-tb-tx b{font-size:19px}'
		. '.stlh-tb-c3 .stlh-tb-art,.stlh-tb-c4 .stlh-tb-art{top:auto;bottom:0;right:auto;left:0;height:58%!important;max-width:78%!important;object-position:right bottom;transform-origin:left bottom;'
		. '-webkit-mask-image:linear-gradient(to bottom,transparent 0,#000 40%),linear-gradient(to left,transparent 0,#000 30%);-webkit-mask-composite:source-in;mask-image:linear-gradient(to bottom,transparent 0,#000 40%),linear-gradient(to left,transparent 0,#000 30%);mask-composite:intersect}'
		. '@media(max-width:1024px){.stlh-tb-c3,.stlh-tb-c4{grid-template-columns:repeat(2,minmax(0,1fr))}.stlh-tb-c3 .stlh-tb,.stlh-tb-c4 .stlh-tb{min-height:168px;padding:20px 22px;align-items:center}'
		. '.stlh-tb-c3 .stlh-tb-tx,.stlh-tb-c4 .stlh-tb-tx{max-width:56%;margin-inline-start:auto}.stlh-tb-c3 .stlh-tb-tx,.stlh-tb-c4 .stlh-tb-tx{margin-inline-start:auto}.stlh-tb-c3 .stlh-tb-art,.stlh-tb-c4 .stlh-tb-art{height:100%!important;max-width:56%!important;top:0;bottom:auto;left:auto;right:0;object-position:72% center;transform-origin:right center;-webkit-mask-image:linear-gradient(to right,transparent 0,#000 34%);-webkit-mask-composite:source-over;mask-image:linear-gradient(to right,transparent 0,#000 34%);mask-composite:add}}'
		. '@media(max-width:700px){.stlh-tb-g{grid-template-columns:1fr!important;gap:10px}'
		. '.stlh-tb{min-height:132px!important;padding:14px 16px!important;border-radius:18px;align-items:center!important}.stlh-tb-tx{max-width:62%!important;gap:3px}.stlh-tb-tx b{font-size:16px!important;line-height:1.4!important;white-space:nowrap}.stlh-tb-tx small{font-size:11px;line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}'
		. '.stlh-tb-btn{position:static!important;margin-top:5px!important;padding:5px 12px;font-size:12px}.stlh-tb-art{height:100%!important;top:0!important;opacity:1!important;max-width:46%!important}'
		. '.stlh-tb-slide{display:flex!important;overflow-x:auto;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;scrollbar-width:none;margin:0 -16px;padding:2px 16px 6px;scroll-padding:0 16px}'
		. '.stlh-tb-slide::-webkit-scrollbar{display:none}.stlh-tb-slide>.stlh-tb{flex:0 0 86%;scroll-snap-align:start}}'
		. '@media(prefers-reduced-motion:reduce){.stlh-tb,.stlh-tb-art{transition:none}.stlh-tb:hover,.stlh-tb:hover .stlh-tb-art{transform:none}}';
}

function stlh_tools_css( string $id = 'stlh-tools' ): string {
	// شیشه‌ایِ سبک، فشرده و نزدیک به دسته‌ها (صاحب فروشگاه، ۸ آذر): رایانه ۴ ستون، گوشی ۲×۲
	return '#' . $id . '{padding-top:0!important;padding-bottom:8px!important}'
		. '#' . $id . ':not(.st-band)>.stlh-tl{background:transparent!important;border:0!important;padding:0!important;border-radius:0!important;overflow:visible!important}'
		. '.stlh-tl{margin:0 auto!important}'
		. '.stlh-tl-g{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}'
		. '.stlh-tl-c{position:relative;display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:16px;min-width:0;text-decoration:none!important;color:#0f172a!important;'
		. 'background:linear-gradient(135deg,rgba(255,255,255,.86),rgba(248,250,252,.62));-webkit-backdrop-filter:blur(14px) saturate(1.5);backdrop-filter:blur(14px) saturate(1.5);'
		. 'border:1px solid rgba(15,23,42,.07);box-shadow:inset 0 1px 0 rgba(255,255,255,.95),0 8px 22px -18px rgba(15,23,42,.55);transition:transform .15s,box-shadow .15s,border-color .15s}'
		. '.stlh-tl-c:hover{transform:translateY(-2px);border-color:rgba(29,78,216,.22);box-shadow:inset 0 1px 0 rgba(255,255,255,.95),0 14px 26px -18px rgba(29,78,216,.5)}'
		. '.stlh-tl-ic{flex:0 0 40px;width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;box-shadow:inset 0 1px 0 rgba(255,255,255,.7)}'
		. '.stlh-tl-ic svg{width:20px;height:20px}'
		. '.stlh-tl-price .stlh-tl-ic{background:linear-gradient(135deg,#ecfdf5,#d1fae5);color:#059669}.stlh-tl-health .stlh-tl-ic{background:linear-gradient(135deg,#fef2f2,#fee2e2);color:#dc2626}'
		. '.stlh-tl-compare .stlh-tl-ic{background:linear-gradient(135deg,#eff6ff,#dbeafe);color:#1d4ed8}.stlh-tl-wheel .stlh-tl-ic{background:linear-gradient(135deg,#fff7ed,#ffedd5);color:#ea580c}'
		. '.stlh-tl-tx{flex:1 1 auto;min-width:0;display:flex;flex-direction:column;gap:2px;line-height:1.5}'
		. '.stlh-tl-tx b{font-size:14px;font-weight:900;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
		. '.stlh-tl-tx small{font-size:11.5px;color:#64748b;font-weight:500;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}'
		. '.stlh-tl-go{flex:0 0 auto;display:flex;align-items:center;font-size:0;color:#1d4ed8}.stlh-tl-go svg{width:16px;height:16px}'
		. '.st-band .stlh-tl-c{background:rgba(255,255,255,.82);border-color:rgba(255,255,255,.6)}'
		. '@media(max-width:1024px){.stlh-tl-g{grid-template-columns:repeat(2,minmax(0,1fr))}}'
		. '@media(max-width:576px){.stlh-tl-g{gap:8px}.stlh-tl-c{flex-direction:column;align-items:flex-start;gap:7px;padding:10px;border-radius:14px}'
		. '.stlh-tl-ic{flex-basis:36px;width:36px;height:36px;border-radius:11px}.stlh-tl-ic svg{width:18px;height:18px}.stlh-tl-tx{width:100%}.stlh-tl-tx b{font-size:13px}.stlh-tl-tx small{font-size:11px;white-space:normal;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}'
		. '.stlh-tl-go{position:absolute;top:12px;left:10px}}';
}

// یک بار بعد از «آیفونِ من را پیدا کن» در ترتیبِ ذخیره‌شده؛ برداشتنِ دستیِ بعدی سرِ جایش می‌ماند
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_tools_placed' ) ) {
		return;
	}
	update_option( 'stlh_tools_placed', 1, false );
	$o = get_option( STLH_OPT );
	if ( ! is_array( $o ) || empty( $o['order'] ) ) {
		return; // ترتیبِ پیش‌فرض خودش `tools` دارد
	}
	$keys = stlh_lines( (string) $o['order'] );
	if ( in_array( 'tools', $keys, true ) ) {
		return;
	}
	$at = array_search( 'finder', $keys, true );
	$at = false !== $at ? $at + 1 : ( false !== ( $c = array_search( 'categories', $keys, true ) ) ? $c + 1 : count( $keys ) );
	array_splice( $keys, $at, 0, [ 'tools' ] );
	$o['order'] = implode( "\n", $keys );
	update_option( STLH_OPT, $o );
}, 20 );

/* ───── منوی بالا ───── */

/** زیرمنوی گروهِ «ابزارهای آیفون»: [[عنوان، نشانی]…] — خالی یعنی گروه نیاید */
function stlh_ipt_menu_tools(): array {
	return array_values( array_map( static fn( $l ) => [ $l[0], $l[2] ], stlh_ipt_links() ) );
}

/* ───── صفحه‌ی هر آیفون ───── */

/** نامِ انگلیسیِ مدل از نامِ محصول («آیفون ۱۵ پرو مکس ۲۵۶…» → «iPhone 15 Pro Max»)، بی نگاه به کاتالوگ؛ ناخوانا = '' */
function stlh_iphone_name_en( string $name ): string {
	$n = strtolower( strtr( $name, [ '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ] ) );
	$n = strtr( $n, [ 'آیفون' => 'iphone', 'ایفون' => 'iphone', 'پرومکس' => 'pro max', 'پرو مکس' => 'pro max', 'پرو' => 'pro', 'مکس' => 'max', 'پلاس' => 'plus', 'مینی' => 'mini', 'ایر' => 'air' ] );
	if ( ! preg_match( '/iphone\s*(\d{1,2}e?|xs|xr|x|se)(?![a-z0-9])\s*(pro\s*max|pro|plus|mini|max|air)?/u', $n, $m ) ) {
		return '';
	}
	$num  = strtoupper( $m[1] );
	$num  = in_array( $num, [ 'XS', 'XR', 'X', 'SE' ], true ) ? $num : strtolower( $num );
	$suf  = trim( preg_replace( '/\s+/', ' ', $m[2] ?? '' ) );
	$want = trim( 'iPhone ' . $num . ( '' !== $suf ? ' ' . ucwords( $suf ) : '' ) );
	if ( 'XS' === $num && 'Max' === ucwords( $suf ) ) {
		$want = 'iPhone XS Max';
	}
	return $want;
}

/** نامِ مدلِ کاتالوگِ ابزارها از نامِ محصول؛ ناشناخته = '' */
function stlh_ipt_model_of( string $name ): string {
	$want = stlh_iphone_name_en( $name );
	if ( '' === $want ) {
		return '';
	}
	foreach ( (array) stlh_ipt_cfg()['models'] as $mm ) {
		if ( 0 === strcasecmp( (string) ( $mm['name'] ?? '' ), $want ) ) {
			return (string) $mm['name'];
		}
	}
	return '';
}

/** این محصول در دسته‌ی گوشی‌هاست (`finder_cat` یا زیرشاخه‌اش)؟ — لوازمِ جانبیِ هم‌نام نه */
function stlh_ipt_is_phone( WC_Product $p ): bool {
	$root = get_term_by( 'slug', (string) stlh_opt( 'finder_cat' ), 'product_cat' );
	if ( ! $root ) {
		return false;
	}
	$ok = array_merge( [ (int) $root->term_id ], array_map( 'intval', (array) get_term_children( (int) $root->term_id, 'product_cat' ) ) );
	return (bool) array_intersect( $ok, array_map( 'intval', $p->get_category_ids() ) );
}

add_action( 'woocommerce_after_add_to_cart_form', static function (): void {
	global $product;
	if ( ! $product instanceof WC_Product || ! stlh_ipt_is_phone( $product ) ) {
		return;
	}
	$links = stlh_ipt_links();
	unset( $links['price'], $links['wheel'] ); // فروشِ گوشیِ قبلی را دکمه‌ی معاوضه دارد
	if ( ! $links ) {
		return;
	}
	$model = stlh_ipt_model_of( $product->get_name() );
	$h     = '';
	foreach ( $links as $t => [ $title, , $url ] ) {
		$label = stlh_label( 'compare' === $t ? 'tools_pp_compare' : 'tools_pp_health' );
		$href  = 'compare' === $t && '' !== $model ? add_query_arg( 'a', rawurlencode( $model ), $url ) : $url;
		$h    .= '<a href="' . esc_url( $href ) . '" style="flex:1 1 0;min-width:0;display:flex!important;align-items:center;justify-content:center;gap:6px;padding:9px 8px;border-radius:12px;border:1px solid #e2e8f0!important;background:#fff!important;color:#0f172a!important;-webkit-text-fill-color:#0f172a!important;opacity:1!important;font-weight:700;font-size:13px;line-height:1.5;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">'
			. '<span style="display:flex;color:' . ( 'compare' === $t ? '#1d4ed8' : '#dc2626' ) . '!important">' . stlh_ipt_icon( $t, 16 ) . '</span>'
			. '<span style="color:#0f172a!important;-webkit-text-fill-color:#0f172a!important">' . esc_html( $label ) . '</span></a>';
	}
	echo '<div class="stlh-pp-tools" style="display:flex;gap:8px;margin:0 0 12px">' . $h . '</div>';
}, 12 );

/* ───── برگه‌ی معاوضه ───── */

add_filter( 'do_shortcode_tag', static function ( $out, $tag ) {
	if ( 'stl_trade_in' !== $tag || isset( $_GET['ok'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return $out;
	}
	$l = stlh_ipt_links()['price'] ?? null;
	if ( ! $l ) {
		return $out;
	}
	$box = '<a href="' . esc_url( $l[2] ) . '" style="display:flex;align-items:center;gap:10px;max-width:640px;margin:0 auto 14px;padding:12px 14px;border-radius:14px;background:#ecfdf5!important;border:1px solid #a7f3d0!important;color:#065f46!important;-webkit-text-fill-color:#065f46!important;text-decoration:none;font-weight:700;font-size:14px;line-height:1.7">'
		. '<span style="display:flex;flex:0 0 auto;color:#059669!important">' . stlh_ipt_icon( 'price', 22 ) . '</span>'
		. '<span style="flex:1 1 auto;min-width:0">' . esc_html( stlh_label( 'tools_tradein' ) ) . '</span>'
		. '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg></a>';
	return $box . $out;
}, 10, 2 );
