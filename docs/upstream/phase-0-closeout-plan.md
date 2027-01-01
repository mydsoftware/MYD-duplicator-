# برنامه بستن فاز صفر

## وضعیت

Baseline فنی و عملیاتی اولیه تکمیل شده است. فاز صفر تا زمان تکمیل تطبیق مجوز release-level و آزمون‌های امنیتی installer/restore بسته نهایی محسوب نمی‌شود.

## شواهد تکمیل‌شده

- snapshot رسمی Duplicator Lite 5.3.1 با 1,990 فایل دریافت شد.
- export مستقل SVN و مقایسه SHA-256 تمام فایل‌ها موفق شد.
- PHP lint برای PHP 7.4 تا 8.4 با 6 job موفق اجرا شد.
- WordPress activation/deactivation smoke روی PHP 7.4 + WP 6.2 و PHP 8.4 + WP latest موفق شد.
- inventory و SBOM ساختاری تولید شدند: 19 package، 167 asset.
- مجوز اعلام‌شده upstream برای 19 package ثبت شد: 18 MIT و یک ISC؛ نسخه دقیق embedded هنوز تطبیق نشده.
- نقشه معماری Backup/Restore/Installer و extension pointها ثبت شد.
- ممیزی امنیتی ایستا و فهرست تست‌های منفی تهیه شد.
- build ZIP دوبار اجرا شد؛ هر دو خروجی byte-identical با 1,990 فایل و SHA-256 یکسان بودند.
- ADRهای مرز upstream، عدم AI در V1، build کانال‌های فروش و پیاده‌سازی مستقل Pro ثبت شدند.

## دروازه‌های خروج

| دروازه | شواهد/وضعیت |
|---|---|
| Provenance | تکمیل؛ export مستقل SVN و تطبیق تمام checksumها موفق |
| PHP syntax | تکمیل؛ PHP 7.4 تا 8.4 سبز |
| WordPress smoke | تکمیل؛ نصب/فعال‌سازی/غیرفعال‌سازی روی دو ترکیب PHP/WP سبز |
| Dependency inventory | baseline تکمیل؛ 19 package شناسایی و مجوز upstream ثبت شد |
| Release-level legal review | باز؛ نسخه/commit دقیق 19 package و مجوز همان release باید احراز شود |
| Asset license review | باز؛ 157 از 167 asset هنوز evidence کافی ندارند |
| Architecture | نقشه جریان و hookها مستند؛ trace کامل runtime و failure stateها باز |
| Static security review | تکمیل در سطح نمونه‌خوانی؛ یافته‌ها و محدودیت‌ها مستند |
| Dynamic security / Restore | باز؛ traversal، symlink، archive bomb، endpoint matrix، secret handling و cleanup نیازمند تست‌اند |
| Reproducible baseline build | تکمیل؛ ZIP دوباره‌سازی‌شده byte-identical و CRC-valid |
| Final MYD build | خارج از فاز صفر؛ پس از ایجاد لایه اختصاصی MYD اجرا می‌شود |
| ADR | ADR-0001 تا ADR-0004 ثبت شده‌اند |

## تصمیم درباره بستن فاز

فاز صفر از نظر دریافت سورس، provenance، PHP lint، smoke اولیه WordPress، نقشه معماری و baseline build آماده ورود به توسعه کنترل‌شده است. بااین‌حال، بسته‌شدن حقوقی/امنیتی کامل به‌صورت صوری اعلام نمی‌شود.

دو دسته ریسک باید پیش از انتشار تجاری بسته شوند:
1. تطبیق release-level مجوز dependencyها و attribution دارایی‌ها.
2. تست adversarial و runtime مسیرهای Installer/Restore.

اگر توسعه Phase 1 پیش از رفع این موارد آغاز شود، نباید این موارد از backlog حذف شوند؛ آن‌ها release gate باقی می‌مانند و هر تغییری در archive/installer باید با regression/security test همراه باشد.


پیگیری موارد باز: [Issue #2 — Phase 0 exit gates](https://github.com/mydsoftware/MYD-duplicator-/issues/2).