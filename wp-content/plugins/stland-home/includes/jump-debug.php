<?php
/**
 * ردیابِ «پرشِ صفحه هنگام اسکرول» — موقت (۲۷ آذر ۱۴۰۵).
 *
 * صاحب فروشگاه در فهرستِ محصولات هنگام اسکرول پرش می‌بیند؛ در مرورگرِ بی‌ورود (ناشناس) قابل تکرار نیست،
 * پس فقط برای مدیرِ واردشده، روی صفحه‌های دسته/فروشگاه، یک اسکریپتِ کوچک: هر بار اسکرول ناگهان
 * بیش از ۱۵۰ پیکسل به بالا برگردد، یا کسی `scrollTo`/`scrollIntoView`/`focus` را صدا بزند، یا جابه‌جاییِ
 * چیدمانِ بزرگ رخ دهد، ردش (با پشته‌ی فراخوانی) ذخیره می‌شود. خوانش: `/perf` → `jump_log`.
 * فقط می‌خواند؛ چیزی را عوض نمی‌کند. بعد از پیدا شدنِ علت برداشته می‌شود.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_footer', static function (): void {
	if ( is_admin() || ! stlh_jump_allowed() || ! function_exists( 'is_product_taxonomy' ) || ! ( is_product_taxonomy() || is_shop() ) ) {
		return;
	}
	$url = esc_url_raw( admin_url( 'admin-ajax.php' ) );
	$non = wp_create_nonce( 'stlh_jump' );
	?>
<script id="stlh-jump-debug">
(function(){var L=[],U=<?php echo wp_json_encode( $url ); ?>,N=<?php echo wp_json_encode( $non ); ?>,last=window.scrollY||0,calls=[],t0=Date.now();
function st(){try{throw new Error()}catch(e){return String(e.stack||'').split('\n').slice(2,6).join(' | ').slice(0,420)}}
function note(k,d){calls.push([Date.now()-t0,k,d||'',st()]);if(calls.length>6)calls.shift()}
['scrollTo','scroll','scrollBy'].forEach(function(n){var o=window[n];window[n]=function(){note(n,JSON.stringify([].slice.call(arguments)).slice(0,80));return o.apply(this,arguments)}});
var si=Element.prototype.scrollIntoView;Element.prototype.scrollIntoView=function(){note('scrollIntoView',(this.className||this.tagName)+'');return si.apply(this,arguments)};
var fo=HTMLElement.prototype.focus;HTMLElement.prototype.focus=function(){note('focus',(this.className||this.tagName)+'');return fo.apply(this,arguments)};
function send(o){o.t=Date.now()-t0;o.ua=navigator.userAgent.slice(0,90);o.w=innerWidth+'x'+innerHeight+'@'+devicePixelRatio;L.push(o);var f=new FormData();f.append('action','stlh_jump_log');f.append('n',N);f.append('d',JSON.stringify(o));var q=(location.search.match(/stlh_fps=([a-f0-9]+)/)||[])[1];if(q)f.append('stlh_fps',q);try{navigator.sendBeacon(U,f)}catch(e){}}
window.addEventListener('scroll',function(){var y=window.scrollY||0;if(last-y>150){send({k:'jump-up',from:Math.round(last),to:Math.round(y),h:document.documentElement.scrollHeight,calls:calls.slice(-4)})}last=y},{passive:true});
try{new PerformanceObserver(function(l){l.getEntries().forEach(function(e){if(e.value>0.08&&!e.hadRecentInput){send({k:'shift',v:Math.round(e.value*1000)/1000,src:(e.sources||[]).slice(0,3).map(function(s){return s.node&&((s.node.className||s.node.tagName)+'').slice(0,60)})})}})}).observe({type:'layout-shift',buffered:true})}catch(e){}
var F={n:0,slow:0,vslow:0,max:0,sum:0},sc=0,lt=0,A={},gpu='';try{var g=document.createElement('canvas').getContext('webgl'),x=g&&g.getExtension('WEBGL_debug_renderer_info');gpu=x?String(g.getParameter(x.UNMASKED_RENDERER_WEBGL)).slice(0,80):''}catch(e){}
window.addEventListener('scroll',function(){sc=performance.now()},{passive:true});
(function fr(t){if(lt&&t-sc<300){var d=t-lt;F.n++;F.sum+=d;if(d>34)F.slow++;if(d>50)F.vslow++;if(d>F.max)F.max=Math.round(d)}lt=t;requestAnimationFrame(fr)})(0);
try{new PerformanceObserver(function(l){l.getEntries().forEach(function(e){if(performance.now()-sc>1500)return;var k='frame:style+layout';var st=(e.scripts||[]).slice().sort(function(a,b){return b.duration-a.duration})[0];if(st&&st.duration>15)k=(String(st.sourceURL||'').split('/').slice(-3).join('/')+' '+(st.invoker||'')).slice(0,120);else if(e.renderStart&&e.styleAndLayoutStart)k='render:'+Math.round(e.startTime+e.duration-e.styleAndLayoutStart)+'ms-bucket';A[k]=(A[k]||0)+Math.round(e.duration)})}).observe({type:'long-animation-frame',buffered:false})}catch(e){}
function sum(why){if(F.n<30)return;var top=Object.keys(A).map(function(k){return[k,A[k]]}).sort(function(a,b){return b[1]-a[1]}).slice(0,8);send({k:'fps-'+why,frames:F.n,avg:Math.round(F.sum/F.n*10)/10,slow34:F.slow,slow50:F.vslow,max:F.max,top:top,admin:document.body.classList.contains('admin-bar'),cores:navigator.hardwareConcurrency,mem:navigator.deviceMemory,gpu:gpu,zoom:Math.round(window.outerWidth/window.innerWidth*100)});F={n:0,slow:0,vslow:0,max:0,sum:0};A={}}
setInterval(function(){sum('15s')},15000);
window.addEventListener('pagehide',function(){sum('end');send({k:'pagehide',y:Math.round(window.scrollY||0)})});
})();
</script>
	<?php
}, 99 );

/** مدیرِ واردشده، یا هر بازدیدکننده‌ای با `?stlh_fps=<توکنِ پروفایل>` (برای سنجش در پنجره‌ی ناشناس) */
function stlh_jump_allowed(): bool {
	if ( current_user_can( 'manage_options' ) ) {
		return true;
	}
	$t = function_exists( 'stlh_prof_token' ) ? stlh_prof_token() : '';
	return '' !== $t && hash_equals( $t, (string) ( $_REQUEST['stlh_fps'] ?? '' ) );
}

add_action( 'send_headers', static function (): void {
	if ( isset( $_GET['stlh_fps'] ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
} );

$stlh_jump_save = static function (): void {
	if ( ! stlh_jump_allowed() || ! wp_verify_nonce( (string) ( $_POST['n'] ?? '' ), 'stlh_jump' ) ) {
		wp_die( '', '', 403 );
	}
	$d = json_decode( wp_unslash( (string) ( $_POST['d'] ?? '' ) ), true );
	if ( ! is_array( $d ) ) {
		wp_die();
	}
	$log   = (array) get_option( 'stlh_jump_log', [] );
	$d['at'] = gmdate( 'c' );
	$log[] = $d;
	update_option( 'stlh_jump_log', array_slice( $log, -40 ), false );
	wp_die();
};
add_action( 'wp_ajax_stlh_jump_log', $stlh_jump_save );
add_action( 'wp_ajax_nopriv_stlh_jump_log', $stlh_jump_save );
