# برنامه بستن فاز صفر

## هدف

تثبیت snapshot upstream، شواهد حقوقی، معماری واقعی، baseline تست و امنیت پایه پیش از توسعه قابلیت‌های MYD.

## اقلام تکمیل‌شده

- دریافت رسمی Duplicator Lite 5.3.1 از SVN و ثبت snapshot.
- ثبت Manifest و SHA-256 اولیه.
- PHP syntax lint موفق برای PHP 7.4 تا 8.4.
- نمونه‌خوانی معماری package، archive، installer، AJAX و REST.
- ایجاد generator برای inventory و SBOM ساختاری.
- ایجاد workflow برای WordPress activation smoke.

## دروازه‌های خروج

| دروازه | مدرک لازم | وضعیت |
|---|---|---|
| Provenance | tag رسمی، manifest، checksum و تطبیق مستقل | جزئی؛ checksum مستقل هنوز اجرا نشده |
| PHP syntax | تمام ماتریس PHP سبز | تکمیل |
| WordPress smoke | نصب/فعال‌سازی/غیرفعال‌سازی روی حداقل و نسخه جدید WP | در انتظار اجرای workflow |
| Dependency inventory | فهرست packageها و فایل‌های دارای مجوز | generator اضافه شد؛ خروجی workflow در انتظار |
| Legal review | نسخه دقیق و مجوز قابل استناد همه اجزای توزیع‌شده | باز؛ packageها باید با upstream دقیق تطبیق داده شوند |
| Architecture | نقشه جریان Backup/Restore/Installer و extension points | نمونه‌برداری شد؛ مستندات جریان کامل هنوز لازم است |
| Security | بررسی منفی AJAX/REST، Zip Slip، CSRF و secret storage | باز؛ static review فقط نمونه‌محور است |
| Reproducible build | بسته خروجی با manifest و checksum قابل تکرار | باز |
| ADR | مرز تغییر upstream، scope V1 و ساختار ماژولار MYD | مستندات پایه موجود؛ ADR اجرایی لازم است |

## سیاست تصمیم

فاز صفر فقط با evidence واقعی بسته می‌شود. موفقیت PHP lint یا WordPress activation به‌تنهایی به معنی تکمیل audit حقوقی/امنیتی یا تأیید restore نیست. موردی که به‌دلیل نبود محیط یا evidence قابل تکمیل نباشد، باید به‌عنوان مانع/ریسک باز ثبت شود و فاز صفر نباید صوری بسته شود.
