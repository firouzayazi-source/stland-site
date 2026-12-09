<?php
/**
 * «قیمتِ هر رنگ» برای آکِ رسمی (قرارداد ۹؛ درخواستِ نشستِ Novo، ۱۸ آذر ۱۴۰۵ — صاحب فروشگاه: «رنگ‌های مختلفِ آک قیمتشان فرق
 * می‌کند؛ در سایت با دایره‌ی رنگ نشان داده شود و با انتخابِ رنگ قیمت عوض شود؛ عکس و توضیح و استعلام عوض نشود»).
 *
 * Novo روی هر محصول متای `stl_color_prices` را می‌فرستد: آرایه‌ی JSON از `{n: نامِ فارسی، h: رنگِ دایره، p: قیمتِ تومان}`؛
 * خالی یا نبودن = یک قیمت، بی‌دایره. تصمیم و قیمت‌ها فقط در Novo است؛ این‌جا فقط خوانده و نمایش داده می‌شود (مالکیتِ داده).
 *  • فقط **نمایش**: قیمتِ ووکامرس، سبد، تسویه و درگاه دست نمی‌خورد (کالای آک همچنان «استعلام موجودی» است).
 *  • صفحه‌ی محصول: دایره‌های رنگ زیرِ قیمت؛ با انتخاب، قیمتِ آن رنگ جای قیمتِ صفحه می‌نشیند و نامِ رنگ به پیامِ واتس‌اپِ
 *    استعلام اضافه می‌شود (تا بدانیم کدام رنگ را پرسیده). تا رنگی انتخاب نشده قیمتِ پایه می‌ماند.
 *  • کارت‌ها، لیست و ردیف‌ها قیمتِ پایه را نشان می‌دهند (همان قیمتِ خودِ محصول).
 */
defined( 'ABSPATH' ) || exit;

/** @return array<int, array{n: string, h: string, p: int}> */
function stlh_color_prices( $p ): array {
	$p = is_numeric( $p ) ? wc_get_product( (int) $p ) : $p;
	if ( ! $p instanceof WC_Product ) {
		return [];
	}
	$id  = ( method_exists( $p, 'get_parent_id' ) ? $p->get_parent_id() : 0 ) ?: $p->get_id();
	$raw = trim( (string) get_post_meta( $id, 'stl_color_prices', true ) );
	if ( '' === $raw ) {
		return [];
	}
	$list = json_decode( $raw, true );
	if ( ! is_array( $list ) ) {
		return [];
	}
	$out = [];
	foreach ( $list as $r ) {
		if ( ! is_array( $r ) ) {
			continue;
		}
		$n = mb_substr( sanitize_text_field( (string) ( $r['n'] ?? '' ) ), 0, 30 );
		$h = (string) ( $r['h'] ?? '' );
		$c = (int) round( (float) ( $r['p'] ?? 0 ) );
		if ( '' === $n || $c <= 0 ) {
			continue;
		}
		$out[] = [ 'n' => $n, 'h' => preg_match( '/^#[0-9a-fA-F]{6}$/', $h ) ? $h : '#9ca3af', 'p' => $c ];
		if ( count( $out ) >= 16 ) {
			break;
		}
	}
	return $out;
}

/** دایره‌ها + اسکریپتِ تعویضِ قیمت — فقط روی صفحه‌ی خودِ محصول، یک بار */
function stlh_color_prices_print(): void {
	static $done = false;
	global $product;
	if ( $done || ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	$p = $product instanceof WC_Product ? $product : wc_get_product( get_the_ID() );
	if ( ! $p instanceof WC_Product ) {
		return;
	}
	$rows = stlh_color_prices( $p );
	if ( count( $rows ) < 2 ) { // یک رنگ = چیزی برای انتخاب نیست
		return;
	}
	$done = true;
	$data = [];
	$dots = '';
	foreach ( $rows as $i => $r ) {
		$data[] = [ 'n' => $r['n'], 'h' => '<p class="price">' . stlh_price_amount_html( $p, (float) $r['p'], true ) . '</p>' ];
		// دایره‌ی درشت + نامِ رنگ زیرش (صاحب فروشگاه ۱۸ آذر: «دایره کوچک است، رنگ‌ها واضح نیست»)
		$dots .= '<span class="stlh-cp-i"><button type="button" class="stlh-cp-dot" role="radio" aria-checked="false" data-i="' . (int) $i . '" title="' . esc_attr( $r['n'] ) . '" aria-label="' . esc_attr( $r['n'] ) . '" style="--c:' . esc_attr( $r['h'] ) . '"></button><span class="stlh-cp-t">' . esc_html( $r['n'] ) . '</span></span>';
	}
	$wa = stlh_label( 'color_wa', [ '{رنگ}' => '%s' ] );
	?>
<div class="stlh-cp" dir="rtl" data-cp="<?php echo esc_attr( wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) ); ?>" data-wa="<?php echo esc_attr( $wa ); ?>">
	<div class="stlh-cp-head"><?php echo esc_html( stlh_label( 'color_pick' ) ); ?>: <b class="stlh-cp-name"><?php echo esc_html( stlh_label( 'color_hint' ) ); ?></b></div>
	<div class="stlh-cp-dots" role="radiogroup" aria-label="<?php echo esc_attr( stlh_label( 'color_pick' ) ); ?>"><?php echo $dots; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></div>
</div>
<style>
.stlh-cp{margin:14px 0;text-align:right}
.stlh-cp-head{font-size:14px;color:#475569;margin-bottom:10px}
.stlh-cp-head b{color:#0f172a;font-weight:800}
.stlh-cp-dots{display:flex;flex-wrap:wrap;gap:14px 16px}
.stlh-cp-i{display:flex;flex-direction:column;align-items:center;gap:6px;width:64px}
.stlh-cp-dot{width:48px;height:48px;min-width:48px;padding:0;border-radius:50%;background:var(--c,#9ca3af);border:3px solid #fff;box-shadow:0 0 0 2px #cbd5e1,inset 0 0 0 1px rgba(0,0,0,.08);cursor:pointer;transition:box-shadow .15s,transform .15s}
.stlh-cp-dot:hover{transform:scale(1.08)}
.stlh-cp-dot[aria-checked="true"]{box-shadow:0 0 0 3px #1d4ed8,inset 0 0 0 1px rgba(0,0,0,.08)}
.stlh-cp-dot:focus-visible{outline:2px solid #1d4ed8;outline-offset:3px}
.stlh-cp-t{font-size:11.5px;line-height:1.3;text-align:center;color:#475569}
.stlh-cp-i:has(.stlh-cp-dot[aria-checked="true"]) .stlh-cp-t{color:#1d4ed8;font-weight:800}
@media (max-width:640px){.stlh-cp-dot{width:54px;height:54px;min-width:54px}.stlh-cp-i{width:72px}.stlh-cp-t{font-size:12px}}
</style>
<script>
(function(){
	var w=document.querySelector('.stlh-cp');
	if(!w||w.getAttribute('data-on'))return;
	w.setAttribute('data-on','1');
	var rows;try{rows=JSON.parse(w.getAttribute('data-cp'))}catch(e){return}
	// زیرِ قیمتِ قالب بنشیند؛ اگر قالب بخشِ قیمت نداشت همان‌جا که هست می‌ماند
	var ps=document.querySelector('.price-section');
	if(ps&&ps.parentNode)ps.parentNode.insertBefore(w,ps.nextSibling);
	var dots=w.querySelectorAll('.stlh-cp-dot'),name=w.querySelector('.stlh-cp-name'),wa=w.getAttribute('data-wa')||'';
	function priceEl(){return document.querySelector('.price-section .price')||document.querySelector('.summary .price')}
	function pick(i){
		var r=rows[i];if(!r)return;
		for(var k=0;k<dots.length;k++)dots[k].setAttribute('aria-checked',k===i?'true':'false');
		name.textContent=r.n;
		var el=priceEl();if(el){var tmp=document.createElement('div');tmp.innerHTML=r.h;var np=tmp.firstChild;if(np&&el.parentNode)el.parentNode.replaceChild(np,el)}
		var a=document.querySelector('.stlh-inq a[href*="text="]');
		if(a){
			if(!a.getAttribute('data-h0'))a.setAttribute('data-h0',a.href);
			try{var u=new URL(a.getAttribute('data-h0'));var t=u.searchParams.get('text')||'';u.searchParams.set('text',t+' — '+wa.replace('%s',r.n));a.href=u.toString()}catch(e){}
		}
	}
	for(var k=0;k<dots.length;k++){(function(i){dots[i].addEventListener('click',function(){pick(i)})})(k)}
})();
</script>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'stlh_color_prices_print', 12 );
add_action( 'woocommerce_single_product_end', 'stlh_color_prices_print', 3 );
