# سبک کردنِ CSSِ قالب (PurgeCSS)

فایل‌های `wp-content/plugins/stland-home/assets/css/purged/*` از روی CSSِ اصلیِ قالب باکالا و ووکامرس ساخته شده‌اند
و `includes/css-purge.php` آن‌ها را به‌جای اصل بارگذاری می‌کند — **فقط** وقتی نسخه‌ی قالب و ووکامرس با
`purged/manifest.json` برابر باشد (با به‌روزرسانیِ قالب/ووکامرس خودکار فایلِ اصلی برمی‌گردد).

## بازسازی (پس از به‌روزرسانیِ قالب یا ووکامرس)
1. HTMLِ ~۶۶ صفحه‌ی واقعیِ سایت را در رایانه و گوشی با `?LSCWP_CTRL=before_optm` بگیرید ← `html/` (هر دو UA).
2. همه‌ی اسکریپت‌های آن صفحه‌ها ← `js_all/`؛ قالب‌های PHPِ سمتِ کاربرِ قالب ← `tpl_fe/` (از `/wp-json/stland/v1/theme-files`).
3. CSSِ اصلی: رایانه ← `css/` (`assets/css/{plus-rtl.min,bootstrap.min,all.min}.css` + سه فایلِ ووکامرس)؛
   گوشی ← `cssm/` (`assets-mobile/css/{plus-rtl.min,bootstrap.min,all.min,mobile-filters,mt}.css`).
4. `npm i purgecss@6 postcss` سپس `bash build.sh && python3 mk2.py` ← خروجی در `final/`.
5. نسخه‌ها و `build` را در `manifest.json` به‌روز کنید؛ پیش از انتشار دو نسخه را (با `?stlh_nopurge=1` در برابر پیش‌فرض) روی صفحه‌ها مقایسه کنید.

نکته‌ها: `fontFace/keyframes/variables` عمداً خاموش‌اند (متغیر/فونتِ یک فایل در فایلِ دیگر استفاده می‌شود)؛
قاعده‌های دارای `:is()/:where()/:has()` با `/* purgecss ignore */` نگه داشته می‌شوند؛ استخراجِ نام‌کلاس‌ها به سبکِ Tailwind است (`lg:w-16`).
خاموش کردنِ اضطراری: گزینه‌ی `stlh_css_purge` = `0`، یا `?stlh_nopurge=1`.
