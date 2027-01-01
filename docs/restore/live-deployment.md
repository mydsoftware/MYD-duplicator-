# هسته Live Restore و rollback

## وضعیت

`LiveRestoreDeployer` یک primitive مستقل در هسته Restore است؛ هنوز از WordPress admin UI فراخوانی نمی‌شود و در هیچ سایت واقعی deploy اجرا نشده است.

## قرارداد

سازنده دو مسیر صریح می‌گیرد:

- private storage که باید خارج از HTTP document root باشد.
- HTTP document root واقعی که باید از تنظیمات deployment به کلاس داده شود.

`preflight(stagingRoot, liveRoot)` بررسی می‌کند:

- staging یک دایرکتوری واقعی داخل private storage و خارج از document root باشد.
- live root یک WordPress root کامل داخل document root باشد.
- parent document root قابل نوشتن و روی همان filesystem با live root باشد.
- فضای خالی کافی برای کپی staging وجود داشته باشد.
- maintenance marker قبلی وجود نداشته باشد.
- symlink در staging وجود نداشته باشد.
- فایل‌های پایه `index.php`, `wp-config.php`, `wp-admin`, `wp-includes` حاضر باشند.

## Promotion

`deploy(..., 'DEPLOY TO LIVE')`:

1. staging را به یک prepared directory در parent خارج از document root کپی می‌کند.
2. SHA-256 هر فایل کپی‌شده را با مبدأ مقایسه می‌کند.
3. `__myd` و `.maintenance` ریشه staging را deploy نمی‌کند؛ database dump خصوصی به document root منتقل نمی‌شود.
4. permissionها را به policy ثابت تبدیل می‌کند: directoryها 0755، فایل‌های عادی 0644 و `wp-config.php` برابر 0600.
5. maintenance marker می‌گذارد.
6. live root را به rollback directory خارج از document root منتقل و prepared root را به live path ارتقا می‌دهد.
7. maintenance marker را از root جدید حذف می‌کند.
8. rollback directory را حذف نمی‌کند.

این فرایند **دو rename جداگانه** دارد؛ بنابراین atomic filesystem exchange نیست و ممکن است یک بازه کوتاه قطع دسترسی ایجاد شود. rollback در صورت خطای میانی تلاش می‌کند root قبلی را برگرداند.

## Rollback

`rollback(..., 'ROLLBACK LIVE')` root فعلی را به failed directory خارج از document root منتقل و rollback directory را به live path برمی‌گرداند. نسخه جایگزین‌شده برای بررسی باقی می‌ماند.

## محدودیت‌های پیش از اتصال به UI

- این کلاس هنوز به WordPress admin action، capability/nonce، job persistence و ثبت دائمی rollback path متصل نشده است.
- اجرای واقعی فقط پس از دریافت HTTP document root صحیح و بررسی same-filesystem ممکن است.
- URL migration باید پیش از promotion روی staging database انجام شود.
- DB_NAME در wp-config staging بازنویسی می‌شود، اما DB_HOST/DB_USER/DB_PASSWORD، WP_HOME/WP_SITEURL، ABSPATH، WP_CONTENT_DIR و custom path constants خودکار تغییر نمی‌کنند.
- symlinkهای staging عمداً رد می‌شوند؛ نصب‌هایی که uploads یا بخش‌هایی از wp-content را با symlink نگه می‌دارند هنوز پشتیبانی نمی‌شوند.
- backup قدیمی filesystem و database حفظ می‌شود؛ cleanup و retention در این مرحله وجود ندارد.
- CI فقط promotion/rollback را روی دایرکتوری‌های موقت و مستقل تست می‌کند؛ deploy واقعی روی WordPress production انجام نشده است.

## تست

Core CI در Run 53191825851 روی PHP 7.4، 8.2 و 8.4 در هر نسخه 60 تست موفق داشته است؛ تست‌ها شامل preflight، تأیید صریح، عدم انتشار `__myd`، permissionها، promotion، rollback و رد symlink هستند.
