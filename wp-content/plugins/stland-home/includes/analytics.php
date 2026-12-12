<?php
/**
 * گوگل آنالیتیکس (GA4) — صاحب فروشگاه ۲۰ آذر ۱۴۰۵ ساخت (پراپرتی «stland.ir»، جریانِ وبِ «استوک لند»).
 * شناسه‌ی اندازه‌گیری راز نیست (در کدِ هر صفحه دیده می‌شود). مدیرِ واردشده شمرده نمی‌شود تا آمار را آلوده نکند.
 * گزارش‌ها از راهِ GSC Wizard خوانده می‌شوند.
 */

defined( 'ABSPATH' ) || exit;

const STLH_GA4_ID = 'G-1F1TDMXLZV';

add_action( 'wp_head', static function (): void {
	if ( is_admin() || ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) ) {
		return;
	}
	$id = esc_js( STLH_GA4_ID );
	echo "<script async src=\"https://www.googletagmanager.com/gtag/js?id={$id}\"></script>\n";
	echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{$id}');</script>\n";
}, 1 );

/**
 * رویدادهای نام‌دار (صاحب فروشگاه ۲۱ آذر: «هر دکمه جدا ثبت شود»): استعلامِ واتس‌اپ، تماس، افزودن به سبد، انتخابِ رنگ،
 * معاوضه، تلگرام/اینستاگرام. با نامِ محصول (در صفحه‌ی محصول) و جای کلیک. فقط کلیک شمرده می‌شود؛ هیچ داده‌ی شخصی نمی‌رود.
 * در آنالیتیکس: Admin ← Events ← «Mark as key event» برای stl_inquiry_whatsapp و stl_phone_call.
 */
add_action( 'wp_footer', static function (): void {
	if ( is_admin() || ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) ) {
		return;
	}
	$item = ( function_exists( 'is_product' ) && is_product() ) ? wp_strip_all_tags( get_the_title() ) : '';
	?>
<script>
(function(){
	if(typeof gtag!=='function')return;
	var item=<?php echo wp_json_encode( $item, JSON_UNESCAPED_UNICODE ); ?>;
	function send(name,extra){var p={page_type:item?'product':'page',link_location:location.pathname};if(item)p.item_name=item;for(var k in extra)p[k]=extra[k];gtag('event',name,p)}
	document.addEventListener('click',function(e){
		var t=e.target;if(!t||!t.closest)return;
		var dot=t.closest('.stlh-cp-dot');if(dot){send('stl_color_select',{color:dot.getAttribute('aria-label')||''});return}
		var cart=t.closest('.single_add_to_cart_button,.add_to_cart_button,.ajax_add_to_cart');
		if(cart){send('add_to_cart',{items:[{item_name:item||cart.getAttribute('aria-label')||''}]});return}
		var a=t.closest('a[href]');if(!a)return;
		var h=a.getAttribute('href')||'',inq=!!a.closest('.stlh-inq');
		if(/wa\.me|whatsapp\.com/i.test(h)){send('stl_inquiry_whatsapp',{in_inquiry_box:inq});return}
		if(/^tel:/i.test(h)){send('stl_phone_call',{in_inquiry_box:inq});return}
		if(/trade-?in|\?want=/i.test(h)){send('stl_trade_in_click',{});return}
		if(/t\.me\//i.test(h)){send('stl_social_click',{network:'telegram'});return}
		if(/instagram\.com/i.test(h)){send('stl_social_click',{network:'instagram'});return}
	},true);
})();
</script>
	<?php
}, 99 );

