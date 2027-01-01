# مدل تهدید امنیتی

## دارایی‌های حساس
- فایل‌های سایت و dump دیتابیس
- credential مقصدهای ابری
- کلیدهای رمزنگاری
- فایل installer و manifest
- اطلاعات لایسنس و رویدادهای مدیریتی

## مهاجمان/سطوح تهدید
- کاربر غیرمجاز وردپرس یا حساب کم‌دسترسی
- درخواست CSRF یا XSS از نشست مدیر
- فایل آرشیو مخرب یا دستکاری‌شده
- دسترسی غیرمجاز به artifact یا installer
- قطع/دستکاری شبکه در حین انتقال
- اجرای هم‌زمان jobها و race condition

## کنترل‌های موردنیاز
- بررسی capability و nonce در تمام endpointهای تغییردهنده وضعیت
- sanitize/validate ورودی و escape خروجی
- محدودیت مسیر و جلوگیری از traversal و symlink escape
- بررسی نام و مسیر entryهای آرشیو قبل از استخراج
- محدودیت اندازه، تعداد فایل، عمق مسیر و زمان اجرا
- رمزنگاری secrets در حالت سکون و حذف آن‌ها از log
- TLS برای انتقال و اعتبارسنجی پاسخ Provider
- checksum و manifest برای تشخیص خرابی
- قفل job و idempotency برای عملیات تکرارشونده
- حفاظت از installer و cleanup قابل اتکا
- ثبت audit event بدون ذخیره داده محرمانه

## تست‌های امنیتی پذیرش
- CSRF، XSS، SQL injection و privilege escalation
- Zip Slip، path traversal و symlink escape
- دسترسی مستقیم به backup خصوصی
- replay درخواست و اجرای هم‌زمان Restore
- credential منقضی/نامعتبر و پاسخ دستکاری‌شده Provider
- آرشیو ناقص، manifest ناسازگار و checksum نامعتبر
- افشای اطلاعات در log و پیام خطا
