<?php
/**
 * «دسته‌بندی کالاها» در منوی بالا (۱۱ دی ۱۴۰۵، صاحب فروشگاه با نمونه‌ی دیجی‌کالا: «خیلی شلوغ شده، بیاید توی دسته‌بندی با آیکن»).
 * گروه‌های دسته زیرِ یک مورد می‌روند، «خانه» برداشته می‌شود (لوگو همان کار را می‌کند) و «درباره ما» زیرِ «تماس با ما».
 * مثلِ منوی زنده فقط هنگامِ خواندن؛ در منوی وردپرس چیزی نوشته نمی‌شود. کلیدِ `menu_compact` خاموشش می‌کند.
 */
defined( 'ABSPATH' ) || exit;

const STLH_LM_CATS = 950000000;
const STLH_CATS_URL = '#stlh-cats';

/** خالص روی ورودی‌اش — آزمونِ `tests/php/menu-compact.php` */
function stlh_menu_compact_apply( array $items, string $home, string $contact, string $about, string $title ): array {
	$path   = static fn( string $u ): string => rtrim( rawurldecode( (string) parse_url( $u, PHP_URL_PATH ) ), '/' );
	$is_cat = static fn( object $it ): bool => 'product_cat' === ( $it->object ?? '' );
	$kids   = [];
	foreach ( $items as $it ) {
		$kids[ (int) $it->menu_item_parent ][] = $it;
	}
	$cats    = [];
	$rest    = [];
	$contact_it = null;
	$about_it   = null;
	foreach ( $kids[0] ?? [] as $top ) {
		$sub  = $kids[ (int) $top->ID ] ?? [];
		$leaf = ! $sub && ! $is_cat( $top );
		if ( $is_cat( $top ) || array_filter( $sub, $is_cat ) ) {
			$cats[] = $top;
		} elseif ( $leaf && $path( (string) $top->url ) === $path( $home ) ) {
			continue;
		} else {
			if ( $leaf && $path( (string) $top->url ) === $path( $contact ) ) {
				$contact_it = $top;
			}
			if ( $leaf && $path( (string) $top->url ) === $path( $about ) ) {
				$about_it = $top;
			}
			$rest[] = $top;
		}
	}
	if ( ! $cats ) {
		return $items;
	}
	$group                   = clone $cats[0];
	$group->ID               = STLH_LM_CATS;
	$group->db_id            = STLH_LM_CATS;
	$group->object_id        = (string) STLH_LM_CATS;
	$group->menu_item_parent = '0';
	$group->type             = 'custom';
	$group->object           = 'custom';
	$group->title            = $title;
	$group->post_title       = $title;
	$group->url              = STLH_CATS_URL;
	$group->classes          = [];
	if ( $contact_it && $about_it ) {
		$rest = array_values( array_filter( $rest, static fn( $t ) => $t !== $about_it ) );
	}
	$out  = [];
	$emit = static function ( object $it, int $parent ) use ( &$out, &$emit, $kids ): void {
		$c                   = clone $it;
		$c->menu_item_parent = (string) $parent;
		$out[]               = $c;
		foreach ( $kids[ (int) $it->ID ] ?? [] as $k ) {
			$emit( $k, (int) $it->ID );
		}
	};
	$out[] = $group;
	foreach ( $cats as $c ) {
		$emit( $c, STLH_LM_CATS );
	}
	foreach ( $rest as $t ) {
		$emit( $t, 0 );
		if ( $t === $contact_it && $about_it ) {
			$emit( $about_it, (int) $t->ID );
		}
	}
	foreach ( $out as $i => $it ) {
		$it->menu_order = $i + 1;
	}
	return $out;
}

function stlh_menu_compact( array $items ): array {
	if ( '1' !== (string) stlh_opt( 'menu_compact' ) ) {
		return $items;
	}
	return stlh_menu_compact_apply( $items, home_url( '/' ), home_url( '/contact/' ), home_url( '/about/' ), stlh_label( 'menu_cats' ) );
}

/** پنلِ رایانه: منوی شیشه‌ای سطحِ سوم ندارد، پس ستون‌های دسته را خودمان زیرِ همان مورد می‌نشانیم */
function stlh_menu_cats_panel( array $items ): string {
	$kids = [];
	foreach ( $items as $it ) {
		$kids[ (int) $it->menu_item_parent ][] = $it;
	}
	$cols = '';
	foreach ( $kids[ STLH_LM_CATS ] ?? [] as $g ) {
		$sub  = $kids[ (int) $g->ID ] ?? [];
		$name = wp_strip_all_tags( $g->title );
		$key  = str_contains( $name, 'آیفون' ) ? 'phone-new' : ( str_contains( $name, 'لوازم' ) ? 'headphones' : stlh_cat_icon_key( '', $name ) );
		$col  = str_contains( $name, 'آیفون' ) ? '#0f766e' : stlh_cat_palette( $key )[0];
		$url  = ( '#' === $g->url && $sub ) ? $sub[0]->url : $g->url;
		$cols .= '<div class="stlh-mega__col" style="--c:' . esc_attr( $col ) . '"><a class="stlh-mega__h" href="' . esc_url( $url ) . '"><i>' . stlh_cat_icon( $key ) . '</i><b>' . esc_html( $name ) . '</b></a>';
		foreach ( $sub as $s ) {
			$cols .= '<a href="' . esc_url( $s->url ) . '">' . esc_html( wp_strip_all_tags( $s->title ) ) . '</a>';
		}
		$cols .= '</div>';
	}
	return $cols;
}

add_action( 'wp_footer', static function (): void {
	if ( is_admin() || wp_is_mobile() || ! function_exists( 'stlh_menu_main_id' ) ) {
		return;
	}
	$cols = stlh_menu_cats_panel( array_filter( (array) wp_get_nav_menu_items( stlh_menu_main_id() ), 'is_object' ) );
	if ( '' === $cols ) {
		return;
	}
	$a = 'li.stlh-cats-li';
	// قاعده‌های رنگِ منوی قالب سنگین‌ترند (نوشته‌ی پنل سفید روی سفید می‌شد)، پس با همان زنجیره
	$m = 'html body .main-menu-div .bk_menu>.bakala>ul>li.stlh-cats-li>div.stlh-mega';
	echo '<style id="stlh-mega-css">html body .main-menu-div{position:relative}html body .main-menu-div .bk_menu>.bakala>ul>' . $a . '{position:static!important}'
		. 'html body .main-menu-div .bk_menu>.bakala>ul>' . $a . '>.bakala-tab-menu-items{display:none!important}'
		. $m . '{position:absolute;top:100%;right:0;z-index:999;display:flex;gap:8px;padding:16px;background:#fff;border:1px solid #e2e8f0;border-radius:18px;box-shadow:0 22px 50px -20px rgb(15 23 42 / .35);direction:rtl;text-align:right;visibility:hidden;opacity:0;transition:opacity .15s,visibility .15s}'
		. 'html body .main-menu-div .bk_menu>.bakala>ul>' . $a . ':hover>div.stlh-mega,html body .main-menu-div .bk_menu>.bakala>ul>' . $a . ':focus-within>div.stlh-mega{visibility:visible;opacity:1}'
		. $m . ' .stlh-mega__col{width:200px}' . $m . ' a{display:block;padding:8px 10px;border-radius:10px;font-size:13.5px;line-height:1.8;color:#334155!important;white-space:nowrap;text-decoration:none}'
		. $m . ' a:hover,' . $m . ' a:focus-visible{background:#f1f5f9;color:var(--c)!important}'
		. $m . ' a.stlh-mega__h{display:flex;align-items:center;gap:10px;margin-bottom:6px;border-bottom:1px solid #f1f5f9;border-radius:0;padding-bottom:12px}'
		. $m . ' a.stlh-mega__h b{color:#0f172a;font-size:14.5px}'
		. $m . ' .stlh-mega__h i{display:flex;align-items:center;justify-content:center;flex:none;width:38px;height:38px;border-radius:12px;background:var(--c);color:#fff}' . $m . ' .stlh-mega__h svg{width:21px!important;height:21px!important;color:#fff}'
		. 'html body .main-menu-div .bk_menu>.bakala>ul>li>.title>a[href="' . STLH_CATS_URL . '"]{--ic:' . stlh_mm_mask( 'grid' ) . '!important}</style>'
		. '<template id="stlh-mega-t"><div class="stlh-mega">' . $cols . '</div></template>' // phpcs:ignore — تکه‌ها escape شده‌اند
		. '<script data-no-optimize="1">(function(){var t=document.getElementById("stlh-mega-t");document.querySelectorAll(\'.main-menu-div a[href="' . STLH_CATS_URL . '"]\').forEach(function(a){var li=a.closest("li");if(!li||!t)return;li.classList.add("stlh-cats-li");li.appendChild(t.content.cloneNode(true));a.addEventListener("click",function(e){e.preventDefault()})})})();</script>';
}, 20 );
