<?php
/**
 * برگه‌ی «تماس با ما» (۱۰ دی ۱۴۰۵، صاحب فروشگاه: «حالت گرافیکی ندارد، نقشه‌ی زنده‌ی گوگل هم پایینش بیاید، به سرعت صدمه نزند»).
 * نشانی، تلفن و ساعت از `stlh_store_facts()`؛ متنِ ذخیره‌شده‌ی برگه دست نمی‌خورد، فقط نمایش عوض می‌شود.
 * نقشه کمی بعد از نمایشِ صفحه و فقط وقتی به آن نزدیک شوند ساخته می‌شود.
 */
defined( 'ABSPATH' ) || exit;

/** نقطه‌ی فروشگاه در گوگل (از همان پیوندِ `map`) */
const STLH_MAP_EMBED = 'https://maps.google.com/maps?q=%D8%A7%D8%B3%D8%AA%D9%88%DA%A9+%D9%84%D9%86%D8%AF%2C+JVVR%2BP9H%2C+Qom&hl=fa&z=16&output=embed';

function stlh_contact_icon( string $name ): string {
	$p = [
		'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'insta' => '<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.5"/><path d="M16.5 7.5v.01"/>',
		'send'  => '<path d="m21 4-4 16-6-5-4 3 1-6L17 7 6 11 3 10z"/>',
		'route' => '<path d="M12 21s-7-5.6-7-11.3a7 7 0 0 1 14 0C19 15.4 12 21 12 21z"/><circle cx="12" cy="10" r="2.5"/>',
		'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'mail'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
	][ $name ];
	return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function stlh_contact_html(): string {
	$f    = stlh_store_facts();
	$l    = static fn( string $k ) => esc_html( stlh_label( $k ) );
	$tile = static function ( string $cls, string $icon, string $href, string $title, string $sub, bool $ltr = false ) {
		return '<a class="stlh-ct__tile ' . $cls . '" href="' . esc_url( $href ) . '"' . ( str_starts_with( $href, 'http' ) ? ' target="_blank" rel="noopener"' : '' ) . '>'
			. '<span class="stlh-ct__ic">' . stlh_contact_icon( $icon ) . '</span><b>' . $title . '</b><small' . ( $ltr ? ' dir="ltr"' : '' ) . '>' . esc_html( $sub ) . '</small></a>';
	};
	$hours = '';
	foreach ( explode( '—', (string) $f['hours'] ) as $row ) {
		$hours .= '<span class="stlh-ct__h">' . esc_html( trim( $row ) ) . '</span>';
	}
	$row = static fn( string $icon, string $title, string $body ) => '<div class="stlh-ct__row"><span class="stlh-ct__ic">' . stlh_contact_icon( $icon ) . '</span><div><b>' . $title . '</b>' . $body . '</div></div>';

	return '<style>'
		. '.stlh-ct{direction:rtl;text-align:right;max-width:860px;margin:0 auto;color:#0f172a}.stlh-ct *{box-sizing:border-box}'
		. '.stlh-ct svg{width:24px;height:24px;flex:0 0 auto}'
		. '.stlh-ct__hero{background:linear-gradient(135deg,#0b1f4a,#1d4ed8);color:#fff;border-radius:20px;padding:24px 20px;margin-bottom:14px}'
		. '.stlh-ct__hero h2{color:#fff!important;font-size:22px!important;margin:0 0 8px!important}.stlh-ct__hero p{color:#dbe6ff!important;margin:0!important;font-size:14px;line-height:2}'
		. '.stlh-ct__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:14px}@media(min-width:720px){.stlh-ct__grid{grid-template-columns:repeat(4,minmax(0,1fr))}}'
		. '.stlh-ct__tile{display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center;padding:16px 8px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;text-decoration:none!important;color:#0f172a!important}'
		. '.stlh-ct__tile b{font-size:14px}.stlh-ct__tile small{font-size:12px;color:#64748b;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
		. '.stlh-ct__tile:focus-visible,.stlh-ct__go:focus-visible{outline:3px solid #93c5fd;outline-offset:2px}'
		. '.stlh-ct__ic{display:inline-flex;align-items:center;justify-content:center;width:46px;height:46px;border-radius:14px;background:#eff6ff;color:#1d4ed8;flex:0 0 46px}'
		. '.stlh-ct .is-call .stlh-ct__ic{background:#ecfdf5;color:#047857}.stlh-ct .is-insta .stlh-ct__ic{background:#fdf2f8;color:#be185d}.stlh-ct .is-tg .stlh-ct__ic{background:#f0f9ff;color:#0369a1}.stlh-ct .is-route .stlh-ct__ic{background:#fff7ed;color:#c2410c}'
		. '.stlh-ct__card{border:1px solid #e2e8f0;border-radius:18px;background:#fff;padding:6px 16px;margin-bottom:14px}'
		. '.stlh-ct__row{display:flex;gap:12px;align-items:flex-start;padding:14px 0;border-bottom:1px solid #f1f5f9;font-size:13.5px;line-height:2}.stlh-ct__row:last-child{border-bottom:0}.stlh-ct__row b{display:block;font-size:14px}.stlh-ct__h{display:block}'
		. '.stlh-ct__map{position:relative;border:1px solid #e2e8f0;border-radius:18px;overflow:hidden;background:#eef2f7;height:340px}.stlh-ct__map iframe{position:absolute;inset:0;width:100%;height:100%;border:0}'
		. '.stlh-ct__wait{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:13px}'
		. '.stlh-ct__go{display:flex;align-items:center;justify-content:center;gap:8px;min-height:48px;margin-top:10px;border-radius:14px;background:#1d4ed8;color:#fff!important;font-weight:700;text-decoration:none!important}'
		. '</style><div class="stlh-ct">'
		. '<div class="stlh-ct__hero"><h2>' . $l( 'ct_title' ) . '</h2><p>' . $l( 'ct_intro' ) . '</p></div>'
		. '<div class="stlh-ct__grid">'
		. $tile( 'is-call', 'phone', 'tel:' . $f['phone'], $l( 'ct_call' ), $f['phone_fa'] )
		. $tile( 'is-insta', 'insta', 'https://instagram.com/' . $f['instagram'], $l( 'ct_insta' ), '@' . $f['instagram'], true )
		. $tile( 'is-tg', 'send', 'https://t.me/' . $f['telegram'], $l( 'ct_telegram' ), '@' . $f['telegram'], true )
		. $tile( 'is-route', 'route', $f['map'], $l( 'ct_route' ), stlh_label( 'ct_route_sub' ) )
		. '</div><div class="stlh-ct__card">'
		. $row( 'route', $l( 'ct_address' ), '<span class="stlh-ct__h">' . esc_html( $f['address'] ) . '</span>' )
		. $row( 'clock', $l( 'ct_hours' ), $hours )
		. $row( 'mail', $l( 'ct_email' ), '<a dir="ltr" href="mailto:' . esc_attr( $f['email'] ) . '">' . esc_html( $f['email'] ) . '</a>' )
		. '</div>'
		. '<div class="stlh-ct__map" id="stlh-ct-map" data-src="' . esc_url( STLH_MAP_EMBED ) . '" data-title="' . esc_attr( stlh_label( 'ct_map' ) ) . '"><span class="stlh-ct__wait">' . $l( 'ct_map' ) . '</span></div>'
		. '<a class="stlh-ct__go" href="' . esc_url( $f['map'] ) . '" target="_blank" rel="noopener">' . stlh_contact_icon( 'route' ) . $l( 'ct_open_map' ) . '</a>'
		. '</div>'
		. '<script data-no-optimize="1">(function(){var b=document.getElementById("stlh-ct-map");if(!b)return;'
		. 'function load(){if(b.querySelector("iframe"))return;var f=document.createElement("iframe");f.src=b.dataset.src;f.title=b.dataset.title;f.loading="lazy";f.referrerPolicy="no-referrer-when-downgrade";f.allowFullscreen=true;b.appendChild(f)}'
		. 'function go(){if(!("IntersectionObserver" in window))return load();var o=new IntersectionObserver(function(e){if(e[0].isIntersecting){o.disconnect();load()}},{rootMargin:"300px"});o.observe(b)}'
		// منتظرِ `load`ِ کلِ صفحه نمی‌ماند: یک فایلِ گیرکرده روی گوشی نقشه را هیچ‌وقت نمی‌آورد (۱۱ دی ۱۴۰۵)
		. 'setTimeout(go,800)})();</script>';
}

add_filter( 'the_content', static function ( $content ) {
	return is_page( 'contact' ) && in_the_loop() && is_main_query() ? stlh_contact_html() : $content;
}, 999 );
