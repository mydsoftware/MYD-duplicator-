# طراحی هسته فاز ۱

## مرزبندی
کد اختصاصی در `myd/src` با namespace ریشه `MYD\\Duplicator` قرار می‌گیرد. snapshot در `vendor/upstream/duplicator-lite` صرفاً dependency مبناست و در فاز ۱ patch مستقیم دریافت نمی‌کند.

## ماژول‌ها
- Core: job lifecycle، clock، event، lock و persistence contract.
- Backup: scan، filter، database dump، archive orchestration و checkpoint.
- Integrity: manifest، canonical serialization و checksum.
- Restore: preflight، extraction policy، database import و recovery.
- Migration: environment mapping و WordPress-aware URL replacement.
- Adapter: اتصال کنترل‌شده به extension pointهای upstream.

## قرارداد اجرای job
هر job باید شناسه پایدار و وضعیت مشخص داشته باشد. transition فقط از طریق state machine انجام می‌شود. وضعیت‌های اولیه:
`pending -> scanning -> archiving -> finalizing -> completed`
مسیرهای شکست و توقف از هر وضعیت غیرنهایی به `failed` یا `cancelled` مجاز هستند. وضعیت‌های terminal قابل بازگشت نیستند.

## Concurrency
قفل باید بین processها مشترک باشد، دارای timeout باشد و در مسیر خطا آزاد شود. lock برای هر resource key ساخته می‌شود؛ نام فایل lock از hash کلید resource تولید می‌شود تا ورودی کاربر مستقیماً به مسیر فایل تبدیل نشود.

## Manifest
فرمت نسخه‌دار JSON با ترتیب قطعی entryها. هر entry شامل مسیر نسبی canonical، اندازه بایت و SHA-256 است. مسیر مطلق، drive prefix، segment برابر `..`، NUL، backslash و path تکراری رد می‌شوند. اعتبارسنجی قبل از استخراج انجام می‌شود.

## امنیت Restore
- archive هرگز مستقیماً روی document root استخراج نمی‌شود.
- مقصد staging باید از قبل تعیین و canonical شود.
- مسیر مقصد با realpath و کنترل مرز مسیر اعتبارسنجی می‌شود.
- symlink و hardlink ورودی تا زمان طراحی/تست صریح پشتیبانی نمی‌شوند.
- overwrite به‌صورت پیش‌فرض ممنوع است.
- محدودیت تعداد entry، اندازه هر فایل و مجموع اندازه expanded اعمال می‌شود.
- checksum به‌تنهایی authenticity را تضمین نمی‌کند؛ برای artifact غیرقابل اعتماد، امضای manifest در طراحی تکمیلی لازم است.

## سازگاری
PHP 7.4 حداقل syntax target است. قراردادها مستقل از WordPress نگه داشته می‌شوند تا unit test بدون bootstrap وردپرس اجرا شود. adapterهای WordPress مسئول capability، nonce، مسیرها و DB connection خواهند بود.

## تصمیم اجرایی
در فاز ۱ ابتدا primitiveهای مستقل و تست‌پذیر ساخته می‌شوند؛ سپس adapterهای upstream پس از trace و contract test متصل خواهند شد. از ادعای اتصال عملیاتی به Backup/Restore upstream تا زمان تست end-to-end خودداری می‌شود.
