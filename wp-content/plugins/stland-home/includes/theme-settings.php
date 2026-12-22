<?php
/**
 * تنظیماتِ قالب (باکالا) از مخزن، نه از پیشخوان.
 *
 * صاحب فروشگاه (مهر ۱۴۰۵): «تغییراتی که می‌خواهیم خودت لحاظ کن، من دستکاری نکنم.» پلِ حسابداری
 * عمداً فقط‌خواندنی است (رمزِ برنامه‌ای که لو برود نباید بتواند سایت را عوض کند)، پس نوشتن از بیرون
 * نیست: مقدارِ دلخواه همین‌جا در `STLH_BAKALA_SET` می‌آید، با نسخه‌ی افزونه منتشر می‌شود، و خودِ
 * افزونه یک بار در `bakala_options` می‌نویسد — پیشخوانِ باکالا هم همان را نشان می‌دهد.
 *
 *  • فقط وقتی فهرست عوض شده می‌نویسد (`stlh_bakala_set_hash`)؛ اگر کسی بعداً از پیشخوان عوضش کرد،
 *    تا تغییرِ بعدیِ فهرست دوباره زور نمی‌شود.
 *  • مقدارِ پیشین هر کلید پیش از اولین نوشتن در `stlh_bakala_backup` می‌ماند (برگشت = همان مقدار
 *    را این‌جا بگذارید). هر دو از `/wp-json/stland/v1/site-options?prefix=stlh` خواندنی‌اند.
 *  • کلیدی که در تنظیماتِ قالب نیست نوشته نمی‌شود (غلطِ تایپی گزینه‌ی تازه نمی‌سازد) و در
 *    `stlh_bakala_applied` با `missing` گزارش می‌شود.
 */
defined( 'ABSPATH' ) || exit;

/** کلیدِ `bakala_options` => مقدار. هر خط: چرا، و درخواستِ چه کسی. */
const STLH_BAKALA_SET = [
	// اعلانِ کوکی نوارِ کوچک شد (صاحب فروشگاه تأیید کرد، ۲ دی ۱۴۰۵): متنِ کوتاه تا در یک نوار جا شود
	'gdpr_message'        => 'برای بهتر شدنِ سایت از کوکی استفاده می‌کنیم.',
	'gdpr_accept_text'    => 'قبول',
	'gdpr_reject_text'    => 'رد',
	'gdpr_more_info_text' => 'شرایط',
	// گالریِ صفحه‌ی محصول در دسکتاپ (صاحب فروشگاه، ۲۲ آذر ۱۴۰۵): تصویرِ شاخص + عکس‌های دیگر باید با دکمه‌ی قبلی/بعدی و تصویرهای کوچکِ قابل‌کلیک، هم‌اندازه و استاندارد دیده شوند؛ سبکِ «سه»ِ خودِ قالب همین را دارد (سبکِ «دو» فقط پنجره‌ی بزرگ‌نما بدون دکمه می‌داد). گوشی همچنان اسلایدرِ لمسیِ قبلی است (`gallery_style_mobile`)
	'gallery_style' => 'three',
	// سرعت و روانیِ اسکرول (صاحب فروشگاه، ۲۷ آذر ۱۴۰۵: «اسکرول افت فریم دارد و نرم نیست»): «اسکرولِ نرمِ» قالب چرخِ موس را با اسکریپت می‌گیرد و هر فریم را خودش جابه‌جا می‌کند؛ اسکرولِ خودِ مرورگر روان‌تر و سبک‌تر است
	'enable_smooth_scroll'          => '0',
	'smooth_scroll_mobile'          => '0',
	// حرکتِ سه‌بعدیِ عکس‌ها زیرِ موس (هر حرکتِ موس دوباره نقاشی می‌شود) — اسکریپتش (`vanilla-tilt`) می‌ماند، فقط اثر خاموش
	'image_hover_tilt'              => '0',
	// «محصولات مرتبط» ۲۰ کارت با ترتیبِ تصادفی و همراهِ فروخته‌شده‌ها: ساختِ صفحه‌ی محصول ~۴۰۰ میلی‌ثانیه فقط همین بخش بود؛ ۸ کارت، بی کالای ناموجود
	'related_posts_per_page'        => '8',
	'custom_related_posts_per_page' => '8',
	'show_outofstock_related'       => '0',
	'show_outofstock_custom_related' => '0',
	// نشانِ «ضمانت بازگشت وجه» با سیاستِ فروشگاه نمی‌خواند: بازگرداندنِ وجه نداریم، فقط تعویضِ ۷ روزه (stlh_store_pages؛ صاحب فروشگاه ۳۰ آبان ۱۴۰۵: «مابقی درستش کن»)
	'text_back_guarantee'       => 'ضمانت تعویض کالا',
	// بازبینیِ سئو (۲۶ آبان ۱۴۰۵): متنِ پانویسِ صفحه‌ی اصلی با <h1> شروع می‌شد و صفحه دو تیترِ اصلی داشت؛ همان متن با <h2>
	'footer_credit'             => "<h2>فروشگاه اینترنتی استوک لند</h2>\r\n<p>استوک لند با هدف ارائه و فروش گوشی‌های آیفون و محصولات منتخب اپل راه‌اندازی شده است. ما تلاش می‌کنیم با ارائه کالاهای باکیفیت، بررسی‌شده و اصیل، تجربه‌ای مطمئن و آسان از خرید آنلاین را برای شما فراهم کنیم.</p>\r\n<p>در استوک لند می‌توانید انواع مدل‌های آیفون و محصولات اپل را با اطلاعات کامل، مشخصات دقیق و قیمت مناسب بررسی و انتخاب کنید. هدف ما این است که فرآیند خرید برای شما شفاف، سریع و مطمئن باشد.</p>\r\n<p>استوک لند؛ انتخابی مطمئن برای دوستداران آیفون و دنیای اپل.</p>",
	// شعارِ پانویس «هفت روز هفته، ۲۴ ساعت شبانه‌روز پاسخگوی شما هستیم» با ساعتِ کاریِ ثبت‌شده (stlh_store_facts) نمی‌خواند
	// (صاحب فروشگاه، ۱۱ آبان ۱۴۰۵، متن را خودش داد)
	'footerinfobar_slogan'      => 'شنبه تا پنج‌شنبه ۱۱ تا ۱۴ و ۱۷ تا ۲۲ — جمعه‌ها ۱۷ تا ۲۲',
	// پاپ‌آپِ «اولین خرید» (صاحب فروشگاه، ۲۱ مهر ۱۴۰۵): متنِ قبلی «تا سقفِ ۱ میلیون» با کدِ ۵۰ هزاری نمی‌خواند
	'bk_popup_coupon_desc'      => '۵۰ هزار تومان تخفیف برای اولین خرید، برای سبد بالای ۱ میلیون تومان',
	// شمارشِ معکوس تا ۲۶ مهر بود و بعدش تاریخِ گذشته نشان می‌داد؛ کد تاریخِ انقضا ندارد
	'bk_popup_countdown_enable' => '0',
	// پانویس (صاحب فروشگاه، ۲۱ مهر ۱۴۰۵: «پانویس و سربرگ نیاز به تعویض دارد؟»): آیکون‌های فیس‌بوک، توییتر،
	// گوگل‌پلاس و یوتیوب به `#` می‌رفتند — مقدارِ خالی آیکون را برمی‌دارد (مثلِ آپارات)
	'facebook'                  => '',
	'twitter'                   => '',
	'googleplus'                => '',
	'youtube'                   => '',
	// «۲۰۲۵ - ۲۰۲۹» یعنی چهار سالِ آینده؛ سال‌دار هم هر سال کهنه می‌شود
	'copyright-two'             => 'Copyright © stland.ir',
	// سبدِ خریدِ شناورِ کناره‌ی صفحه (صاحب فروشگاه با عکس، ۲۱ مهر ۱۴۰۵: «پیدایش نکردم غیرفعالش کنم»)؛
	// سبدِ سربرگ سرِ جایش است
	'floating-cart'             => '0',
	// ممیزیِ محتوای غیرِ استوک‌لند (صاحب فروشگاه، ۲۳ مهر ۱۴۰۵) — مانده‌های نسخه‌ی نمونه‌ی قالب:
	// دکمه‌ی شناورِ واتس‌اپِ گوشی (روشن) مشتری را با متنِ «پشتیبانی واتس اپ قالب باکالا» به شماره‌ی دیگری می‌فرستاد؛
	// واتس‌اپِ شناورِ گوشی
	'whatsapp_chat_text'         => 'پشتیبانی واتس‌اپ استوک لند',
	// صاحب فروشگاه (۲۴ مهر ۱۴۰۵): شماره‌ی اصلیِ فروشگاه، ۰۹۱۲…
	'whatsapp_chat_phone_number' => '9127488434',
	'whatsapp_number'            => '09127488434',
	// آیکونِ تلگرامِ قالب از کلیدِ `vimeo` می‌خواند و به رباتِ قدیمی (stock_land_bot، از ۱۵ آبان ۱۴۰۵ ‎@Stlandd_bot) می‌رفت → کانال
	'vimeo'                      => 'https://t.me/stlandd',
	// نشانِ «ایران سرای ماست» در پایینِ صفحه‌ها و صفحه‌ی محصول — متنِ غیرِ فروشگاهی (صاحب فروشگاه: «بردار»)
	'switch_Payment_at_the_place' => '0',
	// پنجره‌ی «پیشنهاد ویژه» با کدِ تخفیف (STLAND19) فعلاً خاموش (صاحب فروشگاه، ۲۴ مهر ۱۴۰۵). خودِ کد معتبر می‌ماند.
	'bk_popup_enable'            => '0',
	// یادداشتِ پایینِ فاکتورِ سفارش
	'f_note_footer'              => 'از خرید شما از استوک لند سپاسگزاریم.',
	// ایمیلِ اطلاع‌رسانیِ «پرسش و پاسخ» به ایمیلِ ناشناسِ نسخه‌ی نمونه می‌رفت
	'product_qa_email_admin_email' => 'info@stland.ir',
	// نوار و جعبه‌های خاموشِ نسخه‌ی نمونه: عکس از دامنه‌ی سازنده، لینک به اپِ قالب، متنِ «تستی»
	'top_bar_image'              => [ 'url' => '', 'id' => '', 'height' => '', 'width' => '', 'thumbnail' => '' ],
	'top_bar_image_mobile'       => [ 'url' => '', 'id' => '', 'height' => '', 'width' => '', 'thumbnail' => '' ],
	'top_bar_bgtext_text_mobile' => '',
	'fixed_box_link'             => '',
	// آیکون‌های صفحه‌ی محصول (صاحب فروشگاه، ۲۷ مهر ۱۴۰۵): اول «با طراحیِ سایت هماهنگ نیستند» → کاشیِ گرادیان؛ بعد «قبلی‌ها
	// بهتر بود، شرایط ارسال کالا و این‌ها؛ تک‌بعدی، رنگ‌های زنده، شکل و رنگِ همگون». پس همان نشان‌های تخت و تک‌رنگِ قبلی
	// (`badge.svg`…) سرِ جایشان، و سه نشانِ «ارسال سریع / ضمانت بازگشت / ضمانت اصالت» به همان زبان: دایره‌ی تخت با رنگِ زنده
	// و آیکنِ سفیدِ پررنگ (`feat-*.svg`)، به‌جای دایره‌ی کرم با آیکنِ مشکیِ نسخه‌ی نمونه
	'img_Express_Shipping'       => [ 'url' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/feat-delivery.svg', 'id' => '', 'height' => '96', 'width' => '96', 'thumbnail' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/feat-delivery.svg' ],
	'img_back_guarantee'         => [ 'url' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/feat-return.svg', 'id' => '', 'height' => '96', 'width' => '96', 'thumbnail' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/feat-return.svg' ],
	'img_Guarantee_of_Origin'    => [ 'url' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/feat-verify.svg', 'id' => '', 'height' => '96', 'width' => '96', 'thumbnail' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/feat-verify.svg' ],
	'special_box_icon'           => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/badge.svg',
	'free_shipping_icon'         => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/truck.svg',
	'product_description_image'  => [ 'url' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/headset.svg', 'id' => '', 'height' => '96', 'width' => '96', 'thumbnail' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/headset.svg' ],
	'extra_btn_product_icon'     => [ 'url' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/whatsapp.svg', 'id' => '', 'height' => '96', 'width' => '96', 'thumbnail' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/whatsapp.svg' ],
	'fixed_box_img'              => [ 'url' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/phone.svg', 'id' => '', 'height' => '96', 'width' => '96', 'thumbnail' => 'https://stland.ir/wp-content/plugins/stland-home/assets/img/phone.svg' ],
	// لوگوی سربرگ و پانویس فایلِ اصلیِ ۱۰۲۴×۱۰۲۴ (۴۹ کیلوبایت) بود که در گوشی ۳۷ پیکسل دیده می‌شود و روی همه‌ی صفحه‌ها بار
	// می‌شد؛ اندازه‌ی ۳۰۰×۳۰۰ِ خودِ وردپرس از همان عکس (۶ کیلوبایت) برای صفحه‌ی ۳ برابر هم کافی است (روزِ ۲۸، ۲۵ آبان ۱۴۰۵).
	'site_header_logo'           => [ 'url' => 'https://stland.ir/wp-content/uploads/64CA15D2-A58D-4A38-AC2D-AFAB29ED7107-300x300.webp', 'id' => '44801', 'height' => '300', 'width' => '300', 'thumbnail' => 'https://stland.ir/wp-content/uploads/64CA15D2-A58D-4A38-AC2D-AFAB29ED7107-150x150.webp' ],
	'logo-white'                 => [ 'url' => 'https://stland.ir/wp-content/uploads/64CA15D2-A58D-4A38-AC2D-AFAB29ED7107-300x300.webp', 'id' => '44801', 'height' => '300', 'width' => '300', 'thumbnail' => 'https://stland.ir/wp-content/uploads/64CA15D2-A58D-4A38-AC2D-AFAB29ED7107-150x150.webp' ],
	'site_footer_logo'           => [ 'url' => 'https://stland.ir/wp-content/uploads/64CA15D2-A58D-4A38-AC2D-AFAB29ED7107-300x300.webp', 'id' => '44801', 'height' => '300', 'width' => '300', 'thumbnail' => 'https://stland.ir/wp-content/uploads/64CA15D2-A58D-4A38-AC2D-AFAB29ED7107-150x150.webp' ],
	// برگه‌ی تشکرِ بعد از خرید هنوز متنِ نمونه‌ی قالب را نشان می‌داد: «متن دلخواه برگه تشکر» (عکسِ خریدِ آزمایشیِ صاحب فروشگاه،
	// ۲۴ آبان ۱۴۰۵). شماره همان شماره‌ی فروشگاه (stlh_store_facts).
	'extra_thankyou'             => '<p style="text-align: center;">از خریدتان ممنونیم. برای پیگیریِ سفارش با ۰۹۱۲ ۷۴۸ ۸۴۳۴ تماس بگیرید یا از «پیگیری سفارش» استفاده کنید.</p>',
];

/** برچسب‌هایی که پاک می‌شوند — فقط اگر به هیچ نوشته/محصولی وصل نباشند (count = 0) */
const STLH_TERMS_OFF = [
	// همه‌ی برچسب‌های نوشته‌ها از نسخه‌ی نمونه‌اند (tag1، fashion، wp sport، جام جهانی ۲۰۱۸…) و به هیچ نوشته‌ای وصل نیستند
	'post_tag'    => '*',
	// «بیگی کالا»، «من»، «منگنه»
	'product_tag' => [ 2162, 2163, 2164 ],
];

/**
 * کدهای تخفیفی که سایت باید داشته باشد — فقط **ساخته** می‌شوند اگر نباشند؛ کدِ موجود هرگز بازنویسی
 * نمی‌شود (ویرایش و آمار از «کالاها ← کدهای تخفیف»ِ حسابداری). مبلغ‌ها به واحدِ سایت (تومان، IRT).
 */
const STLH_COUPONS = [
	// کدِ پاپ‌آپِ «اولین خرید»؛ بی‌آن نگهبانِ قالب پاپ‌آپ را پنهان می‌کرد
	'STLAND19' => [
		'type'         => 'fixed_cart',
		'amount'       => 50000,
		'minimum'      => 1000000,
		'per_customer' => 1,
		'individual'   => true,
		'description'  => 'اولین خرید — پاپ‌آپِ سایت (۵۰ هزار تومان، سبدِ بالای ۱ میلیون)',
	],
];

/**
 * گزینه‌های خودِ وردپرس (نه قالب) — همان روال: یک بار نوشتن، مقدارِ قبلی در `stlh_bakala_backup`
 * با پیشوندِ `wp:`. شناسه‌ی پیوست فقط وقتی نوشته می‌شود که فایلش روی هاست باشد.
 */
const STLH_SITE_OPTIONS = [
	// آیکونِ سایت (نوارِ مدیر و تبِ مرورگر) — فایلِ پیوستِ ۴۴۴۹۲ در جابه‌جایی به پارس‌پک گم شد و
	// اصلش هم نیست؛ لوگوی «SL» (۴۴۸۰۱، مربعِ ۱۰۲۴) جایش (صاحب فروشگاه، ۲۱ مهر ۱۴۰۵: «لوگوی بالا خراب است»)
	'site_icon' => 44801,
	// سفارشِ پرداخت‌نشده گوشی را ۶۰۰ دقیقه برای خودش نگه می‌داشت و بقیه نمی‌توانستند بخرند (سفارشِ ۴۵۴۰۴، ۲۸ آبان ۱۴۰۵)؛
	// صاحب فروشگاه: «مشکلات را برطرف کن». واریز به شبا «در انتظار بررسی» است و این مهلت رویش اثر ندارد
	'woocommerce_hold_stock_minutes' => '60',
	// نقشه‌ی «جایگاه» به‌طورِ پیش‌فرض روی تهران باز می‌شد؛ فروشگاه و بیشترِ مشتری‌ها در قم‌اند (صاحب فروشگاه، ۲۷ آذر ۱۴۰۵: «پیکربندیِ کاملِ آدرس»)
	'mnsjay_default_location' => '34.6416,50.8746',
];

/**
 * افزونه‌هایی که یک بار خاموش می‌شوند (حذف نه — از «افزونه‌ها» دوباره روشن‌شدنی‌اند). صاحب فروشگاه، ۲۲ مهر ۱۴۰۵:
 * «افزونه‌های بلااستفاده را غیرفعال کن، Code Snippets و ژاکت‌آپدیت هم». اگر کسی دوباره روشنشان کند، تا تغییرِ
 * بعدیِ همین فهرست دست نمی‌خورند.
 */
const STLH_PLUGINS_OFF = [
	// جستجوی سایت روی موتورِ خودِ باکالاست (`scale_search_engine` = scale)؛ FiboSearch فقط بار می‌شد
	'ajax-search-for-woocommerce/ajax-search-for-woocommerce.php',
	// تنها کدِ فعالش شورت‌کدِ قدیمیِ `[st_products_slider]` بود که صفحه‌ی اصلیِ افزونه جایش را گرفته (پایین‌تر بی‌صدا می‌شود)
	'code-snippets/code-snippets.php',
	// به‌روزرسانِ خودکارِ محصولاتِ ژاکت (درگاهِ سپ)؛ به‌روزرسانی از این به بعد دستی
	'zhaket-updater/zhaket-updater.php',
	// سرعت (صاحب فروشگاه، ۲۷ آذر ۱۴۰۵: «چیزهای اضافه را بردار»): جت‌پک هر چند دقیقه به public-api.wordpress.com وصل می‌شد (۷۰۰ تا ۶۰۰۰ میلی‌ثانیه در لاگِ کندی)
	// و `stats.wp.com` را در هر صفحه بار می‌کرد؛ فقط خاموش می‌شود، حذف نه (برگشت = روشن کردن از پیشخوان)
	'jetpack/jetpack.php',
	// عکس‌ها از قبل WebP و یکدست‌اند (۲۶۳)؛ این بهینه‌ساز کاری نداشت جز یک جزءِ اضافه در بارگذاری
	'webp-smart-optimizer/webp-smart-optimizer-aidinweb-v2.1.0.php',
];

// برگه‌ی ۴۲۶۱۵ (صفحه‌ی اصلیِ قدیمیِ المنتور) هنوز `[st_products_slider]` دارد؛ بی Code Snippets متنِ خامش نیاید
add_action( 'init', static function (): void {
	if ( ! shortcode_exists( 'st_products_slider' ) ) {
		add_shortcode( 'st_products_slider', '__return_empty_string' );
	}
}, 99 );

add_action( 'init', 'stlh_bakala_apply', 20 );

function stlh_bakala_apply(): void {
	$hash = md5( (string) wp_json_encode( [ STLH_BAKALA_SET, STLH_COUPONS, STLH_SITE_OPTIONS, STLH_PLUGINS_OFF, STLH_TERMS_OFF ] ) );
	if ( get_option( 'stlh_bakala_set_hash' ) === $hash ) {
		return;
	}
	// دو درخواستِ هم‌زمان نباید هر دو کد بسازند: `add_option` درجِ اتمی است
	if ( ! add_option( 'stlh_bakala_lock', time(), '', false ) ) {
		if ( time() - (int) get_option( 'stlh_bakala_lock' ) < 120 ) {
			return;
		}
		update_option( 'stlh_bakala_lock', time(), false );
	}
	$coupons = stlh_coupons_ensure();
	$plugins = stlh_plugins_off();
	$terms   = stlh_terms_off();
	global $wpdb;
	// خامِ دیتابیس، نه `get_option`: نگهبانِ قالب (`theme-guard.php`) مقدارِ صفحه‌ی مشتری را دست می‌برد
	$raw  = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'bakala_options' ) );
	$opts = maybe_unserialize( (string) $raw );
	if ( ! is_array( $opts ) ) {
		delete_option( 'stlh_bakala_lock' );
		return;
	}
	$backup  = (array) get_option( 'stlh_bakala_backup', [] );
	$changed = [];
	$missing = [];
	foreach ( STLH_BAKALA_SET as $key => $value ) {
		if ( ! array_key_exists( $key, $opts ) ) {
			$missing[] = $key;
			continue;
		}
		if ( $opts[ $key ] === $value ) {
			continue;
		}
		if ( ! array_key_exists( $key, $backup ) ) {
			$backup[ $key ] = $opts[ $key ];
		}
		$opts[ $key ] = $value;
		$changed[]    = $key;
	}
	foreach ( STLH_SITE_OPTIONS as $key => $value ) {
		$current = get_option( $key );
		if ( (string) $current === (string) $value ) {
			continue;
		}
		if ( 'site_icon' === $key ) {
			$file = get_attached_file( (int) $value );
			if ( ! $file || ! file_exists( $file ) ) {
				$missing[] = 'wp:' . $key;
				continue;
			}
		}
		if ( ! array_key_exists( 'wp:' . $key, $backup ) ) {
			$backup[ 'wp:' . $key ] = $current;
		}
		update_option( $key, $value );
		$changed[] = 'wp:' . $key;
	}
	if ( $changed ) {
		update_option( 'stlh_bakala_backup', $backup, false );
		if ( array_filter( $changed, static fn( $k ) => ! str_starts_with( $k, 'wp:' ) ) ) {
			update_option( 'bakala_options', $opts );
			delete_option( 'bakala_options-transients' );
		}
	}
	if ( $changed || $coupons || $plugins || $terms ) {
		if ( function_exists( 'litespeed_purge_all' ) ) {
			litespeed_purge_all();
		} else {
			do_action( 'litespeed_purge_all' );
		}
	}
	update_option( 'stlh_bakala_applied', [ 'at' => gmdate( 'c' ), 'ver' => STLH_VER, 'changed' => $changed, 'missing' => $missing, 'coupons' => $coupons, 'plugins_off' => $plugins, 'terms_off' => $terms ], false );
	update_option( 'stlh_bakala_set_hash', $hash, false );
	delete_option( 'stlh_bakala_lock' );
}

/** کدهای `STLH_COUPONS` که نیستند را می‌سازد؛ کدهای ساخته‌شده را برمی‌گرداند */
function stlh_coupons_ensure(): array {
	if ( ! class_exists( 'WC_Coupon' ) || ! function_exists( 'wc_get_coupon_id_by_code' ) ) {
		return [];
	}
	$made = [];
	foreach ( STLH_COUPONS as $code => $c ) {
		if ( wc_get_coupon_id_by_code( $code ) > 0 ) {
			continue;
		}
		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_discount_type( $c['type'] );
		$coupon->set_amount( $c['amount'] );
		$coupon->set_minimum_amount( $c['minimum'] ?? 0 );
		$coupon->set_usage_limit_per_user( $c['per_customer'] ?? 0 );
		$coupon->set_individual_use( ! empty( $c['individual'] ) );
		$coupon->set_description( $c['description'] ?? '' );
		if ( $coupon->save() ) {
			$made[] = $code;
		}
	}
	return $made;
}

/** افزونه‌های `STLH_PLUGINS_OFF` که فعال‌اند را خاموش می‌کند؛ خاموش‌شده‌ها را برمی‌گرداند */
function stlh_plugins_off(): array {
	if ( ! function_exists( 'deactivate_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$off = array_values( array_filter( STLH_PLUGINS_OFF, 'is_plugin_active' ) );
	if ( $off ) {
		deactivate_plugins( $off, true );
	}
	return $off;
}

/** برچسب‌های `STLH_TERMS_OFF` که به هیچ چیز وصل نیستند را پاک می‌کند؛ نامِ پاک‌شده‌ها را برمی‌گرداند */
function stlh_terms_off(): array {
	$done = [];
	foreach ( STLH_TERMS_OFF as $tax => $which ) {
		if ( ! taxonomy_exists( $tax ) ) {
			continue;
		}
		$terms = '*' === $which
			? get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false ] )
			: array_filter( array_map( static fn( $id ) => get_term( (int) $id, $tax ), (array) $which ) );
		foreach ( is_array( $terms ) ? $terms : [] as $t ) {
			// `count` فقط نوشته‌های منتشرشده را می‌شمارد؛ برچسبِ پیش‌نویس‌ها (مقاله‌های `posts.php`) نباید برود
			if ( $t instanceof WP_Term && 0 === (int) $t->count && ! get_objects_in_term( $t->term_id, $tax ) && ! is_wp_error( wp_delete_term( $t->term_id, $tax ) ) ) {
				$done[] = $tax . ':' . $t->name;
			}
		}
	}
	return $done;
}

/**
 * لینکِ «لیست آک و کارکرده» در منوهای سایت (صاحب فروشگاه، ۲۴ مهر ۱۴۰۵: «به منو نیاز دارد»). یک بار، به ته
 * هر منویی که در جایگاه‌های قالب نشسته (اصلی و گوشی)، فقط وقتی برگه‌اش ساخته شده و لینکی به آن نیست. بعد از آن
 * منو مالِ صاحب فروشگاه است: جابه‌جا یا پاکش کرد، دوباره اضافه نمی‌شود.
 */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_list_menu' ) || ! defined( 'STLH_APP_LIST_PAGE' ) ) {
		return;
	}
	$pid = (int) get_option( STLH_APP_LIST_PAGE );
	if ( ! $pid || 'publish' !== get_post_status( $pid ) ) {
		return; // برگه هنوز ساخته نشده؛ دفعه‌ی بعد
	}
	$done = [];
	foreach ( array_unique( array_filter( array_map( 'intval', (array) get_nav_menu_locations() ) ) ) as $menu ) {
		$has = false;
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $item ) {
			if ( is_object( $item ) && 'post_type' === $item->type && $pid === (int) $item->object_id ) {
				$has = true;
			}
		}
		if ( $has ) {
			$done[ $menu ] = 'exists';
			continue;
		}
		$r             = wp_update_nav_menu_item( $menu, 0, [
			'menu-item-title'     => 'لیست آک و کارکرده',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $pid,
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
		] );
		$done[ $menu ] = is_wp_error( $r ) ? $r->get_error_message() : 'added ' . $r;
	}
	update_option( 'stlh_list_menu', [ 'at' => gmdate( 'c' ), 'page' => $pid, 'menus' => $done ], false );
	if ( function_exists( 'litespeed_purge_all' ) ) {
		litespeed_purge_all();
	} else {
		do_action( 'litespeed_purge_all' );
	}
}, 40 );

/* صاحب فروشگاه (۱۹ دی ۱۴۰۵): «سپ را فعال کن تا تست بزنم» — یک بار دوباره روشن (فقط اگر خودِ این کد خاموشش کرده بود). */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_sep_on_v1' ) || ! get_option( 'stlh_sep_off_v1' ) ) {
		return;
	}
	$s = get_option( 'woocommerce_WC_Sep_Payment_Gateway_settings' );
	if ( is_array( $s ) && 'no' === ( $s['enabled'] ?? '' ) && is_array( get_option( 'stlh_sep_backup' ) ) ) {
		$s['enabled'] = 'yes';
		update_option( 'woocommerce_WC_Sep_Payment_Gateway_settings', $s );
	}
	update_option( 'stlh_sep_on_v1', 1, false );
}, 41 );

/*
 * درگاهِ سپ (بانک سامان) از سرورِ آلمان به شاپرک وصل نمی‌شود و پرداخت در آن گیر می‌کند (صاحب فروشگاه، ۲۷ آذر ۱۴۰۵:
 * «زرین‌پال کار می‌کند ولی سپ نه»؛ «پیکربندیِ کامل تا مشتری راحت خرید کند»). یک بار خاموش؛ تنظیماتِ قبلی در `stlh_sep_backup`.
 * با راه‌افتادنِ رله‌ی داخلِ ایران، از «ووکامرس ← تنظیمات ← پرداخت‌ها» دوباره روشن می‌شود و این کد دیگر دست نمی‌زند.
 */
add_action( 'init', static function (): void {
	if ( get_option( 'stlh_sep_off_v1' ) ) {
		return;
	}
	$s = get_option( 'woocommerce_WC_Sep_Payment_Gateway_settings' );
	if ( is_array( $s ) && 'yes' === ( $s['enabled'] ?? '' ) ) {
		update_option( 'stlh_sep_backup', $s, false );
		$s['enabled'] = 'no';
		update_option( 'woocommerce_WC_Sep_Payment_Gateway_settings', $s );
	}
	update_option( 'stlh_sep_off_v1', 1, false );
}, 40 );
