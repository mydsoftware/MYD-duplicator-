# ADR-0005: هسته دامنه مستقل برای فاز ۱

- وضعیت: پذیرفته‌شده
- تاریخ: 2027-01-01

## زمینه
snapshot رسمی Duplicator Lite باید به‌عنوان مبنای قابل ردیابی باقی بماند. تغییر مستقیم آن، ارتقای upstream و تشخیص regression را دشوار می‌کند. همچنین lifecycle و integrity باید بدون وابستگی به WordPress قابل unit test باشند.

## تصمیم
کد MYD در مسیر `myd/` و namespace `MYD\\Duplicator` ساخته می‌شود. ابتدا primitiveهای دامنه مانند state machine، قفل و manifest پیاده‌سازی می‌شوند. اتصال به upstream فقط از طریق adapter و extension point مستندشده انجام می‌شود.

## پیامدها
- snapshot upstream در PRهای فاز ۱ نباید تغییر کند.
- حداقل syntax target برابر PHP 7.4 است.
- تست‌های دامنه بدون bootstrap وردپرس اجرا می‌شوند.
- قابلیت‌های عملیاتی Backup/Restore تا زمان integration و E2E تست‌شده اعلام‌شده محسوب نمی‌شوند.
