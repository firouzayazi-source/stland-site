<?php
/**
 * «استوک لند ← نرم‌افزارها»: افزودن، ویرایش، ترتیب و روشن/خاموشِ محصول و افزودنی — بی کد (`software.php`).
 *
 * یک صفحه، دو حالت: فهرست (کلیدهای کلی، ترتیب با کشیدن، روشن/خاموش) و ویرایشِ یک مورد (`?edit=<شناسه>|new`). فهرست‌های تکراری
 * (امکانات، دانلود، قدم‌ها، …) همه از یک تعریف ساخته می‌شوند: `stlh_soft_fields()`.
 */
defined( 'ABSPATH' ) || exit;

const STLH_SOFT_PAGE = 'stland-software';
/** پسوندهایی که می‌شود برای دانلود بارگذاری کرد؛ هیچ‌کدام روی سرور اجرا نمی‌شوند */
const STLH_SOFT_EXT = [ 'apk', 'zip', 'rar', '7z', 'exe', 'msi', 'dmg', 'pkg', 'ipa', 'deb', 'pdf' ];

add_action( 'admin_menu', static function (): void {
	add_submenu_page( STLH_HUB, 'نرم‌افزارها', 'نرم‌افزارها', 'manage_options', STLH_SOFT_PAGE, 'stlh_soft_admin' );
}, 11 );

add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
	if ( ! str_ends_with( $hook, '_page_' . STLH_SOFT_PAGE ) ) {
		return;
	}
	if ( isset( $_GET['edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_enqueue_media();
	}
	wp_enqueue_style( 'stlh-admin', STLH_URL . 'assets/css/admin.css', [], STLH_VER );
	wp_enqueue_style( 'stlh-admin-soft', STLH_URL . 'assets/css/admin-soft.css', [ 'stlh-admin' ], STLH_VER );
	wp_enqueue_script( 'stlh-admin-soft', STLH_URL . 'assets/js/admin-soft.js', [ 'jquery', 'jquery-ui-sortable', 'jquery-touch-punch' ], STLH_VER, true );
} );

/** فهرست‌های تکراریِ فرم: کلید => [عنوان، توضیح، دکمه‌ی افزودن، ستونِ سرتیتر، [فیلد => [برچسب، نوع، راهنما، شرط]]] */
function stlh_soft_fields(): array {
	$os = array_map( static fn( $o ) => $o[0], STLH_SOFT_OS );
	return [
		'buttons' => [ 'دکمه‌ها', 'دکمه‌های بالای صفحه، مثل «ثبت‌نام» یا «ورود».', 'دکمه', 'label', [
			'label' => [ 'نوشته‌ی دکمه', 'text', 'ثبت‌نام رایگان' ],
			'url'   => [ 'پیوند', 'url', 'https://' ],
			'show'  => [ 'کی دیده شود', 'select', [ 'always' => 'همیشه', 'price' => 'فقط وقتی قیمت هست (دکمه‌ی پرداخت)', 'noprice' => 'فقط وقتی قیمت نیست (شروع آزمایشی)' ] ],
			'main'  => [ 'دکمه‌ی اصلی (پررنگ)', 'check', '' ],
		] ],
		'feats'   => [ 'امکانات', 'هر امکان یک کارت؛ عنوانِ کوتاه و اگر خواستید یک توضیح.', 'امکان', 't', [
			't' => [ 'عنوان', 'text', '' ],
			'd' => [ 'توضیح', 'area', '' ],
		] ],
		'downs'   => [ 'دانلودها', 'هر نسخه یا فایل یک ردیف. تا فایل یا پیوند نگذاشته‌اید، مشتری «به‌زودی» می‌بیند.', 'دانلود', 'label', [
			'label' => [ 'نام', 'text', 'نسخه‌ی اندروید' ],
			'os'    => [ 'برای', 'select', $os ],
			'mode'  => [ 'حالت', 'seg', [ 'free' => 'رایگان', 'paid' => 'پولی', 'soon' => 'به‌زودی' ] ],
			'price' => [ 'قیمت (تومان)', 'num', '250000', 'mode=paid' ],
			'src'   => [ 'از کجا', 'seg', [ 'file' => 'فایل بارگذاری می‌کنم', 'url' => 'پیوند می‌دهم' ], 'mode=free,paid' ],
			'file'  => [ 'فایل', 'file', '', 'mode=free,paid&src=file' ],
			'url'   => [ 'پیوندِ دانلود', 'url', 'https://', 'mode=free,paid&src=url' ],
			'ver'   => [ 'نسخه', 'text', '۱.۲.۰', 'mode=free,paid' ],
			'size'  => [ 'حجم', 'text', 'خودکار از فایل', 'mode=free,paid' ],
		] ],
		'steps'   => [ 'راه‌اندازی قدم‌به‌قدم', 'قدم‌ها به همین ترتیب شماره می‌خورند.', 'قدم', 't', [
			't'   => [ 'عنوانِ قدم', 'text', '' ],
			'd'   => [ 'توضیح', 'area', '' ],
			'img' => [ 'عکس (اختیاری)', 'image', '' ],
		] ],
		'log'     => [ 'تغییرات نسخه‌ها', 'تازه‌ترین نسخه بالا. هر خط یک تغییر.', 'نسخه', 'ver', [
			'ver'  => [ 'نسخه', 'text', '۱.۲.۰' ],
			'date' => [ 'تاریخ', 'text', '۲ دی ۱۴۰۵' ],
			'd'    => [ 'تغییرها (هر خط یکی)', 'area', '' ],
		] ],
		'faq'     => [ 'پرسش‌های متداول', 'همین پرسش‌ها به گوگل هم داده می‌شود.', 'پرسش', 'q', [
			'q' => [ 'پرسش', 'text', '' ],
			'a' => [ 'پاسخ', 'area', '' ],
		] ],
	];
}

/* ───── پاک‌سازی و ذخیره ───── */

function stlh_soft_en( string $s ): string {
	return strtr( $s, [ '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9' ] );
}

/** ردیف‌های یک فهرستِ تکراری از فرم؛ ردیفِ کاملاً خالی می‌افتد */
function stlh_soft_clean_rows( string $key, array $rows ): array {
	$def = stlh_soft_fields()[ $key ];
	$out = [];
	foreach ( $rows as $r ) {
		$r   = (array) $r;
		$row = [];
		foreach ( $def[4] as $f => $spec ) {
			$v         = is_scalar( $r[ $f ] ?? '' ) ? trim( (string) ( $r[ $f ] ?? '' ) ) : '';
			$row[ $f ] = match ( $spec[1] ) {
				'url', 'file'   => esc_url_raw( $v, [ 'http', 'https' ] ),
				'area'          => wp_kses_post( $v ),
				'check'         => $v ? '1' : '',
				'image'         => absint( $v ),
				'num'           => min( 10 ** 10, absint( preg_replace( '/\D/', '', stlh_soft_en( $v ) ) ) ),
				'select', 'seg' => isset( $spec[2][ $v ] ) ? $v : (string) array_key_first( $spec[2] ),
				default         => sanitize_text_field( $v ),
			};
		}
		if ( '' === (string) $row[ $def[3] ] && ( 'downs' !== $key || '' === stlh_soft_src( $row ) ) ) {
			continue;
		}
		if ( 'downs' === $key ) {
			$id          = sanitize_key( (string) ( $r['id'] ?? '' ) );
			$row['id']   = preg_match( '/^[a-z0-9]{8}$/', $id ) ? $id : strtolower( wp_generate_password( 8, false ) );
			$row['wc']   = absint( $r['wc'] ?? 0 );
			if ( 'file' === $row['src'] ) {
				$row['file'] = '' !== stlh_soft_path( $row['file'] ) ? $row['file'] : '';
				$path        = stlh_soft_path( $row['file'] );
				if ( '' === $row['size'] && '' !== $path && is_file( $path ) ) {
					$row['size'] = stlh_soft_size( (int) filesize( $path ) );
				}
			}
		}
		$out[] = $row;
	}
	return $out;
}

function stlh_soft_size( int $b ): string {
	return $b >= 1048576 ? round( $b / 1048576, 1 ) . ' مگابایت' : max( 1, (int) round( $b / 1024 ) ) . ' کیلوبایت';
}

/** نامکِ لاتین یا فارسی؛ یکتا بودن را خودِ وردپرس می‌سنجد */
function stlh_soft_save( int $id, array $in, array &$err = [] ): int {
	$title = sanitize_text_field( (string) ( $in['title'] ?? '' ) );
	if ( '' === $title ) {
		$err[] = 'نام خالی است؛ ذخیره نشد.';
		return $id;
	}
	$old    = $id ? get_post( $id ) : null;
	$parent = $old ? (int) $old->post_parent : absint( $in['parent'] ?? 0 );
	$slug   = sanitize_title( (string) ( $in['slug'] ?? '' ) ) ?: sanitize_title( $title );
	$status = ! empty( $in['on'] ) ? 'publish' : 'draft';
	$post   = [
		'post_type'    => STLH_SOFT,
		'post_title'   => $title,
		'post_name'    => wp_unique_post_slug( $slug, $id, 'publish', STLH_SOFT, 0 ),
		'post_content' => wp_kses_post( (string) ( $in['body'] ?? '' ) ),
		'post_status'  => $status,
		'post_parent'  => $parent && STLH_SOFT === get_post_type( $parent ) ? $parent : 0,
		'menu_order'   => $old ? $old->menu_order : 999,
	];
	$id = $old ? wp_update_post( wp_slash( [ 'ID' => $id ] + $post ), true ) : wp_insert_post( wp_slash( $post ), true );
	if ( is_wp_error( $id ) ) {
		$err[] = $id->get_error_message();
		return $old ? $old->ID : 0;
	}
	$icon = absint( $in['icon'] ?? 0 );
	$icon ? set_post_thumbnail( $id, $icon ) : delete_post_thumbnail( $id );

	$d = stlh_soft_blank();
	foreach ( [ 'tagline', 'badge', 'price', 'price_n', 'ver' ] as $k ) {
		$d[ $k ] = sanitize_text_field( (string) ( $in[ $k ] ?? '' ) );
	}
	$d['price_src'] = 'remote' === ( $in['price_src'] ?? '' ) ? 'remote' : 'manual';
	$d['price_url'] = esc_url_raw( trim( (string) ( $in['price_url'] ?? '' ) ), [ 'http', 'https' ] );
	$d['shots'] = array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) ( $in['shots'] ?? '' ) ) ) ) ) );
	foreach ( array_keys( stlh_soft_fields() ) as $k ) {
		$d[ $k ] = stlh_soft_clean_rows( $k, (array) ( $in['r'][ $k ] ?? [] ) );
	}
	foreach ( $d['downs'] as $i => $r ) {
		if ( 'file' === $r['src'] && 'soon' !== $r['mode'] ) {
			$d['downs'][ $i ]['file'] = stlh_soft_place( $r['file'], 'paid' === $r['mode'] );
		}
		if ( 'paid' === $r['mode'] && 'url' === $r['src'] && '' !== $r['url'] ) {
			$err[] = '«' . ( $r['label'] ?: 'دانلود' ) . '»: برای دانلودِ پولی بهتر است فایل را همین‌جا بارگذاری کنید؛ پیوندِ بیرونی را هر کس داشته باشد می‌تواند بگیرد.';
		}
	}
	$d['downs'] = stlh_soft_wc_sync( get_post( $id ), $d['downs'], $err );
	update_post_meta( $id, STLH_SOFT_META, wp_slash( $d ) );
	update_post_meta( $id, '_stlh_soft_seo_t', wp_slash( sanitize_text_field( (string) ( $in['seo_t'] ?? '' ) ) ) );
	update_post_meta( $id, '_stlh_soft_seo_d', wp_slash( sanitize_textarea_field( (string) ( $in['seo_d'] ?? '' ) ) ) );
	if ( 'remote' === $d['price_src'] && '' !== $d['price_url'] ) {
		if ( ! stlh_soft_price_fetch( $d['price_url'] ) ) {
			$err[] = 'ذخیره شد، ولی از نشانیِ قیمت جوابی نیامد.';
		} elseif ( ! stlh_soft_plans( $d['price_url'] ) ) {
			$err[] = 'ذخیره شد، ولی در جوابِ نشانیِ قیمت، قیمتی نبود؛ صفحه «قیمت به‌زودی» نشان می‌دهد.';
		}
	}
	return $id;
}

function stlh_soft_admin_url( array $q = [] ): string {
	return add_query_arg( $q, admin_url( 'admin.php?page=' . STLH_SOFT_PAGE ) );
}

function stlh_soft_guard(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'forbidden', 403 );
	}
}

add_action( 'admin_post_stlh_soft_save', static function (): void {
	stlh_soft_guard();
	check_admin_referer( 'stlh_soft' );
	$in  = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- در stlh_soft_save پاک می‌شود
	$err = [];
	$id  = absint( $in['id'] ?? 0 );
	if ( $id && STLH_SOFT !== get_post_type( $id ) ) {
		wp_die( 'not found', 404 );
	}
	$menu = stlh_soft_menu_url();
	$id   = stlh_soft_save( $id, $in, $err );
	if ( $id ) {
		update_post_meta( $id, '_stlh_soft_touched', '1' ); // متنِ اولیه‌ی مخزن دیگر رویش نمی‌نویسد
	}
	stlh_soft_purge();
	if ( stlh_soft_menu_url() !== $menu ) {
		stlh_soft_purge( true );
	}
	if ( $err ) {
		set_transient( 'stlh_soft_err_' . get_current_user_id(), $err, 300 );
	}
	wp_safe_redirect( stlh_soft_admin_url( $id ? [ 'edit' => $id, 'ok' => $err ? 'warn' : '1' ] : [ 'edit' => 'new', 'ok' => 'warn' ] ) );
	exit;
} );

/* کلیدهای کلی و عنوانِ صفحه‌ی فهرست */
add_action( 'admin_post_stlh_soft_opt', static function (): void {
	stlh_soft_guard();
	check_admin_referer( 'stlh_soft' );
	$in   = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$menu = stlh_soft_menu_url();
	$new  = [
		'live'  => ! empty( $in['live'] ) ? '1' : '',
		'menu'  => ! empty( $in['menu'] ) ? '1' : '',
		'title' => sanitize_text_field( (string) ( $in['title'] ?? '' ) ) ?: 'نرم‌افزارها',
		'intro' => sanitize_textarea_field( (string) ( $in['intro'] ?? '' ) ),
		'seo_t' => sanitize_text_field( (string) ( $in['seo_t'] ?? '' ) ),
		'seo_d' => sanitize_textarea_field( (string) ( $in['seo_d'] ?? '' ) ),
	];
	update_option( STLH_SOFT_OPT, $new + (array) get_option( STLH_SOFT_OPT, [] ), false );
	$GLOBALS['stlh_soft_fresh'] = true;
	stlh_soft_purge( stlh_soft_menu_url() !== $menu );
	wp_safe_redirect( stlh_soft_admin_url( [ 'ok' => '1' ] ) );
	exit;
} );

add_action( 'admin_post_stlh_soft_del', static function (): void {
	stlh_soft_guard();
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'stlh_soft_del_' . $id );
	if ( STLH_SOFT === get_post_type( $id ) ) {
		$menu = stlh_soft_menu_url();
		stlh_soft_purge();
		foreach ( stlh_soft_items( $id, true ) as $a ) {
			wp_trash_post( $a->ID );
		}
		wp_trash_post( $id );
		stlh_soft_purge( stlh_soft_menu_url() !== $menu );
	}
	wp_safe_redirect( stlh_soft_admin_url( [ 'ok' => 'del' ] ) );
	exit;
} );

/* روشن/خاموش و ترتیب، از خودِ فهرست */
add_action( 'wp_ajax_stlh_soft_quick', static function (): void {
	stlh_soft_guard();
	check_ajax_referer( 'stlh_soft' );
	$menu = stlh_soft_menu_url();
	if ( isset( $_POST['order'] ) ) {
		foreach ( array_filter( array_map( 'absint', explode( ',', (string) wp_unslash( $_POST['order'] ) ) ) ) as $i => $id ) { // phpcs:ignore
			if ( STLH_SOFT === get_post_type( $id ) ) {
				wp_update_post( [ 'ID' => $id, 'menu_order' => $i ] );
			}
		}
	} else {
		$id = absint( $_POST['id'] ?? 0 );
		if ( STLH_SOFT !== get_post_type( $id ) ) {
			wp_send_json_error( [ 'msg' => 'پیدا نشد.' ], 404 );
		}
		wp_update_post( [ 'ID' => $id, 'post_status' => ! empty( $_POST['on'] ) ? 'publish' : 'draft' ] );
	}
	stlh_soft_purge();
	if ( stlh_soft_menu_url() !== $menu ) {
		stlh_soft_purge( true );
	}
	wp_send_json_success();
} );

/* بارگذاریِ فایلِ دانلود (با نوارِ پیشرفت در مرورگر) */
add_action( 'wp_ajax_stlh_soft_file', static function (): void {
	stlh_soft_guard();
	check_ajax_referer( 'stlh_soft' );
	$f   = $_FILES['file'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$ext = strtolower( pathinfo( (string) ( $f['name'] ?? '' ), PATHINFO_EXTENSION ) );
	if ( ! is_array( $f ) || UPLOAD_ERR_OK !== (int) $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) {
		wp_send_json_error( [ 'msg' => 'فایل کامل نرسید؛ شاید از سقفِ ' . stlh_fa( stlh_soft_size( wp_max_upload_size() ) ) . ' بزرگ‌تر است.' ], 400 );
	}
	if ( ! in_array( $ext, STLH_SOFT_EXT, true ) ) {
		wp_send_json_error( [ 'msg' => 'این نوع فایل پذیرفته نمی‌شود. مجاز: ' . implode( '، ', STLH_SOFT_EXT ) ], 400 );
	}
	$name = trim( (string) preg_replace( '/[^A-Za-z0-9._-]+/', '-', pathinfo( (string) $f['name'], PATHINFO_FILENAME ) ), '-.' ) ?: 'stland-' . gmdate( 'Ymd' );
	$name = str_replace( '.php', '', $name ) . '.' . $ext;
	[ $dir, $url ] = stlh_soft_dir( 'paid' === ( $_POST['mode'] ?? '' ) );
	if ( ! move_uploaded_file( $f['tmp_name'], $dir . '/' . $name ) ) {
		wp_send_json_error( [ 'msg' => 'سرور نگذاشت فایل ذخیره شود.' ], 500 );
	}
	chmod( $dir . '/' . $name, 0644 );
	wp_send_json_success( [ 'url' => $url . '/' . $name, 'name' => $name, 'size' => stlh_soft_size( (int) $f['size'] ) ] );
} );

/* ───── نما ───── */

/** یک خانه‌ی فرم. `$n` = نامِ input */
function stlh_soft_input( string $n, array $spec, mixed $v ): string {
	[ $label, $type, $help ] = $spec + [ '', 'text', '' ];
	$v    = is_scalar( $v ) ? (string) $v : '';
	$name = ' name="' . esc_attr( $n ) . '"';
	$ph   = is_string( $help ) && '' !== $help ? ' placeholder="' . esc_attr( $help ) . '"' : '';
	$when = isset( $spec[3] ) ? ' data-when="' . esc_attr( $spec[3] ) . '"' : '';
	$key  = preg_match( '/\[(\w+)\]$/', $n, $m ) ? $m[1] : $n;
	$in   = match ( $type ) {
		'area'   => '<textarea' . $name . $ph . ' rows="3">' . esc_textarea( $v ) . '</textarea>',
		'url'    => '<input type="url" dir="ltr"' . $name . $ph . ' value="' . esc_attr( $v ) . '">',
		'num'    => '<input type="text" inputmode="numeric"' . $name . $ph . ' value="' . esc_attr( '0' === $v ? '' : $v ) . '" data-num>',
		'select' => '<select' . $name . '>' . implode( '', array_map( static fn( $k, $t ) => '<option value="' . esc_attr( $k ) . '"' . selected( $v, (string) $k, false ) . '>' . esc_html( $t ) . '</option>', array_keys( $help ), $help ) ) . '</select>',
		'image'  => '<span class="stlh-sf-img"><input type="hidden"' . $name . ' value="' . esc_attr( $v ?: '' ) . '"><span class="stlh-sf-pv">' . ( (int) $v ? wp_get_attachment_image( (int) $v, 'thumbnail' ) : '' ) . '</span><button type="button" class="stlh-btn stlh-btn--sm" data-pick>انتخاب عکس</button><button type="button" class="button-link-delete" data-unpick' . ( (int) $v ? '' : ' hidden' ) . '>برداشتن</button></span>',
		'file'   => '<span class="stlh-sf-file"><input type="hidden"' . $name . ' value="' . esc_attr( $v ) . '"><bdi dir="ltr" data-fname>' . esc_html( rawurldecode( basename( $v ) ) ) . '</bdi><label class="stlh-btn stlh-btn--sm">' . ( '' !== $v ? 'عوض کردنِ فایل' : 'انتخاب فایل' ) . '<input type="file" accept="' . esc_attr( '.' . implode( ',.', STLH_SOFT_EXT ) ) . '" data-file></label><progress max="100" value="0" hidden></progress><span class="stlh-sf-msg" role="status"></span></span>',
		'seg'    => '<span class="stlh-pick-row" role="radiogroup" aria-label="' . esc_attr( $label ) . '">' . implode( '', array_map( static fn( $k, $t ) => '<label><input type="radio"' . $name . ' value="' . esc_attr( $k ) . '"' . checked( '' !== $v ? $v : (string) array_key_first( $help ), (string) $k, false ) . ' data-k="' . esc_attr( $key ) . '"><span>' . esc_html( $t ) . '</span></label>', array_keys( $help ), $help ) ) . '</span>',
		'check'  => '<input type="checkbox"' . $name . ' value="1"' . checked( $v, '1', false ) . '>',
		default  => '<input type="text"' . $name . $ph . ' value="' . esc_attr( $v ) . '">',
	};
	if ( 'check' === $type ) {
		return '<label class="stlh-sf-f is-check"' . $when . '>' . $in . '<span>' . esc_html( $label ) . '</span></label>';
	}
	$tag = in_array( $type, [ 'seg', 'file', 'image' ], true ) ? 'div' : 'label';
	return '<' . $tag . ' class="stlh-sf-f is-' . $type . '"' . $when . '><span class="stlh-sf-l">' . esc_html( $label ) . '</span>' . $in . '</' . $tag . '>';
}

function stlh_soft_row( string $key, string $i, array $r ): string {
	$def  = stlh_soft_fields()[ $key ];
	$n    = "r[$key][$i]";
	$new  = [] === $r;
	$body = '';
	foreach ( $def[4] as $f => $spec ) {
		$body .= stlh_soft_input( "{$n}[$f]", $spec, $r[ $f ] ?? ( 'mode' === $f ? 'soon' : '' ) );
	}
	if ( 'downs' === $key ) {
		$body .= '<input type="hidden" name="' . esc_attr( "{$n}[id]" ) . '" value="' . esc_attr( $r['id'] ?? '' ) . '"><input type="hidden" name="' . esc_attr( "{$n}[wc]" ) . '" value="' . esc_attr( (string) ( $r['wc'] ?? '' ) ) . '">';
	}
	return '<details class="stlh-sf-row"' . ( $new ? ' open' : '' ) . '><summary><span class="stlh-grip" aria-hidden="true">⠿</span><b data-t="' . esc_attr( $def[3] ) . '" data-e="' . esc_attr( $def[2] . 'ِ تازه' ) . '">' . esc_html( ( $r[ $def[3] ] ?? '' ) ?: $def[2] . 'ِ تازه' ) . '</b>'
		. '<span class="stlh-sf-mv"><button type="button" data-up aria-label="بالاتر">▲</button><button type="button" data-down aria-label="پایین‌تر">▼</button><button type="button" class="is-del" data-del aria-label="حذف">✕</button></span></summary><div class="stlh-sf-b">' . $body . '</div></details>';
}

function stlh_soft_card_open( string $title, string $desc = '' ): string {
	return '<section class="stlh-card"><header><h3>' . esc_html( $title ) . '</h3>' . ( '' !== $desc ? '<p>' . esc_html( $desc ) . '</p>' : '' ) . '</header><div class="stlh-sf-c">';
}

function stlh_soft_notice(): void {
	$ok  = sanitize_key( $_GET['ok'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$err = 'warn' === $ok ? (array) get_transient( 'stlh_soft_err_' . get_current_user_id() ) : [];
	delete_transient( 'stlh_soft_err_' . get_current_user_id() );
	if ( '' === $ok ) {
		return;
	}
	echo '<div class="stlh-sf-note' . ( array_filter( $err ) ? ' is-warn' : '' ) . '" role="status">' . ( array_filter( $err ) ? implode( '<br>', array_map( 'esc_html', $err ) ) : ( 'del' === $ok ? 'به زباله‌دان رفت.' : 'ذخیره شد ✓' ) ) . '</div>';
}

function stlh_soft_admin(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_GET['edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		stlh_soft_admin_edit( absint( $_GET['edit'] ), absint( $_GET['parent'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$pv = stlh_soft_opt( 'pv' );
	if ( strlen( $pv ) < 20 ) {
		$pv = wp_generate_password( 28, false );
		update_option( STLH_SOFT_OPT, [ 'pv' => $pv ] + (array) get_option( STLH_SOFT_OPT, [] ), false );
	}
	$live = '1' === stlh_soft_opt( 'live' );
	$item = static function ( WP_Post $p ) use ( &$item ): string {
		$d    = stlh_soft_data( $p->ID );
		$subs = $p->post_parent ? [] : stlh_soft_items( $p->ID, true );
		$modes = array_count_values( array_map( 'stlh_soft_mode', $d['downs'] ) );
		$info  = implode( '، ', array_filter( [ ! empty( $modes['free'] ) ? stlh_fa( $modes['free'] ) . ' دانلودِ رایگان' : '', ! empty( $modes['paid'] ) ? stlh_fa( $modes['paid'] ) . ' پولی' : '', ! empty( $modes['soon'] ) ? stlh_fa( $modes['soon'] ) . ' به‌زودی' : '' ] ) );
		return '<li class="stlh-sf-item" data-id="' . $p->ID . '"><div class="stlh-sf-i"><span class="stlh-grip" aria-hidden="true">⠿</span>'
			. '<a class="stlh-sf-n" href="' . esc_url( stlh_soft_admin_url( [ 'edit' => $p->ID ] ) ) . '"><b>' . esc_html( $p->post_title ) . '</b><small>' . esc_html( $info ?: 'بی دانلود' ) . '</small></a>'
			. '<span class="stlh-sf-mv"><button type="button" data-up aria-label="بالاتر">▲</button><button type="button" data-down aria-label="پایین‌تر">▼</button></span>'
			. '<label class="stlh-sf-on"><input type="checkbox" data-on' . checked( $p->post_status, 'publish', false ) . '><span>' . ( 'publish' === $p->post_status ? 'روشن' : 'پیش‌نویس' ) . '</span></label></div>'
			. ( $p->post_parent ? '' : ( $subs ? '<ul class="stlh-sf-list is-sub">' . implode( '', array_map( $item, $subs ) ) . '</ul>' : '' )
				. '<a class="stlh-sf-add" href="' . esc_url( stlh_soft_admin_url( [ 'edit' => 'new', 'parent' => $p->ID ] ) ) . '">+ افزودنی برای «' . esc_html( $p->post_title ) . '»</a>' )
			. '</li>';
	};
	$items = stlh_soft_items( 0, true );
	?>
	<div class="wrap stlh-app stlh-sf" dir="rtl" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'stlh_soft' ) ); ?>">
		<div class="stlh-bar">
			<a class="stlh-bar-back" href="<?php echo esc_url( admin_url( 'admin.php?page=' . STLH_HUB ) ); ?>" aria-label="برگشت"><span class="dashicons dashicons-arrow-right-alt2"></span></a>
			<b class="stlh-bar-t">نرم‌افزارها</b>
			<span class="stlh-state" role="status"></span>
			<a class="stlh-btn" style="margin-inline-start:auto" href="<?php echo esc_url( add_query_arg( 'stlh_pv', $pv, home_url( '/software/' ) ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-visibility" aria-hidden="true"></span>دیدنِ صفحه</a>
		</div>
		<?php stlh_soft_notice(); ?>
		<div class="stlh-sf-note<?php echo $live ? '' : ' is-warn'; ?>"><?php echo $live ? 'بخش برای مشتری باز است؛ محصول‌های «روشن» دیده می‌شوند.' : 'بخش هنوز بسته است: هیچ مشتری‌ای این صفحه‌ها را نمی‌بیند و در گوگل و منو نیست. با «دیدنِ صفحه» خودتان می‌بینید.'; ?></div>

		<?php echo stlh_soft_card_open( 'محصول‌ها و افزودنی‌ها', 'برای ویرایش روی نام بزنید؛ برای ترتیب، دستگیره را بکشید.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<ul class="stlh-sf-list"><?php echo implode( '', array_map( $item, $items ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></ul>
			<a class="stlh-btn" href="<?php echo esc_url( stlh_soft_admin_url( [ 'edit' => 'new' ] ) ); ?>">+ محصولِ تازه</a>
		</div></section>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="stlh_soft_opt"><?php wp_nonce_field( 'stlh_soft' ); ?>
			<?php
			echo stlh_soft_card_open( 'نمایش و صفحه‌ی فهرست', 'صفحه‌ی stland.ir/software/' ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
				. stlh_soft_input( 'live', [ 'این بخش برای مشتری باز باشد', 'check' ], stlh_soft_opt( 'live' ) )
				. stlh_soft_input( 'menu', [ 'در منوی بالای سایت بیاید (فقط وقتی بخش باز است)', 'check' ], stlh_soft_opt( 'menu' ) )
				. stlh_soft_input( 'title', [ 'عنوانِ صفحه', 'text' ], stlh_soft_opt( 'title' ) )
				. stlh_soft_input( 'intro', [ 'متنِ زیرِ عنوان', 'area' ], stlh_soft_opt( 'intro' ) )
				. stlh_soft_input( 'seo_t', [ 'عنوان در گوگل', 'text', 'خالی = همان عنوانِ صفحه' ], stlh_soft_opt( 'seo_t' ) )
				. stlh_soft_input( 'seo_d', [ 'توضیح در گوگل', 'area', 'خالی = همان متنِ زیرِ عنوان' ], stlh_soft_opt( 'seo_d' ) )
				. '<button class="stlh-btn is-save">ذخیره‌ی این بخش</button></div></section>';
			?>
		</form>
	</div>
	<?php
}

function stlh_soft_admin_edit( int $id, int $parent ): void {
	$p = $id ? get_post( $id ) : null;
	if ( $id && ( ! $p || STLH_SOFT !== $p->post_type || 'trash' === $p->post_status ) ) {
		echo '<div class="wrap" dir="rtl"><p>این مورد پیدا نشد. <a href="' . esc_url( stlh_soft_admin_url() ) . '">برگشت به فهرست</a></p></div>';
		return;
	}
	$parent = $p ? (int) $p->post_parent : $parent;
	$par    = $parent ? get_post( $parent ) : null;
	$d      = $p ? stlh_soft_data( $p->ID ) : stlh_soft_blank();
	$what   = $par ? 'افزودنی' : 'محصول';
	$card   = static function ( string $k ) use ( $d ): string {
		[ $t, $desc, $add ] = stlh_soft_fields()[ $k ];
		$rows = '';
		foreach ( array_values( $d[ $k ] ) as $i => $r ) {
			$rows .= stlh_soft_row( $k, (string) $i, (array) $r );
		}
		return stlh_soft_card_open( $t, $desc ) . '<div class="stlh-sf-rows" data-next="' . count( $d[ $k ] ) . '">' . $rows . '</div><button type="button" class="stlh-btn stlh-btn--sm" data-add>+ ' . esc_html( $add ) . '</button><template>' . stlh_soft_row( $k, '__i__', [] ) . '</template></div></section>';
	};
	$shots = implode( '', array_map( static fn( $i ) => '<span class="stlh-sf-shot" data-id="' . (int) $i . '">' . wp_get_attachment_image( (int) $i, 'thumbnail' ) . '<button type="button" aria-label="برداشتن">✕</button></span>', $d['shots'] ) );
	?>
	<form class="wrap stlh-app stlh-sf" dir="rtl" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-edit data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'stlh_soft' ) ); ?>">
		<input type="hidden" name="action" value="stlh_soft_save"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><input type="hidden" name="parent" value="<?php echo (int) $parent; ?>"><?php wp_nonce_field( 'stlh_soft' ); ?>
		<div class="stlh-bar">
			<a class="stlh-bar-back" href="<?php echo esc_url( stlh_soft_admin_url() ); ?>" aria-label="برگشت به فهرست"><span class="dashicons dashicons-arrow-right-alt2"></span></a>
			<b class="stlh-bar-t"><?php echo esc_html( $p ? $p->post_title : $what . 'ِ تازه' ); ?></b>
			<span class="stlh-state" role="status"></span>
			<?php if ( $p ) : ?><a class="stlh-btn" style="margin-inline-start:auto" href="<?php echo esc_url( add_query_arg( 'stlh_pv', stlh_soft_opt( 'pv' ), home_url( '/software/' . $p->post_name . '/' ) ) ); ?>" target="_blank" rel="noopener">دیدنِ صفحه</a><?php endif; ?>
			<button class="stlh-btn stlh-btn--main"<?php echo $p ? '' : ' style="margin-inline-start:auto"'; ?>>ذخیره</button>
		</div>
		<?php
		stlh_soft_notice();
		// phpcs:disable WordPress.Security.EscapeOutput -- همه در سازنده‌ها escape شده‌اند
		echo stlh_soft_card_open( 'معرفی', $par ? 'افزودنیِ «' . $par->post_title . '»' : '' )
			. stlh_soft_input( 'on', [ 'روشن (خاموش = پیش‌نویس، فقط شما می‌بینید)', 'check' ], $p && 'publish' === $p->post_status ? '1' : '' )
			. stlh_soft_input( 'title', [ 'نام', 'text' ], $p->post_title ?? '' )
			. stlh_soft_input( 'tagline', [ 'یک جمله زیرِ نام', 'text' ], $d['tagline'] )
			. stlh_soft_input( 'body', [ 'متنِ معرفی', 'area', 'بینِ بندها یک خطِ خالی بگذارید' ], $p->post_content ?? '' )
			. stlh_soft_input( 'icon', [ 'آیکن یا لوگو (مربع)', 'image' ], $p ? (int) get_post_thumbnail_id( $p ) : 0 )
			. '<div class="stlh-sf-f is-shots"><span class="stlh-sf-l">تصویرهای برنامه</span><input type="hidden" name="shots" value="' . esc_attr( implode( ',', $d['shots'] ) ) . '"><div class="stlh-sf-shots">' . $shots . '</div><button type="button" class="stlh-btn stlh-btn--sm" data-shots>+ تصویر</button></div>'
			. '</div></section>'
			. stlh_soft_card_open( 'قیمت و نسخه', 'قیمتِ دانلودِ پولی در «دانلودها» است.' )
			. '<div class="stlh-sf-when">'
			. stlh_soft_input( 'price_src', [ 'قیمت از کجا', 'seg', [ 'manual' => 'خودم می‌نویسم', 'remote' => 'از حساب‌لند خوانده شود' ] ], $d['price_src'] )
			. stlh_soft_input( 'price', [ 'قیمت', 'text', 'رایگان، یا «ماهی ۱۰۰ هزار تومان»', 'price_src=manual' ], $d['price'] )
			. stlh_soft_input( 'price_url', [ 'نشانیِ عمومیِ قیمت در حساب‌لند', 'url', 'https://', 'price_src=remote' ], $d['price_url'] )
			. ( 'remote' === $d['price_src'] ? '<p class="stlh-sf-msg">' . esc_html( 'الان روی صفحه: ' . stlh_soft_price_text( $d ) ) . '</p>' : '' )
			. '</div>'
			. stlh_soft_input( 'price_n', [ 'توضیحِ کنارِ قیمت', 'text' ], $d['price_n'] )
			. stlh_soft_input( 'ver', [ 'نسخه‌ی فعلی', 'text' ], $d['ver'] )
			. stlh_soft_input( 'badge', [ 'برچسب', 'text', 'مثلاً: تازه' ], $d['badge'] )
			. '</div></section>'
			. $card( 'buttons' ) . $card( 'downs' ) . $card( 'feats' ) . $card( 'steps' ) . $card( 'log' ) . $card( 'faq' )
			. stlh_soft_card_open( 'نشانی و گوگل' )
			. stlh_soft_input( 'slug', [ 'نشانی: stland.ir/software/…/', 'text', 'خالی = از روی نام' ], rawurldecode( $p->post_name ?? '' ) )
			. stlh_soft_input( 'seo_t', [ 'عنوان در گوگل', 'text', 'خالی = همان نام' ], $p ? get_post_meta( $p->ID, '_stlh_soft_seo_t', true ) : '' )
			. stlh_soft_input( 'seo_d', [ 'توضیح در گوگل', 'area', 'خالی = همان جمله‌ی زیرِ نام' ], $p ? get_post_meta( $p->ID, '_stlh_soft_seo_d', true ) : '' )
			. '</div></section>';
		if ( $p ) {
			echo '<p><a class="button-link-delete" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=stlh_soft_del&id=' . $p->ID ), 'stlh_soft_del_' . $p->ID ) ) . '" data-confirm="«' . esc_attr( $p->post_title ) . '»' . ( $par ? '' : ' و افزودنی‌هایش' ) . ' به زباله‌دان برود؟">حذفِ این ' . $what . '</a></p>';
		}
		// phpcs:enable
		?>
	</form>
	<?php
}
