# وضعیت پروژه

آخرین به‌روزرسانی: 2027-01-01

## وضعیت کلی
- [x] مخزن GitHub و دسترسی نوشتن بررسی شد.
- [x] مستندات پایه، معماری هدف، نقشه راه و ماتریس قابلیت‌ها ثبت شد.
- [x] نسخه رسمی هدف Duplicator Lite 5.3.1 از WordPress.org SVN دریافت شد.
- [x] سورس upstream در `vendor/upstream/duplicator-lite/` ثبت شد؛ 1,990 فایل طبق Manifest.
- [x] فایل‌های Manifest و SHA-256 در `vendor/upstream/` ایجاد شدند.
- [x] اجرای Workflow دریافت سورس با موفقیت پایان یافت (Run: 53152281393).
- [x] وجود فایل اصلی، نسخه 5.3.1، مجوز GPLv2-or-later و ساختار اولیه کد بررسی شد.
- [ ] ممیزی کامل مجوز dependencyها و assetهای ثالث.
- [ ] ممیزی عمیق امنیتی مسیرهای Backup/Restore/Installer/AJAX/REST.
- [ ] تحلیل کامل وابستگی‌ها و نقاط توسعه/هوک‌ها.
- [ ] اجرای PHP lint و تست‌های پایه در ماتریس نسخه‌های PHP/WordPress.
- [ ] تثبیت معماری اجرایی و baseline تست‌شده.
- [ ] پیاده‌سازی قابلیت‌های MYD و آماده‌سازی بسته‌های ژاکت/راست‌چین.

## منبع upstream
- صفحه رسمی: https://wordpress.org/plugins/duplicator/
- SVN رسمی: https://plugins.svn.wordpress.org/duplicator/
- نسخه: 5.3.1
- مسیر: `vendor/upstream/duplicator-lite/`
- تعداد فایل طبق Manifest: 1,990
- Workflow run: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53152281393
- Snapshot commit (run head): `4bd6ff0b67fdc02a3dfb6804087310f80932b2a2`
- سیاست: این مسیر snapshot تغییرنیافته upstream است؛ کد MYD بیرون از این مسیر توسعه می‌یابد.

## یافته‌های اولیه ممیزی
- فایل اصلی، نسخه 5.3.1، حداقل PHP 7.4 و WordPress 6.2 را اعلام می‌کند.
- مجوز اعلام‌شده در هدر و readme، GPLv2 یا بالاتر است؛ فایل `license.txt` متن GPLv2 را دارد.
- ساختار اصلی شامل `src/Core`, `src/Package`, `src/Libs`, `src/Utils`, `src/Controllers`, `src/Ajax` و `src/RESTPoints` است.
- وابستگی‌های PHP به‌صورت prefixed در `vendor-prefixed` قرار دارند؛ ممیزی مجوز تک‌تک آن‌ها هنوز کامل نیست.
- سورس upstream حاوی کدهای مرتبط با AI و AI-ready addon است؛ AI در محصول MYD V1 خارج از Scope باقی می‌ماند. Snapshot اصلی دست‌کاری نمی‌شود و باید در لایه محصول/بسته‌بندی MYD غیرفعال یا مستثنا شود.
- فایل‌های upstream حاوی برند، URLها و copyright Snap Creek هستند؛ الزامات GPL حفظ noticeها را می‌طلبد. ریبرندینگ رابط محصول نباید به حذف noticeهای حقوقی یا ایجاد ادعای مالکیت بر کد upstream منجر شود.

## ورودی‌های لازم برای ادامه
1. محیط تست WordPress با PHP و MySQL/MariaDB برای تست‌های integration و end-to-end.
2. تعیین نام تجاری نهایی محصول پیش از آماده‌سازی بسته‌های فروش.
3. تطبیق شرایط جاری ژاکت و راست‌چین در زمان انتشار.

## محدودیت اطلاعات
نسخه Duplicator Pro در اختیار پروژه نیست. قابلیت‌های Pro از مستندات عمومی به‌عنوان نیازمندی استخراج می‌شوند؛ تطبیق رفتاری با سورس Pro انجام نشده است.

## قاعده گزارش‌دهی
هیچ قابلیت یا تستی تا زمان پیاده‌سازی/اجرای واقعی تکمیل‌شده اعلام نمی‌شود. گزارش تست باید commit SHA، محیط، نسخه‌ها، دستور اجرا و نتیجه واقعی را ثبت کند.
