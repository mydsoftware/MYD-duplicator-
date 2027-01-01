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
- [x] UI مدیریتی Backup/Restore، private storage، WP-Cron queue/worker و نمایش 20 job اخیر پیاده‌سازی شد؛ worker هنوز synchronous درون درخواست cron است.
- [ ] build تجاری نهایی و بسته‌های انتشار هنوز باز هستند.

## وضعیت فاز ۱ — شاخه phase/1-commercial-core

### تحویل‌های پیاده‌سازی‌شده
- [x] JobState / JobStateMachine، PdoJobRepository با optimistic version، FileLock و Manifest نسخه‌دار.
- [x] BackupJobRunner هم‌زمان با lock per-site، stage transitions و ثبت failure/completion.
- [x] RestoreJobRunner برای staged restore، archive preflight، استخراج امن و DB staging import.
- [x] WordPress full-site backup/restore E2E در staging و URL migration روی options/serialized values.
- [x] تست FileLock بین دو process مستقل PHP و تست stale-state transition.
- [x] FileScanner، exclusion policy، FileHasher و BackupManifestBuilder.
- [x] BackupPackageBuilder برای Full، Files-only و Database-only.
- [x] ZIP writer، inspector و staged extractor با path validation و SHA-256.
- [x] MySQL/MariaDB JSONL dump/import؛ حفظ NULL، UTF-8 و BLOB؛ snapshot Repeatable Read برای transactional tables و batch import.
- [x] URL migration dry-run/apply با parser داده serialized و optimistic conflict check.
- [x] MYD WordPress plugin entry point، upstream bootstrap isolation و MYD namespace autoloader.
- [x] صفحه مدیریتی MYD با فرم Backup، staged Restore و دانلود آرشیو؛ handlerها فقط با manage_options و nonce ثبت می‌شوند.
- [x] private storage خارج از ABSPATH با permission هدف 0700؛ مسیر قابل تنظیم با MYD_DUPLICATOR_PRIVATE_DIR.
- [x] تست callback-level capability/nonce و نبود nopriv endpoint.
- [x] WP-Cron schedule/worker برای Backup و staged Restore؛ نمایش job status/progress.
- [x] staged wp-config DB_NAME rewrite و filesystem path migration در database text/serialized values.
- [x] LiveRestoreDeployer core primitive: preflight، protected promotion workspace، SHA-256 copy verification، maintenance marker و rollback؛ فقط روی temp filesystem تست شده.
- [ ] اتصال LiveRestoreDeployer به admin و تست واقعی روی staging server.
- [ ] تست HTTP واقعی handlerها، lease/heartbeat، stale-job recovery و worker مستقل.
- [x] snapshot مسیر `vendor/upstream/duplicator-lite/` در این شاخه تغییر نکرده است.

### شواهد CI تأییدشده
- WordPress smoke: activation، admin hooks/forms، private storage، full WordPress backup، staged restore و URL migration با 36 assertion در هر ماتریس PHP 7.4 + WP 6.2 و PHP 8.4 + WP latest موفق؛ شامل schedule، worker Backup/Restore و DB_NAME rewrite در staging. [Run 53190624352](https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53190624352)
- Core tests: 60 تست در هر نسخه PHP 7.4/8.2/8.4 موفق؛ شامل wp-config rewriter و live deploy/rollback core primitive. [Run 53191825851](https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53191825851)
- Database integration: 39 تست در هر نسخه PHP 7.4/8.2/8.4 موفق؛ شامل serialized filesystem path migration. [Run 53190729972](https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53190729972)

### موارد باز برای بستن فاز
- [x] اتصال اولیه Backup/Restore به WordPress admin با handlerهای محافظت‌شده و private storage.
- [ ] تست HTTP مستقیم handlerها و job worker/async UI.
- [ ] restore واقعی کامل WordPress روی سایت آزمایشی و مقصد تغییر دامنه.
- [ ] DupArchive adapter.
- [ ] checkpoint/resume، cancellation و recovery پس از interruption.
- [ ] persistence و multi-process locking/race tests.
- [ ] adversarial ZIP matrix کامل شامل symlink، archive bomb و edge cases.
- [ ] کنترل resource budget و تست دیتابیس/فایل بسیار بزرگ.
- [ ] پشتیبانی view/trigger/procedure/function/event در Database.
- [ ] preflight، rollback و cleanup کامل Restore.
- [ ] ممیزی نهایی و تأیید معیارهای پذیرش.

**وضعیت:** فاز ۱ در حال اجراست؛ هسته‌های اولیه و CI آن تحویل شده‌اند، اما فاز کامل یا آماده انتشار نیست.

ممیزی اجرایی و محدودیت‌ها: docs/phase-1-implementation-audit.md

PR Draft: https://github.com/mydsoftware/MYD-duplicator-/pull/4  
Issue: https://github.com/mydsoftware/MYD-duplicator-/issues/3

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