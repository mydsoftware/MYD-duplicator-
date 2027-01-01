# موتور مهاجرت URL در فاز ۱

## قابلیت فعلی
`SerializedValueRewriter` بدون اجرای `unserialize()` و بدون instantiate کردن objectها، ساختار PHP serialization را parse می‌کند و فقط string valueها را بازنویسی می‌کند. طول بایتی string پس از جایگزینی دوباره محاسبه می‌شود.

- آرایه‌ها و object property valueها پیمایش می‌شوند.
- کلیدهای آرایه و نام propertyها تغییر نمی‌کنند.
- class name و reference tokenها حفظ می‌شوند.
- payload سفارشی `C:` opaque است و عمداً دست‌نخورده باقی می‌ماند.
- مقدارهای plain text با جایگزینی exact/case-sensitive پردازش می‌شوند.
- رشته خالی برای search رد می‌شود.

## Database migrator
`PdoWordPressUrlMigrator` با دو اتصال مجزای PDO (reader و writer) کار می‌کند. فقط ستون‌های CHAR/VARCHAR/TEXT را بررسی می‌کند؛ کلید اصلی را تغییر نمی‌دهد. جدول فاقد Primary Key و ستون‌های غیرمتنی در گزارش skipped ثبت می‌شوند.

- اجرای پیش‌فرض dry-run است.
- حالت apply فقط مقادیر تغییرکرده را به‌روزرسانی می‌کند.
- WHERE شامل Primary Key و مقدار قبلی فیلدهای تغییرکرده است تا تغییر هم‌زمان شخص ثالث بی‌صدا overwrite نشود.
- writeها در batch محدود commit می‌شوند.
- گزارش شامل جدول‌ها، ردیف‌ها، مقادیر تغییرکرده و conflictها است.

## مهاجرت مسیر فایل‌سیستم
متد `migrateFilesystemPath(oldPath, newPath, dryRun, batchSize)` از همان موتور امن برای جایگزینی exact/case-sensitive مسیرهای مطلق در ستون‌های متنی و مقادیر serialized استفاده می‌کند. dry-run پیش‌فرض است و apply دارای optimistic comparison و batch commit است. این قابلیت محتوای فایل‌ها یا مسیرهای واقعی روی دیسک را جابه‌جا نمی‌کند.

## بازنویسی wp-config.php
`WpConfigRewriter` با `token_get_all()` فایل PHP را بدون اجرا parse می‌کند و فقط یک تعریف literal از `DB_NAME` را بازنویسی می‌کند. تعریف تکراری، مقدار غیر literal، نام دیتابیس نامعتبر یا نبود تعریف یکتا باعث fail-closed می‌شود. `RestoreJobRunner` در صورت دریافت target database name، پیش از completed کردن job، `wp-config.php` در staging را به database مقصد متصل می‌کند.

## محدودیت‌ها
- فقط URL/path exact و case-sensitive؛ protocol variants، trailing slash variants و دامنه/مسیرهای متفاوت باید جداگانه درخواست شوند.
- این path migrator فایل‌ها را روی filesystem move/rename نمی‌کند و مسیرهای hard-coded در PHP، custom serializationهای opaque و BLOB را تغییر نمی‌دهد.
- JSON، BLOB، binary، ستون‌های generated و جدول‌های فاقد PK فعلاً تغییر نمی‌کنند.
- custom serialization در `C:` قابل بازنویسی نیست.
- تغییرات روی دیتابیس زنده بدون backup قبلی و staging/maintenance window توصیه نمی‌شود.
- rewrite فایل config فقط DB_NAME literal را تغییر می‌دهد؛ DB_HOST/DB_USER/DB_PASSWORD، ABSPATH، WP_CONTENT_DIR، WP_HOME و WP_SITEURL constants بازنویسی نمی‌شوند.
- اگر wp-config.php خارج از ABSPATH قرار داشته و در آرشیو نباشد، staged restore با target database name fail می‌شود؛ capture فایل config خارج از root هنوز پشتیبانی نشده است.
- این ابزارها هنوز به live deployment/rollback کامل متصل نشده‌اند.
