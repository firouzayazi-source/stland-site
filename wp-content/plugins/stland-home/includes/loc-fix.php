<?php
/**
 * اگر فهرستِ «استان» در پاپ‌آپِ آدرس به‌جای نام، عدد (۰، ۱، ۲…) داشت، از داده‌ی خودِ صفحه دوباره می‌سازد (۱۹ دی ۱۴۰۵).
 * منبع: APB.states ([[کد، نام]]) و در نبودش BakalaNeshan.states (نام ⇒ کد). فقط تسویه و حساب من.
 */
defined( 'ABSPATH' ) || exit;


/**
 * «موقعیت نقشه» با فقط استان (بی شهر) برای قم، مرکزِ زنجان را برمی‌گرداند (۱۹ دی ۱۴۰۵: قم ⇒ 36.74, 47.67).
 * هنگامی که شهر خالی است، مرکزِ استان را به‌عنوان شهر می‌دهیم تا همان جستجوی درستِ قالب انجام شود.
 */
$stlh_geo_fix = static function (): void {
	static $caps = [
		'THR' => 'تهران', 'ESF' => 'اصفهان', 'FRS' => 'شیراز', 'RKH' => 'مشهد', 'EAZ' => 'تبریز', 'WAZ' => 'ارومیه',
		'ADL' => 'اردبیل', 'ABZ' => 'کرج', 'ILM' => 'ایلام', 'BHR' => 'بوشهر', 'CHB' => 'شهرکرد', 'SKH' => 'بیرجند',
		'NKH' => 'بجنورد', 'KHZ' => 'اهواز', 'ZJN' => 'زنجان', 'SMN' => 'سمنان', 'SBN' => 'زاهدان', 'GZN' => 'قزوین',
		'QHM' => 'قم', 'KRD' => 'سنندج', 'KRN' => 'کرمان', 'KRH' => 'کرمانشاه', 'KBD' => 'یاسوج', 'GLS' => 'گرگان',
		'GIL' => 'رشت', 'LRS' => 'خرم‌آباد', 'MZN' => 'ساری', 'MKZ' => 'اراک', 'HRZ' => 'بندرعباس', 'HDN' => 'همدان', 'YZD' => 'یزد',
	];
	$st = isset( $_POST['state'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['state'] ) ) ) : '';
	if ( '' !== $st && isset( $caps[ $st ] ) && '' === trim( (string) ( $_POST['city'] ?? '' ) ) ) {
		$_POST['city'] = $_REQUEST['city'] = $caps[ $st ];
	}
};
add_action( 'wp_ajax_apb_geocode', $stlh_geo_fix, 1 );
add_action( 'wp_ajax_nopriv_apb_geocode', $stlh_geo_fix, 1 );

/** فهرستِ شهرهای همه‌ی استان‌ها (کش ۱۲ ساعته) تا پاپ‌آپ برای شهرها درخواستِ کندِ admin-ajax نزند. */
function stlh_loc_cities_table(): array {
	$t = get_transient( 'stlh_loc_cities_v1' );
	if ( is_array( $t ) && $t ) {
		return $t;
	}
	$out = [];
	if ( function_exists( 'mns_jaayegah' ) && class_exists( '\\MNS\\Jaayegah\\Includes\\Locales' ) ) {
		try {
			$L = \MNS\Jaayegah\Includes\Locales::instance();
			foreach ( array_keys( (array) $L->get_states( 'IR' ) ) as $code ) {
				$rows = [];
				foreach ( (array) $L->get_cities( $code, 'IR' ) as $k => $v ) {
					$rows[] = [ (string) $k, (string) $v ];
				}
				if ( $rows ) {
					$out[ $code ] = $rows;
				}
			}
		} catch ( \Throwable $e ) {
			return [];
		}
	}
	if ( $out ) {
		set_transient( 'stlh_loc_cities_v1', $out, 12 * HOUR_IN_SECONDS );
	}
	return $out;
}

add_action( 'wp_footer', static function (): void {
	if ( ! function_exists( 'is_checkout' ) || ! ( is_checkout() || is_account_page() ) ) {
		return;
	}
	?>
<script id="stlh-loc-fix">
(function(){
	var CITIES=<?php echo wp_json_encode( stlh_loc_cities_table(), JSON_UNESCAPED_UNICODE ); ?>;
	if(window.jQuery){
		jQuery.ajaxTransport('+*',function(o){
			var d=typeof o.data==='string'?o.data:'';
			var st=(d.match(/(?:^|&)state=([^&]*)/)||[])[1];
			var fake=null;
			if(d.indexOf('action=apb_cities')>-1&&st&&CITIES[decodeURIComponent(st)]){ fake={success:true,data:CITIES[decodeURIComponent(st)]}; }
			else if(d.indexOf('action=apb_reverse_geo')>-1){
				var a=document.activeElement;
				if(a&&a.closest&&a.closest('#apb-form')&&/^(INPUT|TEXTAREA)$/.test(a.tagName)){ fake={success:true,data:{}}; }
			}
			if(!fake){ return; }
			return {send:function(h,done){ done(200,'success',{text:JSON.stringify(fake)}); },abort:function(){}};
		});
	}
	function list(){
		var out=[];
		if(window.APB&&Array.isArray(APB.states)){
			APB.states.forEach(function(s){ if(s&&s.length>1&&!/^\d+$/.test(String(s[1]))){ out.push([s[0],s[1]]); } });
		}
		if(!out.length&&window.BakalaNeshan&&BakalaNeshan.states){
			Object.keys(BakalaNeshan.states).forEach(function(n){ out.push([BakalaNeshan.states[n],n]); });
		}
		return out;
	}
	function fix(sel){
		var o=sel.options,bad=false,i;
		for(i=1;i<o.length;i++){ if(/^\s*\d+\s*$/.test(o[i].text)){ bad=true; break; } }
		if(!bad){ return; }
		var l=list();
		if(!l.length){ return; }
		var cur=sel.value;
		while(o.length>1){ sel.remove(1); }
		l.forEach(function(x){ sel.add(new Option(x[1],x[0])); });
		if(cur&&!/^\d+$/.test(cur)){ sel.value=cur; }
		if(window.jQuery){ jQuery(sel).trigger('change'); }
	}
	function scan(){
		document.querySelectorAll('select[name="state"]').forEach(fix);
	}
	new MutationObserver(scan).observe(document.documentElement,{childList:true,subtree:true});
	document.addEventListener('focusin',function(e){ if(e.target&&e.target.matches&&e.target.matches('select[name="state"]')){ fix(e.target); } },true);
	document.addEventListener('change',function(e){
		var t=e.target;
		if(!t||!t.matches||!t.matches('select[name="state"]')||!t.value||!window.APB||!window.jQuery){ return; }
		var f=t.closest('form'),st=t.value;
		setTimeout(function(){
			var c=f&&f.querySelector('select[name="city"]');
			if(!c||c.options.length>1||t.value!==st){ return; }
			jQuery.post(APB.ajax,{action:'apb_cities',nonce:APB.nonce,state:st}).done(function(r){
				if(!r||!r.success||!Array.isArray(r.data)||c.options.length>1||t.value!==st){ return; }
				r.data.forEach(function(x){ c.add(new Option(x[1],x[0])); });
			});
		},2500);
	},true);
	scan();
})();
</script>
	<?php
}, 99 );
