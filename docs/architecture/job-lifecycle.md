# Job Lifecycle و Persistence

## وضعیت‌ها
`pending -> scanning -> archiving -> finalizing -> completed`
هر وضعیت غیرنهایی می‌تواند به `failed` یا `cancelled` منتقل شود. وضعیت‌های terminal قابل بازگشت نیستند.

## Persistence
`PdoJobRepository` جدول InnoDB مستقل `myd_jobs` را ایجاد می‌کند. payload در LONGTEXT به‌صورت JSON ذخیره می‌شود تا با نسخه‌های قدیمی‌تر MySQL سازگار بماند.

فیلدهای کلیدی:
- `job_id`: شناسه تصادفی 128-bit hex.
- `job_type` و `status`.
- `payload_json`.
- `progress`، `version` و `error_message`.
- `created_at`، `updated_at`، `started_at` و `finished_at`.

## Atomic transition
قبل از update، state machine انتقال را validate می‌کند. سپس UPDATE با شرط‌های `job_id + expected status + version` انجام می‌شود. اگر worker دیگری وضعیت را تغییر داده باشد، rowCount صفر است و transition به‌صورت conflict برمی‌گردد؛ overwrite خاموش رخ نمی‌دهد.

## Locking
`FileLock` از `flock(LOCK_EX | LOCK_NB)` با timeout استفاده می‌کند. تست جداگانه با دو process PHP ثابت می‌کند process دوم تا آزاد شدن قفل نمی‌تواند همان resource را acquire کند.

## محدودیت‌های باز
- job repository هنوز به worker اجرایی/queue و UI WordPress متصل نشده است.
- lease/heartbeat، stale-job recovery، retry policy و event/audit log هنوز وجود ندارند.
- FileLock فایل lock را بعد از release نگه می‌دارد؛ حذف آن برای correctness لازم نیست و race حذف lock file را ایجاد می‌کند.
- distributed locking بین چند host یا filesystemهای غیرمحلی تضمین نشده است.

## BackupJobRunner
`BackupJobRunner` اجرای هم‌زمان (synchronous) یک Backup را به repository و lock متصل می‌کند:
1. قفل resource key سایت را می‌گیرد.
2. job pending را claim می‌کند و به scanning می‌برد.
3. callbackهای builder وضعیت را به archiving و finalizing منتقل می‌کنند.
4. در موفقیت، وضعیت completed و progress=100 ثبت می‌شود.
5. در شکست عملیاتی، job غیرنهایی به failed می‌رود و پیام خطای محدودشده ذخیره می‌شود.
6. قفل در finally آزاد می‌شود.

این runner هنوز queue/async worker نیست؛ درخواست HTTP می‌تواند به timeout برسد. Lease/heartbeat، resume و stale-job recovery در مراحل بعدی لازم‌اند.


## RestoreJobRunner
RestoreJobRunner archive preflight، empty staging schema check، staged extraction و database import را در یک job هم‌زمان هماهنگ می‌کند. این مسیر فایل‌ها را روی document root زنده deploy نمی‌کند؛ خروجی صرفاً staging است. جزئیات failure/cleanup در docs/architecture/restore-pipeline.md آمده است.
