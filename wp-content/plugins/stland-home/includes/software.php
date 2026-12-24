<?php
/**
 * «نرم‌افزارها» — `/software/` و `/software/<نامک>/` (صاحب فروشگاه، ۲ دی ۱۴۰۵).
 *
 * هر محصول یا افزودنی یک نوشته از نوعِ `stlh_soft` است؛ همه‌چیزش در متای `_stlh_soft` (شکل: `stlh_soft_blank()`) و از «استوک لند ←
 * نرم‌افزارها» (`software-admin.php`) بی کد عوض می‌شود. خریدِ دانلودِ پولی در `software-shop.php`؛ متنِ اولیه در `software-seed.php`.
 *
 *   • روشن/خاموش = `publish`/`draft`، ترتیب = `menu_order`، افزودنی = نوشته‌ای که `post_parent` دارد.
 *   • ⛔ کلیدِ کلیِ `live` (پیش‌فرض خاموش): تا روشن نشود همه‌ی نشانی‌ها برای مشتری ۴۰۴ است و در نقشه‌ی سایت و منو نیست. منو کلیدِ جدا دارد
 *     (`menu`). مدیرِ واردشده، یا هر کس پیوندِ پیش‌نمایش (`?stlh_pv=…`) را دارد، پیش‌نویس را می‌بیند — بی حافظه‌ی موقت و noindex.
 *   • دانلود سه حالت دارد: `free`، `paid`، `soon`. ردیفی که فایل/پیوند (یا قیمت) ندارد خودش «به‌زودی» دیده می‌شود، نه دکمه‌ی خراب.
 *   • پرداختِ اشتراکِ حساب‌لندِ فروشگاهی در خودِ حساب‌لند است؛ این‌جا فقط دکمه‌ی پیوند.
 */
defined( 'ABSPATH' ) || exit;

const STLH_SOFT      = 'stlh_soft';
const STLH_SOFT_META = '_stlh_soft';
const STLH_SOFT_OPT  = 'stlh_soft_opt';

add_action( 'init', static function (): void {
	register_post_type( STLH_SOFT, [
		'labels'              => [ 'name' => 'نرم‌افزارها', 'singular_name' => 'نرم‌افزار' ],
		'public'              => true,
		'show_ui'             => false, // مدیریت در صفحه‌ی خودِ افزونه
		'show_in_nav_menus'   => false,
		'show_in_rest'        => false,
		'exclude_from_search' => true,
		'has_archive'         => 'software',
		'rewrite'             => [ 'slug' => 'software', 'with_front' => false, 'feeds' => false, 'pages' => false ],
		'supports'            => [ 'title', 'editor', 'thumbnail', 'page-attributes' ],
	] );
	// قاعده‌ی نشانی نیست (نصبِ تازه، یا کسی قاعده‌ها را از نو ساخته): دوباره بساز، حداکثر ساعتی یک بار
	$rules = get_option( 'rewrite_rules' );
	if ( is_array( $rules ) && $rules && ! isset( $rules['software/?$'] ) && time() - (int) get_option( 'stlh_soft_rw', 0 ) > HOUR_IN_SECONDS ) {
		update_option( 'stlh_soft_rw', time(), false );
		add_action( 'wp_loaded', static fn() => flush_rewrite_rules( false ), 99 );
	}
}, 9 );

/* ───── داده ───── */

function stlh_soft_opt( string $k ): string {
	static $o = null;
	if ( null === $o || ! empty( $GLOBALS['stlh_soft_fresh'] ) ) {
		$GLOBALS['stlh_soft_fresh'] = false;
		$o = wp_parse_args( (array) get_option( STLH_SOFT_OPT, [] ), [ 'live' => '', 'menu' => '', 'title' => 'نرم‌افزارها', 'intro' => '', 'seo_t' => '', 'seo_d' => '', 'pv' => '' ] );
	}
	return (string) ( $o[ $k ] ?? '' );
}

function stlh_soft_blank(): array {
	return [
		'tagline' => '', // یک جمله زیرِ نام
		'badge'   => '', // برچسبِ کوچک («تازه»)
		'price'   => '', // متنِ آزادِ قیمت؛ خالی = نشان داده نمی‌شود
		'price_n' => '',
		'price_src' => 'manual', // `remote` = از نشانیِ عمومیِ حساب‌لند (`software-price.php`)
		'price_url' => '',
		'ver'     => '',
		'buttons' => [], // [label, url, main]
		'shots'   => [], // شناسه‌ی عکس‌ها
		'feats'   => [], // [t, d]
		'downs'   => [], // [id, label, os, mode, src, url, file, ver, size, price, wc]
		'steps'   => [], // [t, d, img]
		'log'     => [], // [ver, date, d]
		'faq'     => [], // [q, a]
	];
}

function stlh_soft_data( int $id ): array {
	return array_merge( stlh_soft_blank(), array_filter( (array) get_post_meta( $id, STLH_SOFT_META, true ), static fn( $v ) => null !== $v ) );
}

/** @return WP_Post[] محصول‌ها (`$parent` = 0) یا افزودنی‌های یک محصول، به ترتیبِ صاحب فروشگاه */
function stlh_soft_items( int $parent = 0, bool $drafts = false ): array {
	return get_posts( [
		'post_type'   => STLH_SOFT,
		'post_parent' => $parent,
		'post_status' => $drafts ? [ 'publish', 'draft' ] : 'publish',
		'numberposts' => 100,
		'orderby'     => [ 'menu_order' => 'ASC', 'ID' => 'ASC' ],
	] );
}

/** سیستم‌عامل/جای نصب: [نام، نقشِ آیکن] */
const STLH_SOFT_OS = [
	'android' => [ 'اندروید', '<path d="M5 11a7 7 0 0 1 14 0v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2z"/><path d="M7.5 5 6 3M16.5 5 18 3M9.5 8.5h.01M14.5 8.5h.01M5 12h14"/>' ],
	'ios'     => [ 'آیفون', '<rect x="6.5" y="2.5" width="11" height="19" rx="3"/><path d="M10.5 5h3M10 18.5h4"/>' ],
	'windows' => [ 'ویندوز', '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>' ],
	'mac'     => [ 'مک', '<rect x="5" y="5" width="14" height="10" rx="1.5"/><path d="M3 18.5h18"/>' ],
	'linux'   => [ 'لینوکس', '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m7 9 3 3-3 3M12.5 15H17"/>' ],
	'web'     => [ 'وب', '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>' ],
	'wp'      => [ 'افزونه‌ی سایت', '<path d="M9 3v4M15 3v4M7 7h10v4a5 5 0 0 1-10 0zM12 16v5"/>' ],
	'file'    => [ 'فایل', '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 13h6M9 17h6"/>' ],
];

function stlh_soft_svg( string $path, int $s = 24 ): string {
	return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/** نشانیِ واقعیِ دانلودِ یک ردیف ('' = هنوز چیزی گذاشته نشده) */
function stlh_soft_src( array $d ): string {
	return trim( (string) ( 'file' === ( $d['src'] ?? '' ) ? ( $d['file'] ?? '' ) : ( $d['url'] ?? '' ) ) );
}

/** حالتی که مشتری باید ببیند: ردیفِ ناقص هرگز دکمه‌ی خراب نمی‌شود */
function stlh_soft_mode( array $d ): string {
	$m = (string) ( $d['mode'] ?? 'soon' );
	if ( '' === stlh_soft_src( $d ) || ( 'paid' === $m && ( (int) ( $d['price'] ?? 0 ) < 1 || ! function_exists( 'wc_get_product' ) || ! (int) ( $d['wc'] ?? 0 ) ) ) ) {
		return 'soon';
	}
	return in_array( $m, [ 'free', 'paid' ], true ) ? $m : 'soon';
}

/** نشانیِ موردِ منو؛ '' = در منو نیاید (کلیدِ منو خاموش، بخش بسته، یا هنوز محصولِ روشنی نیست) */
function stlh_soft_menu_url(): string {
	return '1' === stlh_soft_opt( 'menu' ) && '1' === stlh_soft_opt( 'live' ) && stlh_soft_items() ? home_url( '/software/' ) : '';
}

/* ───── چه کسی چه می‌بیند ───── */

function stlh_soft_token_ok(): bool {
	$t = (string) ( $_GET['stlh_pv'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification -- فقط دیدن
	return '' !== $t && strlen( stlh_soft_opt( 'pv' ) ) >= 20 && hash_equals( stlh_soft_opt( 'pv' ), $t );
}

function stlh_soft_can_preview(): bool {
	return stlh_soft_token_ok() || current_user_can( 'manage_options' );
}

/** این نوشته برای مشتری باز است؟ */
function stlh_soft_public( WP_Post $p ): bool {
	return '1' === stlh_soft_opt( 'live' ) && 'publish' === $p->post_status && ( ! $p->post_parent || 'publish' === get_post_status( $p->post_parent ) );
}

function stlh_soft_url( ?WP_Post $p = null ): string {
	$u = home_url( '/software/' . ( $p ? $p->post_name . '/' : '' ) );
	return stlh_soft_token_ok() ? add_query_arg( 'stlh_pv', rawurlencode( stlh_soft_opt( 'pv' ) ), $u ) : $u;
}

/** صفحه‌ی فعلی یکی از صفحه‌های ماست؟ */
function stlh_soft_page(): bool {
	return ! is_admin() && ( is_singular( STLH_SOFT ) || is_post_type_archive( STLH_SOFT ) );
}

add_action( 'pre_get_posts', static function ( WP_Query $q ): void {
	if ( ! is_admin() && $q->is_main_query() && STLH_SOFT === $q->get( 'post_type' ) && stlh_soft_can_preview() ) {
		$q->set( 'post_status', [ 'publish', 'draft' ] );
	}
} );

add_action( 'wp', static function (): void {
	global $wp_query;
	if ( ! stlh_soft_page() ) {
		return;
	}
	$p      = is_singular() ? get_queried_object() : null;
	$public = $p instanceof WP_Post ? stlh_soft_public( $p ) : ( '1' === stlh_soft_opt( 'live' ) && stlh_soft_items() );
	if ( $public ) {
		if ( stlh_soft_token_ok() ) {
			$GLOBALS['stlh_soft_private'] = true;
		}
		return;
	}
	if ( stlh_soft_can_preview() ) {
		$GLOBALS['stlh_soft_private'] = true;
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		do_action( 'litespeed_control_set_nocache', 'stland software draft' );
		nocache_headers();
		return;
	}
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}, 1 );

/* ───── سئو ───── */

add_filter( 'wpseo_robots', static fn( $r ) => ! empty( $GLOBALS['stlh_soft_private'] ) ? 'noindex, nofollow' : $r, 99 );
add_filter( 'wp_robots', static function ( array $r ): array {
	return ! empty( $GLOBALS['stlh_soft_private'] ) ? [ 'noindex' => true, 'nofollow' => true ] : $r;
}, 99 );
add_filter( 'wpseo_sitemap_exclude_post_type', static fn( $no, $type ) => STLH_SOFT === $type && '1' !== stlh_soft_opt( 'live' ) ? true : $no, 10, 2 );
// نقشه‌ی سایت: افزودنیِ محصولی که خاموش است نیاید (صفحه‌اش ۴۰۴ است)
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', static function ( $ids ) {
	foreach ( '1' === stlh_soft_opt( 'live' ) ? get_posts( [ 'post_type' => STLH_SOFT, 'post_status' => 'publish', 'numberposts' => 200 ] ) : [] as $p ) {
		if ( ! stlh_soft_public( $p ) ) {
			$ids[] = $p->ID;
		}
	}
	return $ids;
} );

/** [عنوان، توضیح]ِ گوگلِ صفحه‌ی فعلی */
function stlh_soft_seo(): array {
	if ( is_post_type_archive( STLH_SOFT ) ) {
		$t = stlh_soft_opt( 'seo_t' ) ?: stlh_soft_opt( 'title' );
		return [ $t . ' | ' . get_bloginfo( 'name' ), stlh_soft_opt( 'seo_d' ) ?: wp_trim_words( stlh_soft_opt( 'intro' ), 28, '…' ) ];
	}
	$p = get_queried_object();
	$t = (string) get_post_meta( $p->ID, '_stlh_soft_seo_t', true ) ?: $p->post_title;
	return [ $t . ' | ' . get_bloginfo( 'name' ), (string) get_post_meta( $p->ID, '_stlh_soft_seo_d', true ) ?: stlh_soft_data( $p->ID )['tagline'] ];
}
foreach ( [ 'wpseo_title', 'wpseo_opengraph_title', 'wpseo_twitter_title' ] as $stlh_h ) {
	add_filter( $stlh_h, static fn( $t ) => stlh_soft_page() ? stlh_soft_seo()[0] : $t, 60 );
}
foreach ( [ 'wpseo_metadesc', 'wpseo_opengraph_desc', 'wpseo_twitter_description' ] as $stlh_h ) {
	add_filter( $stlh_h, static fn( $d ) => stlh_soft_page() ? stlh_soft_seo()[1] : $d, 60 );
}
unset( $stlh_h );

/** داده‌ی ساختاریافته — فقط چیزی که در صفحه نوشته شده؛ امتیاز و تعدادِ نصب نداریم و نمی‌سازیم */
function stlh_soft_schema( WP_Post $p, array $d ): string {
	$os  = [];
	$min = null;
	foreach ( $d['downs'] as $r ) {
		$m = stlh_soft_mode( $r );
		if ( 'soon' === $m ) {
			continue;
		}
		$os[] = [ 'android' => 'Android', 'ios' => 'iOS', 'windows' => 'Windows', 'mac' => 'macOS', 'linux' => 'Linux', 'web' => 'Web', 'wp' => 'WordPress' ][ $r['os'] ?? '' ] ?? '';
		$min  = min( $min ?? PHP_INT_MAX, 'paid' === $m ? (int) $r['price'] : 0 );
	}
	$app = array_filter( [
		'@context'            => 'https://schema.org',
		'@type'               => 'SoftwareApplication',
		'name'                => $p->post_title,
		'description'         => $d['tagline'],
		'url'                 => home_url( '/software/' . $p->post_name . '/' ),
		'applicationCategory' => 'BusinessApplication',
		'operatingSystem'     => implode( ', ', array_unique( array_filter( $os ) ) ),
		'softwareVersion'     => $d['ver'],
		'image'               => get_the_post_thumbnail_url( $p, 'full' ) ?: '',
		'screenshot'          => array_values( array_filter( array_map( static fn( $i ) => wp_get_attachment_image_url( (int) $i, 'large' ), $d['shots'] ) ) ),
		'publisher'           => [ '@type' => 'Organization', 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) ],
	] );
	$plans = stlh_soft_item_plans( $d );
	if ( $plans ) {
		$min = (int) min( array_column( $plans, 'price' ) );
	}
	if ( null !== $min ) {
		$app['offers'] = [ '@type' => 'Offer', 'price' => $min * 10, 'priceCurrency' => 'IRR' ];
	}
	$out = [ $app ];
	if ( count( $d['faq'] ) >= 2 ) {
		$out[] = [ '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map( static fn( $f ) => [ '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => [ '@type' => 'Answer', 'text' => $f['a'] ] ], $d['faq'] ) ];
	}
	return implode( '', array_map( static fn( $x ) => '<script type="application/ld+json">' . wp_json_encode( $x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>', $out ) );
}

/* ───── نمایش ───── */

add_filter( 'template_include', static fn( string $t ): string => stlh_soft_page() && ! is_404() ? STLH_DIR . 'templates/software.php' : $t, 99 );

// CSS داخلِ خودِ صفحه (قاعده‌ی «بخشِ تازه و CSSِ LiteSpeed»)
add_action( 'wp_head', static function (): void {
	if ( stlh_soft_page() && ! is_404() ) {
		$a = sanitize_hex_color( (string) stlh_opt( 'accent' ) ) ?: '#1f6fd6';
		echo '<style id="stlh-sw-css">.stlh-sw{--sw-a:' . $a . '}' . preg_replace( '/\s+/', ' ', (string) file_get_contents( STLH_DIR . 'assets/css/software.css' ) ) . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- فایلِ خودِ افزونه
	}
}, 20 );
add_filter( 'stlh_force_enqueue', static fn( bool $on ): bool => $on || ( stlh_soft_page() && ! is_404() ) );

function stlh_soft_icon( WP_Post $p, int $size ): string {
	$img = get_the_post_thumbnail( $p, [ 256, 256 ], [ 'class' => 'stlh-sw-ico', 'width' => $size, 'height' => $size, 'alt' => '', 'loading' => $size > 70 ? 'eager' : 'lazy' ] );
	return $img ?: '<span class="stlh-sw-ico is-txt" style="width:' . $size . 'px;height:' . $size . 'px" aria-hidden="true">' . esc_html( mb_substr( $p->post_title, 0, 1 ) ) . '</span>';
}

function stlh_soft_text( string $s ): string {
	return wpautop( wp_kses_post( make_clickable( $s ) ) );
}

function stlh_soft_toman( int $n ): string {
	return stlh_fa( number_format( $n, 0, '.', '٬' ) ) . ' ' . stlh_label( 'price_toman' );
}

/** طرح‌های قیمتِ محصولی که قیمتش از حساب‌لند می‌آید */
function stlh_soft_item_plans( array $d ): array {
	return 'remote' === $d['price_src'] ? stlh_soft_plans( $d['price_url'] ) : [];
}

function stlh_soft_plan_text( array $p ): string {
	// نامِ طرح خودش دوره را می‌گوید؛ دوره فقط وقتی طرح نام ندارد
	return '' !== $p['title'] ? $p['title'] . ': ' . stlh_soft_toman( (int) $p['price'] ) : stlh_soft_toman( (int) $p['price'] ) . ( '' !== $p['period'] ? ' / ' . $p['period'] : '' );
}

/** متنِ کوتاهِ قیمت برای کارت؛ '' = چیزی نشان نده */
function stlh_soft_price_text( array $d ): string {
	if ( 'remote' !== $d['price_src'] ) {
		return stlh_fa( $d['price'] );
	}
	$plans = stlh_soft_item_plans( $d );
	if ( ! $plans ) {
		return stlh_label( 'soft_price_soon' );
	}
	if ( 1 === count( $plans ) ) {
		return stlh_fa( stlh_soft_plan_text( $plans[0] ) );
	}
	return stlh_label( 'soft_price_from', [ '{قیمت}' => stlh_soft_toman( min( array_column( $plans, 'price' ) ) ) ] );
}

/** دکمه‌های «فقط وقتی قیمت هست/نیست» */
function stlh_soft_button_on( array $b, array $d ): bool {
	$has = 'remote' === $d['price_src'] ? (bool) stlh_soft_item_plans( $d ) : '' !== $d['price'];
	return match ( $b['show'] ?? '' ) {
		'price'   => $has,
		'noprice' => ! $has,
		default   => true,
	};
}

/** خلاصه‌ی وضعیتِ دانلود برای کارت: پولی/رایگان/به‌زودی */
function stlh_soft_state( array $d ): array {
	$modes = array_map( 'stlh_soft_mode', $d['downs'] );
	foreach ( [ 'free', 'paid' ] as $m ) {
		if ( in_array( $m, $modes, true ) ) {
			return [ $m, stlh_label( 'soft_' . $m ) ];
		}
	}
	return $modes ? [ 'soon', stlh_label( 'soft_soon' ) ] : [ '', '' ];
}

function stlh_soft_card( WP_Post $p, bool $small = false ): string {
	$d = stlh_soft_data( $p->ID );
	[ $m, $mt ] = stlh_soft_state( $d );
	// افزودنی‌ای که هنوز فقط «به‌زودی» است و متنی ندارد صفحه‌ی خالی باز نکند
	$link = ! $p->post_parent || 'soon' !== $m || '' !== trim( $p->post_content ) || $d['feats'] || $d['buttons'] || $d['steps'];
	$tag  = $link ? 'a' : 'div';
	$h    = $small ? 'h3' : 'h2';
	return '<' . $tag . ' class="stlh-sw-card' . ( $small ? ' is-small' : '' ) . '"' . ( $link ? ' href="' . esc_url( stlh_soft_url( $p ) ) . '"' : '' ) . '>'
		. stlh_soft_icon( $p, $small ? 52 : 68 )
		. '<span class="stlh-sw-ct"><' . $h . '>' . esc_html( $p->post_title ) . '</' . $h . '>'
		. ( '' !== $d['tagline'] ? '<span class="stlh-sw-cd">' . esc_html( $d['tagline'] ) . '</span>' : '' )
		. '<span class="stlh-sw-cm">'
		. ( 'draft' === $p->post_status ? '<i class="stlh-sw-pill is-draft">' . esc_html( stlh_label( 'soft_draft' ) ) . '</i>' : '' )
		. ( '' !== $d['badge'] ? '<i class="stlh-sw-pill">' . esc_html( $d['badge'] ) . '</i>' : '' )
		. ( '' !== stlh_soft_price_text( $d ) ? '<b>' . esc_html( stlh_soft_price_text( $d ) ) . '</b>' : ( '' !== $mt ? '<i class="stlh-sw-pill is-' . $m . '">' . esc_html( $mt ) . '</i>' : '' ) )
		. ( $p->post_parent && 'soon' === $m && '' !== stlh_soft_price_text( $d ) ? '<i class="stlh-sw-pill is-soon">' . esc_html( $mt ) . '</i>' : '' )
		. '</span></span></' . $tag . '>';
}

function stlh_soft_sec( string $id, string $title, string $body, string $sub = '' ): string {
	return '' === $body ? '' : '<section class="stlh-sw-sec" id="' . $id . '"><h2>' . esc_html( $title ) . '</h2>' . ( '' !== $sub ? '<p class="stlh-sw-sub">' . esc_html( $sub ) . '</p>' : '' ) . $body . '</section>';
}

function stlh_soft_crumbs( ?WP_Post $p ): string {
	$sep = '<span aria-hidden="true">‹</span>';
	$out = '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( stlh_label( 'soft_home' ) ) . '</a>' . $sep;
	if ( ! $p ) {
		return '<nav class="stlh-sw-bc" aria-label="' . esc_attr( stlh_label( 'soft_path' ) ) . '">' . $out . '<span>' . esc_html( stlh_soft_opt( 'title' ) ) . '</span></nav>';
	}
	$out .= '<a href="' . esc_url( stlh_soft_url() ) . '">' . esc_html( stlh_soft_opt( 'title' ) ) . '</a>' . $sep;
	$par  = $p->post_parent ? get_post( $p->post_parent ) : null;
	if ( $par ) {
		$out .= '<a href="' . esc_url( stlh_soft_url( $par ) ) . '">' . esc_html( $par->post_title ) . '</a>' . $sep;
	}
	return '<nav class="stlh-sw-bc" aria-label="' . esc_attr( stlh_label( 'soft_path' ) ) . '">' . $out . '<span>' . esc_html( $p->post_title ) . '</span></nav>';
}

function stlh_soft_list_html(): string {
	$cards = implode( '', array_map( 'stlh_soft_card', stlh_soft_items( 0, stlh_soft_can_preview() && ! empty( $GLOBALS['stlh_soft_private'] ) ) ) );
	return stlh_soft_crumbs( null )
		. '<header class="stlh-sw-hero is-list"><h1>' . esc_html( stlh_soft_opt( 'title' ) ) . '</h1>' . ( '' !== stlh_soft_opt( 'intro' ) ? '<p>' . esc_html( stlh_soft_opt( 'intro' ) ) . '</p>' : '' ) . '</header>'
		. '<div class="stlh-sw-grid">' . $cards . '</div>';
}

function stlh_soft_down_row( WP_Post $p, array $r ): string {
	$m  = stlh_soft_mode( $r );
	$os = STLH_SOFT_OS[ $r['os'] ?? '' ] ?? STLH_SOFT_OS['file'];
	$in = array_filter( [ '' !== (string) ( $r['ver'] ?? '' ) ? stlh_label( 'soft_ver', [ '{نسخه}' => (string) $r['ver'] ] ) : '', (string) ( $r['size'] ?? '' ) ] );
	if ( 'free' === $m ) {
		$act = '<a class="stlh-sw-btn is-main" href="' . esc_url( stlh_soft_src( $r ) ) . '" rel="nofollow"' . ( 'file' === $r['src'] ? ' download' : '' ) . '>' . stlh_soft_svg( '<path d="M12 4v11M7.5 11 12 15.5 16.5 11M5 20h14"/>', 18 ) . esc_html( stlh_label( 'soft_get' ) ) . '</a>';
	} elseif ( 'paid' === $m ) {
		$act = '<form method="post" action="' . esc_url( stlh_soft_url( $p ) ) . '"><input type="hidden" name="stlh_soft_buy" value="' . esc_attr( $r['id'] ) . '"><button class="stlh-sw-btn is-main">' . esc_html( stlh_label( 'soft_buy' ) ) . '</button></form>';
	} else {
		$act = '<span class="stlh-sw-pill is-soon">' . esc_html( stlh_label( 'soft_soon' ) ) . '</span>';
	}
	return '<li class="stlh-sw-dl"><span class="stlh-sw-dli">' . stlh_soft_svg( $os[1], 26 ) . '</span>'
		. '<span class="stlh-sw-dlt"><b>' . esc_html( ( $r['label'] ?? '' ) ?: $os[0] ) . '</b>'
		. ( $in ? '<small>' . esc_html( stlh_fa( implode( ' · ', $in ) ) ) . '</small>' : '' ) . '</span>'
		. ( 'paid' === $m ? '<span class="stlh-sw-dlp">' . esc_html( stlh_soft_toman( (int) $r['price'] ) ) . '</span>' : ( 'free' === $m ? '<span class="stlh-sw-pill is-free">' . esc_html( stlh_label( 'soft_free' ) ) . '</span>' : '' ) )
		. $act . '</li>';
}

function stlh_soft_html( WP_Post $p ): string {
	$d    = stlh_soft_data( $p->ID );
	$btns = '';
	$on   = array_values( array_filter( $d['buttons'], static fn( $b ) => '' !== $b['label'] && '' !== $b['url'] && stlh_soft_button_on( $b, $d ) ) );
	$main = array_filter( array_column( $on, 'main' ) );
	foreach ( $on as $i => $b ) { // هیچ دکمه‌ی پررنگی دیده نمی‌شود ⇒ اولی پررنگ
		$btns .= '<a class="stlh-sw-btn' . ( ! empty( $b['main'] ) || ( ! $main && 0 === $i ) ? ' is-main' : '' ) . '" href="' . esc_url( $b['url'] ) . '">' . esc_html( $b['label'] ) . '</a>';
	}
	$shots = '';
	foreach ( $d['shots'] as $i => $img ) {
		$alt    = trim( (string) get_post_meta( (int) $img, '_wp_attachment_image_alt', true ) ) ?: $p->post_title . ' — ' . stlh_label( 'soft_shot' ) . ' ' . stlh_fa( $i + 1 );
		$shots .= wp_get_attachment_image( (int) $img, 'large', false, [ 'alt' => $alt, 'loading' => $i < 2 ? 'eager' : 'lazy', 'decoding' => 'async', 'sizes' => '(max-width:600px) 62vw, 280px' ] );
	}
	$feats = implode( '', array_map( static fn( $f ) => '<li><b>' . esc_html( $f['t'] ) . '</b>' . ( '' !== $f['d'] ? '<span>' . nl2br( esc_html( $f['d'] ) ) . '</span>' : '' ) . '</li>', $d['feats'] ) );
	$downs = implode( '', array_map( static fn( $r ) => stlh_soft_down_row( $p, $r ), $d['downs'] ) );
	$paid  = in_array( 'paid', array_map( 'stlh_soft_mode', $d['downs'] ), true );
	$steps = '';
	foreach ( $d['steps'] as $s ) {
		$img    = (int) $s['img'] ? wp_get_attachment_image( (int) $s['img'], 'large', false, [ 'alt' => $s['t'], 'loading' => 'lazy', 'decoding' => 'async' ] ) : '';
		$steps .= '<li><div><h3>' . esc_html( $s['t'] ) . '</h3>' . ( '' !== $s['d'] ? stlh_soft_text( $s['d'] ) : '' ) . $img . '</div></li>';
	}
	$log = '';
	foreach ( $d['log'] as $i => $l ) {
		$log .= '<details' . ( $i ? '' : ' open' ) . '><summary><b>' . esc_html( stlh_label( 'soft_ver', [ '{نسخه}' => stlh_fa( $l['ver'] ) ] ) ) . '</b>' . ( '' !== $l['date'] ? '<small>' . esc_html( stlh_fa( $l['date'] ) ) . '</small>' : '' ) . '</summary><ul>'
			. implode( '', array_map( static fn( $x ) => '<li>' . esc_html( $x ) . '</li>', stlh_lines( $l['d'] ) ) ) . '</ul></details>';
	}
	$faq  = implode( '', array_map( static fn( $f ) => '<details><summary><b>' . esc_html( $f['q'] ) . '</b></summary>' . stlh_soft_text( $f['a'] ) . '</details>', $d['faq'] ) );
	$subs = $p->post_parent ? [] : stlh_soft_items( $p->ID, ! empty( $GLOBALS['stlh_soft_private'] ) );
	$adds = implode( '', array_map( static fn( $a ) => stlh_soft_card( $a, true ), $subs ) );

	$plans  = stlh_soft_item_plans( $d );
	$prices = 'remote' === $d['price_src'] ? ( $plans ? array_map( 'stlh_soft_plan_text', $plans ) : [ stlh_label( 'soft_price_soon' ) ] ) : array_filter( [ $d['price'] ] );

	$trial  = 'remote' === $d['price_src'] ? stlh_soft_trial_days( $d['price_url'] ) : 0;
	$trial  = $trial ? stlh_label( 'soft_trial_days', [ '{روز}' => stlh_fa( $trial ) ] ) : '';

	return stlh_soft_crumbs( $p )
		. '<header class="stlh-sw-hero">' . stlh_soft_icon( $p, 96 ) . '<div class="stlh-sw-ht">'
		. ( '' !== $d['badge'] ? '<i class="stlh-sw-pill">' . esc_html( $d['badge'] ) . '</i>' : '' )
		. '<h1>' . esc_html( $p->post_title ) . '</h1>' . ( '' !== $d['tagline'] ? '<p>' . esc_html( $d['tagline'] ) . '</p>' : '' )
		. ( $prices || $trial || '' !== $d['ver'] ? '<div class="stlh-sw-meta' . ( count( $prices ) > 1 ? ' is-plans' : '' ) . '">' . implode( '', array_map( static fn( $t ) => '<b>' . esc_html( stlh_fa( $t ) ) . '</b>', $prices ) ) . ( '' !== $d['price_n'] ? '<span>' . esc_html( stlh_fa( $d['price_n'] ) ) . '</span>' : '' ) . ( $trial ? '<span>' . esc_html( $trial ) . '</span>' : '' ) . ( '' !== $d['ver'] ? '<span>' . esc_html( stlh_label( 'soft_ver', [ '{نسخه}' => stlh_fa( $d['ver'] ) ] ) ) . '</span>' : '' ) . '</div>' : '' )
		. '</div>' . ( $btns ? '<div class="stlh-sw-btns">' . $btns . '</div>' : '' ) . '</header>'
		. ( $shots ? '<div class="stlh-sw-shots" tabindex="0" role="group" aria-label="' . esc_attr( stlh_label( 'soft_shot' ) ) . '">' . $shots . '</div>' : '' )
		. stlh_soft_sec( 'about', stlh_label( 'soft_about' ), '' !== trim( $p->post_content ) ? '<div class="stlh-sw-tx">' . stlh_soft_text( $p->post_content ) . '</div>' : '' )
		. stlh_soft_sec( 'features', stlh_label( 'soft_feats' ), $feats ? '<ul class="stlh-sw-feats">' . $feats . '</ul>' : '' )
		. stlh_soft_sec( 'download', stlh_label( 'soft_downs' ), $downs ? ( isset( $_GET['soft_err'] ) ? '<p class="stlh-sw-err" role="alert">' . esc_html( stlh_label( 'soft_buy_err' ) ) . '</p>' : '' ) . '<ul class="stlh-sw-dls">' . $downs . '</ul>' : '', $paid ? stlh_label( 'soft_paid_note' ) : '' ) // phpcs:ignore WordPress.Security.NonceVerification
		. stlh_soft_sec( 'setup', stlh_label( 'soft_steps' ), $steps ? '<ol class="stlh-sw-steps">' . $steps . '</ol>' : '' )
		. stlh_soft_sec( 'addons', stlh_label( 'soft_addons' ), $adds ? '<div class="stlh-sw-grid">' . $adds . '</div>' : '' )
		. stlh_soft_sec( 'changelog', stlh_label( 'soft_log' ), $log ? '<div class="stlh-sw-acc">' . $log . '</div>' : '' )
		. stlh_soft_sec( 'faq', stlh_label( 'soft_faq' ), $faq ? '<div class="stlh-sw-acc">' . $faq . '</div>' : '' )
		. stlh_soft_schema( $p, $d );
}

/* ───── حافظه‌ی موقت: فقط صفحه‌های همین بخش ───── */

function stlh_soft_purge( bool $all = false ): void {
	$GLOBALS['stlh_soft_fresh'] = true;
	if ( $all ) { // منو روی همه‌ی صفحه‌هاست
		stlh_cache_flush();
		stlh_pc_purge();
		do_action( 'litespeed_purge_all' );
		return;
	}
	$urls = [ home_url( '/software/' ) ];
	foreach ( stlh_soft_all() as $p ) {
		$urls[] = home_url( '/software/' . $p->post_name . '/' );
	}
	foreach ( $urls as $u ) {
		array_map( static fn( $f ) => is_file( $f ) && unlink( $f ), stlh_pc_files_for( $u ) );
		do_action( 'litespeed_purge_url', $u );
	}
}

/** @return WP_Post[] همه‌ی محصول‌ها و افزودنی‌ها، روشن و خاموش */
function stlh_soft_all(): array {
	return get_posts( [ 'post_type' => STLH_SOFT, 'post_status' => [ 'publish', 'draft' ], 'numberposts' => 300 ] );
}
