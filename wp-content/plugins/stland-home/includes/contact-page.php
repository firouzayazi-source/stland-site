<?php
/**
 * برگه‌ی «تماس با ما» (۱۰ دی ۱۴۰۵، صاحب فروشگاه: «حالت گرافیکی ندارد، نقشه‌ی زنده‌ی گوگل هم پایینش بیاید، به سرعت صدمه نزند»).
 * نشانی، تلفن و ساعت از `stlh_store_facts()`؛ متنِ ذخیره‌شده‌ی برگه دست نمی‌خورد، فقط نمایش عوض می‌شود.
 * نقشه کمی بعد از نمایشِ صفحه و فقط وقتی به آن نزدیک شوند ساخته می‌شود.
 */
defined( 'ABSPATH' ) || exit;

/** نقطه‌ی فروشگاه در گوگل (از همان پیوندِ `map`) */
const STLH_MAP_EMBED = 'https://maps.google.com/maps?q=%D8%A7%D8%B3%D8%AA%D9%88%DA%A9+%D9%84%D9%86%D8%AF%2C+JVVR%2BP9H%2C+Qom&hl=fa&z=16&output=embed';

/** عکسِ بالای برگه: عکسِ انتخابی از تنظیمات، وگرنه بنرِ اولِ سایت (مردِ پشتِ پیشخوان سمتِ چپِ آن است) */
function stlh_contact_photo(): string {
	$own = (int) stlh_opt( 'contact_photo' );
	$s   = stlh_banner_slides()[0] ?? [];
	$id  = $own ?: ( (int) ( $s['d'] ?? 0 ) ?: (int) ( $s['m'] ?? 0 ) );
	$src = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	if ( ! $src ) {
		return '';
	}
	$set = stlh_webp_set( $id, [ 1280, 1920 ] ) ?: (string) wp_get_attachment_image_srcset( $id, 'full' );
	return sprintf(
		'<div class="stlh-vt__ph%s"><img src="%s" srcset="%s" sizes="(max-width:600px) 1290px, 860px" width="%d" height="%d" alt="%s" fetchpriority="high" data-no-lazy="1"></div>',
		$own ? '' : ' is-banner', esc_url( $src[0] ), esc_attr( $set ), $src[1], $src[2], esc_attr( stlh_label( 'ct_photo_alt' ) )
	);
}

/** طرحِ «ویترین» (۱۱ دی ۱۴۰۵، انتخابِ صاحب فروشگاه): عکس، دو دکمه و ردیف‌های ساده. رنگ‌ها پیروِ حالتِ تیره‌ی قالب (`bk-dark`). */
function stlh_contact_html(): string {
	$f     = stlh_store_facts();
	$l     = static fn( string $k ) => esc_html( stlh_label( $k ) );
	$hours = array_map( 'trim', explode( '—', (string) $f['hours'] ) );
	$ltr   = static fn( string $t ) => '<bdi dir="ltr">' . esc_html( $t ) . '</bdi>';
	$ext   = static fn( string $url, string $text ) => '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $text . '</a>';
	$row   = static fn( string $k, string $body ) => '<div class="stlh-vt__row"><b>' . esc_html( stlh_label( $k ) ) . '</b><div>' . $body . '</div></div>';

	return '<style>'
		. '.stlh-vt{--bg:#fbf7f0;--ink:#17130e;--mute:#6f6557;--line:#e8dfd0;--tag:#9a5b08;direction:rtl;text-align:right;max-width:860px;margin:0 auto 16px;background:var(--bg);color:var(--ink);border-radius:22px;overflow:hidden}'
		. 'body.bk-dark .stlh-vt{--bg:#0d0c0b;--ink:#f6efe4;--mute:#a2978a;--line:#2c2823;--tag:#f0b25a}'
		. '.stlh-vt *{box-sizing:border-box}.stlh-vt a{color:var(--ink)!important;text-decoration:none!important}'
		. '.stlh-vt__ph{position:relative;height:min(430px,58dvh);overflow:hidden}.stlh-vt__ph img{display:block;width:100%;height:100%;max-width:none;object-fit:cover}.stlh-vt__ph.is-banner img{object-position:11% 50%}'
		. '.stlh-vt__ph:after{content:"";position:absolute;inset:55% 0 -1px;background:linear-gradient(transparent,var(--bg) 94%)}'
		. '.stlh-vt__head{position:relative;padding:0 22px}.stlh-vt__ph+.stlh-vt__head{margin-top:-64px}.stlh-vt__ph+.stlh-vt__head h2{text-shadow:0 1px 12px var(--bg)}'
		. '.stlh-vt:not(:has(.stlh-vt__ph)) .stlh-vt__head{padding-top:26px}'
		. '.stlh-vt .stlh-vt__head h2{color:var(--ink)!important;font-size:30px!important;font-weight:900!important;line-height:1.6!important;margin:0!important;max-width:11em;text-align:right!important}'
		. '.stlh-vt .stlh-vt__head p{color:var(--mute)!important;font-size:14px;margin:4px 0 18px!important}'
		. '.stlh-vt__btns{display:flex;gap:10px;margin:0 22px 24px;max-width:460px}.stlh-vt__btns a{flex:1;text-align:center;padding:12px;min-height:48px;font-weight:900;font-size:16px;border:1.5px solid var(--tag);border-radius:40px;color:var(--tag)!important}'
		. '.stlh-vt .stlh-vt__btns a.is-main{background:#f0b25a;border-color:#f0b25a;color:#1b1206!important}'
		. '.stlh-vt__row{display:flex;gap:16px;margin:0 22px;padding:17px 0;border-top:1px solid var(--line);font-size:15.5px;line-height:1.9}.stlh-vt__row>b{width:52px;flex:none;color:var(--tag);font-size:13px;padding-top:2px}'
		. '.stlh-vt__row small{display:block;color:var(--mute);font-size:13px}.stlh-vt__row .is-big{font-size:21px;font-weight:800}'
		. '.stlh-vt a:focus-visible{outline:3px solid #f0b25a;outline-offset:2px}'
		. '.stlh-vt__map{position:relative;overflow:hidden;background:var(--line);height:320px;margin-top:6px}.stlh-vt__map iframe{position:absolute;inset:0;width:100%;height:100%;border:0}'
		. '.stlh-vt__wait{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:var(--mute);font-size:13px}'
		. '.stlh-vt .stlh-vt__go{display:block;text-align:center;padding:15px;font-weight:800;color:var(--tag)!important}'
		. '</style><div class="stlh-vt">'
		. stlh_contact_photo()
		. '<div class="stlh-vt__head"><h2>' . $l( 'ct_title' ) . '</h2><p>' . $l( 'ct_intro' ) . '</p></div>'
		. '<div class="stlh-vt__btns"><a class="is-main" href="' . esc_url( 'tel:' . $f['phone'] ) . '">' . $l( 'ct_call' ) . '</a>' . $ext( $f['map'], $l( 'ct_route' ) ) . '</div>'
		. $row( 'ct_where', esc_html( $f['address'] ) )
		. $row( 'ct_when', esc_html( $hours[0] ) . ( isset( $hours[1] ) ? '<small>' . esc_html( $hours[1] ) . '</small>' : '' ) )
		. $row( 'ct_phone', '<a class="is-big" dir="ltr" href="' . esc_url( 'tel:' . $f['phone'] ) . '">' . esc_html( $f['phone_fa'] ) . '</a>' )
		. $row( 'ct_msg', $ext( 'https://instagram.com/' . $f['instagram'], $l( 'ct_insta' ) . ' ' . $ltr( '@' . $f['instagram'] ) )
			. '<small>' . $ext( 'https://t.me/' . $f['telegram'], $l( 'ct_telegram' ) . ' ' . $ltr( '@' . $f['telegram'] ) ) . '</small>'
			. '<small><a href="mailto:' . esc_attr( $f['email'] ) . '">' . $ltr( $f['email'] ) . '</a></small>' )
		. '<div class="stlh-vt__map" id="stlh-vt-map" data-src="' . esc_url( STLH_MAP_EMBED ) . '" data-title="' . esc_attr( stlh_label( 'ct_map' ) ) . '"><span class="stlh-vt__wait">' . $l( 'ct_map' ) . '</span></div>'
		. '<a class="stlh-vt__go" href="' . esc_url( $f['map'] ) . '" target="_blank" rel="noopener">' . $l( 'ct_open_map' ) . '</a>'
		. '</div>'
		. '<script data-no-optimize="1">(function(){var b=document.getElementById("stlh-vt-map");if(!b)return;'
		. 'function load(){if(b.querySelector("iframe"))return;var f=document.createElement("iframe");f.src=b.dataset.src;f.title=b.dataset.title;f.loading="lazy";f.referrerPolicy="no-referrer-when-downgrade";f.allowFullscreen=true;b.appendChild(f)}'
		. 'function go(){if(!("IntersectionObserver" in window))return load();var o=new IntersectionObserver(function(e){if(e[0].isIntersecting){o.disconnect();load()}},{rootMargin:"300px"});o.observe(b)}'
		// منتظرِ `load`ِ کلِ صفحه نمی‌ماند: یک فایلِ گیرکرده روی گوشی نقشه را هیچ‌وقت نمی‌آورد (۱۱ دی ۱۴۰۵)
		. 'setTimeout(go,800)})();</script>';
}

add_filter( 'the_content', static function ( $content ) {
	return is_page( 'contact' ) && in_the_loop() && is_main_query() ? stlh_contact_html() : $content;
}, 999 );
