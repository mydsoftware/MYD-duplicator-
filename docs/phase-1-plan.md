# برنامه اجرایی فاز ۱ — هسته تجاری MYD Duplicator

## هدف
ساخت هسته قابل اتکا برای چرخه Backup و Restore، با مرز روشن میان منطق دامنه MYD و snapshot تغییرنیافته Duplicator Lite 5.3.1.

## قواعد غیرقابل‌مذاکره
- تمام کد اختصاصی در مسیر `myd/` و تست‌ها در `tests/myd/` قرار می‌گیرند.
- مسیر `vendor/upstream/duplicator-lite/` در این فاز تغییر نمی‌کند.
- PHP پایه 7.4 است؛ از قابلیت‌های ناسازگار با PHP 7.4 استفاده نمی‌شود.
- عملیات طولانی باید قطعه‌ای، قابل توقف و قابل بازیابی باشند؛ بارگذاری کامل archive در حافظه ممنوع است.
- هر job دارای شناسه، وضعیت، زمان شروع/پایان، پیشرفت و خطای قابل ممیزی است.
- اجرای هم‌زمان jobهای متعارض باید با lock اتمیک کنترل شود.
- manifest و checksum مستقل از فرمت archive تعریف می‌شوند.
- Restore پیش از استخراج باید archive و manifest را اعتبارسنجی کند.
- هیچ عملیات destructive بدون کنترل capability و تأیید صریح انجام نمی‌شود.
- AI خارج از محدوده V1 است.

## دامنه و ترتیب اجرا

### 1. Core lifecycle و concurrency
- مدل وضعیت job و transitionهای مجاز.
- قرارداد repository برای persistence.
- lock بین‌پردازه‌ای با timeout و آزادسازی مطمئن.
- cancellation و failure باید terminal state باشند.
- جلوگیری از اجرای دوباره transition نامعتبر.

### 2. Backup pipeline
- تعریف قرارداد Scan، Database Dump، Archive Writer و Manifest.
- پیمایش فایل به‌صورت streaming/chunked.
- فیلتر مسیرها و exclusionهای حساس.
- پشتیبانی از Full، Files-only و Database-only.
- کنترل فضای آزاد، memory و time budget.
- ثبت checkpoint برای ادامه کار.

### 3. Archive و integrity
- adapter برای ZIP و DupArchive بدون قفل‌کردن domain به یک engine.
- تولید manifest قطعی و مرتب‌شده.
- SHA-256 برای هر artifact و فایل‌های manifest.
- تشخیص فایل تغییرکرده حین backup.
- اعتبارسنجی اندازه، تعداد فایل و checksum.
- محدودیت اندازه/تعداد ورودی و سیاست مقابله با archive bomb.

### 4. Database
- dump قطعه‌ای و قابل ادامه.
- حفظ charset، collation، view و ساختار جدول‌ها در حد پشتیبانی engine.
- عدم نگهداری کل dump در حافظه.
- ثبت checkpoint و گزارش خطای دقیق.
- آزمون دیتابیس بزرگ و داده‌های BLOB.

### 5. Restore و Recovery
- preflight مستقل از عملیات نوشتن.
- اعتبارسنجی manifest و archive قبل از استخراج.
- استخراج به مسیر staging محدود و امن.
- جلوگیری از traversal، symlink escape و overwrite ناخواسته.
- بازیابی DB با batch و checkpoint.
- rollback/cleanup کنترل‌شده و ثبت نتیجه.
- dry-run و گزارش تفاوت‌های محیط مقصد.

### 6. Migration
- تشخیص source/destination و پیش‌نیازهای مقصد.
- نگاشت URL و مسیر فایل به‌صورت مرحله‌ای.
- Search & Replace سازگار با داده serialize شده WordPress؛ استفاده از replace ساده SQL ممنوع.
- تولید گزارش قبل/بعد و امکان توقف امن.

## فازبندی داخلی
- 1A: Domain contracts، state machine، lock و test harness.
- 1B: Scan و Backup orchestration.
- 1C: Manifest، checksum و archive adapters.
- 1D: Database dump/restore.
- 1E: Restore preflight، extraction hardening و recovery.
- 1F: Migration و end-to-end validation.

## معیارهای پذیرش فاز
1. تست transitionها و lock در چند process موفق باشد.
2. Backup کوچک و بزرگ بدون خواندن کامل داده‌ها در RAM انجام شود.
3. Full / Files-only / DB-only خروجی قابل اعتبارسنجی بسازند.
4. manifest deterministic و checksum verification قابل تکرار باشد.
5. archive مخرب، traversal، symlink، duplicate path و bomb رد شوند.
6. Restore روی سایت آزمایشی و مقصد تغییر دامنه با گزارش کامل انجام شود.
7. interruption و restart منجر به corruption یا overwrite خاموش نشود.
8. تست‌های PHP 7.4 تا نسخه‌های هدف و WordPress integration سبز باشند.
9. upstream snapshot بدون تغییر بماند.
10. مستندات، threat model، feature matrix و گزارش شواهد به‌روز شوند.

## وضعیت
- [x] شاخه اختصاصی فاز ایجاد شد.
- [x] قرارداد اولیه lifecycle و integrity در حال پیاده‌سازی است.
- [ ] مراحل 1B تا 1F هنوز اجرا و تست نشده‌اند.
- [ ] فاز تا عبور تمام معیارهای پذیرش بسته نخواهد شد.
