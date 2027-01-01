# Threat Model — Backup Archive و Staged Restore

## دارایی‌ها
- فایل‌های سایت از جمله wp-config.php و uploads.
- داده‌های پایگاه داده و مقادیر serialized.
- مسیر staging و مقصد نهایی restore.
- صحت و محرمانگی backup artifact.

## کنترل‌های پیاده‌سازی‌شده
- مسیرهای مطلق، drive prefix، backslash، NUL، segmentهای dot و traversal در Manifest رد می‌شوند.
- ZIP entry تکراری، entry خارج از Manifest و symbolic link در archive رد می‌شوند.
- محدودیت پیش‌فرض: 100,000 entry، 5 GiB برای هر فایل، 20 GiB حجم بازشده و نسبت فشرده‌سازی 200.
- Manifest پیش از extraction خوانده و ساختار/اندازه entryها تطبیق داده می‌شود.
- استخراج فقط به یک staging directory جدید انجام می‌شود؛ overwrite فایل موجود مجاز نیست.
- فایل خروجی حین extraction با SHA-256 و اندازه Manifest تطبیق داده می‌شود.
- فایل‌های استخراج‌شده با permission محدود ایجاد می‌شوند.
- ZIP writer فایل‌های منبع را پیش و پس از مصرف ZipArchive مجدداً hash می‌کند.
- انتشار archive با hard-link انجام می‌شود تا فایل موجود overwrite نشود.

## تست‌های adversarial اجراشده
- path traversal در ZIP رد شد و staging directory ایجاد نشد.
- symlink به خود فایل archive رد شد.
- Unix symlink entry با fixture مستقل رد شد.
- archive دارای entry خارج از Manifest رد شد.
- compression ratio بالاتر از حد مجاز رد شد.
- استخراج روی staging directory از قبل موجود رد شد.

## محدودیت‌ها و ریسک‌های باز
- SHA-256 بدون امضای دیجیتال، authenticity یا اعتماد به سازنده archive را اثبات نمی‌کند.
- تست‌های symlink و compression ratio وجود دارند، اما archive bombهای متنوع، ZIP64، encrypted archive، unsupported compression، duplicate central-directory entries، truncated archive/CRC، entry-count exhaustion و TOCTOU matrix هنوز کامل نیست.
- hard-link publication به filesystem و پشتیبانی محیط وابسته است.
- TOCTOU در سطح سیستم‌عامل و فرآیندهای هم‌UID کاملاً حذف نشده است.
- extraction هنوز به restore نهایی WordPress document root متصل نیست.
- rollback دیتابیس و import اتمیک کل schema فراهم نشده است.
- UI مجوزها، nonce، capability، audit trail و تأیید destructive restore هنوز در این هسته پیاده‌سازی نشده‌اند.
- تست‌های واقعی روی سایت WordPress بزرگ و interruption/restart باقی است.

## مرز ایمنی
`ZipArchiveExtractor` فقط staging extraction انجام می‌دهد؛ آن را به‌عنوان ابزار deploy مستقیم روی سایت زنده در نظر نگیرید.
