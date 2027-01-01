# ADR-0002: عدم ارائه قابلیت AI در V1

- وضعیت: پذیرفته‌شده
- تاریخ: 2027-01-01

## تصمیم

قابلیت‌های مبتنی بر AI در نسخه اول MYD Duplicator ارائه یا فعال نمی‌شوند.

## پیامدهای فنی

- ماژول‌های اختصاصی MYD نباید به AI integration وابسته باشند.
- snapshot upstream برای حفظ provenance تغییر نمی‌کند.
- build انتشار باید AI addonها را از registry/loader یا allowlist خارج کند.
- حذف فیزیکی فایل‌های AI فقط پس از بررسی dependency graph و تست activation/build انجام می‌شود.
- تست باید نبود AI integration در artifact نهایی را اثبات کند.
