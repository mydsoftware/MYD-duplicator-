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
- [x] PdoJobRepository برای persistence وضعیت، payload، progress و timestamps با optimistic version.
- [x] lock فایل با timeout، آزادسازی و کنترل اولیه symlink/inode.
- [x] cancellation و failure به‌عنوان terminal state در state machine.
- [x] جلوگیری از transition نامعتبر.
- [x] آزمون lock بین دو process مستقل PHP و جلوگیری از stale-state transition.
- [ ] event/audit log، lease/heartbeat و recovery jobهای stale.

### 2. Backup pipeline
- [x] Scan، Database Dump، Archive Writer و Manifest به‌صورت primitiveهای قابل ترکیب.
- [x] پیمایش فایل lazy و hash قطعه‌ای؛ محتوای فایل در RAM بارگذاری کامل نمی‌شود.
- [x] فیلتر مسیرها و exclusion subtree.
- [x] پشتیبانی از Full، Files-only و Database-only در BackupPackageBuilder.
- [ ] کنترل فضای آزاد، memory و time budget در orchestration.
- [x] BackupJobRunner هم‌زمان با state transitions، site lock و failure persistence.
- [ ] worker غیرهم‌زمان، checkpoint/resume و cancellation اجرایی.

### 3. Archive و integrity
- [x] ZIP writer و inspector؛ DupArchive adapter هنوز وجود ندارد.
- [x] تولید manifest قطعی و مرتب‌شده.
- [x] SHA-256 برای فایل‌ها، manifest و archive.
- [x] تشخیص تغییر منبع حین hash/archive.
- [x] اعتبارسنجی اندازه، تعداد فایل، path و checksum.
- [x] سقف اندازه/تعداد/نسبت فشرده‌سازی در inspector.
- [ ] تکمیل adversarial matrix؛ traversal، archive source symlink، Unix symlink entry، extra-entry، compression-ratio و existing-staging تست شده‌اند؛ ZIP64، encrypted، truncated/CRC و exhaustive limits باقی‌اند.

### 4. Database
- [x] dump قطعه‌ای ردیف‌به‌ردیف در JSONL داخلی؛ هر ردیف به‌صورت bounded record.
- [x] حفظ schema جدول‌های پایه، charset/collation موجود در CREATE TABLE، متن، NULL و BLOB.
- [x] استفاده از repeatable-read snapshot برای جدول‌های transactional؛ non-transactional best-effort.
- [x] import با Prepared Statement و transaction batch.
- [ ] پشتیبانی VIEW/TRIGGER/PROCEDURE/FUNCTION/EVENT و checkpoint/resume.
- [ ] آزمون دیتابیس بزرگ و ردیف‌های بزرگ‌تر از سقف پیش‌فرض.

### 5. Restore و Recovery
- [x] preflight archive/Manifest و empty staging database قبل از extraction.
- [ ] preflight کامل محیط WordPress و سازگاری مقصد.
- [x] اعتبارسنجی manifest و archive قبل از استخراج.
- [x] استخراج به staging directory جدید و محدود.
- [x] رد traversal، duplicate path، symlink archive و overwrite.
- [x] import دیتابیس در batchهای محدود به staging schema خالی؛ import کامل schema اتمیک نیست.
- [x] RestoreJobRunner برای staged restore، failure state و site lock.
- [x] WordPress full-site backup و staged restore واقعی در CI روی WP 6.2/PHP 7.4 و WP latest/PHP 8.4.
- [ ] rollback/cleanup تراکنشی کل restore و resume پس از interruption.
- [ ] dry-run اختلاف محیط مقصد و deployment نهایی WordPress.

### 6. Migration
- [ ] تشخیص source/destination و preflight کامل مقصد.
- [ ] نگاشت filesystem path و URL variants.
- [x] URL exact replacement برای ستون‌های CHAR/VARCHAR/TEXT با parser serialization مستقل از unserialize.
- [x] dry-run، گزارش ردیف/مقدار و optimistic conflict check.
- [x] URL migration روی دیتابیس WordPress واقعی در staging، شامل optionهای serialized.
- [ ] UI/WordPress integration، stop/resume و گزارش before/after کامل.

## اتصال WordPress Admin — تحویل جزئی

- [x] صفحه Tools برای MYD با فرم Full Backup و staged Restore.
- [x] handlerهای اختصاصی `admin_post_*` برای Backup، Restore و Download؛ بدون endpoint عمومی.
- [x] بررسی `manage_options` و nonce برای عملیات.
- [x] private storage خارج از `ABSPATH` با permission هدف 0700 و نام‌گذاری/اعتبارسنجی محدود آرشیو.
- [x] Backup کامل از طریق BackupJobRunner و حذف جدول job-control از dump.
- [x] staged restore به دایرکتوری جدید و database از قبل ایجادشده و خالی؛ رد دیتابیس زنده.
- [x] staged wp-config.php DB_NAME rewrite با token parser امن و fail-closed.
- [x] database text/serialized filesystem path migration با dry-run و optimistic conflict checks.
- [x] صف‌بندی jobهای Backup/Restore با WP-Cron و worker callback مبتنی بر job ID.
- [x] صفحه وضعیت 20 job اخیر با status/progress/error و retry زمان‌بندی‌شده هنگام lock contention.
- [x] تست callback-level برای رد کاربر ناشناس، nonce مفقود و نبود endpointهای nopriv.
- [ ] تست HTTP واقعی برای درخواست معتبر، redirect، دانلود و رفتار مرورگر.
- [ ] اجرای واقعی cron در محیط staging با DISABLE_WP_CRON و system cron.
- [x] UI مشاهده وضعیت jobها و progress پایه؛ worker اولیه WP-Cron.
- [ ] worker مستقل CLI/daemon، lease/heartbeat، bounded retry، stale-job recovery، cancellation و checkpoint/resume.
- [ ] retention، quota، free-space guard و cleanup خودکار.

جزئیات: `docs/wordpress/admin-operations.md`. این تحویل به معنی live deployment نیست.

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
6. [x] WordPress full backup/restore در staging و URL migration روی DB staging در CI؛ [ ] deployment واقعی روی مقصد، rewrite فایل‌های واقعی، custom path constants و rollback.
7. interruption و restart منجر به corruption یا overwrite خاموش نشود.
8. تست‌های PHP 7.4 تا نسخه‌های هدف و WordPress integration سبز باشند.
9. upstream snapshot بدون تغییر بماند.
10. مستندات، threat model، feature matrix و گزارش شواهد به‌روز شوند.

## وضعیت اجرایی
- [x] شاخه اختصاصی و PR Draft ایجاد شد.
- [x] 1A lifecycle، PdoJobRepository، FileLock چندپردازه‌ای و Manifest.
- [x] 1B file scanner و package orchestration برای Full/Files-only/Database-only.
- [x] 1C ZIP archive writer، inspector و SHA-256.
- [x] 1D MySQL/MariaDB JSONL dump/import.
- [x] 1E staged ZIP extraction، RestoreJobRunner و database staging import.
- [x] 1F URL dry-run/apply و serialized value rewrite برای ساختارهای پشتیبانی‌شده.
- [ ] فاز هنوز بسته نیست؛ live deployment، worker مستقل/قابل‌بازیابی، checkpoint/recovery، DupArchive، full adversarial ZIP و performance gates باز هستند.

## معیارهای پذیرش — وضعیت واقعی
1. [x] persistence job، BackupJobRunner/RestoreJobRunner هم‌زمان و multi-process FileLock/optimistic transition؛ distributed lock و lease/recovery هنوز خارج از پیاده‌سازی فعلی است.
2. [ ] تست فایل/دیتابیس بزرگ و محدودیت منابع.
3. [x] Full / Files-only / Database-only package در MariaDB CI.
4. [x] manifest deterministic و checksum verification.
5. [ ] adversarial ZIP matrix کامل؛ traversal، symlink، extra-entry و compression-ratio تست شده‌اند، اما ZIP64/encrypted/corrupt/entry-count و TOCTOU کامل نیست.
6. [x] WordPress full backup/restore روی staging و URL migration روی دیتابیس staging در CI؛ [ ] live deployment روی مقصد تغییر دامنه و filesystem path rewrite.
7. [ ] interruption/restart، rollback و recovery کامل.
8. [x] Core 45 tests + Database 34 integration tests روی PHP 7.4/8.2/8.4 و WordPress E2E با 11 assertion روی WP 6.2/PHP 7.4 و WP latest/PHP 8.4 سبز است.
9. [x] snapshot upstream در تغییرات این شاخه دست‌نخورده مانده است.
10. [ ] ممیزی نهایی و feature/docs evidence پس از بستن موارد باز.

فاز تا عبور تمام معیارهای پذیرش بسته نخواهد شد.
