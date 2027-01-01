# Staged Restore Pipeline

## اجرای فعلی
RestoreJobRunner اجرای restore را به Job Repository و lock سایت متصل می‌کند:

1. job از pending به scanning می‌رود.
2. ZIP inspector archive و Manifest را قبل از استخراج بررسی می‌کند.
3. اگر artifact دیتابیس وجود داشته باشد، وجود importer و خالی بودن schema مقصد را قبل از استخراج کنترل می‌کند.
4. job به archiving می‌رود و archive فقط در یک staging directory جدید استخراج می‌شود.
5. job به finalizing می‌رود و Database JSONL در schema staging خالی import می‌شود.
6. در موفقیت، job به completed می‌رود؛ در شکست، job غیرنهایی به failed منتقل می‌شود.
7. lock سایت در تمام مسیرها آزاد می‌شود.

## مرز Restore
این pipeline فقط staged restore است. فایل‌ها در staging directory و دیتابیس در schema جداگانه بازیابی می‌شوند. هنوز هیچ فایلی روی document root زنده جایگزین نمی‌شود و هیچ تغییر URL یا wp-config.php انجام نمی‌شود.

## Failure behavior
- اگر archive نامعتبر باشد، extraction شروع نمی‌شود.
- اگر package شامل database artifact باشد و importer/schema خالی موجود نباشد، job پیش از extraction fail می‌شود.
- اگر extraction پس از شروع شکست بخورد، extractor staging را پاک می‌کند.
- اگر DB import بعد از extraction شکست بخورد، فایل‌های staging پاک می‌شوند؛ اما DDL در MySQL implicit commit دارد و ممکن است بخشی از schema مقصد باقی بماند. دیتابیس staging را حذف و از نو بسازید.
- هیچ rollback اتمیک برای کل filesystem + database ارائه نمی‌شود.

## تست
علاوه بر MariaDB package test، WordPress E2E در دو ماتریس WP 6.2/PHP 7.4 و WP latest/PHP 8.4 یک Full backup واقعی می‌سازد، فایل‌ها و دیتابیس را در staging جدید restore می‌کند و URL migration را روی گزینه‌های WordPress و داده serialized بررسی می‌کند. این تست، deployment روی سایت زنده یا تغییر مسیر filesystem را اثبات نمی‌کند.
