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
		[ 'dashicons-clock', 'تایمرِ تخفیف', 'تاریخِ پایانِ حراجِ هر محصول.', admin_url( 'admin.php?page=stlh-sale-timer' ), null, 'manage_woocommerce' ],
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
	?>
	<style>
		.stlh-hub{max-width:1100px;margin:20px auto 40px;padding:0 12px;color:#1f2430}
		.stlh-hub *{box-sizing:border-box}
		.stlh-hub h1{font-size:24px;font-weight:800;margin:0 0 4px}
		.stlh-hub-sub{color:#646970;margin:0 0 20px}
		.stlh-hub-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(165px,1fr));gap:14px}
		.stlh-hub-card{position:relative;display:flex;flex-direction:column;gap:6px;background:#fff;border:1px solid #e2e4e7;border-radius:14px;padding:16px;text-decoration:none;color:inherit;transition:box-shadow .15s,transform .15s}
		.stlh-hub-card:hover,.stlh-hub-card:focus{box-shadow:0 8px 24px rgba(0,0,0,.08);transform:translateY(-2px);color:inherit}
		.stlh-hub-card .dashicons{width:40px;height:40px;font-size:24px;line-height:40px;text-align:center;border-radius:10px;background:#eef4ff;color:#2563eb}
		.stlh-hub-card b{font-size:15px}
		.stlh-hub-card span.d{font-size:12.5px;color:#646970;line-height:1.7}
		.stlh-hub-n{position:absolute;inset-block-start:14px;inset-inline-end:14px;min-width:30px;padding:2px 9px;border-radius:999px;background:#f0f0f1;font-weight:800;font-size:13px;text-align:center}
		.stlh-hub-n.on{background:#ef394e;color:#fff}
		.stlh-hub-sec{margin:28px 0 10px;font-size:16px;font-weight:800}
		.stlh-hub-box{background:#fff;border:1px solid #e2e4e7;border-radius:14px;padding:16px}
		.stlh-hub-links{display:flex;flex-wrap:wrap;gap:8px}
		.stlh-hub-links a{display:inline-block;padding:7px 14px;border-radius:999px;background:#f6f7f7;border:1px solid #e2e4e7;text-decoration:none}
		.stlh-hub-upd{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
		.stlh-hub-upd .button{min-height:36px}
	</style>
	<div class="wrap stlh-hub" dir="rtl">
		<h1>استوک لند</h1>
		<p class="stlh-hub-sub">همه‌ی بخش‌های فروشگاه در یک جا. عددِ هر کارت تعدادِ موردهاست؛ قرمز یعنی منتظرِ کارِ شما.</p>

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

		<?php if ( $upd && current_user_can( 'update_plugins' ) ) :
			$last = (array) get_option( 'stlu_auto_last', [] );
			$when = (string) ( $last['at'] ?? $last['checked'] ?? '' ); ?>
			<h2 class="stlh-hub-sec">به‌روزرسانی</h2>
			<div class="stlh-hub-box stlh-hub-upd">
				<div>
					نسخه‌ی صفحه‌ی اصلی: <b dir="ltr"><?php echo esc_html( stlh_fa( STLH_VER ) ); ?></b>
					<?php if ( '' !== $when ) : ?>
						<br><span style="color:#646970;font-size:12.5px">آخرین بررسی: <?php echo esc_html( stlh_fa( (string) wp_date( 'Y/m/d H:i', (int) strtotime( $when ) ) ) ); ?></span>
					<?php endif; ?>
				</div>
				<div style="display:flex;gap:8px;flex-wrap:wrap">
					<?php if ( function_exists( 'stlu_action_url' ) ) : ?>
						<a class="button button-primary" href="<?php echo esc_url( stlu_action_url( 'now' ) ); ?>">به‌روزرسانی الان</a>
					<?php endif; ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=stland-updater' ) ); ?>">جزئیات و تنظیمات</a>
				</div>
			</div>
		<?php endif; ?>

		<h2 class="stlh-hub-sec">پیوندهای سریع</h2>
		<div class="stlh-hub-box stlh-hub-links">
			<?php foreach ( $links as [ $t, $u ] ) : ?>
				<a href="<?php echo esc_url( $u ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $t ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}
