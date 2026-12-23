<?php
/**
 * دانلودِ پولیِ «نرم‌افزارها» — با خودِ ووکامرس و همان درگاه‌های سایت؛ درگاه یا سیستمِ پرداختِ دومی ساخته نمی‌شود.
 *
 * هر ردیفِ دانلودِ «پولی» یک محصولِ مجازی و دانلودیِ ووکامرس دارد (متای `_stlh_soft` = [نوشته، ردیف]) که با ذخیره‌ی صفحه ساخته و به‌روز
 * می‌شود. وضعیتش **خصوصی** است: در فروشگاه، جست‌وجو، نقشه‌ی سایت، ترب و فهرستِ محصولاتِ Novo نمی‌آید و فقط از دکمه‌ی همین صفحه خریدنی است.
 * استثنای مالکیتِ داده: قیمتِ این محصول‌های پنهان مالِ سایت است، نه حسابداری (صاحب فروشگاه، ۲ دی ۱۴۰۵).
 *
 *   • پیوندِ دانلود همان پیوندِ اختصاصیِ ووکامرس است (سفارش + کلید + ایمیل) — بعد از پرداخت در «سفارش دریافت شد»، «حساب من» و ایمیل.
 *   • با گذاشتنِ فایلِ تازه، شناسه‌ی دانلود همان می‌ماند، پس خریدارِ قبلی هم نسخه‌ی تازه را می‌گیرد.
 *   • ردیفی که رایگان، «به‌زودی» یا پاک شد دیگر خریدنی نیست، ولی محصولش می‌ماند تا پیوندِ خریدارانِ قبلی کار کند.
 *   • ⛔ این سرور nginx است و `.htaccess`ِ پوشه‌ی `woocommerce_uploads` اثر ندارد؛ فایلِ پولی در پوشه‌ای با نامِ تصادفی می‌نشیند (`stlh_soft_place`).
 */
defined( 'ABSPATH' ) || exit;

/** پوشه‌ی فایل: رایگان عمومی، پولی زیرِ پوشه‌ی دانلودِ ووکامرس با نامِ حدس‌نزدنی — [مسیر، نشانی] */
function stlh_soft_dir( bool $paid ): array {
	$u   = wp_upload_dir();
	$sub = ( $paid ? '/woocommerce_uploads/stlh/' : '/stlh-software/' ) . strtolower( wp_generate_password( $paid ? 32 : 10, false ) );
	wp_mkdir_p( $u['basedir'] . $sub );
	foreach ( [ dirname( $u['basedir'] . $sub ), $u['basedir'] . $sub ] as $d ) {
		is_file( $d . '/index.html' ) || file_put_contents( $d . '/index.html', '' );
	}
	return [ $u['basedir'] . $sub, $u['baseurl'] . $sub ];
}

/** مسیرِ محلیِ فایلی که خودمان بارگذاری کرده‌ایم ('' = مالِ ما نیست) */
function stlh_soft_path( string $url ): string {
	$u = wp_upload_dir();
	foreach ( [ '/woocommerce_uploads/stlh/', '/stlh-software/' ] as $sub ) {
		if ( str_starts_with( $url, $u['baseurl'] . $sub ) ) {
			$rel = rawurldecode( substr( $url, strlen( $u['baseurl'] ) ) );
			return str_contains( $rel, '..' ) ? '' : $u['basedir'] . $rel;
		}
	}
	return '';
}

/** با عوض شدنِ رایگان/پولی فایل به پوشه‌ی درستش می‌رود (نشانیِ قبلی دیگر کار نمی‌کند) */
function stlh_soft_place( string $url, bool $paid ): string {
	$path = stlh_soft_path( $url );
	if ( '' === $path || ! is_file( $path ) || str_contains( $url, '/woocommerce_uploads/' ) === $paid ) {
		return $url;
	}
	[ $dir, $base ] = stlh_soft_dir( $paid );
	return rename( $path, $dir . '/' . basename( $path ) ) ? $base . '/' . rawurlencode( basename( $path ) ) : $url;
}

/** تومان ← واحدِ فروشگاه (عکسِ `stlh_pg_toman`) */
function stlh_soft_price( int $toman ): string {
	$one = stlh_pg_toman( 1.0 );
	return wc_format_decimal( $one > 0 ? $toman / $one : $toman );
}

/** محصولِ ووکامرسِ هر ردیفِ پولی را می‌سازد یا به‌روز می‌کند؛ ردیف‌ها با شناسه‌ی محصول برمی‌گردند. خطاها در `$err`. */
function stlh_soft_wc_sync( WP_Post $post, array $downs, array &$err = [] ): array {
	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		return $downs;
	}
	foreach ( $downs as $i => $r ) {
		$src  = stlh_soft_src( $r );
		$id   = (int) $r['wc'];
		$old  = $id ? wc_get_product( $id ) : null;
		$old  = $old && 'trash' !== $old->get_status() && (array) $old->get_meta( STLH_SOFT_META ) === [ $post->ID, $r['id'] ] ? $old : null;
		$paid = 'paid' === $r['mode'] && (int) $r['price'] > 0 && '' !== $src;
		$downs[ $i ]['wc'] = $old ? $old->get_id() : 0;
		if ( ! $old && ! $paid ) {
			continue;
		}
		try {
			$p = $old ?: new WC_Product_Simple();
			$p->set_name( $post->post_title . ( '' !== $r['label'] ? ' — ' . $r['label'] : '' ) );
			$p->set_status( 'private' );
			$p->set_catalog_visibility( 'hidden' );
			$p->set_virtual( true );
			$p->set_downloadable( true );
			$p->set_sold_individually( true );
			$p->set_reviews_allowed( false );
			$p->set_image_id( (int) get_post_thumbnail_id( $post ) );
			$p->update_meta_data( STLH_SOFT_META, [ $post->ID, $r['id'] ] );
			if ( $paid ) {
				$p->set_regular_price( stlh_soft_price( (int) $r['price'] ) );
			}
			if ( '' !== $src ) {
				$dl = new WC_Product_Download();
				$dl->set_id( 'stlh-' . $r['id'] ); // ثابت: مجوزِ خریدارانِ قبلی به نسخه‌ی تازه هم می‌رسد
				$dl->set_name( $r['label'] ?: $post->post_title );
				$dl->set_file( $src );
				$p->set_downloads( [ $dl ] );
			}
			$downs[ $i ]['wc'] = (int) $p->save();
		} catch ( Throwable $e ) {
			$err[] = ( $r['label'] ?: $post->post_title ) . ': ' . $e->getMessage();
		}
	}
	return $downs;
}

// ووکامرس فقط پسوندهای رسانه‌ایِ وردپرس را فایلِ دانلود می‌داند؛ apk و exe و … را هم بپذیرد
add_filter( 'woocommerce_downloadable_file_allowed_mime_types', static function ( $m ) {
	return (array) $m + [
		'apk' => 'application/vnd.android.package-archive',
		'exe' => 'application/x-msdownload',
		'msi' => 'application/x-msi',
		'dmg' => 'application/x-apple-diskimage',
		'pkg' => 'application/x-newton-compatible-pkg',
		'ipa' => 'application/x-ios-app',
		'deb' => 'application/vnd.debian.binary-package',
	];
} );

/** ردیفِ دانلودِ یک محصولِ ووکامرس، یا null اگر مالِ این بخش نیست: [نوشته، ردیف|null] */
function stlh_soft_of_product( $product ): ?array {
	$m = $product instanceof WC_Product && 'private' === $product->get_status() ? (array) $product->get_meta( STLH_SOFT_META ) : [];
	if ( count( $m ) < 2 ) {
		return null;
	}
	$post = get_post( (int) $m[0] );
	if ( ! $post instanceof WP_Post || STLH_SOFT !== $post->post_type ) {
		return null;
	}
	foreach ( stlh_soft_data( $post->ID )['downs'] as $r ) {
		if ( $r['id'] === $m[1] && (int) $r['wc'] === $product->get_id() ) {
			return [ $post, $r ];
		}
	}
	return [ $post, null ];
}

// خصوصی است ولی از همین صفحه خریدنی — فقط وقتی ردیفش هنوز «پولی» و صفحه‌اش باز است (مدیر برای آزمایش همیشه)
add_filter( 'woocommerce_is_purchasable', static function ( $ok, $product ) {
	$s = stlh_soft_of_product( $product );
	if ( ! $s ) {
		return $ok;
	}
	return null !== $s[1] && 'paid' === stlh_soft_mode( $s[1] ) && ( stlh_soft_public( $s[0] ) || current_user_can( 'manage_options' ) );
}, 99, 2 );

// محصولِ پنهان صفحه‌ی خودش را ندارد؛ هر پیوندی به آن (سبد، حساب) به صفحه‌ی نرم‌افزار برود
add_filter( 'post_type_link', static function ( $url, $post ) {
	if ( ! $post instanceof WP_Post || 'product' !== $post->post_type || 'private' !== $post->post_status ) {
		return $url;
	}
	$m = (array) get_post_meta( $post->ID, STLH_SOFT_META, true );
	$s = count( $m ) > 1 ? get_post( (int) $m[0] ) : null;
	return $s ? home_url( '/software/' . $s->post_name . '/' ) : $url;
}, 20, 2 );

// Novo کالای فروشگاه را از این فهرست می‌خواند؛ دانلودها کالا نیستند
add_filter( 'woocommerce_rest_product_object_query', static function ( $args ) {
	$args['meta_query'][] = [ 'key' => STLH_SOFT_META, 'compare' => 'NOT EXISTS' ]; // phpcs:ignore WordPress.DB.SlowDBQuery
	return $args;
} );

/* دکمه‌ی «خرید و دانلود»: به سبد و مستقیم به پرداخت */
add_action( 'template_redirect', static function (): void {
	if ( empty( $_POST['stlh_soft_buy'] ) || ! is_singular( STLH_SOFT ) || ! function_exists( 'WC' ) || ! WC()->cart ) { // phpcs:ignore WordPress.Security.NonceVerification -- صفحه در حافظه‌ی موقت است؛ همان افزودن به سبد
		return;
	}
	$id   = sanitize_key( wp_unslash( $_POST['stlh_soft_buy'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$post = get_queried_object();
	foreach ( stlh_soft_data( $post->ID )['downs'] as $r ) {
		if ( $r['id'] !== $id || 'paid' !== stlh_soft_mode( $r ) ) {
			continue;
		}
		$key = WC()->cart->generate_cart_id( (int) $r['wc'] );
		if ( WC()->cart->find_product_in_cart( $key ) || WC()->cart->add_to_cart( (int) $r['wc'] ) ) {
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}
	}
	wp_safe_redirect( add_query_arg( 'soft_err', '1', stlh_soft_url( $post ) ) . '#download' );
	exit;
}, 5 );

/** سبد فقط نرم‌افزار است؟ */
function stlh_soft_only_cart(): bool {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
		return false;
	}
	foreach ( WC()->cart->get_cart() as $it ) {
		if ( ! stlh_soft_of_product( $it['data'] ?? null ) ) {
			return false;
		}
	}
	return true;
}

// برای فایلِ دانلودی نشانیِ پستی لازم نیست
add_filter( 'woocommerce_checkout_fields', static function ( $f ) {
	if ( is_array( $f ) && stlh_soft_only_cart() ) {
		foreach ( [ 'address_1', 'address_2', 'city', 'state', 'postcode' ] as $k ) {
			if ( isset( $f['billing'][ 'billing_' . $k ] ) ) {
				$f['billing'][ 'billing_' . $k ]['required'] = false;
			}
		}
	}
	return $f;
}, 9999 );

/* ───── پیوندِ دانلودِ خریدار ───── */

function stlh_soft_order_box( $order ): string {
	if ( ! $order instanceof WC_Order ) {
		return '';
	}
	$mine = [];
	foreach ( $order->get_items() as $it ) {
		if ( stlh_soft_of_product( $it->get_product() ) ) {
			$mine[ (int) $it->get_product_id() ] = $it->get_name();
		}
	}
	if ( ! $mine || $order->has_status( [ 'failed', 'cancelled', 'refunded' ] ) ) {
		return '';
	}
	$rows = '';
	if ( $order->is_download_permitted() ) {
		foreach ( $order->get_downloadable_items() as $d ) {
			if ( isset( $mine[ (int) $d['product_id'] ] ) ) {
				$rows .= '<a href="' . esc_url( $d['download_url'] ) . '" style="display:flex;align-items:center;justify-content:center;min-height:48px;margin-top:8px;padding:0 16px;border-radius:12px;background:#16a34a;color:#fff;font-weight:800;text-decoration:none">' . esc_html( stlh_label( 'soft_get' ) . ': ' . $mine[ (int) $d['product_id'] ] ) . '</a>';
			}
		}
	}
	return '<div class="stlh-soft-order" dir="rtl" style="margin:0 0 16px;padding:16px;border:1.5px solid #16a34a;border-radius:16px;background:#f0fdf4;line-height:1.9;color:#14532d">'
		. '<b style="font-size:16px">' . esc_html( stlh_label( $rows ? 'soft_ready' : 'soft_wait' ) ) . '</b>' . $rows . '</div>';
}
add_action( 'woocommerce_before_thankyou', static function ( $id ): void {
	echo stlh_soft_order_box( wc_get_order( $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
}, 2 );
add_action( 'woocommerce_view_order', static function ( $id ): void {
	$o = wc_get_order( $id );
	if ( $o instanceof WC_Order && (int) $o->get_customer_id() === get_current_user_id() ) {
		echo stlh_soft_order_box( $o ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
	}
}, 2 );
