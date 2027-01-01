# وضعیت پروژه MYD Duplicator

آخرین به‌روزرسانی: 2027-01-01

## وضعیت فاز صفر

وضعیت: بستن نهایی مشروط

بخش فنی baseline فاز صفر اجرا شده است. دو موضوع همچنان مانع اعلام بسته‌شدن کامل فاز صفر هستند:
1. نسخه/commit دقیق ۱۹ dependency ثالث در snapshot شناسایی نشده؛ مجوز upstream برای همه packageها ثبت شده، اما تطبیق مجوز با release دقیق embedded انجام نشده است.
2. تست adversarial و runtime مسیرهای Installer/Restore، به‌ویژه Zip Slip، symlink، cleanup و افشای secret هنوز کامل نیست.

هیچ‌یک از این دو مورد نباید به‌عنوان تأیید حقوقی یا امنیتی کامل تلقی شود.

## وضعیت کلی

- [x] مخزن GitHub و دسترسی نوشتن بررسی شد.
- [x] مستندات پایه، معماری هدف، نقشه راه و ماتریس قابلیت‌ها ثبت شد.
- [x] نسخه رسمی Duplicator Lite 5.3.1 از WordPress.org SVN دریافت شد.
- [x] snapshot upstream در vendor/upstream/duplicator-lite/ با 1,990 فایل ثبت شد.
- [x] Manifest و SHA-256 اولیه تولید شد.
- [x] تطبیق مستقل تمام 1,990 فایل با export تازه SVN موفق شد (Run: 53156505100).
- [x] PHP syntax lint برای PHP 7.4 تا 8.4 موفق شد (Run: 53153758936؛ شش job سبز).
- [x] WordPress activation/deactivation smoke روی PHP 7.4 + WP 6.2 و PHP 8.4 + WP latest موفق شد (Run: 53156872116).
- [x] inventory ماشینی 19 dependency و 167 asset تولید شد (Run: 53156781094).
- [x] مجوز اعلام‌شده upstream برای هر 19 dependency ثبت شد؛ 18 مورد MIT و یک مورد ISC. تطبیق نسخه دقیق هنوز باز است.
- [x] SBOM ساختاری CycloneDX 1.6 تولید شد.
- [x] نقشه جریان Backup/Restore/Installer و extension pointها مستند شد.
- [x] ممیزی ایستای نمونه‌محور AJAX/REST/Installer انجام و ریسک‌ها ثبت شد.
- [x] ساخت ZIP قطعی دو بار اجرا و byte-identical بودن خروجی تأیید شد (Run: 53156923288).
- [ ] تطبیق نسخه/commit دقیق dependencyها و license notice همان release.
- [ ] تست adversarial مسیرهای ZIP/DupArchive، traversal، symlink و overwrite.
- [ ] تست منفی کامل تمام AJAX/REST endpointها و نقش‌های کاربری.
- [ ] تست runtime بازیابی کامل و cleanup installer.
- [ ] بررسی کامل license/attribution تمام 167 asset و تفکیک bundleهای minified.
- [x] MYD plugin entry point و bootstrap مستقل با حفظ upstream snapshot اضافه شد.
- [x] WP diagnostics page فقط‌خواندنی و MYD namespace autoloader اضافه شد.
- [ ] build تجاری نهایی، UI عملیاتی Backup/Restore و بسته‌های انتشار هنوز باز هستند.

## وضعیت فاز ۱ — شاخه phase/1-commercial-core

- [x] برنامه اجرایی و طراحی معماری فاز ۱ ثبت شد.
- [x] ADR-0005 برای هسته دامنه مستقل ثبت شد.
- [x] JobState و JobStateMachine پیاده‌سازی شدند.
- [x] FileLock اولیه با timeout و کنترل symlink/inode پیاده‌سازی شد.
- [x] Manifest نسخه‌دار با path validation، serialization قطعی و SHA-256 verification پیاده‌سازی شد.
- [x] تست‌های اولیه روی PHP 7.4، 8.2 و 8.4 اجرا شدند؛ Run: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53159580838 — هر سه job موفق، 18 تست در هر نسخه؛ Run تکمیلی 53159662727 نیز هر سه job را با 18 تست موفق اجرا کرد (54 اجرای تست، صفر شکست).
- [x] FileScanner، BackupManifestBuilder و BackupPackageBuilder برای Full/Files-only/Database-only پیاده‌سازی شدند.
- [x] ZIP writer/inspector و staged extractor با Manifest و SHA-256 اضافه شدند.
- [x] MySQL/MariaDB JSONL dump/import با BLOB/NULL/UTF-8 و batch import پیاده‌سازی شد.
- [x] URL migration dry-run/apply و serialization-aware rewrite اضافه شد.
- [x] MYD WordPress plugin wrapper روی دو محیط تست شد: PHP 7.4 + WP 6.2 و PHP 8.4 + WP latest؛ activation، runtime constants/autoloader و deactivation موفق — Run: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53182234648.
- [x] Core CI: 38 تست در هر نسخه PHP 7.4/8.2/8.4 — Run: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53181649611.
- [x] Database CI: 38 core tests + 17 MariaDB integration tests در هر نسخه PHP 7.4/8.2/8.4 — Run: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53181649610.
- [x] Core CI: 38 تست در هر PHP 7.4/8.2/8.4 موفق (آخرین core run در شاخه).
- [x] Database integration: 17 تست در هر PHP 7.4/8.2/8.4 موفق در Run قبلی؛ اجرای تأییدی پس از آخرین اصلاح catch در جریان است.
- [ ] اتصال عملیات Backup/Restore به WordPress admin و job worker، restore کامل روی سایت واقعی، DupArchive، checkpoint/resume، adversarial ZIP کامل و multi-process job persistence باقی است.
- PR Draft: https://github.com/mydsoftware/MYD-duplicator-/pull/4
- Issue: https://github.com/mydsoftware/MYD-duplicator-/issues/3

فاز ۱ هنوز تکمیل یا آماده انتشار نیست. جزئیات و معیارهای پذیرش در docs/phase-1-plan.md.
- PR Draft: https://github.com/mydsoftware/MYD-duplicator-/pull/4
- Issue پیگیری: https://github.com/mydsoftware/MYD-duplicator-/issues/3

این وضعیت به معنی تکمیل فاز ۱ یا آمادگی انتشار نیست.

## شواهد PHP Lint

Workflow: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53153758936

| PHP | فایل‌های موفق | خطا | فایل نسخه‌ای skip | نتیجه |
|---|---:|---:|---:|---|
| 7.4 | 1,766 | 0 | 2 bootstrap80.php | موفق |
| 8.0 | 1,768 | 0 | 0 | موفق |
| 8.1 | 1,768 | 0 | 0 | موفق |
| 8.2 | 1,768 | 0 | 0 | موفق |
| 8.3 | 1,768 | 0 | 0 | موفق |
| 8.4 | 1,768 | 0 | 0 | موفق |

دو فایل bootstrap80.php فقط در PHP 7.4 کنار گذاشته شدند و در تمام نسخه‌های PHP 8.x lint شدند. سورس upstream برای رفع lint تغییر نکرد.

## شواهد WordPress smoke

Workflow: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156872116

- PHP 7.4 + WordPress 6.2 + MariaDB 10.11: نصب، فعال‌سازی و غیرفعال‌سازی موفق.
- PHP 8.4 + WordPress latest + MariaDB 10.11: نصب، فعال‌سازی و غیرفعال‌سازی موفق.

این تست فقط بارگذاری افزونه و چرخه activation/deactivation را می‌سنجد؛ ساخت backup و restore را اثبات نمی‌کند.

## شواهد provenance و reproducible build

- مستقل‌سازی export رسمی SVN و تطبیق SHA-256: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156505100
- تعداد فایل: 1,990؛ checksum تمام فایل‌ها برابر.
- build قطعی ZIP: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156923288
- build دو بار، خروجی byte-identical.
- SHA-256 آرشیو: 16ce74c69a951b8ac2480f5f38bf0ed3bad520ca9f0cbaa08a129a8e174daf11
- تعداد entryهای آرشیو: 1,990؛ CRC بررسی شد.

## موجودی وابستگی و دارایی

- 19 package در vendor-prefixed شناسایی شدند.
- مجوز upstream در شاخه پیش‌فرض مخزن هر package: 18 MIT و یک ISC.
- نسخه/commit دقیق embedded از snapshot به دست نیامده؛ تطبیق release-level باز است.
- 167 دارایی ایستا inventory و SHA-256 شدند.
- برای 10 فایل Font Awesome شواهد مجوز در سربرگ همراه پیدا شد: CSS کد MIT، آیکون CC BY 4.0، فونت SIL OFL 1.1.
- 157 دارایی دیگر نیازمند provenance/license evidence هستند.
- SBOM در docs/compliance/generated/sbom.cdx.json است.

## اسناد کلیدی

- معماری جریان upstream: docs/architecture/upstream-data-flow.md
- دفتر مجوزها: docs/compliance/dependency-license-register.md
- inventory و SBOM: docs/compliance/generated/
- ممیزی امنیتی: docs/security/phase-0-static-review.md
- برنامه بستن فاز صفر: docs/upstream/phase-0-closeout-plan.md
- ADRها: docs/decisions/

## محدودیت و سیاست

- سورس Duplicator Pro وارد مخزن نشده است؛ قابلیت‌های Pro از مستندات عمومی به‌صورت مستقل پیاده‌سازی خواهند شد.
- AI در V1 خارج از scope است؛ snapshot upstream تغییر نمی‌کند و AI باید در build محصول MYD غیرفعال باشد.
- هرگز تست اجرا‌نشده یا مجوز تطبیق‌نیافته به‌عنوان تأییدشده گزارش نمی‌شود.
- قبل از انتشار تجاری، تطبیق release-level مجوزها و تست adversarial installer باید تکمیل شود.


## انتقال به main و اعتبارسنجی پس از merge

- Pull Request: https://github.com/mydsoftware/MYD-duplicator-/pull/1
- وضعیت: merged
- Merge commit: eb2f9d47a23c98f7b7343251db0792d10c7a6149

Workflowهای پس از merge روی main:
- Inventory/SBOM: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53157513277 — success
- تطبیق مستقل SVN: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53157513298 — success
- WordPress smoke: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53157513283 — هر دو job موفق
- Reproducible ZIP: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53157513341 — success

نتیجه: baseline فنی فاز صفر در main ثبت و CI پس از merge نیز تأیید شد. release gates حقوقی/امنیتی فوق همچنان باز هستند.


پیگیری موارد باز: [Issue #2 — Phase 0 exit gates](https://github.com/mydsoftware/MYD-duplicator-/issues/2).