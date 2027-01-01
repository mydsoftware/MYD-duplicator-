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
