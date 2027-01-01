# گزارش ممیزی فاز صفر — Duplicator Lite 5.3.1

تاریخ: 2027-01-01  
وضعیت: baseline فنی ایجاد شده؛ بسته‌شدن حقوقی/امنیتی نهایی مشروط به رفع موارد باز است.

## 1. منشأ و صحت snapshot

- منبع: https://plugins.svn.wordpress.org/duplicator/
- تگ رسمی: tags/5.3.1
- روش ورود اولیه: svn export در GitHub Actions
- مسیر: vendor/upstream/duplicator-lite/
- تعداد فایل: 1,990
- Manifest: vendor/upstream/UPSTREAM-MANIFEST.md
- SHA-256: vendor/upstream/SHA256SUMS.txt
- ورود اولیه موفق: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53152281393

### تطبیق مستقل

Workflow مستقل، تگ رسمی را مجدداً export و SHA-256 هر فایل را از صفر محاسبه کرد. تمام 1,990 فایل و checksumها با snapshot مخزن برابر بودند.

Run: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156505100  
نتیجه: success.

## 2. الزامات و تست سازگاری

Metadata upstream:
- حداقل PHP: 7.4
- حداقل WordPress: 6.2
- نسخه snapshot: 5.3.1

### PHP syntax lint

Run: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53153758936

| PHP | فایل موفق | خطا | skip نسخه‌ای | نتیجه |
|---|---:|---:|---:|---|
| 7.4 | 1,766 | 0 | 2 bootstrap80.php | موفق |
| 8.0 | 1,768 | 0 | 0 | موفق |
| 8.1 | 1,768 | 0 | 0 | موفق |
| 8.2 | 1,768 | 0 | 0 | موفق |
| 8.3 | 1,768 | 0 | 0 | موفق |
| 8.4 | 1,768 | 0 | 0 | موفق |

دو bootstrap80.php از Symfony polyfill دارای syntax مختص PHP 8 هستند؛ فقط در PHP 7.4 skip و در PHP 8.x بررسی شدند. هیچ فایل upstream برای عبور از lint تغییر نکرد.

### WordPress activation/deactivation smoke

Run: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156872116

| PHP | WordPress | DB | نصب | فعال‌سازی | غیرفعال‌سازی |
|---|---|---|---|---|---|
| 7.4 | 6.2 | MariaDB 10.11 | موفق | موفق | موفق |
| 8.4 | latest در زمان اجرا | MariaDB 10.11 | موفق | موفق | موفق |

این تست فقط نصب، bootstrap افزونه و چرخه فعال/غیرفعال‌سازی را پوشش می‌دهد؛ ساخت backup و restore را اثبات نمی‌کند.

## 3. معماری واقعی مشاهده‌شده

- نقطه ورود: duplicator.php
- bootstrap سطح افزونه: duplicator-main.php
- bootstrap مرکزی: src/Core/Bootstrap.php
- package lifecycle: src/Package/Runner.php و مدل‌های package
- archive: src/Package/Archive/PackageArchive.php و engineهای ZIP/DupArchive
- scan/filter: src/Package/Create/Scan و src/Package/Archive/Filters
- restore integration: src/Package/Restore/BackupPackage.php و AbstractPackageDeployer
- installer مستقل: installer/dup-installer/main.installer.php و BootstrapRunner
- AJAX: src/Ajax و AjaxWrapper
- REST: src/Core/REST و src/RESTPoints

نقشه جریان و extension pointها در docs/architecture/upstream-data-flow.md ثبت شده‌اند. trace کامل runtime و failure stateها هنوز اجرا نشده‌اند.

## 4. Extension points شناسایی‌شده

- duplicator_addons_loaded
- duplicator_daily_actions
- duplicator_build_next_step (filter)
- duplicator_backup_build_step (action)
- REST namespace duplicator/v1 و permission_callback در AbstractRESTPoint
- AjaxWrapper::json با nonce و capability

مرز تغییر upstream و تصمیمات محصول در ADR-0001 تا ADR-0004 ثبت شده‌اند.

## 5. Dependency inventory و SBOM

Workflow: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156781094

- 19 package root در vendor-prefixed شناسایی شدند.
- مجوز اعلام‌شده در مخازن upstream متناظر: 18 مورد MIT و یک مورد ISC.
- نسخه/commit دقیق embedded در snapshot به دست نیامده؛ تطبیق release-level برای 0 از 19 package انجام شده است.
- 167 فایل asset ایستا inventory و SHA-256 شدند.
- 10 فایل Font Awesome دارای evidence سربرگ هستند: CSS/code MIT، آیکون CC BY 4.0، فونت SIL OFL 1.1.
- 157 asset دیگر نیازمند بررسی provenance و license هستند.
- SBOM ساختاری CycloneDX 1.6 در docs/compliance/generated/sbom.cdx.json قرار دارد.

این inventory قابل بازتولید است اما clearance حقوقی release-level محسوب نمی‌شود. نسخه دقیق packageها و متن license همان release باید پیش از توزیع تجاری تطبیق داده شود.

## 6. ممیزی امنیتی ایستا

گزارش جزئی: docs/security/phase-0-static-review.md

کنترل‌های مشاهده‌شده:
- AjaxWrapper::json، nonce را با wp_verify_nonce بررسی می‌کند و در صورت تعیین capability، CapMng::can را اعمال می‌کند.
- REST endpoint نمونه Versions، capability پایه و REST nonce را بررسی می‌کند.
- AbstractRESTPoint هر route را به permission() متصل می‌کند.
- Installer Security::check package hash، نسخه installer/archive و token را بررسی می‌کند.
- استخراج ZIP دارای مسیر ZipArchive::extractTo و مسیر stream سفارشی است.

موارد نیازمند سخت‌سازی/تست:
- SecureCsrf token را با == مقایسه می‌کند؛ hash_equals الگوی ترجیحی است.
- Zip Slip، symlink، path normalization و archive bomb هنوز با ورودی adversarial آزمایش نشده‌اند.
- تمام AJAX/REST endpointها و تمام role/capabilityها بررسی runtime نشده‌اند.
- secret storage، دسترسی مستقیم به فایل‌های installer، log redaction و cleanup باید end-to-end آزمایش شوند.

هیچ آسیب‌پذیری قطعی در این مرحله اعلام نشده است. ممیزی ایستا به معنی اثبات نبود آسیب‌پذیری نیست.

## 7. Reproducible baseline build

Workflow: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156923288

- آرشیو ZIP از snapshot در دو اجرای مستقل ساخته شد.
- هر دو خروجی byte-identical بودند.
- تعداد entryها: 1,990.
- CRC archive بررسی شد.
- SHA-256 آرشیو: 16ce74c69a951b8ac2480f5f38bf0ed3bad520ca9f0cbaa08a129a8e174daf11
- Artifact: duplicator-lite-5.3.1-reproducible

این build فقط baseline upstream است، نه بسته نهایی MYD.

## 8. Scope و حقوق مالکیت فکری

- مجوز اصلی upstream: GPLv2-or-later؛ توزیع تجاری با رعایت تعهدات GPL ممکن است.
- copyright و license noticeهای upstream باید حفظ شوند.
- هیچ سورس Duplicator Pro وارد مخزن نشده است.
- قابلیت‌های Pro از نیازمندی‌های مستندات عمومی به‌صورت مستقل توسعه خواهند یافت.
- AI در V1 خارج از scope است؛ snapshot upstream تغییر نمی‌کند و AI باید در build محصول MYD غیرفعال شود.
- نام و نشان Duplicator و Snap Creek نباید به‌عنوان برند یا مالکیت MYD معرفی شوند.

## 9. موارد باز و مانع انتشار

1. تعیین دقیق نسخه/commit هر dependency و تطبیق license با همان release.
2. بررسی 157 دارایی فاقد evidence مجوز و تفکیک bundleهای minified.
3. تست adversarial استخراج ZIP/DupArchive شامل traversal، symlink، overwrite و archive bomb.
4. تست منفی همه endpointهای AJAX/REST و capability matrix.
5. تست restore کامل، secret handling و cleanup installer.
6. build و تست artifact نهایی MYD، پس از پیاده‌سازی overlay اختصاصی.

## 10. نتیجه

Provenance، PHP syntax، WordPress activation/deactivation smoke و reproducible baseline build با شواهد موفق اجرا شده‌اند. معماری و ریسک‌های امنیتی اولیه مستند شده‌اند. بااین‌حال، release-level license matching و تست adversarial/restore کامل نیستند؛ بنابراین این گزارش اجازه انتشار تجاری یا ادعای audit امنیتی کامل نمی‌دهد.
