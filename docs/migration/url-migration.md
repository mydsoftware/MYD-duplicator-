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

## محدودیت‌ها
- فقط URL exact و case-sensitive؛ protocol variants، trailing slash variants و دامنه‌های متفاوت باید جداگانه درخواست شوند.
- path rewrite در filesystem و serializationهای سفارشی انجام نمی‌شود.
- JSON، BLOB، binary، ستون‌های generated و جدول‌های فاقد PK فعلاً تغییر نمی‌کنند.
- custom serialization در `C:` قابل بازنویسی نیست.
- تغییرات روی دیتابیس زنده بدون backup قبلی و staging/maintenance window توصیه نمی‌شود.
- این موتور هنوز به UI/WordPress admin action و فرآیند کامل انتقال سایت متصل نشده است.
