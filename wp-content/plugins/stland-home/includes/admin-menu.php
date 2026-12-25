<?php
/**
 * منوی کنارِ پیشخوان جمع‌وجور (صاحب فروشگاه با عکس، ۴ دی ۱۴۰۵: «شلوغ و دکمه‌ی اضافه داره… دکمه‌های مرتبط رو ببر
 * زیرِ منوی خودش و ظاهر رو سبک و شکیل کن با حفظِ سرعت»). کارهای روزانه (پیشخوان، استوک لند، محصولات، ووکامرس) بالا
 * می‌مانند و بقیه زیرِ چهار سرگروهِ بازشو. هیچ صفحه‌ای حذف یا جابه‌جا نمی‌شود: فقط ترتیبِ *نمایشِ* منو در
 * `admin_head` عوض می‌شود (پس از وارسیِ دسترسی و مسیر)، پس زیرمنوها و نشانی‌ها همان‌اند. موردِ ناشناخته بالا می‌ماند.
 */
defined( 'ABSPATH' ) || exit;

/** گروه => [عنوان، آیکن، نشانی‌ها (slug)، تکه‌های نامِ منو] */
function stlh_menu_groups(): array {
	return [
		'content' => [ stlh_label( 'menu_g_content' ), 'dashicons-edit-page',
			[ 'edit.php', 'upload.php', 'edit.php?post_type=page', 'edit-comments.php' ],
			[ 'کامنت استوری', 'بازخورد', 'اعلانات' ] ],
		'sales'   => [ stlh_label( 'menu_g_sales' ), 'dashicons-chart-bar', [],
			[ 'پرداخت', 'گزارشات', 'بازاریابی', 'کیف پول', 'دیجی‌پی', 'خبرنامه', 'ووکامرس فارسی', 'ترب', 'جایگاه', 'حساب‌لند', 'Swatches', 'Analytics' ] ],
		'design'  => [ stlh_label( 'menu_g_design' ), 'dashicons-art',
			[ 'themes.php', 'elementor' ],
			[ 'المنتور', 'هوش مصنوعی', 'تنظیمات قالب' ] ],
		'site'    => [ stlh_label( 'menu_g_site' ), 'dashicons-admin-generic',
			[ 'plugins.php', 'users.php', 'profile.php', 'tools.php', 'options-general.php', 'wpseo_dashboard', 'litespeed' ],
			[] ],
	];
}

/** کلیدِ گروهِ یک موردِ منو، یا '' برای موردهای همیشه‌پیدا */
function stlh_menu_group_of( string $slug, string $title, array $groups ): string {
	if ( in_array( $slug, [ 'index.php', 'stland-hub', 'woocommerce', 'edit.php?post_type=product', 'edit.php?post_type=shop_order', 'wc-orders' ], true ) ) {
		return '';
	}
	foreach ( $groups as $key => $g ) {
		if ( in_array( $slug, $g[2], true ) ) {
			return $key;
		}
		foreach ( $g[3] as $word ) {
			if ( false !== mb_stripos( $title, $word ) ) {
				return $key;
			}
		}
	}
	return '';
}

/** تکه‌ای از نامِ فعلی (یا نشانیِ woocommerce) => کلیدِ نامِ تازه؛ «ووکامرس فارسی» جلوتر از خودِ فروشگاه‌ساز نمی‌خورد چون آن با نشانی است */
function stlh_menu_names(): array {
	return [
		'woocommerce'  => 'menu_orders',
		'ووکامرس فارسی' => 'menu_woo_fa',
		'Yoast'        => 'menu_seo',
		'LiteSpeed Cache' => 'menu_cache',
		'Swatches Bakala' => 'menu_swatches',
		'کامنت استوری' => 'menu_story',
		'تنظیمات ترب'  => 'menu_torob',
	];
}

add_action( 'admin_head', static function (): void {
	global $menu;
	if ( is_network_admin() || ! is_array( $menu ) ) {
		return;
	}
	ksort( $menu );
	$groups = stlh_menu_groups();
	$top    = [];
	$in     = array_fill_keys( array_keys( $groups ), [] );
	foreach ( $menu as $item ) {
		if ( false !== strpos( (string) ( $item[4] ?? '' ), 'wp-menu-separator' ) ) {
			continue;
		}
		$slug  = (string) ( $item[2] ?? '' );
		$title = trim( wp_strip_all_tags( (string) ( $item[0] ?? '' ) ) );
		// دو موردِ «استوک لند» کنارِ هم گیج‌کننده بود: دومی تنظیماتِ خودِ قالب است
		if ( 'stland-hub' !== $slug && 'استوک لند' === $title ) {
			$item[0] = $title = stlh_label( 'menu_theme' );
		}
		$g = stlh_menu_group_of( $slug, $title, $groups );
		// نامِ فارسی و گویا (صاحب فروشگاه، ۴ دی: «نوشته‌ها رو با نامِ استاندارد و در دسترس»)؛ پس از گروه‌بندی، تا تکه‌نام‌ها همان اصلی باشند
		foreach ( stlh_menu_names() as $from => $key ) {
			if ( 'woocommerce' === $from ? 'woocommerce' === $slug : false !== mb_stripos( $title, $from ) ) {
				$item[0] = str_ireplace( 'woocommerce' === $from ? $title : ( 'Yoast' === $from ? 'Yoast SEO' : $from ), esc_html( stlh_label( $key ) ), (string) $item[0] );
				break;
			}
		}
		if ( '' === $g ) {
			$top[] = $item;
			continue;
		}
		$item[4]  = ( $item[4] ?? '' ) . ' stlh-m stlh-m-' . $g;
		$in[ $g ][] = $item;
	}
	$out = $top;
	foreach ( $groups as $key => $g ) {
		if ( ! $in[ $key ] ) {
			continue;
		}
		$out[] = [ esc_html( $g[0] ), 'read', '#stlh-g-' . $key, '', 'menu-top stlh-g', 'stlh-g-' . $key, $g[1] ];
		array_push( $out, ...$in[ $key ] );
	}
	$menu = array_values( $out ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride — فقط چیدمانِ نمایش

	// سبک: رنگ‌ها از خودِ پوسته‌ی پیشخوان؛ فقط فاصله، گوشه و سرگروه
	echo '<style id="stlh-menu">#adminmenu li.stlh-m:not(.stlh-open){display:none}'
		. '#adminmenu li.menu-top>a.menu-top{border-radius:10px!important;margin:1px 6px!important;width:auto}'
		// با لمس، پس‌زمینه‌ی آبیِ خودِ ردیف پشتِ دکمه‌ی گرد پیدا می‌شد؛ و فلشِ «این‌جایی» شبیهِ دکمه بود و کاری نمی‌کرد
		. '#adminmenu li.menu-top,#adminmenu li.menu-top:hover,#adminmenu li.opensub{background-color:transparent!important}'
		. '#adminmenu li.menu-top:not(.stlh-g)>a.menu-top::after,#adminmenu li.wp-has-current-submenu>a.menu-top::after,#adminmenu li.current>a.menu-top::after,#adminmenu li a.wp-has-current-submenu::after{display:none!important}'
		. '#adminmenu li.menu-top:not(.wp-has-current-submenu):not(.current)>a.menu-top{background-image:none!important;background-color:transparent}'
		. '#adminmenu li.menu-top:not(.wp-has-current-submenu):not(.current):hover>a.menu-top{background-color:rgba(127,127,127,.18)}'
		. '#adminmenu li.stlh-g{margin-top:6px;border-top:1px solid rgba(127,127,127,.22);padding-top:6px}'
		. '#adminmenu li.stlh-g .wp-menu-name{font-weight:700;opacity:.85;padding-left:22px}#adminmenu li.stlh-g>a:focus:not(:focus-visible){background-color:transparent!important;box-shadow:none!important}'
		. '#adminmenu li.stlh-g>a::after{content:"";position:absolute;left:10px;top:50%;width:6px;height:6px;margin-top:-5px;border:solid currentColor;border-width:0 2px 2px 0;transform:rotate(45deg);opacity:.6}'
		. '#adminmenu li.stlh-g.stlh-open>a::after{transform:rotate(-135deg);margin-top:-2px}'
		. '.folded #adminmenu li.stlh-g>a::after{display:none}</style>';
}, 999 );

// پیش از رسمِ بقیه‌ی صفحه: گروهِ صفحه‌ی جاری و گروه‌هایی که دفعه‌ی قبل باز بودند
add_action( 'in_admin_header', static function (): void {
	?>
<script id="stlh-menu-js">(function(){var m=document.getElementById('adminmenu');if(!m)return;var open={};try{open=JSON.parse(localStorage.getItem('stlhMenu'))||{}}catch(e){}
m.querySelectorAll('li.stlh-g').forEach(function(h){var k=h.id.replace('stlh-g-',''),items=m.querySelectorAll('li.stlh-m-'+k),a=h.querySelector('a');
function set(v){h.classList.toggle('stlh-open',v);items.forEach(function(li){li.classList.toggle('stlh-open',v)});a.setAttribute('aria-expanded',v?'true':'false')}
var cur=[].some.call(items,function(li){return li.classList.contains('current')||li.classList.contains('wp-has-current-submenu')});set(cur||!!open[k]);
a.addEventListener('click',function(e){e.preventDefault();var v=!h.classList.contains('stlh-open');set(v);open[k]=v;try{localStorage.setItem('stlhMenu',JSON.stringify(open))}catch(x){}})})})();</script>
	<?php
}, 1 );
