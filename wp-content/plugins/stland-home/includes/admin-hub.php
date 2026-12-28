<?php
/**
 * «مرکز استوک لند» — یک منوی واحد در پیشخوان (صاحب فروشگاه، ۸ آذر ۱۴۰۵: «همه در یک لاین، بروزرسانی هم همین‌جا»).
 *
 * تنظیماتِ صفحه‌ی اصلی، درخواست‌های فروش/معاوضه، منتظرانِ گوشی، شناسنامه‌های سلامت، تایمرِ تخفیف و به‌روزرسانی
 * (اگر افزونه‌ی `stland-updater` فعال باشد) همه زیرِ همین منو می‌نشینند؛ پیشخوانِ آن شمارش‌ها و دکمه‌ی
 * «به‌روزرسانی الان» را یک‌جا نشان می‌دهد. فقط جای منوها عوض شده — هیچ داده‌ای جابه‌جا نمی‌شود.
 */
defined( 'ABSPATH' ) || exit;

const STLH_HUB = 'stland-hub';

add_action( 'admin_menu', static function (): void {
	add_menu_page( 'مرکز استوک لند', 'استوک لند', 'manage_woocommerce', STLH_HUB, 'stlh_hub_page', 'dashicons-store', 3 );
	add_submenu_page( STLH_HUB, 'پیشخوانِ استوک لند', 'پیشخوان', 'manage_woocommerce', STLH_HUB, 'stlh_hub_page' );
}, 9 );

/** شمارشِ «تازه»ها برای کارت‌ها و حبابِ منو (سبک: فقط wp_count_posts) */
function stlh_hub_counts(): array {
	$n = static fn( string $pt, string $st ): int => post_type_exists( $pt ) ? (int) ( wp_count_posts( $pt )->{$st} ?? 0 ) : 0;
	$wait_open = 0;
	if ( post_type_exists( STLH_WAIT_PT ) ) {
		$wait_open = count( get_posts( [
			'post_type'   => STLH_WAIT_PT,
			'post_status' => 'publish',
			'numberposts' => 500,
			'fields'      => 'ids',
			'meta_query'  => [ [ 'key' => 'stlh_notified', 'compare' => 'NOT EXISTS' ] ],
		] ) );
	}
	return [
		'leads'   => $n( STLH_IPT_LEAD_PT, 'publish' ),
		'trade'   => $n( STLH_TRADEIN_PT, 'private' ),
		'wait'    => $wait_open,
		'health'  => $n( STLH_IPT_HR_PT, 'publish' ),
	];
}

function stlh_hub_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$c   = stlh_hub_counts();
	$upd = function_exists( 'stlu_manifest' );
	$cards = [
		[ 'dashicons-admin-home', 'تنظیماتِ صفحه‌ی اصلی', 'بنر، ردیف‌ها، متن‌ها، تماس و سرعت — دسته‌بندی‌شده در زبانه‌ها.', admin_url( 'admin.php?page=stland-home' ), null, 'manage_options' ],
		[ 'dashicons-smartphone', 'درخواست‌های فروشِ آیفون', 'کسانی که بعد از کارشناسیِ قیمت «می‌خواهم بفروشم» زده‌اند.', admin_url( 'edit.php?post_type=' . STLH_IPT_LEAD_PT ), $c['leads'], 'manage_woocommerce' ],
		[ 'dashicons-update', 'فروش و معاوضه', 'فرم‌های «گوشیِ قبلی‌ات را چند می‌خریم؟».', admin_url( 'edit.php?post_type=' . STLH_TRADEIN_PT ), $c['trade'], 'manage_woocommerce' ],
		[ 'dashicons-bell', 'منتظرانِ گوشی', 'درخواست‌های «خبرم کن» که هنوز پیامک نگرفته‌اند.', admin_url( 'edit.php?post_type=' . STLH_WAIT_PT ), $c['wait'], 'manage_woocommerce' ],
		[ 'dashicons-shield', 'شناسنامه‌های سلامت', 'گزارش‌های تستِ «سلامت آیفون» با کدِ SL.', admin_url( 'edit.php?post_type=' . STLH_IPT_HR_PT ), $c['health'], 'manage_woocommerce' ],
		[ 'dashicons-bank', 'واسطه‌ی سامان', 'رساندنِ درگاهِ سامان از راهِ هاستِ ایران.', admin_url( 'admin.php?page=stlh-sep-relay' ), null, 'manage_options' ],
		[ 'dashicons-email', 'ایمیلِ سایت', 'فرستادنِ ایمیلِ سفارش‌ها و خبرها از صندوقِ info.', admin_url( 'admin.php?page=stlh-mail' ), null, 'manage_options' ],
		[ 'dashicons-clock', 'تایمرِ تخفیف', 'تاریخِ پایانِ حراجِ هر محصول.', admin_url( 'admin.php?page=stlh-sale-timer' ), null, 'manage_woocommerce' ],
		[ 'dashicons-download', 'نرم‌افزارها', 'صفحه‌های /software/: معرفی، دانلودِ رایگان و پولی، راه‌اندازی و نسخه‌ها.', admin_url( 'admin.php?page=stland-software' ), null, 'manage_options' ],
	];
	$links = [];
	foreach ( [ 'price' => 'کارشناسی قیمت', 'health' => 'سلامت آیفون', 'compare' => 'مقایسه دو آیفون' ] as $k => $t ) {
		if ( function_exists( 'stlh_ipt_url' ) && defined( 'STLH_IPT_PAGES' ) && isset( STLH_IPT_PAGES[ $k ] ) ) {
			$links[] = [ $t, stlh_ipt_url( $k ) ];
		}
	}
	if ( function_exists( 'stlh_wheel_url' ) ) {
		$links[] = [ 'گردونه شانس', stlh_wheel_url() ];
	}
	$links[] = [ 'صفحه‌ی اصلیِ سایت', home_url( '/' ) ];
	$wc    = function_exists( 'wc_orders_count' );
	// بی «جدولِ جدای سفارش‌ها» نشانیِ wc-orders فقط یک تغییرِ مسیرِ اضافه بود (~۱٫۷ ثانیه)
	$hpos  = 'yes' === get_option( 'woocommerce_custom_orders_table_enabled' );
	$link  = static fn( string $st ): string => admin_url( $hpos ? 'admin.php?page=wc-orders&status=' . $st : 'edit.php?post_type=shop_order&post_status=' . $st );
	$kpis  = [];
	if ( $wc ) {
		$bank = (int) wc_orders_count( 'bank-sent' );
		$kpis = [
			[ (int) wc_orders_count( 'processing' ), 'سفارشِ آماده‌ی ارسال', $link( 'wc-processing' ), true ],
			[ $bank, 'واریزِ منتظرِ تأیید', $link( 'wc-bank-sent' ), true ],
			[ (int) wc_orders_count( 'on-hold' ), 'در انتظارِ بررسی', $link( 'wc-on-hold' ), true ],
		];
	}
	$kpis[] = [ $c['wait'], 'منتظرِ خبرِ گوشی', admin_url( 'edit.php?post_type=' . STLH_WAIT_PT ), false ];
	$times  = function_exists( 'stlh_perf_admin_times' ) ? stlh_perf_admin_times() : [];
	$pages  = function_exists( 'stlh_pc_dir' ) ? count( (array) glob( stlh_pc_dir() . '/*.html' ) ) : 0;
	?>
	<div class="wrap stlh-hub" dir="rtl">
		<div class="stlh-hub-h">
			<div><h1>استوک لند</h1><p class="stlh-hub-sub">همه‌ی بخش‌های فروشگاه در یک جا</p></div>
			<a class="stlh-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-external" aria-hidden="true"></span>دیدنِ سایت</a>
		</div>
		<?php if ( 'ok' === sanitize_key( $_GET['stlh_purged'] ?? '' ) ) : ?>
			<div class="notice notice-success is-dismissible"><p>صفحه‌های آماده پاک شد؛ سایت خودش تا چند دقیقه از نو می‌سازدشان.</p></div>
		<?php endif; ?>

		<div class="stlh-kpis">
			<?php foreach ( $kpis as [ $num, $t, $u, $hot ] ) : ?>
				<a class="stlh-kpi<?php echo $hot && $num ? ' is-hot' : ''; ?>" href="<?php echo esc_url( $u ); ?>"><b><?php echo esc_html( stlh_fa( (string) $num ) ); ?></b><span><?php echo esc_html( $t ); ?></span></a>
			<?php endforeach; ?>
		</div>

		<h2 class="stlh-hub-sec">بخش‌ها</h2>
		<div class="stlh-hub-grid">
			<?php foreach ( $cards as [ $icon, $title, $desc, $url, $num, $cap ] ) :
				if ( ! current_user_can( $cap ) ) {
					continue;
				} ?>
				<a class="stlh-hub-card" href="<?php echo esc_url( $url ); ?>">
					<span class="dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
					<b><?php echo esc_html( $title ); ?></b>
					<span class="d"><?php echo esc_html( $desc ); ?></span>
					<?php if ( null !== $num ) : ?>
						<span class="stlh-hub-n<?php echo ( $num && 'dashicons-bell' === $icon ) ? ' on' : ''; ?>"><?php echo esc_html( stlh_fa( (string) $num ) ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>

		<?php if ( current_user_can( 'manage_options' ) ) :
			$last = (array) get_option( 'stlu_auto_last', [] );
			$when = (string) ( $last['checked'] ?? $last['at'] ?? '' ); ?>
			<h2 class="stlh-hub-sec">وضعیتِ سایت</h2>
			<div class="stlh-hub-box">
				<div>
					<?php echo esc_html( stlh_fa( (string) $pages ) ); ?> صفحه‌ی آماده برای مشتری
					<?php if ( ! empty( $times['n'] ) ) : ?><br>میانگینِ باز شدنِ پیشخوان: <?php echo esc_html( stlh_fa( number_format( $times['avg_ms'] / 1000, 1 ) ) ); ?> ثانیه<?php endif; ?>
					<br>نسخه‌ی <bdi dir="ltr"><?php echo esc_html( stlh_fa( STLH_VER ) ); ?></bdi><?php echo '' !== $when ? '، آخرین بررسی ' . esc_html( stlh_jalali( (int) strtotime( $when ) ) . '، ' . stlh_fa( (string) wp_date( 'H:i', (int) strtotime( $when ) ) ) ) : ''; ?>
				</div>
				<a class="stlh-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=stlh_purge' ), 'stlh_purge' ) ); ?>">تازه کردنِ صفحه‌های سایت</a>
				<?php if ( $upd && function_exists( 'stlu_action_url' ) && current_user_can( 'update_plugins' ) ) : ?>
					<a class="stlh-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=stland-updater' ) ); ?>">جزئیاتِ به‌روزرسانی</a>
					<a class="stlh-btn stlh-btn--main" href="<?php echo esc_url( stlu_action_url( 'now' ) ); ?>">به‌روزرسانی الان</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<h2 class="stlh-hub-sec">پیوندهای سریع</h2>
		<div class="stlh-hub-box">
			<?php foreach ( $links as [ $t, $u ] ) : ?>
				<a class="stlh-btn stlh-btn--sm" href="<?php echo esc_url( $u ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $t ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
	if ( 'toplevel_page_' . STLH_HUB === $hook ) {
		wp_enqueue_style( 'stlh-admin', STLH_URL . 'assets/css/admin.css', [], STLH_VER );
	}
} );

/* «تازه کردنِ صفحه‌های سایت»: همان پاک‌سازیِ بعد از به‌روزرسانی؛ گرم‌کردنِ خودکار دوباره می‌سازدشان */
add_action( 'admin_post_stlh_purge', static function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'forbidden', 403 );
	}
	check_admin_referer( 'stlh_purge' );
	stlh_cache_flush();
	stlh_pc_purge();
	do_action( 'litespeed_purge_all' );
	wp_safe_redirect( admin_url( 'admin.php?page=' . STLH_HUB . '&stlh_purged=ok' ) );
	exit;
} );
