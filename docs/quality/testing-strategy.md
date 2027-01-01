# راهبرد کیفیت و تست

## سطوح تست
- Unit: فیلترها، manifest، checksum، رمزنگاری، policy و state machine.
- Integration: دیتابیس، filesystem، archive engine، scheduler و Storage Provider.
- End-to-End: ساخت بکاپ، انتقال، نصب و Restore واقعی وردپرس.
- Security: تست مجوزها، ورودی‌ها، آرشیو مخرب و افشای secrets.
- Compatibility: ماتریس PHP، WordPress و MySQL/MariaDB پس از تعیین حداقل نسخه پشتیبانی.

## سناریوهای پذیرش
1. سایت کوچک با فایل و دیتابیس معمولی.
2. سایت بزرگ و آرشیو چندبخشی.
3. دیتابیس بزرگ و جدول‌های دارای داده حجیم.
4. محدودیت حافظه، timeout و کمبود فضای دیسک.
5. قطع PHP/worker و ادامه امن job.
6. قطع اینترنت، retry و ازسرگیری انتقال.
7. انقضای OAuth و رد credential.
8. خرابی archive، manifest یا checksum.
9. Restore روی همان دامنه و دامنه/مسیر جدید.
10. Restore بدون دسترسی عادی به wp-admin، در مسیر بازیابی اضطراری.
11. multisite و مهاجرت یک subsite.
12. incremental chain و بازیابی نقطه‌ای.
13. نصب، ارتقا، غیرفعال‌سازی و حذف افزونه.
14. چند job هم‌زمان و جلوگیری از race condition.

## گزارش تست
هر گزارش باید شامل commit SHA، محیط، نسخه PHP/WordPress/DB، دستور اجرا، نتیجه واقعی، خروجی خطا و موارد ردشده باشد. تست اجرا‌نشده با برچسب «تأییدنشده» ثبت می‌شود.


## شواهد اجرای PHP lint

در تاریخ 2027-01-01، Workflow ماتریس PHP syntax lint با موفقیت کامل اجرا شد:
https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53153758936

| نسخه PHP | فایل‌های موفق | خطا | Skip نسخه‌ای | نتیجه |
|---|---:|---:|---:|---|
| 7.4 | 1,766 | 0 | 2 | موفق |
| 8.0 | 1,768 | 0 | 0 | موفق |
| 8.1 | 1,768 | 0 | 0 | موفق |
| 8.2 | 1,768 | 0 | 0 | موفق |
| 8.3 | 1,768 | 0 | 0 | موفق |
| 8.4 | 1,768 | 0 | 0 | موفق |

دو فایل `bootstrap80.php` متعلق به Symfony polyfill، syntax مختص PHP 8 دارند؛ این دو فایل فقط در PHP 7.4 skip و در PHP 8.x بررسی شدند. هیچ فایل upstream تغییر نکرد.

**محدوده این تست:** فقط PHP syntax lint؛ این نتیجه جایگزین WordPress smoke، integration، E2E یا security test نیست.


## شواهد baseline فاز صفر

### PHP syntax lint
Workflow: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53153758936
- PHP 7.4: 1,766 pass، 0 fail، دو فایل bootstrap80 نسخه PHP 8 skip.
- PHP 8.0 تا 8.4: هر نسخه 1,768 pass و 0 fail.

### WordPress smoke
Workflow: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156872116
- PHP 7.4 + WordPress 6.2 + MariaDB 10.11: نصب، activation و deactivation موفق.
- PHP 8.4 + WordPress latest + MariaDB 10.11: نصب، activation و deactivation موفق.

این تست‌ها فقط bootstrap و lifecycle افزونه را پوشش می‌دهند؛ package build و restore در این مرحله تست نشده‌اند.

### Provenance و reproducible build
- export تازه SVN و تطبیق SHA-256 تمام 1,990 فایل: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156505100
- build قطعی ZIP دو بار با خروجی byte-identical و CRC معتبر: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156923288
- SHA-256: 16ce74c69a951b8ac2480f5f38bf0ed3bad520ca9f0cbaa08a129a8e174daf11

### تست‌های امنیتی باقی‌مانده
- تلاش برای آزمون REST ناشناس در workflow انجام شد، اما پاسخ HTTP به‌جای JSON REST، redirect/HTML برگرداند؛ این آزمون inconclusive است و به‌عنوان pass ثبت نمی‌شود. برای جلوگیری از false positive از smoke workflow حذف شد؛ تست مجوز REST باید در harness مناسب جداگانه انجام شود.
- AJAX role/capability matrix، Zip Slip، symlink، archive bomb، secret storage و full restore هنوز اجرا نشده‌اند.
