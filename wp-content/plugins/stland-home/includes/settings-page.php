<?php
/**
 * صفحه‌ی «تنظیماتِ صفحه‌ی اصلی» (صاحب فروشگاه، ۲ دی ۱۴۰۵: «تنظیمات رو ارتقا بده، امکانات و طراحی رو بیشتر و باکیفیت‌تر کن»).
 *
 * منوی بخش‌ها، جست‌وجو در همه‌ی تنظیمات، ذخیره بی بارگذاریِ دوباره، پیش‌نمایشِ گوشی و رایانه، طراحِ دکمه‌ی بنر با کشیدن،
 * و پشتیبان: ۱۲ ذخیره‌ی آخر با برگرداندن، دریافت و بارگذاریِ فایل. خودِ ردیف‌های فرم در `settings.php` می‌مانند و
 * نامِ همه‌ی فیلدها همان قبلی است؛ بی جاوااسکریپت هم فرم مثلِ همیشه از `options.php` ذخیره می‌شود.
 */
defined( 'ABSPATH' ) || exit;

const STLH_HISTORY = 'stlh_opt_history';

/* ─── پیش‌نمایشِ گوشی: قالب نسخه‌ی گوشی را از نامِ مرورگر می‌فهمد؛ فقط برای کسی که وارد شده ─── */
if ( isset( $_GET['stlh_dev'] ) && preg_grep( '/^wordpress_logged_in_/', array_keys( $_COOKIE ) ) ) {
	if ( 'm' === $_GET['stlh_dev'] ) {
		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';
	}
	add_filter( 'show_admin_bar', '__return_false', 999 );
}

/* ─── پشتیبانِ خودکار: پیش از هر تغییر، حالتِ قبلی ─── */
add_action( 'update_option_' . STLH_OPT, static function ( $old, $new ): void {
	if ( ! is_array( $old ) || ! is_array( $new ) || ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$changed = [];
	$same = static fn( $v ) => is_string( $v ) ? str_replace( "\r\n", "\n", $v ) : ( is_array( $v ) ? array_filter( $v ) : $v );
	$was  = $old + stlh_defaults();
	foreach ( $new as $k => $v ) {
		if ( $same( $was[ $k ] ?? null ) != $same( $v ) ) { // phpcs:ignore — «۵» و ۵ یکی‌اند
			$changed[] = $k;
		}
	}
	if ( ! $changed ) {
		return;
	}
	$list = array_filter( (array) get_option( STLH_HISTORY, [] ), 'is_array' );
	array_unshift( $list, [ 'id' => substr( md5( uniqid( '', true ) ), 0, 10 ), 'at' => time(), 'by' => wp_get_current_user()->display_name, 'keys' => $changed, 'val' => $old ] );
	update_option( STLH_HISTORY, array_slice( $list, 0, 12 ), false );
}, 5, 2 );

/** نامِ فارسیِ کلیدها برای فهرستِ پشتیبان */
function stlh_key_names( array $keys ): string {
	$n = [
		'order' => 'چیدمان', 'sec_dev' => 'چیدمان', 'slides' => 'بنرها', 'slide_secs' => 'بنرها', 'labels' => 'متن‌ها', 'lines' => 'ردیف‌ها', 'hide_cats' => 'دسته‌ها', 'cat_names' => 'دسته‌ها', 'cat_split' => 'دسته‌ها',
		'cat_mobile' => 'دسته‌ها', 'cat_size' => 'دسته‌ها', 'cat_title' => 'دسته‌ها', 'cat_subtitle' => 'دسته‌ها', 'band_colors' => 'رنگ‌ها', 'accent' => 'رنگ‌ها', 'co_accent' => 'رنگ‌ها', 'faq' => 'سؤال‌ها', 'phone' => 'تماس', 'address' => 'تماس',
		'instagram' => 'تماس', 'telegram' => 'تماس', 'telegram_bot' => 'تماس', 'opening_hours' => 'تماس', 'trust' => 'نوار اعتماد', 'tb_order' => 'بنرِ ابزارها', 'tb_place' => 'بنرِ ابزارها', 'page_cache' => 'سرعت', 'speed_diet' => 'سرعت', 'warm' => 'سرعت',
	];
	$out = [];
	foreach ( $keys as $k ) {
		$out[] = $n[ $k ] ?? ( str_starts_with( $k, 'cta_' ) ? 'دکمه‌ی بنر' : ( str_starts_with( $k, 'notice_' ) ? 'نوارِ اطلاعیه' : 'تنظیماتِ دیگر' ) );
	}
	return implode( '، ', array_unique( $out ) );
}

function stlh_history_html(): string {
	$out = '';
	foreach ( array_filter( (array) get_option( STLH_HISTORY, [] ), 'is_array' ) as $h ) {
		$out .= sprintf(
			'<li><span class="stlh-h-t"><b>پیش از تغییرِ %s</b><small>%s، %s</small></span><button type="button" class="stlh-btn stlh-btn--sm" data-restore="%s">برگرداندن</button></li>',
			esc_html( stlh_key_names( (array) $h['keys'] ) ), esc_html( stlh_jalali( (int) $h['at'] ) . '، ' . stlh_fa( wp_date( 'H:i', (int) $h['at'] ) ) ), esc_html( (string) $h['by'] ), esc_attr( (string) $h['id'] )
		);
	}
	return $out ? '<ul class="stlh-history">' . $out . '</ul>' : '<p class="description">هنوز چیزی نیست. از این به بعد پیش از هر ذخیره، حالتِ قبلی این‌جا می‌ماند (۱۲ تای آخر).</p>';
}

/* ─── ذخیره، برگرداندن، بارگذاریِ فایل ─── */
function stlh_ajax_guard(): void {
	if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'stlh-options', '_wpnonce', false ) ) {
		wp_send_json_error( [ 'msg' => 'اجازه‌ی این کار را ندارید یا صفحه زیاد باز مانده؛ صفحه را تازه کنید.' ], 403 );
	}
}

/** نوشتنِ مقداری که خودش قبلاً پاک‌سازی شده (پشتیبان): بی گذشتن از فرم، که `lines` را نادیده می‌گرفت */
function stlh_store_raw( array $val ): void {
	remove_all_filters( 'sanitize_option_' . STLH_OPT );
	update_option( STLH_OPT, array_intersect_key( $val, stlh_defaults() ) );
}

add_action( 'wp_ajax_stlh_save', static function (): void {
	stlh_ajax_guard();
	$in = wp_unslash( $_POST[ STLH_OPT ] ?? null ); // phpcs:ignore — پاک‌سازی در stlh_sanitize
	if ( ! is_array( $in ) || empty( $_POST['stlh_end'] ) ) {
		// سقفِ تعدادِ فیلدِ سرور فرم را بریده باشد، ذخیره‌ی نصفه تنظیمات را پاک می‌کرد
		wp_send_json_error( [ 'msg' => 'فرم کامل نرسید؛ چیزی ذخیره نشد. دوباره بزنید.' ], 400 );
	}
	update_option( STLH_OPT, $in );
	wp_send_json_success( [ 'history' => stlh_history_html() ] );
} );

add_action( 'wp_ajax_stlh_restore', static function (): void {
	stlh_ajax_guard();
	$id = sanitize_key( (string) ( $_POST['id'] ?? '' ) );
	foreach ( (array) get_option( STLH_HISTORY, [] ) as $h ) {
		if ( is_array( $h ) && $id === ( $h['id'] ?? '' ) && is_array( $h['val'] ?? null ) ) {
			stlh_store_raw( $h['val'] );
			wp_send_json_success();
		}
	}
	wp_send_json_error( [ 'msg' => 'این پشتیبان پیدا نشد.' ], 404 );
} );

add_action( 'wp_ajax_stlh_import', static function (): void {
	stlh_ajax_guard();
	$j = json_decode( (string) wp_unslash( $_POST['json'] ?? '' ), true ); // phpcs:ignore
	$v = is_array( $j ) && 'stland-home' === ( $j['type'] ?? '' ) ? ( $j['options'] ?? null ) : null;
	if ( ! is_array( $v ) ) {
		wp_send_json_error( [ 'msg' => 'این فایل، پشتیبانِ تنظیماتِ صفحه‌ی اصلی نیست.' ], 400 );
	}
	// شکلِ ذخیره‌شده => شکلِ فرم، تا همه‌چیز از همان پاک‌سازی بگذرد
	$v['band_colors']   = array_map( static fn( $c ) => [ 'on' => '' !== (string) $c, 'c' => (string) $c ], (array) ( $v['band_colors'] ?? [] ) );
	$v['lines_touched'] = '1';
	stlh_store_raw( stlh_sanitize( $v + (array) get_option( STLH_OPT, [] ) ) );
	wp_send_json_success();
} );

add_action( 'admin_post_stlh_export', static function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'forbidden', 403 );
	}
	check_admin_referer( 'stlh_export' );
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="stland-home-' . wp_date( 'Y-m-d' ) . '.json"' );
	echo wp_json_encode( [ 'type' => 'stland-home', 'ver' => STLH_VER, 'at' => gmdate( 'c' ), 'options' => wp_parse_args( (array) get_option( STLH_OPT, [] ), stlh_defaults() ) ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
	exit;
} );

/* ─── ردیف‌های تازه ─── */

/** پیوند با انتخاب، نه تایپ: برگه‌های اصلی، دسته‌ها، یا نشانیِ دلخواه */
function stlh_row_link( string $label, string $key, string $val, string $empty, string $help = '' ): void {
	$opts = [ '' => $empty ];
	if ( function_exists( 'stlh_app_list_url' ) ) {
		$opts[ (string) stlh_app_list_url() ] = 'لیستِ آک و کارکرده';
	}
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$opts[ (string) wc_get_page_permalink( 'shop' ) ] = 'فروشگاه (همه‌ی کالاها)';
	}
	foreach ( [ 'price' => 'کارشناسی قیمت', 'health' => 'سلامت آیفون', 'compare' => 'مقایسه دو آیفون' ] as $k => $t ) {
		if ( function_exists( 'stlh_ipt_url' ) && defined( 'STLH_IPT_PAGES' ) && isset( STLH_IPT_PAGES[ $k ] ) ) {
			$opts[ (string) stlh_ipt_url( $k ) ] = $t;
		}
	}
	foreach ( stlh_term_rows() as [ $t, $depth ] ) {
		$u = get_term_link( $t );
		if ( ! is_wp_error( $u ) ) {
			$opts[ $u ] = str_repeat( '— ', $depth + 1 ) . $t->name;
		}
	}
	unset( $opts['#'] );
	$custom = '' !== $val && ! isset( $opts[ $val ] );
	$html   = '';
	foreach ( $opts as $u => $t ) {
		$html .= '<option value="' . esc_attr( $u ) . '"' . selected( $val, $u, false ) . '>' . esc_html( $t ) . '</option>';
	}
	printf(
		'<tr><th scope="row">%1$s</th><td class="stlh-link"><select data-linksel aria-label="%2$s">%3$s<option value="*"%4$s>نشانیِ دیگر…</option></select><input type="url" dir="ltr" name="%5$s" value="%6$s" placeholder="https://"%7$s>%8$s</td></tr>',
		esc_html( $label ), esc_attr( $label ), $html, selected( $custom, true, false ), esc_attr( STLH_OPT . '[' . $key . ']' ), esc_attr( $val ), $custom ? '' : ' hidden', stlh_help( $help )
	);
}

/** کلیدِ روشن/خاموش که «خاموش» را هم می‌فرستد (برای کلیدهای تازه: نبودن = دست نخورده) */
function stlh_row_switch( string $label, string $key, string $val, string $text, string $help = '' ): void {
	$n = esc_attr( STLH_OPT . '[' . $key . ']' );
	printf( '<tr><th scope="row">%s</th><td><input type="hidden" name="%s" value="0"><label><input type="checkbox" name="%s" value="1" %s> %s</label>%s</td></tr>', esc_html( $label ), $n, $n, checked( $val, '1', false ), esc_html( $text ), stlh_help( $help ) );
}

/** دکمه‌های چندگزینه‌ای */
function stlh_row_seg( string $label, string $key, string $val, array $choices, string $help = '' ): void {
	$html = '';
	foreach ( $choices as $v => $t ) {
		$html .= sprintf( '<label><input type="radio" name="%s" value="%s" %s><span>%s</span></label>', esc_attr( STLH_OPT . '[' . $key . ']' ), esc_attr( (string) $v ), checked( $val, (string) $v, false ), esc_html( $t ) );
	}
	printf( '<tr><th scope="row">%s</th><td><div class="stlh-pick-row" role="radiogroup" aria-label="%s">%s</div>%s</td></tr>', esc_html( $label ), esc_attr( $label ), $html, stlh_help( $help ) );
}

/** طراحِ دکمه‌ی بنر: عکسِ واقعیِ بنر، دکمه با کشیدن جابه‌جا می‌شود؛ جای گوشی و رایانه جدا */
function stlh_cta_designer( array $o ): void {
	$slides = $o['slides'] ?: [ [ 'd' => (int) $o['banner_desktop'], 'm' => (int) $o['banner_mobile'] ] ];
	$first  = $slides[0] ?? [];
	$d      = (int) ( $first['d'] ?? 0 ) ?: (int) ( $first['m'] ?? 0 );
	$m      = (int) ( $first['m'] ?? 0 ) ?: $d;
	$cls    = 'stlh-cta stlh-cta--' . $o['cta_style'] . ' stlh-cta--' . $o['cta_size'];
	echo '<style>' . stlh_cta_css() . '</style><div class="stlh-stagebox">'; // phpcs:ignore
	echo '<div class="stlh-pick-row stlh-stage-tabs" role="tablist"><button type="button" role="tab" data-stage="m" aria-selected="true">گوشی</button><button type="button" role="tab" data-stage="d" aria-selected="false">رایانه</button></div>';
	foreach ( [ 'm' => [ $m, 390, 'cta_pos_m' ], 'd' => [ $d, 1366, 'cta_pos_d' ] ] as $dev => [ $img, $w, $key ] ) {
		$src = $img ? (string) wp_get_attachment_image_url( $img, 'large' ) : '';
		printf(
			'<div class="stlh-stage" data-dev="%1$s" data-w="%2$d"%3$s><div class="stlh-stage-in" style="width:%2$dpx;--stlh-cta-c:%4$s">%5$s<span class="%6$s" tabindex="0" role="button" aria-label="دکمه را بکشید یا با کلیدهای جهت جابه‌جا کنید" style="%7$s"><span data-cta-text>%8$s</span>%9$s</span></div><input type="hidden" name="%10$s" value="%11$s"></div>',
			esc_attr( $dev ), $w, 'm' === $dev ? '' : ' hidden', esc_attr( (string) $o['accent'] ),
			$src ? '<img src="' . esc_url( $src ) . '" alt="" draggable="false">' : '<div class="stlh-stage-empty">اول یک بنر بگذارید</div>',
			esc_attr( $cls ), esc_attr( stlh_cta_place( (string) $o[ $key ] ) ), esc_html( stlh_label( 'banner_btn' ) ), stlh_cta_arrow(), esc_attr( STLH_OPT . '[' . $key . ']' ), esc_attr( (string) $o[ $key ] )
		);
	}
	echo '<div class="stlh-snap"><span>جای آماده:</span>';
	foreach ( [ '4,8' => 'بالا چپ', '50,8' => 'بالا وسط', '96,8' => 'بالا راست', '4,50' => 'وسط چپ', '50,50' => 'وسط', '96,50' => 'وسط راست', '4,95' => 'پایین چپ', '50,95' => 'پایین وسط', '96,95' => 'پایین راست' ] as $pos => $t ) {
		echo '<button type="button" data-snap="' . esc_attr( $pos ) . '" title="' . esc_attr( $t ) . '" aria-label="' . esc_attr( $t ) . '"><i></i></button>';
	}
	echo '</div><p class="description">دکمه را با انگشت یا موس روی عکس بکشید. جای گوشی و رایانه جدا ذخیره می‌شود.</p></div>';
}

/** یک کارتِ تنظیمات */
function stlh_card_open( string $title, string $desc = '' ): void {
	echo '<section class="stlh-card"><header><h3>' . esc_html( $title ) . '</h3>' . ( '' !== $desc ? '<p>' . esc_html( $desc ) . '</p>' : '' ) . '</header><table class="form-table" role="presentation"><tbody>';
}
function stlh_card_close(): void {
	echo '</tbody></table></section>';
}

function stlh_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o    = wp_parse_args( (array) get_option( STLH_OPT, [] ), stlh_defaults() );
	$n    = esc_attr( STLH_OPT );
	$nav  = [
		'layout'  => [ 'dashicons-layout', 'چیدمانِ صفحه', 'کدام بخش، به چه ترتیبی، و روی گوشی یا رایانه' ],
		'banner'  => [ 'dashicons-format-image', 'بنر و دکمه', 'بنرهای بالای صفحه و دکمه‌ی روی آن' ],
		'cats'    => [ 'dashicons-category', 'دسته‌ها', 'کارت‌های دسته و منوی بالای سایت' ],
		'rows'    => [ 'dashicons-smartphone', 'ردیف‌های محصول', 'کدام کالاها، در چند ردیف، و حرکتِ ردیف‌ها' ],
		'look'    => [ 'dashicons-art', 'رنگ و ظاهر', 'رنگ‌ها، فونت و ظاهرِ سبدِ خرید' ],
		'tools'   => [ 'dashicons-screenoptions', 'بنرِ ابزارها', 'کارشناسی، سلامت، مقایسه و گردونه' ],
		'texts'   => [ 'dashicons-edit', 'متن‌ها', 'هر نوشته‌ای که سایت خودش می‌سازد' ],
		'contact' => [ 'dashicons-phone', 'تماس و سؤال‌ها', 'تلفن، آدرس، ساعت کاری، سؤال‌های متداول و مقاله‌ها' ],
		'speed'   => [ 'dashicons-performance', 'سرعت و پرداخت', 'کلیدهای سرعت و سقفِ درگاه' ],
		'backup'  => [ 'dashicons-backup', 'پشتیبان', 'برگرداندنِ ذخیره‌های قبلی، دریافت و بارگذاریِ فایل' ],
	];
	$pv   = add_query_arg( 'stlh_nocache', '1', home_url( '/' ) );
	$msg  = sanitize_key( $_GET['stlh_font'] ?? '' );
	$panel = static function ( string $k ) use ( $nav ): void {
		echo '<div class="stlh-panel" id="stlh-p-' . esc_attr( $k ) . '" data-panel="' . esc_attr( $k ) . '"><div class="stlh-panel-h"><h2>' . esc_html( $nav[ $k ][1] ) . '</h2><p>' . esc_html( $nav[ $k ][2] ) . '</p></div>';
	};
	?>
	<div class="wrap stlh-app" dir="rtl" data-preview="<?php echo esc_url( $pv ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
		<h1 class="screen-reader-text">تنظیماتِ صفحه‌ی اصلی</h1>
		<?php if ( 'ok' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p>فونت وزیرمتن دانلود و فعال شد.</p></div>
		<?php elseif ( 'fail' === $msg ) : ?>
			<div class="notice notice-error"><p>دانلودِ فونت ممکن نشد. فایلِ <code>Vazirmatn-wght.woff2</code> را در این مسیر بگذارید: <code dir="ltr"><?php echo esc_html( stlh_font_path()[0] ); ?></code></p></div>
		<?php endif; ?>

		<form method="post" action="options.php" class="stlh-form">
			<?php settings_fields( 'stlh' ); ?>
			<div class="stlh-bar">
				<a class="stlh-bar-back" href="<?php echo esc_url( admin_url( 'admin.php?page=stland-hub' ) ); ?>" aria-label="بازگشت به مرکز استوک لند"><span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a>
				<strong class="stlh-bar-t">تنظیماتِ صفحه‌ی اصلی</strong>
				<label class="stlh-search"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" placeholder="جست‌وجو در تنظیمات…" aria-label="جست‌وجو در تنظیمات" autocomplete="off"></label>
				<span class="stlh-state" role="status" aria-live="polite"></span>
				<button type="button" class="stlh-btn" data-pv-open><span class="dashicons dashicons-visibility" aria-hidden="true"></span><span>پیش‌نمایش</span></button>
				<button type="submit" class="stlh-btn stlh-btn--main" data-save><span>ذخیره</span></button>
			</div>

			<div class="stlh-body">
				<nav class="stlh-nav" aria-label="بخش‌های تنظیمات">
					<?php foreach ( $nav as $k => [ $ic, $t ] ) : ?>
						<button type="button" data-go="<?php echo esc_attr( $k ); ?>"><span class="dashicons <?php echo esc_attr( $ic ); ?>" aria-hidden="true"></span><span><?php echo esc_html( $t ); ?></span></button>
					<?php endforeach; ?>
				</nav>
				<div class="stlh-main">
					<p class="stlh-noresult" hidden>چیزی با این نام پیدا نشد.</p>

					<?php $panel( 'layout' ); ?>
						<?php
						stlh_card_open( 'بخش‌های صفحه', 'روشن و خاموش، ترتیب، و این‌که روی کدام دستگاه دیده شود.' );
						stlh_row_sections( (string) $o['order'] );
						stlh_card_close();
						stlh_card_open( 'نوارِ اطلاعیه', 'یک خطِ کوتاه بالای بنر؛ مثلاً تعطیلی، ارسالِ رایگان یا جشنواره.' );
						stlh_row_switch( 'نمایش', 'notice_on', (string) $o['notice_on'], 'نوار دیده شود' );
						stlh_row_text( 'متن', 'notice_text', (string) $o['notice_text'] );
						stlh_row_link( 'با لمسِ نوار برود به', 'notice_link', (string) $o['notice_link'], 'هیچ‌جا (فقط متن)' );
						echo '<tr><th scope="row">رنگِ نوار</th><td><input type="color" name="' . $n . '[notice_color]" value="' . esc_attr( (string) $o['notice_color'] ) . '"><p class="description">رنگِ نوشته خودکار خوانا انتخاب می‌شود.</p></td></tr>'; // phpcs:ignore
						$days = [ '' => 'تا خودم خاموش کنم' ];
						foreach ( [ 0 => 'تا آخرِ امروز', 1 => 'تا فردا', 3 => 'تا ۳ روزِ دیگر', 7 => 'تا یک هفته‌ی دیگر', 14 => 'تا دو هفته‌ی دیگر', 30 => 'تا یک ماهِ دیگر' ] as $dd => $t ) {
							$days[ wp_date( 'Y-m-d', time() + $dd * DAY_IN_SECONDS ) ] = $t;
						}
						if ( '' !== $o['notice_until'] && ! isset( $days[ $o['notice_until'] ] ) ) {
							$days[ $o['notice_until'] ] = 'تا ' . stlh_jalali( (int) strtotime( $o['notice_until'] . ' 12:00' ) );
						}
						echo '<tr><th scope="row">پایانِ خودکار</th><td><select name="' . $n . '[notice_until]">'; // phpcs:ignore
						foreach ( $days as $v => $t ) {
							echo '<option value="' . esc_attr( $v ) . '"' . selected( (string) $o['notice_until'], (string) $v, false ) . '>' . esc_html( $t ) . '</option>';
						}
						echo '</select></td></tr>';
						stlh_card_close();
						stlh_card_open( 'نوارِ اعتماد', 'الان در صفحه نیست. اگر روزی خواستید، از «بخش‌های صفحه» روشنش کنید.' );
						stlh_row_textarea( 'آیتم‌ها', 'trust', (string) $o['trust'], 'هر خط: آیکن|عنوان|توضیح — آیکن‌ها: shield, clock, card, store, truck, check', 4 );
						stlh_card_close();
						?>
					</div>

					<?php $panel( 'banner' ); ?>
						<?php
						stlh_card_open( 'بنرها' );
						stlh_row_slides( $o );
						stlh_card_close();
						?>
						<section class="stlh-card"><header><h3>دکمه‌ی روی بنر</h3><p>روشن و خاموش، شکل، متن و جای دکمه.</p></header>
							<div class="stlh-cta-wrap">
								<?php stlh_cta_designer( $o ); ?>
								<table class="form-table" role="presentation"><tbody>
									<?php
									stlh_row_switch( 'نمایش', 'cta_on', (string) $o['cta_on'], 'دکمه روی بنر باشد' );
									printf( '<tr><th scope="row">متنِ دکمه</th><td><input type="text" class="regular-text" name="%s[labels][banner_btn]" value="%s" placeholder="%s" data-cta-label></td></tr>', $n, esc_attr( (string) ( $o['labels']['banner_btn'] ?? '' ) ), esc_attr( stlh_label_defaults()['banner_btn'][0] ) ); // phpcs:ignore
									stlh_row_link( 'برود به', 'cta_link', (string) $o['cta_link'], 'لیستِ آک و کارکرده (پیش‌فرض)' );
									stlh_row_seg( 'شکل', 'cta_style', (string) $o['cta_style'], [ 'glass' => 'شیشه‌ای روشن', 'glassdark' => 'شیشه‌ای تیره', 'white' => 'سفید', 'accent' => 'رنگِ سایت' ] );
									stlh_row_seg( 'اندازه', 'cta_size', (string) $o['cta_size'], [ 's' => 'کوچک', 'm' => 'متوسط', 'l' => 'بزرگ' ] );
									stlh_row_switch( 'پیکان', 'cta_arrow', (string) $o['cta_arrow'], 'پیکان کنارِ متن' );
									?>
								</tbody></table>
							</div>
						</section>
						<?php
						stlh_card_open( 'عنوانِ صفحه برای گوگل' );
						stlh_row_text( 'عنوان H1', 'h1', (string) $o['h1'], 'در صفحه دیده نمی‌شود.' );
						stlh_card_close();
						?>
					</div>

					<?php $panel( 'cats' ); ?>
						<?php
						stlh_card_open( 'نمایشِ دسته‌ها' );
						stlh_row_seg( 'روی گوشی', 'cat_mobile', (string) $o['cat_mobile'], [ 'row' => 'یک ردیف، کشیدنی به چپ و راست', 'grid' => 'زیرِ هم' ] );
						stlh_row_seg( 'اندازه‌ی کارت روی گوشی', 'cat_size', (string) $o['cat_size'], [ 's' => 'کوچک', 'm' => 'متوسط', 'l' => 'بزرگ' ] );
						stlh_row_seg( 'تصویرِ کارت', 'cat_style', (string) $o['cat_style'], [ 'icon' => 'آیکن', 'photo' => 'عکسِ دسته' ], 'دسته‌ای که عکس ندارد آیکن می‌گیرد.' );
						stlh_row_text( 'عنوان', 'cat_title', (string) $o['cat_title'] );
						stlh_row_text( 'زیرعنوان', 'cat_subtitle', (string) $o['cat_subtitle'] );
						stlh_card_close();
						stlh_card_open( 'هر دسته', 'نام در صفحه‌ی اصلی، یک یا دو ردیف، و پنهان کردن.' );
						stlh_row_tree( array_map( 'intval', (array) $o['hide_cats'] ), (array) $o['cat_names'], (array) $o['cat_split'] );
						stlh_card_close();
						stlh_card_open( 'منوی بالای سایت' );
						stlh_row_check( 'منوی جمع‌وجور', 'menu_compact', (string) $o['menu_compact'], 'دسته‌ها زیرِ «دسته‌بندی کالاها»', 'خاموش = همه‌ی گروه‌ها دوباره در خودِ نوارِ منو' );
						stlh_row_check( 'منوی خودکار', 'menu_live', (string) $o['menu_live'], 'زیرمنوی دسته‌ها خودکار از درختِ دسته‌ها', 'هر دسته‌ی تازه، تغییرِ نام یا ترتیب در حسابداری خودش در منوی رایانه و گوشی می‌نشیند؛ فقط دسته‌های دارای محصول، و نه آن‌هایی که بالا «پنهان» شده‌اند. خاموش: همان فهرستِ ثابتِ «نمایش ← فهرست‌ها».' );
						stlh_row_check( 'دسته‌های خالی', 'menu_live_empty', (string) $o['menu_live_empty'], 'دسته‌ی بی محصول هم در منو بیاید' );
						stlh_card_close();
						?>
					</div>

					<?php $panel( 'rows' ); ?>
						<?php
						stlh_card_open( 'ردیف‌ها' );
						stlh_row_lines( array_values( array_filter( (array) $o['lines'], 'is_array' ) ) );
						stlh_row_text( '«کارکرده ۱» از کدام نسل', 'recent_from', (string) $o['recent_from'], 'ردیفِ بالا از همین نسل به بالا، و «کارکرده ۲» (ردیفِ زیرش) پایین‌تر. ۱۴ یعنی آیفون ۱۴ و بالاتر بالا، ۱۳ و پایین‌تر زیرش. صفر یعنی «چند نسلِ آخر» (کادرِ بعد).', 'number' );
						stlh_row_text( 'چند نسلِ آخر', 'recent_span', (string) $o['recent_span'], 'فقط وقتی کادرِ بالا صفر است: «کارکرده ۱» این تعداد نسلِ آخر را نشان می‌دهد (نسبت به جدیدترین گوشیِ موجود).', 'number' );
						stlh_row_cat_select( 'دسته‌ی پرفروش‌ها', 'best_cat', (string) $o['best_cat'], 'بخشِ «پرفروش‌ها» محصولاتِ همین دسته را نشان می‌دهد. در حسابداری، از پنلِ انتشارِ هر کالا این دسته را کنارِ دسته‌ی اصلی‌اش بزنید.' );
						stlh_card_close();
						stlh_card_open( 'حرکتِ ردیف‌ها' );
						stlh_row_radio( 'نوعِ حرکت', 'carousel_mode', (string) $o['carousel_mode'], [
							'page'   => 'ورق به ورق — هر کشیدن روی یک کارت می‌ایستد',
							'smooth' => 'نرم — آزاد می‌رود و نزدیکِ کارت می‌ایستد',
							'free'   => 'آزاد — با یک کشیدنِ تند تا آخرِ ردیف می‌رود',
						], 'روی گوشی و با کشیدنِ انگشت دیده می‌شود.' );
						stlh_row_text( 'حرکتِ خودکار (ثانیه)', 'carousel_auto', (string) $o['carousel_auto'], '۰ = خاموش. با دست زدنِ مشتری می‌ایستد.', 'number' );
						stlh_card_close();
						stlh_card_open( 'لوازم جانبی، هر زیردسته یک ردیف', 'فقط وقتی دیده می‌شود که آن دسته در «ردیف‌ها»ی بالا نباشد.' );
						stlh_row_cat_select( 'دسته‌ی مادر', 'group_parent', (string) $o['group_parent'] );
						stlh_row_text( 'تعداد محصول هر ردیف', 'group_limit', (string) $o['group_limit'], '', 'number' );
						stlh_row_text( 'عنوان', 'group_title', (string) $o['group_title'] );
						stlh_row_text( 'زیرعنوان', 'group_subtitle', (string) $o['group_subtitle'] );
						stlh_card_close();
						stlh_card_open( 'نشان‌های روی کارت' );
						stlh_row_textarea( 'نشان‌ها', 'card_badges', (string) $o['card_badges'], 'هر خط: کلید ویژگی یا متای محصول|برچسب|پسوند — مثال: battery|باتری|٪ . اگر محصول آن مقدار را نداشته باشد نمایش داده نمی‌شود.', 3 );
						stlh_card_close();
						?>
						<details class="stlh-card stlh-adv"><summary>پیشرفته: فهرستِ دستی (معمولاً لازم نیست)</summary>
							<table class="form-table" role="presentation"><tbody>
								<?php
								stlh_row_radio( 'کارت‌های دسته', 'cat_source', (string) $o['cat_source'], [ 'auto' => 'خودکار از درخت (پیشنهادی)', 'manual' => 'فقط فهرستِ زیر' ] );
								stlh_row_textarea( 'نامک دسته‌ها', 'categories', (string) $o['categories'], 'هر خط: نامک یا نامک|آیکن.', 4 );
								stlh_row_radio( 'ردیف‌های محصول', 'rows_source', (string) $o['rows_source'], [ 'auto' => 'خودکار از درخت (پیشنهادی)', 'manual' => 'فقط ردیف‌های زیر' ] );
								stlh_row_textarea( 'ردیف‌ها', 'product_rows', (string) $o['product_rows'], 'هر خط: دسته|تعداد|عنوان|زیرعنوان|بازه مدل', 4 );
								if ( 'manual' === $o['rows_source'] ) {
									echo '<tr><th scope="row">وضعیت ردیف‌ها</th><td>' . stlh_rows_report( (string) $o['product_rows'] ) . '</td></tr>'; // phpcs:ignore
								}
								?>
							</tbody></table>
							<p class="description">شورت‌کدها برای صفحه‌ساز: <code>[stl_home]</code> <code>[stl_banner]</code> <code>[stl_categories]</code> <code>[stl_products category="iphone" limit="6"]</code> <code>[stl_faq]</code> <code>[stl_posts]</code></p>
						</details>
					</div>

					<?php $panel( 'look' ); ?>
						<?php
						stlh_card_open( 'رنگ و فونت' );
						echo '<tr><th scope="row">رنگِ اصلی</th><td><input type="color" name="' . $n . '[accent]" value="' . esc_attr( (string) $o['accent'] ) . '" data-accent><p class="description">لینک‌ها، آیکن‌ها و حالت‌های فعال.</p></td></tr>'; // phpcs:ignore
						stlh_row_check( 'وزیرمتن در صفحه‌ی اصلی', 'font_enable', (string) $o['font_enable'], 'به‌جای فونتِ خودِ قالب' );
						stlh_row_check( 'وزیرمتن در کلِ سایت', 'font_sitewide', (string) $o['font_sitewide'], 'همه‌ی صفحه‌ها', 'قبل از روشن کردن، صفحه‌ی محصول و سبد خرید را ببینید.' );
						echo '<tr><th scope="row">فایلِ فونت</th><td><span class="stlh-pill ' . ( stlh_font_ready() ? 'stlh-pill-ok">روی سایت هست' : 'stlh-pill-warn">هنوز نیست' ) . '</span> <a class="stlh-btn stlh-btn--sm" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=stlh_font' ), 'stlh_font' ) ) . '">' . ( stlh_font_ready() ? 'دانلودِ دوباره' : 'دانلود و نصب' ) . '</a></td></tr>'; // phpcs:ignore
						stlh_card_close();
						stlh_card_open( 'رنگِ ردیف‌ها' );
						stlh_row_band_colors( $o );
						stlh_card_close();
						stlh_card_open( 'سبد خرید و پرداخت' );
						echo '<tr><th scope="row">طرحِ تازه</th><td><label><input type="checkbox" name="' . $n . '[co_skin]" value="1" ' . checked( '1', (string) $o['co_skin'], false ) . '> کارت‌های سفید و دکمه‌ی یک‌رنگ</label><p class="description">خاموش = طرحِ خودِ قالب.</p></td></tr>'; // phpcs:ignore
						echo '<tr><th scope="row">رنگِ دکمه‌ها</th><td><input type="color" name="' . $n . '[co_accent]" value="' . esc_attr( (string) ( $o['co_accent'] ?: $o['accent'] ) ) . '"></td></tr>'; // phpcs:ignore
						stlh_card_close();
						?>
					</div>

					<?php $panel( 'tools' ); ?>
						<?php
						stlh_card_open( 'بنرِ ابزارها' );
						stlh_row_tool_banners( $o );
						stlh_card_close();
						?>
					</div>

					<?php $panel( 'texts' ); ?>
						<section class="stlh-card"><?php stlh_row_labels( (array) $o['labels'] ); ?></section>
					</div>

					<?php $panel( 'contact' ); ?>
						<?php
						stlh_card_open( 'راه‌های تماس' );
						stlh_row_text( 'شماره تماس', 'phone', (string) $o['phone'], 'با ارقام انگلیسی' );
						stlh_row_text( 'اینستاگرام', 'instagram', (string) $o['instagram'], 'بدون @' );
						stlh_row_text( 'رباتِ تلگرام', 'telegram_bot', (string) $o['telegram_bot'], 'بدون @' );
						stlh_row_text( 'کانالِ تلگرام', 'telegram', (string) $o['telegram'], 'بدون @' );
						stlh_row_text( 'ایمیل', 'store_email', (string) $o['store_email'], '', 'email' );
						stlh_row_media( 'عکسِ برگه‌ی «تماس با ما»', 'contact_photo', (int) $o['contact_photo'], 'خالی = همان عکسِ بنرِ اولِ صفحه‌ی اصلی. بهتر است عکسِ واقعی از داخلِ فروشگاه باشد.' );
						stlh_card_close();
						stlh_card_open( 'فروشگاه', 'به گوگل و هوش مصنوعی هم همین‌ها معرفی می‌شود.' );
						stlh_row_textarea( 'آدرس', 'address', (string) $o['address'], '', 2 );
						stlh_row_text( 'شهر', 'city', (string) $o['city'] );
						stlh_row_text( 'لینکِ نقشه', 'map_url', (string) $o['map_url'], 'گوگل‌مپ، نشان یا بلد — اختیاری', 'url' );
						stlh_row_textarea( 'ساعتِ کاری', 'opening_hours', (string) $o['opening_hours'], 'هر خط: روزها|شروع|پایان — مثلاً «شنبه تا پنج‌شنبه|10:00|23:00»', 3 );
						stlh_row_textarea( 'روش‌های پرداخت', 'payment_methods', (string) $o['payment_methods'], 'یک جمله؛ خالی = نوشته نمی‌شود.', 2 );
						stlh_row_textarea( 'نکته‌های فروشگاه برای هوش مصنوعی', 'store_facts', (string) $o['store_facts'], 'هر خط یک جمله‌ی واقعی: شرایط اقساط، مهلت تست، گارانتی کارکرده‌ها، ارسال، تعویض… برای ChatGPT و بقیه نوشته می‌شود.', 6 );
						stlh_card_close();
						stlh_card_open( 'سؤال‌های متداول' );
						stlh_row_textarea( 'سؤال‌ها', 'faq', (string) $o['faq'], 'خط اول سؤال، خطوطِ بعد جواب. بینِ سؤال‌ها یک خطِ خالی.', 14 );
						stlh_card_close();
						stlh_card_open( 'مقاله‌ها' );
						stlh_row_text( 'تعداد در صفحه‌ی اصلی', 'posts_count', (string) $o['posts_count'], '۰ = مخفی', 'number' );
						stlh_card_close();
						?>
					</div>

					<?php $panel( 'speed' ); ?>
						<?php
						stlh_card_open( 'سرعتِ سایت', 'این سه کلید روشن بمانند؛ فقط برای عیب‌یابی خاموش کنید.' );
						stlh_row_check( 'صفحه‌ی آماده روی سرور', 'page_cache', (string) $o['page_cache'], 'صفحه برای مشتری از فایلِ آماده فرستاده شود', 'صفحه‌ی آماده در چند هزارمِ ثانیه به‌جای ۲ تا ۴ ثانیه. فقط مهمان؛ سبد، پرداخت، حساب و جستجو هرگز. هر تغییرِ محصول یا تنظیمات خودش آن را تازه می‌کند.' );
						stlh_row_check( 'آماده کردنِ خودکار', 'warm', (string) $o['warm'], 'بعد از هر تغییر، صفحه‌های مهم از نو آماده شوند' );
						stlh_row_check( 'رژیمِ فایل‌ها', 'speed_diet', (string) $o['speed_diet'], 'فایل‌هایی که هر صفحه لازم ندارد فرستاده نشوند', 'اگر چیزی در صفحه‌ای از کار افتاد، اول این را خاموش کنید و دوباره ببینید.' );
						stlh_row_check( 'ساختِ صفحه‌ی اصلی', 'takeover', (string) $o['takeover'], 'صفحه‌ی اصلی را همین تنظیمات بسازد', 'خاموش: فقط جایی که شورت‌کد [stl_home] گذاشته شود. معمولاً دست نزنید.' );
						stlh_card_close();
						stlh_card_open( 'پرداخت' );
						echo '<tr><th scope="row">سقفِ زرین‌پال (تومان)</th><td><input type="text" inputmode="numeric" dir="ltr" name="' . $n . '[zp_cap]" value="' . esc_attr( (string) $o['zp_cap'] ) . '">' . stlh_help( 'زرین‌پال بالاتر از این مبلغ را رد می‌کند؛ مشتری به‌جای گیر کردن پیامِ روشن می‌بیند و درگاهِ دیگر را انتخاب می‌کند. ۰ = بی‌سقف.' ) . '</td></tr>'; // phpcs:ignore
						stlh_card_close();
						?>
					</div>

					<?php $panel( 'backup' ); ?>
						<section class="stlh-card"><header><h3>ذخیره‌های قبلی</h3><p>پیش از هر ذخیره، حالتِ قبلی خودکار نگه داشته می‌شود.</p></header><div class="stlh-history-box"><?php echo stlh_history_html(); // phpcs:ignore ?></div></section>
						<section class="stlh-card"><header><h3>فایلِ پشتیبان</h3><p>همه‌ی تنظیماتِ همین صفحه در یک فایل (عکس‌ها در کتابخانه‌ی رسانه می‌مانند).</p></header>
							<div class="stlh-actions">
								<a class="stlh-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=stlh_export' ), 'stlh_export' ) ); ?>">دریافتِ فایل</a>
								<label class="stlh-btn">بارگذاریِ فایل<input type="file" accept="application/json,.json" data-import hidden></label>
							</div>
						</section>
					</div>
				</div>
			</div>

			<?php foreach ( [ 'flash_mode', 'flash_product', 'flash_badge' ] as $k ) : // ادغام‌شده در «فروش ویژه»؛ فقط مقدارش می‌ماند ?>
				<input type="hidden" name="<?php echo $n; // phpcs:ignore ?>[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( (string) $o[ $k ] ); ?>">
			<?php endforeach; ?>
			<input type="hidden" name="stlh_end" value="1">
		</form>

		<div class="stlh-pv" hidden role="dialog" aria-modal="true" aria-label="پیش‌نمایشِ صفحه‌ی اصلی">
			<div class="stlh-pv-h">
				<div class="stlh-pick-row"><button type="button" data-pv="m" aria-selected="true">گوشی</button><button type="button" data-pv="d" aria-selected="false">رایانه</button></div>
				<span class="description">آخرین حالتِ ذخیره‌شده</span>
				<button type="button" class="stlh-btn stlh-btn--sm" data-pv-close>بستن</button>
			</div>
			<div class="stlh-pv-b"><div class="stlh-pv-f"><iframe title="پیش‌نمایش" loading="lazy"></iframe></div></div>
		</div>
	</div>
	<?php
}
