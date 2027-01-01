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
