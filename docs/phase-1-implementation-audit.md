# ممیزی اجرایی فاز ۱ — MYD Duplicator

تاریخ ممیزی: 2027-01-01  
شاخه: phase/1-commercial-core  
PR: #4 — Draft

## نتیجه اجرایی
هسته‌های مستقل Backup، ZIP Archive، Database Dump/Import، Staged Restore و URL Migration پیاده‌سازی شده‌اند. عملیات مدیریتی اولیه WordPress نیز به‌صورت فرم‌ها و admin-post handlerهای محافظت‌شده اضافه شده است. تست full-site روی WordPress واقعی در CI از ساخت Backup تا restore فایل‌ها و دیتابیس به staging و اجرای URL migration روی دیتابیس staging موفق است.

این نتیجه به معنی آمادگی انتشار یا تکمیل کامل فاز ۱ نیست. Live deployment، worker مستقل و recovery، DupArchive، performance و بخش‌هایی از adversarial security هنوز باز هستند.

## شواهد قابل بازتولید
- WordPress E2E: 36 assertion در هر دو ماتریس PHP 7.4 + WP 6.2 و PHP 8.4 + WP latest — Run 53190624352.
- Core: 60 تست در هر نسخه PHP 7.4/8.2/8.4 شامل wp-config rewriter و LiveRestoreDeployer — Run 53191825851.
- Database: 39 تست integration در هر نسخه PHP 7.4/8.2/8.4 شامل filesystem path migration — Run 53190729972.
- SVN snapshot زیر vendor/upstream/duplicator-lite در تغییرات شاخه دست‌نخورده باقی مانده است.

## کنترل‌های امنیتی موجود
- Manifest versioned، canonical relative paths و SHA-256.
- ZIP source symlink، Unix symlink entry، traversal، extra-entry، compression-ratio و existing staging rejection.
- استخراج فقط به staging directory جدید، بدون overwrite.
- Database import فقط به schema staging کاملاً خالی؛ وجود table یا view موجب رد preflight می‌شود.
- Database import با Prepared Statement و batch transactions.
- Job persistence با optimistic version transitions، recent job listing و FileLock بین processها.
- Backup/Restore از طریق WP-Cron صف‌بندی می‌شوند؛ worker callback و job status listing پیاده‌سازی شده و lock contention retry زمان‌بندی می‌شود. Restore در staging، DB_NAME literal را در wp-config.php بازنویسی می‌کند؛ URL/path database migrator نیز dry-run/apply دارد.
- عملیات Admin فقط با `manage_options` و nonce، از مسیر `admin_post_*`؛ دانلود نیز با capability/nonce و archive basename مجاز کنترل می‌شود.
- Private storage با بررسی خروج از `ABSPATH` و permission هدف 0700؛ مسیر قابل تنظیم با `MYD_DUPLICATOR_PRIVATE_DIR`.
- خطاهای Backup/Restore به وضعیت failed منتقل می‌شوند و lock در finally آزاد می‌شود.

## محدودیت‌های فنی مهم
1. WP-Cron queue و worker callback اضافه شده، اما هر job داخل یک درخواست cron به‌صورت synchronous اجرا می‌شود؛ worker مستقل CLI/daemon، lease/heartbeat، bounded retry، stale-job recovery، cancellation و resume وجود ندارد.
2. RestoreJobRunner فقط staging ایجاد می‌کند؛ فایل‌ها را روی document root زنده deploy نمی‌کند.
3. live deployment هنوز اجرا نمی‌شود؛ staged wp-config فقط DB_NAME literal را تغییر می‌دهد و database path migration فقط text/serialized values را پوشش می‌دهد. فایل‌های واقعی، custom path constants، URL constants و permissions مقصد در live deployment هنوز نیازمند rewrite/validation هستند.
4. Database importer کل schema را اتمیک restore نمی‌کند؛ DDLهای MySQL implicit commit دارند. پس از خطا، staging database را حذف و از نو بسازید.
5. Database dump فعلاً BASE TABLEها را پوشش می‌دهد؛ VIEW/TRIGGER/PROCEDURE/FUNCTION/EVENT پشتیبانی نمی‌شوند.
6. جدول‌های non-transactional snapshot سازگار تضمین‌شده ندارند.
7. یک ردیف دیتابیس تا سقف 512 MiB می‌تواند در حافظه قرار گیرد؛ streaming در سطح row کامل نیست.
8. فایل‌های خالی/دایرکتوری‌های خالی، symlinkهای filesystem، permission و mtime به‌طور کامل حفظ نمی‌شوند.
9. Backup فایل‌ها و Database در یک snapshot اتمیک مشترک گرفته نمی‌شوند.
10. ZIP adversarial matrix کامل نیست: ZIP64، encrypted، truncated/CRC، duplicate central-directory entries، entry-count exhaustion و TOCTOU هنوز نیازمند تست هستند.
11. DupArchive adapter پیاده‌سازی نشده است.
12. UI اولیه Backup/Restore در WordPress موجود است، اما تست callback-level برای کاربر ناشناس، nonce مفقود و نبود nopriv endpoint پاس شده است؛ تست HTTP واقعی برای درخواست معتبر/redirect/download، job progress UI و اجرای async هنوز کامل نیست.
13. امضای رمزنگاری‌شده Manifest و authenticity verification وجود ندارد؛ SHA-256 فقط integrity را در برابر تغییرات تصادفی/قابل‌تشخیص بررسی می‌کند.

## Release gates باقی‌مانده
- Live restore/deployment روی مقصد تغییر دامنه با rollback و recovery.
- worker مستقل/قابل‌بازیابی، lease/heartbeat و interruption recovery؛ WP-Cron worker اولیه موجود است.
- اتصال LiveRestoreDeployer به WordPress admin، ثبت rollback path و تست HTTP/real server.
- DupArchive و تکمیل adversarial ZIP matrix.
- Large-site/large-database و resource-budget tests.
- تکمیل تست HTTP و UX عملیات مدیریتی WordPress، مشاهده jobها و اجرای async.
- Final release audit و dependency/asset licensing clearance.

## مرز upstream
هیچ فایل زیر vendor/upstream/duplicator-lite در PR فعلی تغییر نکرده است. این snapshot همچنان مرجع baseline است و تمام تغییرات MYD در مسیرهای مستقل قرار دارند.

## تصمیم
عملیات مدیریتی اولیه در UI و runner E2E تأیید شده‌اند؛ با این حال تست مستقیم HTTP handlerها و سایر Release gates باز هستند. PR #4 باید Draft بماند و Issue #3 باز باشد. از وضعیت فعلی نباید ادعای «فاز ۱ کامل» یا «آماده انتشار تجاری» برداشت شود.
