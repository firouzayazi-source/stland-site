<?php
/**
 * منوی کشوییِ گوشی (`#off-canvas_menu`، منوی «modern»ِ قالبِ باکالا): ترتیب، آیکن‌ها و رنگ.
 *
 * صاحب فروشگاه (۲۴ مهر ۱۴۰۵): «آیکونِ لیست آک و کارکرده مرتبط بگذار؛ کلاً آیکون‌های این بخش نامتقارن و بی‌ربط‌اند».
 * صاحب فروشگاه (۷ آبان ۱۴۰۵): «گزینه‌ای برای بلاگ یا اخبار نداریم… ترتیبِ منوها را اوکی کن… لیست آک و کارکرده آیکونِ
 * متناسب ندارد… زیرمنوها هم آیکون… آیفون نو و کارکرده و لوازم جانبی فقط اسم‌اند… لوازم جانبی را باز می‌کنم یک صفحه‌ی کاملاً
 * مشکی باز می‌شود». پس:
 *   • رنگِ منو پیروِ `darkmode`ِ باکالاست (`stlh_menu_palette`): قالب تیره، منو تیره؛ روشن، روشن. فقط متغیرهای رنگِ
 *     همین منو عوض می‌شوند و `darkmode` فقط خوانده می‌شود.
 *   • هر موردِ سطحِ اول یک کاشیِ رنگیِ تخت با آیکنِ خطیِ سفید (از روی نشانی‌اش)؛ «لیست» برچسبِ قیمت، «مجله» روزنامه.
 *   • هر زیرمنو آیکن و رنگِ همان دسته را از مجموعه‌ی آیکنِ دسته‌های صفحه‌ی اصلی می‌گیرد (`stlh_cat_icon_key`) — دسته‌ی تازه
 *     خودکار آیکن دارد؛ «مشاهده‌ی همه» بالای هر زیرمنو، دکمه‌ی پرِ رنگیِ همان دسته.
 *   • ترتیب و موردِ «مجله و اخبار» یک بار در خودِ منوی وردپرس نوشته می‌شود (`stlh_menu_tidy`) — مثلِ افزودنِ «لیست» در
 *     `theme-settings.php`. ترتیب و عنوانِ قبلی در `stlh_menu_tidy_backup` می‌ماند؛ بعد از آن صاحب فروشگاه از «نمایش ← فهرست‌ها»
 *     هر چه بخواهد عوض می‌کند و این‌جا دیگر رویش نمی‌نویسد.
 * فقط CSS و منوی وردپرس؛ قالب دست نمی‌خورد.
 */
defined( 'ABSPATH' ) || exit;

const STLH_MENU_TIDY_REV = 1;

/** منوی جایگاهِ «mobile» (یا «main») */
function stlh_menu_main_id(): int {
	$loc = (array) get_nav_menu_locations();
	return (int) ( $loc['mobile'] ?? $loc['main'] ?? 0 );
}

function stlh_menu_blog_url(): string {
	$pid = (int) get_option( 'page_for_posts' );
	return $pid ? (string) get_permalink( $pid ) : home_url( '/blog/' );
}

/** [انتخاب‌گرِ پیوند، کلیدِ آیکن، رنگ] — سطحِ اول */
function stlh_mm_icon_rules(): array {
	$home = untrailingslashit( home_url() );
	$blog = untrailingslashit( stlh_menu_blog_url() );
	return array_merge( [
		[ 'a.bk-mm-link[href="' . $home . '/"]', 'home', '#1f6fd6' ],
		[ 'a.bk-mm-link[href*="/list/"]', 'pricetag', '#e08a00' ],
		[ 'a.bk-mm-link[href^="' . $blog . '"]', 'news', '#d63384' ],
		[ 'a.bk-mm-link[href="' . $home . '/software/"]', 'apps', '#2563eb' ],
		[ 'a.bk-mm-link[href*="/about/"]', 'info', '#475569' ],
		[ 'a.bk-mm-link[href*="/contact/"]', 'call', '#0e9f6e' ],
	], stlh_mm_top_cat_rules(), array_map( static fn( array $g ) => [ 'button.bk-mm-link[data-bk-mm-open="m' . $g[0] . '"]', $g[1], $g[2] ], stlh_mm_groups() ) );
}

/**
 * گروه‌های سطحِ اول که زیرمنو دارند: [شناسه‌ی مورد، کلیدِ آیکن، رنگ، نشانیِ اولین زیرمنو] — از خودِ منو، تا گروهِ تازه هم آیکن بگیرد
 * (۲ دی ۱۴۰۵، صاحب فروشگاه: «آیکون‌ها به‌هم‌ریخته و بعضی اصلاً نیست، یک‌دست کن»؛ «ابزارها و جوایز» بی آیکن مانده بود).
 */
function stlh_mm_groups(): array {
	$menu = stlh_menu_main_id();
	$all  = [];
	$kids = [];
	foreach ( $menu ? (array) wp_get_nav_menu_items( $menu ) : [] as $it ) {
		if ( ! is_object( $it ) ) {
			continue;
		}
		if ( (int) $it->menu_item_parent ) {
			$kids[ (int) $it->menu_item_parent ] ??= (string) $it->url;
		}
		$all[ (int) $it->ID ] = $it; // گروه‌های سطحِ دوم هم (زیرِ «دسته‌بندی کالاها»)
	}
	$out = [];
	foreach ( array_intersect_key( $all, $kids ) as $id => $it ) {
		$name = (string) $it->title;
		$key  = defined( 'STLH_LM_CATS' ) && STLH_LM_CATS === $id ? 'grid' : ( defined( 'STLH_LM_TOOLS' ) && STLH_LM_TOOLS === $id ? 'gift' : ( str_contains( $name, 'آیفون' ) ? 'phone' : ( str_contains( $name, 'لوازم' ) ? 'headphones' : stlh_cat_icon_key( '', $name ) ) ) );
		$col  = [ 'grid' => '#1d4ed8', 'gift' => '#ea580c', 'phone' => '#0f766e' ][ $key ] ?? stlh_cat_palette( $key )[0];
		$out[] = [ $id, $key, $col, $kids[ $id ] ];
	}
	return $out;
}

/**
 * دسته‌های سطحِ اولِ منو که زیرمنو ندارند (پیوندِ مستقیم، مثلِ «کالای دیجیتال») — قالب برایشان فقط حرفِ اولِ نام («ک») را
 * می‌گذاشت (صاحب فروشگاه، ۲۵ آبان ۱۴۰۵: «کالای دیجیتال آیکونِ متناسب ندارد»). آیکن و رنگ از همان مجموعه‌ی آیکنِ دسته‌ها؛
 * دسته‌ی تازه هم خودکار آیکن می‌گیرد.
 */
function stlh_mm_top_cat_rules(): array {
	$menu = stlh_menu_main_id();
	if ( ! $menu || ! function_exists( 'stlh_cat_icon_key' ) ) {
		return [];
	}
	$out = [];
	foreach ( (array) wp_get_nav_menu_items( $menu ) as $it ) {
		if ( ! is_object( $it ) || ( (int) $it->menu_item_parent && ( ! defined( 'STLH_LM_CATS' ) || STLH_LM_CATS !== (int) $it->menu_item_parent ) ) || 'taxonomy' !== $it->type || 'product_cat' !== $it->object ) {
			continue;
		}
		$t = get_term( (int) $it->object_id, 'product_cat' );
		if ( ! $t instanceof WP_Term ) {
			continue;
		}
		$link = get_term_link( $t );
		if ( is_string( $link ) ) {
			$key   = stlh_cat_icon_key( rawurldecode( $t->slug ), $t->name );
			$out[] = [ 'a.bk-mm-link[href="' . esc_attr( $link ) . '"]', $key, stlh_cat_palette( $key )[0] ];
		}
	}
	return $out;
}

function stlh_mm_icon_paths( string $key ): string {
	$p = [
		'home'     => '<path d="M3.5 10.5 12 3.5l8.5 7"/><path d="M5.5 9v11h13V9"/><path d="M10 20v-5.5h4V20"/>',
		'phone'    => '<rect x="6.5" y="2.5" width="11" height="19" rx="3"/><path d="M10.5 5h3M10 18.5h4"/>',
		'earbuds'  => '<path d="M8 4.5a3 3 0 0 0-3 3v1a3 3 0 0 0 3 3V19a1.5 1.5 0 0 0 3 0V7.5a3 3 0 0 0-3-3z"/><path d="M16 4.5a3 3 0 0 1 3 3v1a3 3 0 0 1-3 3V19a1.5 1.5 0 0 1-3 0V7.5a3 3 0 0 1 3-3z"/>',
		// برچسبِ قیمت: «لیستِ قیمتِ روز» — ۲۵ آبان ۱۴۰۵ (صاحب فروشگاه: «آیکون‌ها وسط‌چین نیستند») دوباره کشیده شد تا در کادرِ ۲۴ وسط بنشیند
		'pricetag' => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3.5 13.5V3.5h10l7.1 7.1a2 2 0 0 1 0 2.8z"/><circle cx="8.5" cy="8.5" r="1.6"/>',
		// روزنامه: «مجله و اخبار» (همان روز، وسط‌چین)
		'news'     => '<path d="M4 21h15a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H8.5a2 2 0 0 0-2 2v14a2 2 0 0 1-2 2zm0 0a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.5"/><path d="M10 7h7v4h-7zM10 14.5h7M10 17.5h4.5"/>',
		'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.6v.01"/>',
		'call'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
		'grid'     => '<rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/>',
		'apps'     => '<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/><path d="M17 3.2v7.6M13.2 7h7.6"/>',
		'gift'     => '<rect x="3.5" y="8" width="17" height="4.5" rx="1.2"/><path d="M5 12.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-7.5M12 8v13M12 8S10.8 3.2 8 3.2a2.4 2.4 0 0 0 0 4.8zM12 8s1.2-4.8 4-4.8A2.4 2.4 0 0 1 16 8z"/>',
		// ابزارهای آیفون و گردونه، هم‌شکلِ کارت‌هایشان (`stlh_ipt_icon`)
		'price'    => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3.5 13.5V3.5h10l7.1 7.1a2 2 0 0 1 0 2.8z"/><circle cx="8.5" cy="8.5" r="1.6"/>',
		'health'   => '<path d="M19 14c1.5-1.5 3-3.3 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/><path d="M3.2 12h4.3l2-3 3 6 2-3h6.3"/>',
		'compare'  => '<rect x="3" y="3" width="7.5" height="18" rx="2.2"/><rect x="13.5" y="3" width="7.5" height="18" rx="2.2"/><path d="M6 6.5h1.5M16.5 6.5H18"/>',
		'wheel'    => '<circle cx="12" cy="12" r="9"/><path d="M12 3v18M3 12h18M5.6 5.6l12.8 12.8M18.4 5.6 5.6 18.4"/>',
	][ $key ] ?? ( function_exists( 'stlh_cat_icons' ) ? ( stlh_cat_icons()[ $key ] ?? '' ) : '' );
	return $p;
}

function stlh_mm_mask( string $key ): string {
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">' . stlh_mm_icon_paths( $key ) . '</svg>';
	return 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';
}

/**
 * زیرمنوها از خودِ منوی وردپرس: [نشانی، کلیدِ آیکن، رنگ، «مشاهده‌ی همه»؟]. «مشاهده‌ی همه» = پیوند به دسته‌ی پدرِ بقیه‌ی
 * فرزندانِ همان زیرمنو.
 */
function stlh_mm_sub_rules(): array {
	$menu = stlh_menu_main_id();
	if ( ! $menu || ! function_exists( 'stlh_cat_icon_key' ) ) {
		return [];
	}
	$items = (array) wp_get_nav_menu_items( $menu );
	$kids  = [];
	foreach ( $items as $it ) {
		if ( is_object( $it ) && (int) $it->menu_item_parent ) {
			$kids[ (int) $it->menu_item_parent ][] = $it;
		}
	}
	$out = [];
	foreach ( $kids as $list ) {
		$terms = [];
		foreach ( $list as $it ) {
			if ( 'taxonomy' === $it->type && 'product_cat' === $it->object ) {
				$t = get_term( (int) $it->object_id, 'product_cat' );
				if ( $t instanceof WP_Term ) {
					$terms[ (int) $it->ID ] = $t;
				}
			}
		}
		$parents = array_count_values( array_map( static fn( WP_Term $t ) => (int) $t->parent, $terms ) );
		arsort( $parents );
		$top = (int) array_key_first( $parents );
		foreach ( $terms as $t ) {
			$link = get_term_link( $t );
			if ( ! is_string( $link ) ) {
				continue;
			}
			$key   = stlh_cat_icon_key( rawurldecode( $t->slug ), $t->name );
			$all   = (int) $t->term_id === $top;
			$out[] = [ $link, $all ? 'grid' : $key, stlh_cat_palette( $key )[0], $all ];
		}
	}
	foreach ( function_exists( 'stlh_ipt_links' ) ? stlh_ipt_links() : [] as $tool => $l ) {
		$out[] = [ (string) $l[2], $tool, [ 'price' => '#059669', 'health' => '#dc2626', 'compare' => '#1d4ed8', 'wheel' => '#ea580c' ][ $tool ] ?? '#475569', false ];
	}
	return $out;
}

/**
 * رنگِ منوها پیروِ حالتِ قالب (صاحب فروشگاه، ۸ آبان: «تم سفید کردیم سفید باز بشه، مشکی کردیم مشکی») — `darkmode`ِ باکالا
 * فقط خوانده می‌شود. تیره همان `--darkmode_background`ِ قالب است.
 */
function stlh_menu_palette(): array {
	$o = get_option( 'bakala_options' );
	if ( is_array( $o ) && '1' === (string) ( $o['darkmode'] ?? '' ) ) {
		return [ 'bg' => 'var(--darkmode_background,#262626)', 'ink' => '#fff', 'text' => '#e4e6eb', 'muted' => '#9aa1ad',
			'line' => 'rgb(255 255 255 / .09)', 'soft' => 'rgb(255 255 255 / .07)', 'mix' => '#262626', 'shadow' => '0 24px 50px -16px rgb(0 0 0 / .7)' ];
	}
	return [ 'bg' => '#fff', 'ink' => '#1f2430', 'text' => '#3d4456', 'muted' => '#7d8597',
		'line' => '#eef0f4', 'soft' => '#f4f5f8', 'mix' => '#fff', 'shadow' => '0 24px 50px -16px rgb(15 18 25 / .35)' ];
}

function stlh_mm_icons_css(): string {
	$m = '#off-canvas_menu';
	$p = stlh_menu_palette();
	// ۱) رنگ‌ها هم‌حالتِ قالب — فقط متغیرهای همین منو
	$css = $m . '.bk-mm{--mm-bg:' . $p['bg'] . ';--mm-ink:' . $p['ink'] . ';--mm-text:' . $p['text'] . ';--mm-muted:' . $p['muted'] . ';--mm-line:' . $p['line'] . ';--mm-soft:' . $p['soft'] . ';'
		. '--mm-accent-soft:color-mix(in srgb,var(--mm-accent) 14%,' . $p['mix'] . ');--mm-accent2-soft:color-mix(in srgb,var(--mm-accent2) 16%,' . $p['mix'] . ');--mm-shadow:' . $p['shadow'] . '}'
		// آیکنِ شبکه‌ها در حالتِ تیره روی زمینه گم می‌شد (رنگِ دومِ قالب خودش تیره است)
		. $m . ' .bk-mm-socials a{color:' . $p['ink'] . '!important;background:' . $p['soft'] . '!important;opacity:1!important}' . $m . ' .bk-mm-socials a *{color:inherit!important}'
		// ۲) کاشیِ سطحِ اول و زیرمنو: یک اندازه، تخت با رنگِ زنده، آیکنِ سفید
		. $m . ' .bk-mm-link .bk-mm-ico,' . $m . ' .bk-mm-panel:not(#bk-mm-root) .bk-mm-link[data-stlh-ico]::before{background:var(--g1,#1f6fd6)!important;color:#fff!important;box-shadow:none!important}'
		. $m . ' .bk-mm-ico i::before{color:#fff}'
		. $m . ' .bk-mm-panel:not(#bk-mm-root) .bk-mm-link::before{content:"";flex:none;width:38px;height:38px;border-radius:12px;background:var(--g1,#94a3b8);'
		. '}'
		. $m . ' .bk-mm-panel:not(#bk-mm-root) .bk-mm-link::after{content:"";position:absolute;right:18.5px;top:50%;transform:translateY(-50%);width:21px;height:21px;background:#fff;-webkit-mask:var(--ic,' . stlh_mm_mask( 'tag' ) . ') center/contain no-repeat;mask:var(--ic,' . stlh_mm_mask( 'tag' ) . ') center/contain no-repeat}'
		. $m . ' .bk-mm-panel:not(#bk-mm-root) .bk-mm-link{position:relative;min-height:56px}'
		// گروهِ سطحِ دوم خودش کاشی دارد؛ کاشیِ زیرمنو رویش دوتا می‌شد
		. $m . ' .bk-mm-panel:not(#bk-mm-root) .bk-mm-link:has(>.bk-mm-ico)::before,' . $m . ' .bk-mm-panel:not(#bk-mm-root) .bk-mm-link:has(>.bk-mm-ico)::after{display:none!important}'
		. $m . ' .bk-mm-panel:not(#bk-mm-root) .bk-mm-list>li+li::before{right:60px}';
	foreach ( stlh_mm_icon_rules() as [ $sel, $key, $c1 ] ) {
		$ico  = $m . ' ' . $sel . ' .bk-mm-ico';
		$css .= $ico . '{--g1:' . $c1 . ';font-size:0!important;line-height:0!important;position:relative}'
			. $ico . '>*{display:none!important}'
			. $ico . '::after{content:"";position:absolute;inset:0;margin:auto;width:21px;height:21px;background:#fff;-webkit-mask:' . stlh_mm_mask( $key ) . ' center/contain no-repeat;mask:' . stlh_mm_mask( $key ) . ' center/contain no-repeat}';
	}
	// ۳) زیرمنوها: آیکن و رنگِ دسته؛ «مشاهده‌ی همه» دکمه‌ی پرِ رنگی
	foreach ( stlh_mm_sub_rules() as [ $url, $key, $c1, $all ] ) {
		$a    = $m . ' .bk-mm-panel:not(#bk-mm-root) a.bk-mm-link[href="' . esc_attr( $url ) . '"]';
		$css .= $a . '{--g1:' . $c1 . ';--ic:' . stlh_mm_mask( $key ) . '}';
		if ( $all ) {
			$css .= $a . '{margin:2px 0 10px;background:' . $c1 . ';color:#fff;font-weight:800;box-shadow:0 10px 22px -14px ' . $c1 . '}'
				. $a . '::before{background:rgb(255 255 255 / .2)!important}'
				. $a . ':hover,' . $a . ':active{background:' . $c1 . ';color:#fff;filter:brightness(1.05)}';
		}
	}
	return $css;
}

/**
 * منوی بالای سایت در رایانه (`.bk_menu`، «منوی شیشه‌ای»ِ باکالا) — صاحب فروشگاه با دو عکس (۷ آبان): «لیست» و «مجله»
 * آیکن ندارند و زیرمنو «صفحه‌ی بزرگِ کلاً مشکی» است. زیرمنوهای ما سطحِ سوم ندارند، پس به‌جای پرده‌ی تمام‌عرضِ تیره، یک
 * کارتِ کوچک (روشن یا تیره، هم‌حالتِ قالب) زیرِ همان مورد با همان کاشی‌های رنگیِ منوی گوشی؛ آیکنِ «لیست» و «مجله» هم‌اندازه‌ی آیکن‌های قالب.
 */
function stlh_dm_css(): string {
	$p    = stlh_menu_palette();
	$nav  = 'html body .main-menu-div .bk_menu>.bakala>ul>li';
	// کلاسِ تکراری برای اینکه از قاعده‌ی پنج‌کلاسیِ قالب (.bk_menu.bk_vertical_menu.level …) جلو بزند
	$drop = $nav . '>.bakala-tab-menu-items.bakala-tab-menu-items.bakala-tab-menu-items';
	$open = $nav . ':hover>.bakala-tab-menu-items.bakala-tab-menu-items.bakala-tab-menu-items,'
		. $nav . ':focus-within>.bakala-tab-menu-items.bakala-tab-menu-items.bakala-tab-menu-items';
	// بسته: حالتِ پنهانِ قالب دست نمی‌خورد، فقط پهنای ۱۳۲۰ پیکسلی کنار می‌رود
	$css  = $nav . ':has(>.bakala-tab-menu-items){position:relative!important}'
		. $drop . '{left:auto!important;right:0!important;width:290px!important;min-width:0!important;max-width:none!important;background:' . $p['bg'] . '!important;backdrop-filter:none!important}'
		. $open . '{height:auto!important;max-height:none!important;min-height:0!important;opacity:1!important;display:block!important;overflow:visible!important;padding:10px!important;'
		. 'border:1px solid ' . $p['line'] . '!important;border-radius:18px!important;box-shadow:' . $p['shadow'] . '!important}'
		. $drop . '::before,' . $drop . '::after{display:none!important}'
		. $drop . '>ul,' . $drop . '>ul.level{position:static!important;width:100%!important;float:none!important;height:auto!important;min-height:0!important;max-height:none!important;overflow:visible!important;border:0!important;padding:0!important;margin:0!important;background:transparent!important;box-shadow:none!important}'
		. $drop . '>ul>li{width:100%!important;height:auto!important;float:none!important;margin:0!important;padding:0!important;background:transparent!important;border:0!important;border-radius:14px!important}'
		. $drop . '>ul>li:hover{background:' . $p['soft'] . '!important}'
		. $drop . '>ul>li>:not(.title2){display:none!important}'
		. $drop . ' .title2{width:100%!important;height:auto!important;padding:0!important;margin:0!important;background:transparent!important;border:0!important}'
		. $drop . ' .title2 a{position:relative;display:flex!important;align-items:center;gap:12px;width:100%!important;min-height:52px;padding:7px 8px!important;color:' . $p['ink'] . '!important;background:transparent!important;font-size:14px!important;font-weight:700!important;line-height:1.5!important;border-radius:14px;white-space:nowrap}'
		// قالب برای آیکنِ فونتیِ خودش `position:relative;top:7px` می‌دهد؛ کاشیِ ما ۷ پیکسل پایین‌تر از آیکن و نوشته می‌افتاد
		. $drop . ' .title2 a::before{content:""!important;position:static!important;inset:auto!important;transform:none!important;flex:none;width:36px;height:36px;border-radius:11px;background:var(--g1,#94a3b8)!important;margin:0!important;font-size:0!important}'
		. $drop . ' .title2 a::after{content:""!important;position:absolute!important;right:16px!important;left:auto!important;top:calc(50% - 10px)!important;margin:0!important;transform:none!important;width:20px;height:20px;background:#fff;-webkit-mask:var(--ic,' . stlh_mm_mask( 'tag' ) . ') center/contain no-repeat;mask:var(--ic,' . stlh_mm_mask( 'tag' ) . ') center/contain no-repeat}';
	foreach ( stlh_mm_sub_rules() as [ $url, $key, $c1, $all ] ) {
		$a    = $drop . ' .title2 a[href="' . esc_attr( $url ) . '"]';
		$css .= $a . '{--g1:' . $c1 . ';--ic:' . stlh_mm_mask( $key ) . '}';
		if ( $all ) {
			$css .= $a . '{background:' . $c1 . '!important;color:#fff!important;margin-bottom:6px}' . $a . '::before{background:rgb(255 255 255 / .2)!important}';
		}
	}
	// نوارِ منو: همه از یک مجموعه‌ی خطی و هم‌اندازه (آیکن‌های فونتیِ قالب بعضی توپر و بعضی خطی بودند و دو مورد اصلاً نداشت)
	$home = untrailingslashit( home_url() );
	$bar  = [
		'>.title>a[href="' . $home . '/"]' => 'home',
		'>.title>a[href*="/list/"]'        => 'pricetag',
		'>.title>a[href^="' . untrailingslashit( stlh_menu_blog_url() ) . '"]' => 'news',
		'>.title>a[href="' . $home . '/software/"]' => 'apps',
		'>.title>a[href*="/about/"]'       => 'info',
		'>.title>a[href*="/contact/"]'     => 'call',
	];
	foreach ( stlh_mm_top_cat_rules() as [ $sel, $key ] ) {
		$bar[ '>.title>' . str_replace( 'a.bk-mm-link', 'a', $sel ) ] = $key;
	}
	foreach ( stlh_mm_groups() as [ , $key, , $kid ] ) {
		$bar[ ':has(>.bakala-tab-menu-items a[href="' . esc_attr( $kid ) . '"])>.title>a' ] = $key;
	}
	$css .= $nav . '>.title:has(>a)>i.menu-item-icon{display:none!important}'
		. $nav . '>.title>a::before{content:"";display:inline-block;width:18px;height:18px;margin-inline-end:6px;vertical-align:-4px;background:currentColor;'
		. '-webkit-mask:var(--ic,' . stlh_mm_mask( 'tag' ) . ') center/contain no-repeat;mask:var(--ic,' . stlh_mm_mask( 'tag' ) . ') center/contain no-repeat}';
	foreach ( $bar as $sel => $key ) {
		$css .= $nav . $sel . '{--ic:' . stlh_mm_mask( $key ) . '}';
	}
	return $css;
}

add_action( 'wp_head', static function (): void {
	if ( is_admin() ) {
		return;
	}
	echo '<style id="stlh-mm-icons">' . stlh_mm_icons_css() . stlh_dm_css() . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- CSSِ ساخته‌ی خودمان
}, 30 );

/*
 * ─── ترتیب و «مجله و اخبار» (یک بار) ───
 * سطحِ اول: خانه، آیفون، لوازم جانبی، لیست آک و کارکرده، مجله و اخبار، درباره ما، تماس با ما (هر موردِ دیگر بعد از این‌ها).
 * زیرمنو: «مشاهده‌ی همه» اول — پیوندی که به دسته‌ی پدرِ بقیه‌ی فرزندان می‌رود؛ اگر نیست ساخته می‌شود (آیفون)، و اگر هست
 * (لوازم جانبی) عنوانش «مشاهده‌ی همه» می‌شود.
 */
add_action( 'init', static function (): void {
	$prev = (array) get_option( 'stlh_menu_tidy', [] );
	if ( (int) ( $prev['rev'] ?? 0 ) >= STLH_MENU_TIDY_REV || ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	$menu = stlh_menu_main_id();
	if ( ! $menu || ! add_option( 'stlh_menu_tidy_lock', time(), '', false ) ) {
		return;
	}
	$items  = array_values( array_filter( (array) wp_get_nav_menu_items( $menu ), 'is_object' ) );
	$backup = [];
	foreach ( $items as $it ) {
		$backup[ (int) $it->ID ] = [ (int) $it->menu_order, (string) get_post_field( 'post_title', (int) $it->ID ) ];
	}
	$log  = [ 'rev' => STLH_MENU_TIDY_REV, 'at' => gmdate( 'c' ), 'menu' => $menu ];
	$top  = array_filter( $items, static fn( $it ) => ! (int) $it->menu_item_parent );
	$kids = [];
	foreach ( $items as $it ) {
		if ( (int) $it->menu_item_parent ) {
			$kids[ (int) $it->menu_item_parent ][] = $it;
		}
	}
	$home = untrailingslashit( home_url() );
	$blog = stlh_menu_blog_url();
	$find = static function ( callable $test ) use ( $top ) {
		foreach ( $top as $it ) {
			if ( $test( $it ) ) {
				return $it;
			}
		}
		return null;
	};
	$list_pid = defined( 'STLH_APP_LIST_PAGE' ) ? (int) get_option( STLH_APP_LIST_PAGE ) : 0;
	$blog_it  = $find( static fn( $it ) => untrailingslashit( $it->url ) === untrailingslashit( $blog ) );
	if ( ! $blog_it ) {
		$pid = (int) get_option( 'page_for_posts' );
		$r   = wp_update_nav_menu_item( $menu, 0, $pid ? [
			'menu-item-title' => 'مجله و اخبار', 'menu-item-object' => 'page', 'menu-item-object-id' => $pid,
			'menu-item-type' => 'post_type', 'menu-item-status' => 'publish',
		] : [
			'menu-item-title' => 'مجله و اخبار', 'menu-item-url' => $blog, 'menu-item-type' => 'custom', 'menu-item-status' => 'publish',
		] );
		$log['blog'] = is_wp_error( $r ) ? $r->get_error_message() : 'added ' . $r;
		$blog_it     = is_wp_error( $r ) ? null : (object) [ 'ID' => (int) $r ];
	} else {
		$log['blog'] = 'exists ' . $blog_it->ID;
	}
	$want = [
		$find( static fn( $it ) => untrailingslashit( $it->url ) === $home ),
		$find( static fn( $it ) => isset( $kids[ (int) $it->ID ] ) && str_contains( $it->title, 'آیفون' ) ),
		$find( static fn( $it ) => isset( $kids[ (int) $it->ID ] ) && str_contains( $it->title, 'لوازم' ) ),
		$find( static fn( $it ) => $list_pid && (int) $it->object_id === $list_pid ),
		$blog_it,
		$find( static fn( $it ) => str_contains( (string) $it->url, '/about/' ) ),
		$find( static fn( $it ) => str_contains( (string) $it->url, '/contact/' ) ),
	];
	$order = [];
	foreach ( $want as $it ) {
		if ( $it && ! in_array( (int) $it->ID, $order, true ) ) {
			$order[] = (int) $it->ID;
		}
	}
	foreach ( $top as $it ) {
		if ( ! in_array( (int) $it->ID, $order, true ) ) {
			$order[] = (int) $it->ID;
		}
	}
	// زیرمنوها: «مشاهده‌ی همه» اول
	$n    = 0;
	$seq  = [];
	foreach ( $order as $id ) {
		$seq[ $id ] = ++$n;
		$list       = $kids[ $id ] ?? [];
		if ( ! $list ) {
			continue;
		}
		$terms = [];
		foreach ( $list as $it ) {
			if ( 'taxonomy' === $it->type && 'product_cat' === $it->object && ( $t = get_term( (int) $it->object_id, 'product_cat' ) ) instanceof WP_Term ) {
				$terms[ (int) $it->ID ] = $t;
			}
		}
		$parents = array_count_values( array_map( static fn( WP_Term $t ) => (int) $t->parent, $terms ) );
		arsort( $parents );
		$pterm = (int) array_key_first( $parents );
		$all   = null;
		foreach ( $terms as $iid => $t ) {
			if ( (int) $t->term_id === $pterm ) {
				$all = $iid;
			}
		}
		if ( ! $all && $pterm ) {
			$r   = wp_update_nav_menu_item( $menu, 0, [
				'menu-item-title' => 'مشاهده‌ی همه', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $pterm,
				'menu-item-type' => 'taxonomy', 'menu-item-parent-id' => $id, 'menu-item-status' => 'publish',
			] );
			$all = is_wp_error( $r ) ? null : (int) $r;
			$log['all'][ $id ] = is_wp_error( $r ) ? $r->get_error_message() : 'added ' . $r;
		} elseif ( $all ) {
			wp_update_post( [ 'ID' => $all, 'post_title' => 'مشاهده‌ی همه' ] );
			$log['all'][ $id ] = 'renamed ' . $all;
		}
		if ( $all ) {
			$seq[ $all ] = ++$n;
		}
		foreach ( $list as $it ) {
			if ( (int) $it->ID !== $all ) {
				$seq[ (int) $it->ID ] = ++$n;
			}
		}
	}
	foreach ( $seq as $id => $pos ) {
		wp_update_post( [ 'ID' => $id, 'menu_order' => $pos ] );
	}
	$log['order'] = $seq;
	update_option( 'stlh_menu_tidy_backup', $backup, false );
	update_option( 'stlh_menu_tidy', $log, false );
	delete_option( 'stlh_menu_tidy_lock' );
	do_action( 'litespeed_purge_all' );
}, 45 );
