# قالب داخلی Database Dump

## قالب
خروجی Database در V1 فعلاً JSON Lines با پسوند `.jsonl` است. هر خط یک JSON مستقل دارد:
- رکورد `table`: نام جدول، دستور `CREATE TABLE` و نام ستون‌ها به‌صورت Base64.
- رکورد `row`: نام جدول و مقادیر ردیف؛ هر مقدار غیر NULL به‌صورت Base64 و مقدار SQL NULL به‌صورت JSON null.

Base64 برای حفظ بایت‌های BLOB، رشته‌های UTF-8، newline و داده‌های غیر UTF-8 استفاده می‌شود. هیچ dump کامل یا مجموعه کامل ردیف‌ها در حافظه ساخته نمی‌شود؛ هر ردیف به‌صورت جداگانه خوانده و نوشته می‌شود.

## رفتار پیاده‌سازی فعلی
- فقط جدول‌های پایه (BASE TABLE) در `SHOW FULL TABLES` پردازش می‌شوند.
- نام جدول‌ها مرتب می‌شوند تا خروجی قابل تکرارتر باشد.
- خواندن با PDO MySQL و queryهای unbuffered انجام می‌شود.
- تراکنش `REPEATABLE READ` برای snapshot جدول‌های transactional باز می‌شود.
- جدول‌های غیرتراکنشی مانند MyISAM snapshot سازگار تضمین‌شده ندارند.
- واردسازی با Prepared Statement و transaction batch انجام می‌شود.
- foreign key checks در زمان import موقتاً غیرفعال و در پایان دوباره فعال می‌شوند.
- DDL از `SHOW CREATE TABLE` گرفته می‌شود؛ importer نام جدول اعلام‌شده در رکورد را با prefix دستور CREATE تطبیق می‌دهد.
- فایل مقصد dump و فایل خروجی archive نباید از قبل وجود داشته باشند.
- caller می‌تواند نام جدول‌های داخلی/volatile را به‌صورت exact در exclusion list قرار دهد؛ WordPress E2E جدول job-control با پیشوند سایت را از snapshot دیتابیس حذف می‌کند تا وضعیت در حال اجرای job وارد backup نشود.

## محدودیت‌های صریح
این نسخه هنوز موارد زیر را پوشش نمی‌دهد:
- VIEW، TRIGGER، PROCEDURE، FUNCTION، EVENT، USER، GRANT و database-level settings.
- checkpoint/resume در میانه dump یا import.
- تضمین snapshot برای engineهای غیرتراکنشی.
- محدودسازی اندازه BLOB در سطح stream؛ یک ردیف به‌صورت کامل در حافظه PHP قرار می‌گیرد و سقف پیش‌فرض رکورد 512 MiB است.
- import اتمیک کل دیتابیس؛ DDL در MySQL/MariaDB implicit commit دارد. در شکست import ممکن است بخشی از schema/data در مقصد باقی بماند.

## پیش‌شرط Restore
Importer باید روی schema کاملاً خالی و staging اجرا شود؛ وجود هر table یا view باعث رد preflight می‌شود. روی دیتابیس زنده یا دیتابیسی که داده مهم دارد اجرا نشود. پس از خطا، دیتابیس staging را حذف و از نو بسازید؛ rollback تراکنش، DDLهای قبلی را برنمی‌گرداند.

این قالب داخلی MYD است و هدف آن interchange عمومی با ابزارهای SQL dump نیست.
