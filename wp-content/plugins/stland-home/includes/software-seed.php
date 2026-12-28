<?php
/**
 * متنِ اولیه‌ی «نرم‌افزارها» — پیش‌نویس، تا صاحب فروشگاه ببیند و تأیید کند (۲ دی ۱۴۰۵).
 *
 * یک بار برای هر `STLH_SOFT_SEED_REV` نوشته می‌شود و همیشه `draft`. موردی که یک بار در «استوک لند ← نرم‌افزارها» ذخیره شده
 * (`_stlh_soft_touched`) یا به زباله‌دان رفته، دیگر هرگز از این‌جا عوض نمی‌شود.
 * ⛔ فقط چیزی که صاحب فروشگاه گفته یا در خودِ برنامه دیده شده؛ امکان، قیمت و تجربه‌ی ساختگی نه.
 */
defined( 'ABSPATH' ) || exit;

const STLH_SOFT_SEED_REV = 4;
/** نشانی‌هایی که صاحب فروشگاه داد (۳ دی ۱۴۰۵) */
const STLH_SOFT_PLANS_URL    = 'https://hesab.stland.ir/store-plans.php';
const STLH_SOFT_REGISTER_URL = 'https://hesab.stland.ir/store/register.php';

function stlh_soft_seed_defs(): array {
	return [
		// منبع: صفحه‌های ورود و ثبت‌نامِ hesab.stland.ir و متن‌های داخلِ خودِ برنامه‌ی اندروید (نسخه‌ی ۲.۳)
		'hesabland' => [
			'title'   => 'حساب‌لند شخصی',
			'slug'    => 'hesabland',
			'icon'    => 'hesabland.webp',
			'tagline' => 'دفتر ساده‌ی درآمد و هزینه، با ثبت خودکار پیامک بانک در اندروید',
			'body'    => "حساب‌لند شخصی دفتر مالی خودتان است: درآمد و هزینه را در آن ثبت می‌کنید و از مرورگر یا برنامه‌ی اندروید به آن سر می‌زنید.\n\nدر اندروید می‌توانید ثبت خودکار را روشن کنید. از آن به بعد پیامک برداشت و واریز بانک خودش در حساب‌لند ثبت می‌شود، حتی وقتی برنامه بسته است.",
			'buttons' => [ [ 'label' => 'ثبت‌نام', 'url' => 'https://hesab.stland.ir/login.php', 'main' => '1' ] ],
			'feats'   => [
				[ 't' => 'ثبت خودکار از پیامک بانک', 'd' => 'پیامک برداشت و واریز ثبت می‌شود و اعلان «ثبت شد» می‌آید. اگر برنامه مطمئن نباشد، مثلاً حساب را پیدا نکند، اول از شما می‌پرسد.' ],
				[ 't' => 'متن پیامک در گوشی می‌ماند', 'd' => 'فقط نوع، مبلغ، تاریخ، حساب و مانده برای ثبت فرستاده می‌شود. رمز پویا و پیامک تبلیغاتی خوانده نمی‌شود.' ],
				[ 't' => 'روشن و خاموشش با شماست', 'd' => 'تا ثبت خودکار را روشن نکنید هیچ پیامکی خوانده نمی‌شود و هر وقت بخواهید خاموش می‌شود.' ],
				[ 't' => 'ثبت بی اجازه‌ی پیامک', 'd' => 'پیامک بانک را نگه دارید، «اشتراک‌گذاری» و بعد «حساب‌لند» را بزنید. مبلغ و حساب خودش پر می‌شود.' ],
				[ 't' => 'پیامک‌های ۷ روز اخیر', 'd' => 'پیامک‌های بانکی یک هفته‌ی گذشته را هم می‌توانید یک‌جا ثبت کنید.' ],
				[ 't' => 'ورود با شماره موبایل', 'd' => 'با شماره موبایل، یا با نام کاربری و رمز وارد می‌شوید.' ],
			],
			'ver'     => '۲.۳',
			'downs'   => [ [ 'id' => 'hsbandrd', 'label' => 'برنامه‌ی اندروید', 'os' => 'android', 'mode' => 'free', 'src' => 'url', 'url' => 'https://hesab.stland.ir/download/hesabland.apk', 'ver' => '۲.۳', 'size' => '۲٫۶ مگابایت' ] ],
			'steps'   => [
				[ 't' => 'حساب بسازید', 'd' => 'در <a href="https://hesab.stland.ir/login.php">صفحه‌ی ورود</a> «حساب ندارم — می‌خواهم بسازم» را بزنید و نام، نام کاربری، ایمیل و رمز را وارد کنید؛ یا <a href="https://hesab.stland.ir/sms-login.php">با شماره موبایل</a> وارد شوید تا حساب همان‌جا ساخته شود. اگر برنامه‌ی اندروید را نمی‌خواهید، همین کافی است.' ],
				[ 't' => 'برنامه‌ی اندروید را نصب کنید', 'd' => 'فایل را از بخش «دانلود» بگیرید و باز کنید. اگر گوشی پرسید، «اجازه از این منبع» را روشن کنید و برگردید. بعد با همان حساب وارد شوید.' ],
				[ 't' => 'ثبت خودکار را روشن کنید', 'd' => 'در برنامه «ثبت خودکار از پیامک بانک» را روشن کنید و اجازه‌ی پیامک و اعلان را بدهید.' ],
				[ 't' => 'اجازه‌ی کار در پس‌زمینه بدهید', 'd' => 'در همان صفحه «اجازه‌ی اجرا در پس‌زمینه (باتری)» را بزنید. در گوشی‌های شیائومی، هواوی، اوپو و ویوو «اجرای خودکار» را هم روشن کنید.' ],
			],
			'faq'     => [
				[ 'q' => 'متن پیامک‌هایم جایی فرستاده می‌شود؟', 'a' => 'نه. متن پیامک از گوشی بیرون نمی‌رود؛ فقط نوع، مبلغ، تاریخ، حساب و مانده برای ثبت فرستاده می‌شود. رمز پویا و پیامک تبلیغاتی خوانده نمی‌شود.' ],
				[ 'q' => 'پنجره‌ی اجازه‌ی پیامک باز نمی‌شود؛ چه کار کنم؟', 'a' => 'اندروید ۱۳ به بالا برنامه‌ای را که از مرورگر نصب شده محدود می‌کند. در «اطلاعات برنامه» به «اجازه‌ها» بروید و یک بار «پیامک» را بزنید. بعد برگردید، از منوی سه‌نقطه‌ی بالا «اجازه دادن به تنظیمات محدود» را بزنید و دوباره اجازه‌ی پیامک را بدهید.' ],
				[ 'q' => 'بدون برنامه‌ی اندروید هم کار می‌کند؟', 'a' => 'بله، حساب‌لند در مرورگر باز می‌شود. فقط ثبت خودکار پیامک برنامه‌ی اندروید می‌خواهد.' ],
				[ 'q' => 'رمزم را فراموش کرده‌ام.', 'a' => 'در صفحه‌ی ورود «رمز عبور را فراموش کرده‌ام» را بزنید؛ بازیابی با ایمیلی است که موقع ثبت‌نام داده‌اید.' ],
			],
			'seo_t'   => 'حساب‌لند شخصی؛ ثبت درآمد و هزینه و پیامک بانک',
			'seo_d'   => 'دفتر ساده‌ی درآمد و هزینه در مرورگر و اندروید. پیامک برداشت و واریز بانک خودکار ثبت می‌شود و متن پیامک از گوشی بیرون نمی‌رود.',
		],
		// منبع: صفحه‌های ورود و ثبت‌نامِ پنلِ فروشگاه؛ امکاناتِ داخلِ پنل دیده نشده و از صاحب فروشگاه پرسیده می‌شود
		'store'     => [
			'title'   => 'حساب‌لند فروشگاهی',
			'slug'    => 'hesabland-store',
			'icon'    => 'hesabland-store.webp',
			'tagline' => 'پنل جداگانه‌ی حساب‌لند برای فروشگاه و همکاران',
			'body'    => "حساب‌لند فروشگاهی حسابداری فروشگاه است؛ پنل جداگانه‌ای که در مرورگر باز می‌شود.\n\nبا شماره موبایل ثبت‌نام می‌کنید و دوره‌ی آزمایشی رایگان شروع می‌شود، بی‌نیاز به پرداخت. بعد از آن با همان شماره، یا با نام کاربری و رمز، وارد می‌شوید.",
			'price_src' => 'remote',
			'price_url' => STLH_SOFT_PLANS_URL,
			'buttons'   => [
				[ 'label' => 'خرید اشتراک', 'url' => 'https://hesab.stland.ir/store/subscription.php', 'show' => 'price', 'main' => '1' ],
				[ 'label' => 'شروع آزمایشی', 'url' => STLH_SOFT_REGISTER_URL, 'show' => 'always', 'main' => '' ],
				[ 'label' => 'ورود', 'url' => 'https://hesab.stland.ir/store/login.php', 'show' => 'always', 'main' => '' ],
			],
			'faq'     => [
				[ 'q' => 'برای دوره‌ی آزمایشی باید پول بدهم؟', 'a' => 'نه. دوره‌ی آزمایشی رایگان است و برای شروعش پرداختی لازم نیست.' ],
				[ 'q' => 'از قبل حساب دارم؛ دوباره ثبت‌نام کنم؟', 'a' => 'نه. اگر از قبل حساب دارید، با همان شماره موبایل وارد می‌شوید.' ],
				[ 'q' => 'اشتراک را از کجا بخرم؟', 'a' => 'از داخل خود پنل حساب‌لند؛ وارد پنل می‌شوید و پرداخت همان‌جا انجام می‌شود. در این سایت پولی برای اشتراک گرفته نمی‌شود.' ],
				[ 'q' => 'رمزم را فراموش کرده‌ام.', 'a' => 'همکار فروشگاه رمز تازه را از صاحب فروشگاه می‌گیرد و صاحب فروشگاه از مدیر سامانه.' ],
			],
			'seo_t'   => 'حساب‌لند فروشگاهی؛ پنل فروشگاه',
			'seo_d'   => 'پنل جداگانه‌ی حساب‌لند برای صاحب فروشگاه و همکاران؛ ورود، خرید اشتراک و افزودنی‌ها.',
		],
		'connector' => [
			'parent'  => 'store',
			'icon'    => 'hesabland-store.webp',
			'title'   => 'افزونه‌ی اتصال سایت به حساب‌لند',
			'slug'    => 'hesabland-connector',
			'tagline' => 'سایت فروشگاه شما را به حساب‌لند وصل می‌کند',
			'price'   => 'رایگان',
			// حالتِ «رایگان» بی فایل خودش «به‌زودی» دیده می‌شود؛ با بارگذاریِ فایل دکمه‌ی دانلود می‌آید
			'downs'   => [ [ 'id' => 'hsbplugn', 'label' => 'افزونه‌ی سایت (وردپرس)', 'os' => 'wp', 'mode' => 'free', 'src' => 'file' ] ],
			'steps'   => [
				[ 't' => 'فایل افزونه را بگیرید', 'd' => 'از بخش «دانلود» همین صفحه. فایل فشرده است؛ بازش نکنید.' ],
				[ 't' => 'در سایت خود بارگذاری کنید', 'd' => 'در پیشخوان وردپرس: «افزونه‌ها»، «افزودن»، «بارگذاری افزونه».' ],
				[ 't' => 'نصب و فعال کنید', 'd' => 'فایل را انتخاب کنید، «هم‌اکنون نصب کن» و بعد «فعال‌سازی» را بزنید.' ],
			],
		],
	];
}

/** لوگوی همراهِ افزونه در کتابخانه‌ی رسانه (یک بار) */
function stlh_soft_seed_icon( string $file ): int {
	$had = get_posts( [ 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_stlh_soft_icon', 'meta_value' => $file ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $had ) {
		return (int) $had[0];
	}
	$up = wp_upload_bits( $file, null, (string) file_get_contents( STLH_DIR . 'assets/software/' . $file ) );
	if ( ! empty( $up['error'] ) ) {
		return 0;
	}
	$id = wp_insert_attachment( [ 'post_mime_type' => 'image/webp', 'post_title' => 'لوگوی نرم‌افزار', 'post_status' => 'inherit' ], $up['file'], 0, true );
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_stlh_soft_icon', $file );
	return (int) $id;
}

/** موردی که صاحب فروشگاه ذخیره کرده هم این دو نشانی را می‌گیرد — فقط جای خالی و پیوندِ موقتِ قبلی */
function stlh_soft_seed_urls( int $id ): void {
	if ( ! $id || 'trash' === get_post_status( $id ) ) {
		return;
	}
	$d = stlh_soft_data( $id );
	if ( 'remote' === $d['price_src'] && '' === $d['price_url'] ) {
		$d['price_url'] = STLH_SOFT_PLANS_URL;
	}
	foreach ( $d['buttons'] as $i => $b ) {
		if ( 'https://hesab.stland.ir/store/start.php' === $b['url'] ) {
			$d['buttons'][ $i ] = [ 'url' => STLH_SOFT_REGISTER_URL, 'show' => 'always', 'main' => '' ] + $b;
		}
	}
	update_post_meta( $id, STLH_SOFT_META, wp_slash( $d ) );
}

add_action( 'init', static function (): void {
	if ( (int) get_option( 'stlh_soft_seed', 0 ) >= STLH_SOFT_SEED_REV || wp_doing_ajax() ) {
		return;
	}
	if ( time() - (int) get_option( 'stlh_soft_seed_lock', 0 ) > 600 ) {
		delete_option( 'stlh_soft_seed_lock' ); // قفلِ جامانده از اجرای نیمه‌کاره
	}
	if ( ! add_option( 'stlh_soft_seed_lock', time(), '', false ) ) {
		return;
	}
	$ids = [];
	$n   = 0;
	foreach ( stlh_soft_seed_defs() as $key => $def ) {
		$found = get_posts( [ 'post_type' => STLH_SOFT, 'post_status' => [ 'publish', 'draft', 'trash' ], 'numberposts' => 1, 'meta_key' => '_stlh_soft_key', 'meta_value' => $key ] )[0] ?? null; // phpcs:ignore WordPress.DB.SlowDBQuery
		$ids[ $key ] = $found->ID ?? 0;
		$n++;
		if ( $found && ( 'draft' !== $found->post_status || get_post_meta( $found->ID, '_stlh_soft_touched', true ) ) ) {
			continue;
		}
		$post = [
			'post_type'    => STLH_SOFT,
			'post_status'  => 'draft',
			'post_title'   => $def['title'],
			'post_name'    => $def['slug'],
			'post_content' => $def['body'] ?? '',
			'post_parent'  => $ids[ $def['parent'] ?? '' ] ?? 0,
			'menu_order'   => $n,
		];
		$id = $found ? wp_update_post( wp_slash( [ 'ID' => $found->ID ] + $post ) ) : wp_insert_post( wp_slash( $post ) );
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		$ids[ $key ] = (int) $id;
		$d           = stlh_soft_blank();
		foreach ( $d as $k => $empty ) {
			$v = $def[ $k ] ?? $empty;
			$d[ $k ] = is_array( $v ) && isset( stlh_soft_fields()[ $k ] ) ? stlh_soft_clean_rows( $k, $v ) : $v;
		}
		update_post_meta( $id, STLH_SOFT_META, wp_slash( $d ) );
		update_post_meta( $id, '_stlh_soft_key', $key );
		$icon = isset( $def['icon'] ) ? stlh_soft_seed_icon( $def['icon'] ) : 0;
		if ( $icon ) {
			set_post_thumbnail( $id, $icon );
		}
		foreach ( [ 'seo_t', 'seo_d' ] as $k ) {
			update_post_meta( $id, '_stlh_soft_' . $k, wp_slash( $def[ $k ] ?? '' ) );
		}
	}
	stlh_soft_seed_urls( (int) ( $ids['store'] ?? 0 ) );
	if ( strlen( stlh_soft_opt( 'pv' ) ) < 20 ) { // کلیدِ پیوندِ پیش‌نمایش
		update_option( STLH_SOFT_OPT, [ 'pv' => wp_generate_password( 28, false ) ] + (array) get_option( STLH_SOFT_OPT, [] ) + [ 'intro' => 'معرفی، دانلود و راهنمای راه‌اندازی نرم‌افزارها، یک‌جا.' ], false );
		$GLOBALS['stlh_soft_fresh'] = true;
	}
	update_option( 'stlh_soft_seed', STLH_SOFT_SEED_REV, false );
	delete_option( 'stlh_soft_seed_lock' );
}, 60 );

/**
 * باز کردنِ بخش برای مشتری — صاحب فروشگاه، ۳ دی ۱۴۰۵: «عمومیش کن که بیاد». فقط یک بار: سه موردِ اولیه روشن، بخش و منو باز.
 * بعد از این، هر خاموش/روشنی که صاحب فروشگاه در پیشخوان بزند می‌ماند.
 */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_soft_golive' ) || (int) get_option( 'stlh_soft_seed', 0 ) < STLH_SOFT_SEED_REV || wp_doing_ajax() ) {
		return;
	}
	update_option( 'stlh_soft_golive', time(), false );
	foreach ( get_posts( [ 'post_type' => STLH_SOFT, 'post_status' => 'draft', 'numberposts' => 10, 'meta_key' => '_stlh_soft_key' ] ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		wp_update_post( [ 'ID' => $p->ID, 'post_status' => 'publish' ] );
	}
	update_option( STLH_SOFT_OPT, [ 'live' => '1', 'menu' => '1' ] + (array) get_option( STLH_SOFT_OPT, [] ), false );
	$GLOBALS['stlh_soft_fresh'] = true;
	stlh_soft_purge( true ); // منو روی همه‌ی صفحه‌هاست
}, 65 );

/**
 * دکمه‌ی «ثبت‌نام»ِ حساب‌لند شخصی به صفحه‌ی ورود (صاحب فروشگاه، ۷ دی ۱۴۰۵). یک بار روی موردِ ذخیره‌شده؛ فقط همین نشانی عوض می‌شود
 * و بقیه‌ی چیزهایی که در پیشخوان نوشته شده می‌ماند. صفحه‌ی ثبت‌نامِ فروشگاهی (`store/register.php`) جداست.
 */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_soft_login_url' ) || wp_doing_ajax() ) {
		return;
	}
	update_option( 'stlh_soft_login_url', time(), false );
	$swap = [
		'در <a href="https://hesab.stland.ir/register.php">صفحه‌ی ثبت‌نام</a> نام،' => 'در <a href="https://hesab.stland.ir/login.php">صفحه‌ی ورود</a> «حساب ندارم — می‌خواهم بسازم» را بزنید و نام،',
		'https://hesab.stland.ir/register.php' => 'https://hesab.stland.ir/login.php',
	];
	foreach ( get_posts( [ 'post_type' => STLH_SOFT, 'post_status' => [ 'publish', 'draft' ], 'numberposts' => 20 ] ) as $p ) {
		$old = get_post_meta( $p->ID, STLH_SOFT_META, true );
		if ( ! is_array( $old ) ) {
			continue;
		}
		$new = map_deep( $old, static fn( $v ) => is_string( $v ) ? strtr( $v, $swap ) : $v );
		if ( $new !== $old ) {
			update_post_meta( $p->ID, STLH_SOFT_META, wp_slash( $new ) );
			$hit = true;
		}
	}
	if ( isset( $hit ) ) {
		stlh_soft_purge( true );
	}
}, 66 );
