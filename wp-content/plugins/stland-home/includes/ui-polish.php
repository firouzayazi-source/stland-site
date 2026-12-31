<?php
/**
 * بازبینیِ طراحی (صاحب فروشگاه، ۲ دی ۱۴۰۵: «همه رو انجام بده… آیکونا در صفحه‌ی اصلی متمرکز نیست»).
 *
 *  ۱. دکمه‌ی خریدِ گوشی نوشته دارد (پیش از این فقط آیکنِ سبد بود).
 *  ۲. در فهرست‌ها، فروخته‌شده‌ها پشتِ یک دکمه جمع‌اند (در HTML می‌مانند: گوگل همان پیوندها را می‌بیند).
 *  ۳. کارتِ فهرست هم وضعیت/رنگ، باتری و رجیستری دارد — همان داده‌ی کارتِ صفحه‌ی اصلی.
 *  ۴. ستاره‌ی «۵» ساختگیِ قالب برای کالای بی‌نظر پنهان است؛ با اولین نظرِ واقعی خودش برمی‌گردد.
 *  ۵. دفترچه‌ی سلامت در گوشی بالای صفحه، زیرِ مشخصات.
 *  ۶. آیکن‌های سربرگ و منوی پایین وسط و هم‌فاصله. (دکمه‌ی بنر و دسته‌های کشیدنی: `home-extras.php`)
 */
defined( 'ABSPATH' ) || exit;

/* ─── سبک: داخلِ خودِ صفحه، تا CSSِ ترکیبی دیر نیاوردش ─── */
add_action( 'wp_head', static function (): void {
	$css = '@media(max-width:991px){'
		// نوارِ بالا: لوگو و تلفن هم‌عرض تا جست‌وجو واقعاً وسط باشد
		. '.modern-header-main>.logo,.modern-header-main>*:last-child{flex:0 0 42px!important;width:42px!important;margin:0!important;display:flex!important;align-items:center;justify-content:center}'
		. '.modern-header-main>.modern-header-search{flex:1 1 0!important;width:auto!important;min-width:0;margin:0 2px!important}'
		// منوی پایین: پنج خانه‌ی مساوی
		. '.mobile-bottom-nav{justify-content:space-between!important}.mobile-bottom-nav>.mobile-bottom-nav__item{flex:1 1 0!important;width:auto!important;min-width:0!important;margin:0!important;display:flex!important;justify-content:center!important;align-items:center}'
		// دکمه‌ی خرید با نوشته
		. '.cart-fixed .single_add_to_cart_button.has-icon{gap:8px;white-space:nowrap}.cart-fixed .single_add_to_cart_button.has-icon::after{content:"' . esc_attr( stlh_label( 'buy_btn' ) ) . '";font-size:14px;font-weight:800;color:#fff}'
		. '.cart-fixed .quantity:not(.hidden){margin:0}.cart-fixed #quantity-holder:has(.quantity:not(.hidden))+.single_add_to_cart_button,.cart-fixed #quantity-holder:has(.quantity:not(.hidden))~.single_add_to_cart_button{flex:1 1 0!important;width:auto!important;min-width:0!important;margin:10px 6px!important;padding:5px 8px!important;gap:5px}'
		. '.cart-fixed #quantity-holder:has(.quantity:not(.hidden))~.single_add_to_cart_button::after{font-size:13px}.cart-fixed #quantity-holder:has(.quantity:not(.hidden))~.single_add_to_cart_button::before{display:none!important}'
		. '.product-section>.stl-hc{border:0!important;padding:0!important;margin:0 0 16px!important}'
		. '}'
		. '@media(max-width:576px){'
		. '.st-pr-card .st-cb{font-size:10.5px!important;height:20px!important}'
		. '}'
		. '.custom-stars{display:none!important}body.stlh-norate .white_catrating,body.stlh-norate .star-average,body.stlh-norate .star-count{display:none!important}'
		. '.bk-blog-av{background:#0b1220 url(' . esc_url( STLH_URL . 'assets/img/author.webp?v=' . STLH_VER ) . ') center/cover no-repeat!important;color:transparent!important;font-size:0!important}';
	// رایانه: نام‌های منوی بالا دوخطی می‌شدند (بررسیِ سراسری، ۴ دی ۱۴۰۵)
	$css .= '@media(min-width:992px){#navbar-primary-fixed .bk_menu>.bakala>ul>li>.title>a{white-space:nowrap!important}}@media(min-width:992px) and (max-width:1439px){#navbar-primary-fixed .bk_menu>.bakala>ul>li>.title>a{font-size:12px!important;padding-left:2px!important;padding-right:2px!important}#navbar-primary-fixed .bk_menu>.bakala>ul>li>.arrow{margin:0!important}}@media(min-width:992px) and (max-width:1199px){#navbar-primary-fixed .bk_menu>.bakala>ul>li>.title>a{font-size:11px!important;padding-left:0!important;padding-right:0!important}#navbar-primary-fixed .bk_menu>.bakala>ul>li>.title>i{display:none!important}}';
	// سربرگِ خالیِ نمونه‌ی صفحه‌ساز بالای «پیگیری سفارش» (نوارِ تیره‌ی بی‌متن)
	$css .= '.elementor-10341 .elementor-element-24f4cb5{display:none!important}';
	// صفحه‌های متنیِ فروشگاه (تماس، پرسش‌ها، شرایط…): نوشته به لبه‌ی صفحه چسبیده بود
	if ( function_exists( 'stlh_store_pages' ) && is_page( array_column( array_values( stlh_store_pages() ), 0 ) ) ) {
		$css .= '.default-page-template .entry-content.content-box{box-sizing:border-box;max-width:860px;margin-left:auto!important;margin-right:auto!important;padding:8px 18px 24px!important;line-height:2}';
	}
	if ( stlh_is_catalog() ) {
		$css .= stlh_catalog_polish_css();
	}
	echo '<style id="stlh-polish">' . $css . '</style>'; // phpcs:ignore — متنِ ثابت و برچسبِ escape شده
}, 98 );

function stlh_catalog_polish_css(): string {
	return '.stlh-ci{display:block;direction:rtl;text-align:right}.stlh-ci__s{display:block;font-size:11.5px;line-height:1.7;color:#64748b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
		. '.stlh-ci .st-cbs{position:static!important;display:flex!important;flex-direction:row!important;flex-wrap:wrap;gap:5px;margin:3px 0 0!important;align-items:center;justify-content:flex-start}'
		. '.stlh-ci .st-cb{display:inline-flex!important;align-items:center;gap:3px;height:22px;padding:0 7px;border-radius:7px;background:#f1f5f9;color:#334155;font-size:11px;font-weight:700;line-height:1;white-space:nowrap;box-shadow:none}'
		. '.stlh-ci .st-cb svg{width:13px;height:13px;flex:0 0 auto}.stlh-ci .st-cb--photo{display:none!important}.stlh-ci .is-good svg{color:#0f9f6e}.stlh-ci .is-mid svg{color:#d98b06}.stlh-ci .is-low svg{color:#e0244d}'
		// رایانه: دکمه‌ی سبد روی کلمه‌ی «تومان» می‌افتاد
		. '@media(min-width:992px){ul.products li.instock .loop-add-to-cart a.button{top:-14px!important}ul.products .products__item-fatitle{height:50px!important;min-height:0!important;margin-top:10px!important}.stlh-ci{min-height:50px;margin:0 0 6px}}'
		. '@media(max-width:991px){.products-list article header{margin-bottom:0!important}.products-list article .product_title{margin:5px 0 2px!important;height:auto!important;min-height:0!important}.stlh-ci{padding:0}'
		// دکمه‌ی سبد گوشه‌ی پایینِ کارت، بیرون از جریان، تا با خطِ مشخصات پایین نیفتد
		. 'li.instock .products-list article>[data-type=info]{position:relative!important;min-height:160px}li.instock .products-list .product-pricing-info,li.instock .products-list .loop-add-to-cart{position:static!important}body.rtl ul.products li.product.instock .product-box-inner .products-list article .loop-add-to-cart>a.button.button{position:absolute!important;inset:auto auto 20px 12px!important;margin:0!important}body.rtl ul.products li.product.instock .products-list article .product-pricing-info{padding-left:62px!important}}'
		// فروخته‌شده‌ها
		// کارت ارتفاعِ ثابت دارد و قرصِ «فروخته شد»ِ قالب زیرِ قیمت بریده می‌شد (۱۰ دی ۱۴۰۵، سه نما سنجیده شد) ⇒ نشان روی گوشه‌ی عکس
		. 'ul.products li.outofstock{position:relative}ul.products li.outofstock .out_stock,ul.products li.outofstock .product-pricing-info .red-text{display:none!important}'
		. 'ul.products li.outofstock::after{content:"' . addcslashes( wp_strip_all_tags( stlh_label( 'sold' ) ), '"\\' ) . '";position:absolute;top:10px;right:10px;z-index:3;padding:4px 12px;border-radius:999px;background:#475569;color:#fff;font-size:11.5px;font-weight:700;line-height:1.8;pointer-events:none}'
		. 'ul.products li.outofstock img{filter:grayscale(1);opacity:.65}'
		. 'ul.products li.outofstock .woocommerce-Price-amount,ul.products li.outofstock .woocommerce-Price-amount *{color:#94a3b8!important}'
		. 'ul.products:not(.stlh-sold-on):has(li.instock) li.outofstock{display:none!important}'
		. 'ul.products>li.stlh-sold-t{grid-column:1/-1!important;width:100%!important;max-width:100%!important;flex:0 0 100%!important;height:auto!important;min-height:0!important;padding:0!important;margin:10px 0!important;border:0!important;background:none!important;box-shadow:none!important;list-style:none;display:block!important;text-align:center}'
		. '.stlh-sold-t button{min-height:46px;padding:0 22px;border:1px solid #cbd5e1;border-radius:12px;background:#fff;color:#334155;font:700 14px/1.4 inherit;font-family:inherit;cursor:pointer}'
		. '.stlh-sold-t button:focus-visible{outline:3px solid #93c5fd;outline-offset:2px}';
}

/** شناسه‌ی کالا => خطِ مشخصات و نشان‌های کارت (همان کارتِ صفحه‌ی اصلی) */
function stlh_catalog_info_json(): string {
	$out = [];
	foreach ( wc_get_products( [ 'status' => 'publish', 'limit' => 300 ] ) as $p ) {
		$spec = stlh_spec_line( $p );
		$html = ( '' !== $spec ? '<span class="stlh-ci__s">' . esc_html( $spec ) . '</span>' : '' ) . stlh_card_badges_html( $p );
		if ( '' !== $html ) {
			$out[ $p->get_id() ] = $html;
		}
	}
	return (string) wp_json_encode( (object) $out, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE );
}

add_action( 'wp_footer', static function (): void {
	if ( ! stlh_is_catalog() ) {
		return;
	}
	$t = [ 'more' => stlh_label( 'sold_show' ), 'less' => stlh_label( 'sold_hide' ) ];
	echo '<script id="stlh-catalog-info" data-no-optimize="1">(function(){var D=' . stlh_cached( 'catalog-info', 'stlh_catalog_info_json' ) . ',T=' . wp_json_encode( $t, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . ',fa="۰۱۲۳۴۵۶۷۸۹",on=0;' // phpcs:ignore
		. 'function run(){document.querySelectorAll("ul.products>li.product").forEach(function(c){if(c.querySelector(".stlh-ci"))return;var m=/(?:^|\s)post-(\d+)/.exec(c.className),h=m&&D[m[1]];if(!h)return;'
		. 'var a=c.querySelector(".products__item-fatitle"),b=a?null:c.querySelector("article header");if(!a&&!b)return;var s=document.createElement("div");s.className="stlh-ci";s.innerHTML=h;if(a){a.parentNode.insertBefore(s,a.nextSibling)}else{b.appendChild(s)}});'
		. 'document.querySelectorAll("ul.products").forEach(function(u){var s=u.querySelectorAll(":scope>li.outofstock"),i=u.querySelector(":scope>li.instock"),t=u.querySelector(":scope>.stlh-sold-t");if(!s.length||!i){if(t)t.remove();return}'
		. 'if(!t){t=document.createElement("li");t.className="stlh-sold-t";t.innerHTML="<button type=\"button\"></button>";t.firstChild.addEventListener("click",function(){on=!on;u.classList.toggle("stlh-sold-on",on);txt()})}'
		. 'function txt(){t.firstChild.textContent=on?T.less:T.more.replace("{n}",String(s.length).replace(/\d/g,function(d){return fa[d]}));t.firstChild.setAttribute("aria-expanded",on?"true":"false")}'
		. 'if(t.nextElementSibling!==s[0])u.insertBefore(t,s[0]);u.classList.toggle("stlh-sold-on",!!on);txt()})}'
		. 'run();if(window.jQuery)jQuery(document).on("ajaxComplete",function(){setTimeout(run,50)});'
		. 'var h=document.querySelector(".products-box")||document.querySelector(".shop-page");if(h&&window.MutationObserver){var q=0;new MutationObserver(function(){if(q)return;q=1;setTimeout(function(){q=0;run()},80)}).observe(h,{childList:true,subtree:true})}})();</script>';
}, 5 );

/* ─── نظر: کالای بی‌نظر «از ۰ رأی» و ستاره‌ی خالی نشان نمی‌دهد ─── */
add_filter( 'body_class', static function ( array $c ): array {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$p = wc_get_product( get_queried_object_id() );
		if ( $p && 0 === (int) $p->get_rating_count() ) {
			$c[] = 'stlh-norate';
		}
	}
	return $c;
} );
add_action( 'wp_head', static function (): void {
	if ( ! stlh_is_catalog() ) {
		return;
	}
	global $wpdb;
	$ids = array_map( 'intval', (array) $wpdb->get_col( "SELECT product_id FROM {$wpdb->prefix}wc_product_meta_lookup WHERE rating_count > 0 LIMIT 300" ) ); // phpcs:ignore
	if ( $ids ) {
		echo '<style>' . implode( ',', array_map( static fn( $i ) => 'li.post-' . $i . ' .custom-stars', $ids ) ) . '{display:flex!important}</style>'; // phpcs:ignore
	}
}, 99 );

add_filter( 'woocommerce_product_add_to_cart_description', static fn( $t, $p ) => $p instanceof WC_Product && $p->is_in_stock() ? stlh_label( 'buy_btn' ) . ': ' . $p->get_name() : $t, 20, 2 );

/* ─── نامِ رنگ به فارسی در صفحه‌ی محصول و لیست؛ فقط متنِ دیده‌شده، نه نامِ کالا یا دادهٔ ساختاریافته ─── */
add_filter( 'litespeed_buffer_after', static function ( $html ) {
	if ( ! is_string( $html ) || is_admin() || ! ( ( function_exists( 'is_product' ) && is_product() ) || is_page() ) ) {
		return $html;
	}
	$out = preg_replace_callback( '~(<(?:span|td|p|li|dd|b|strong|div|a)\b[^>]*>\s*)([A-Z(][A-Za-z() ]{2,18})(\s*</)~', static function ( array $m ): string {
		$fa = stlh_color_fa( trim( $m[2] ) );
		return $m[1] . ( $fa === trim( $m[2] ) ? $m[2] : $fa ) . $m[3];
	}, $html );
	return is_string( $out ) ? $out : $html;
}, 26 );

/* ─── مقاله‌هایی که از مخزن می‌آیند نویسنده‌ی وردپرسی ندارند: کادرِ «نویسنده» بی‌نام بود ─── */
$stlh_author = static fn( $n ) => '' === trim( (string) $n ) && ! is_admin() ? stlh_label( 'post_author' ) : $n;
add_filter( 'the_author', $stlh_author );
add_filter( 'get_the_author_display_name', $stlh_author );
unset( $stlh_author );
add_filter( 'author_link', static fn( $l, $id ) => (int) $id ? $l : home_url( '/about/' ), 20, 2 );

/* همان نام در دادهٔ ساختاریافته‌ی گوگل؛ پیش از این "author" بی‌نام بود */
add_filter( 'wpseo_schema_article', static function ( $d ) {
	if ( is_array( $d ) && '' === trim( (string) ( $d['author']['name'] ?? '' ) ) ) {
		$d['author'] = [
			'@type'    => 'Person',
			'name'     => stlh_label( 'post_author' ),
			'url'      => home_url( '/about/' ),
			'image'    => STLH_URL . 'assets/img/author.webp',
			'worksFor' => [ '@id' => home_url( '/#organization' ) ],
		];
	}
	return $d;
}, 99 );

/* ─── یک بار: نوارِ اعتماد از صفحه‌ی اصلی برداشته شد (صاحب فروشگاه، ۲ دی ۱۴۰۵)؛ در تنظیمات می‌شود دوباره روشنش کرد ─── */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_polish_v2' ) ) {
		return;
	}
	$o = get_option( STLH_OPT );
	if ( is_array( $o ) && ! empty( $o['order'] ) ) {
		$o['order'] = implode( "\n", array_values( array_diff( stlh_lines( (string) $o['order'] ), [ 'trust' ] ) ) );
		update_option( STLH_OPT, $o );
	}
	update_option( 'stlh_polish_v2', 1, false );
}, 45 );
