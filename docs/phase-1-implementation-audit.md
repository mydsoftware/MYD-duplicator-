# ممیزی اجرایی فاز ۱ — MYD Duplicator

تاریخ ممیزی: 2027-01-01  
شاخه: phase/1-commercial-core  
PR: #4 — Draft

## نتیجه اجرایی
هسته‌های مستقل Backup، ZIP Archive، Database Dump/Import، Staged Restore و URL Migration پیاده‌سازی شده‌اند. تست full-site روی WordPress واقعی در CI از ساخت Backup تا restore فایل‌ها و دیتابیس به staging و اجرای URL migration روی دیتابیس staging موفق است.

این نتیجه به معنی آمادگی انتشار یا تکمیل کامل فاز ۱ نیست. Live deployment، async worker، recovery، DupArchive، performance و بخش‌هایی از adversarial security هنوز باز هستند.

## شواهد قابل بازتولید
- Core: 45 تست در هر یک از PHP 7.4، 8.2 و 8.4 — Run 53186304525.
- Database: 45 core + 34 integration tests در هر نسخه PHP — Run 53186304719.
- WordPress E2E: 11 assertion در هر دو ماتریس PHP 7.4 + WP 6.2 و PHP 8.4 + WP latest — Run 53186304571.
- SVN snapshot زیر vendor/upstream/duplicator-lite در تغییرات شاخه دست‌نخورده باقی مانده است.

## کنترل‌های امنیتی موجود
- Manifest versioned، canonical relative paths و SHA-256.
- ZIP source symlink، Unix symlink entry، traversal، extra-entry، compression-ratio و existing staging rejection.
- استخراج فقط به staging directory جدید، بدون overwrite.
- Database import فقط به schema staging کاملاً خالی؛ وجود table یا view موجب رد preflight می‌شود.
- Database import با Prepared Statement و batch transactions.
- Job persistence با optimistic version transitions و FileLock بین processها.
- خطاهای Backup/Restore به وضعیت failed منتقل می‌شوند و lock در finally آزاد می‌شود.

## محدودیت‌های فنی مهم
1. BackupJobRunner و RestoreJobRunner synchronous هستند؛ queue، async worker، lease/heartbeat، cancellation و resume وجود ندارد.
2. RestoreJobRunner فقط staging ایجاد می‌کند؛ فایل‌ها را روی document root زنده deploy نمی‌کند.
3. wp-config.php، filesystem paths، URL variants و permissions مقصد در restore نهایی rewrite نمی‌شوند.
4. Database importer کل schema را اتمیک restore نمی‌کند؛ DDLهای MySQL implicit commit دارند. پس از خطا، staging database را حذف و از نو بسازید.
5. Database dump فعلاً BASE TABLEها را پوشش می‌دهد؛ VIEW/TRIGGER/PROCEDURE/FUNCTION/EVENT پشتیبانی نمی‌شوند.
6. جدول‌های non-transactional snapshot سازگار تضمین‌شده ندارند.
7. یک ردیف دیتابیس تا سقف 512 MiB می‌تواند در حافظه قرار گیرد؛ streaming در سطح row کامل نیست.
8. فایل‌های خالی/دایرکتوری‌های خالی، symlinkهای filesystem، permission و mtime به‌طور کامل حفظ نمی‌شوند.
9. Backup فایل‌ها و Database در یک snapshot اتمیک مشترک گرفته نمی‌شوند.
10. ZIP adversarial matrix کامل نیست: ZIP64، encrypted، truncated/CRC، duplicate central-directory entries، entry-count exhaustion و TOCTOU هنوز نیازمند تست هستند.
11. DupArchive adapter پیاده‌سازی نشده است.
12. MYD diagnostics page فقط‌خواندنی است؛ عملیات اختصاصی MYD از طریق WordPress admin UI هنوز ارائه نشده است.
13. امضای رمزنگاری‌شده Manifest و authenticity verification وجود ندارد؛ SHA-256 فقط integrity را در برابر تغییرات تصادفی/قابل‌تشخیص بررسی می‌کند.

## Release gates باقی‌مانده
- Live restore/deployment روی مقصد تغییر دامنه با rollback و recovery.
- Async worker و interruption recovery.
- DupArchive و تکمیل adversarial ZIP matrix.
- Large-site/large-database و resource-budget tests.
- WordPress admin operations و UX.
- Final release audit و dependency/asset licensing clearance.

## مرز upstream
هیچ فایل زیر vendor/upstream/duplicator-lite در PR فعلی تغییر نکرده است. این snapshot همچنان مرجع baseline است و تمام تغییرات MYD در مسیرهای مستقل قرار دارند.

## تصمیم
PR #4 باید Draft بماند و Issue #3 باز باشد تا Release gates بالا با تست و evidence واقعی بسته شوند. از وضعیت فعلی نباید ادعای «فاز ۱ کامل» یا «آماده انتشار تجاری» برداشت شود.
