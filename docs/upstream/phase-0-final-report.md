# گزارش نهایی baseline فاز صفر — MYD Duplicator

تاریخ: 2027-01-01

## جمع‌بندی مدیریتی

بخش baseline فنی فاز صفر برای snapshot رسمی Duplicator Lite 5.3.1 اجرا و مستندسازی شد. اصالت snapshot با export مستقل SVN و SHA-256 تأیید شد؛ PHP syntax lint در شش نسخه موفق بود؛ نصب/فعال‌سازی/غیرفعال‌سازی در دو محیط WordPress موفق شد؛ SBOM و inventory وابستگی/دارایی تولید شد؛ معماری و نقاط توسعه ثبت شد؛ و build قطعی ZIP با خروجی byte-identical اثبات شد.

با وجود این، فاز صفر از نظر حقوقی و امنیتی به‌طور کامل بسته نیست. انتشار تجاری تا رفع موارد باز زیر مجاز تلقی نمی‌شود.

## شواهد اجرا

| حوزه | Run | نتیجه |
|---|---|---|
| Import upstream | https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53152281393 | موفق |
| PHP lint 7.4–8.4 | https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53153758936 | 6/6 موفق |
| مستقل‌سازی SVN/checksum | https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156505100 | موفق؛ 1,990 فایل |
| Inventory/SBOM | https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156781094 | موفق |
| WordPress smoke | https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156872116 | دو ترکیب موفق |
| Reproducible ZIP | https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53156923288 | موفق؛ دو خروجی یکسان |

### PHP lint

- PHP 7.4: 1,766 فایل pass، صفر fail، دو فایل PHP8-only skip.
- PHP 8.0، 8.1، 8.2، 8.3، 8.4: هرکدام 1,768 فایل pass و صفر fail.

### WordPress smoke

- PHP 7.4 / WordPress 6.2 / MariaDB 10.11: install، activate، deactivate موفق.
- PHP 8.4 / WordPress latest در زمان اجرا / MariaDB 10.11: install، activate، deactivate موفق.

### Reproducible baseline ZIP

- 1,990 فایل.
- دو خروجی byte-identical.
- CRC validation موفق.
- SHA-256: 16ce74c69a951b8ac2480f5f38bf0ed3bad520ca9f0cbaa08a129a8e174daf11.

این خروجی صرفاً بسته baseline upstream است، نه بسته MYD.

## موجودی حقوقی

- 19 package PHP ثالث شناسایی شدند.
- از مخازن upstream متناظر، مجوز اعلام‌شده برای هر 19 package استخراج شد: 18 MIT و یک ISC.
- نسخه/commit دقیق هر package در snapshot قابل تعیین نبود؛ تطبیق release-level هنوز 0/19 است.
- 167 asset ایستا inventory شدند؛ 10 فایل Font Awesome evidence مجوز دارند، 157 مورد هنوز نیازمند بررسی هستند.
- SBOM ساختاری CycloneDX 1.6 در docs/compliance/generated/sbom.cdx.json قرار دارد.

**نتیجه حقوقی:** مجوزهای پروژه upstream ثبت شده‌اند اما نسخه دقیق embedded و noticeهای همان release احراز نشده‌اند. این وضعیت برای تأیید نهایی توزیع تجاری کافی نیست.

## ممیزی امنیتی

گزارش docs/security/phase-0-static-review.md کنترل‌های نمونه‌ای nonce/capability در AJAX، permission callback در REST، CSRF/package hash در Installer و سطوح حساس استخراج ZIP را ثبت می‌کند.

ریسک‌های باز:
- Zip Slip، symlink، path normalization و archive bomb.
- تست منفی همه AJAX/REST endpointها و capabilityها.
- مقایسه token در SecureCsrf با == به‌جای hash_equals.
- secret storage، دسترسی مستقیم به فایل‌های installer و cleanup.
- full backup/restore integration.

هیچ آسیب‌پذیری قطعی در این ممیزی اعلام نشده است؛ بررسی ایستا جایگزین آزمون adversarial نیست.

## تصمیم‌های معماری ثبت‌شده

- ADR-0001: مرز snapshot upstream و کد MYD.
- ADR-0002: عدم ارائه AI در V1.
- ADR-0003: کدبیس واحد و buildهای انتشار جداگانه.
- ADR-0004: پیاده‌سازی مستقل قابلیت‌های Pro؛ عدم استفاده از سورس Pro بدون مجوز مستند.

## موانع لازم پیش از انتشار تجاری

1. resolve نسخه/commit دقیق تمام 19 dependency و تطبیق مجوز همان release.
2. جمع‌آوری و حفظ متن LICENSE/NOTICE و attribution لازم.
3. بررسی مجوز تمام 157 asset باقی‌مانده و شکستن bundleهای minified.
4. اجرای archive adversarial tests و restore end-to-end.
5. اجرای authorization matrix کامل AJAX/REST و تست افشای secret.
6. ساخت و تست بسته نهایی MYD پس از توسعه overlay اختصاصی.

## تصمیم تحویل فاز

Baseline فنی برای ورود به توسعه کنترل‌شده آماده است. فاز صفر به‌عنوان «baseline فنی» قابل تحویل است، اما «تأیید حقوقی/امنیتی کامل» یا «آمادگی انتشار تجاری» اعلام نمی‌شود. موارد باز باید به‌عنوان release gates در backlog حفظ شوند و قبل از انتشار بسته شوند.


## انتقال به main و بازآزمایی پس از merge

- PR #1 با موفقیت merge شد: https://github.com/mydsoftware/MYD-duplicator-/pull/1
- Merge commit: eb2f9d47a23c98f7b7343251db0792d10c7a6149
- Inventory/SBOM پس از merge: Run 53157513277 — success.
- تطبیق مستقل SVN پس از merge: Run 53157513298 — success.
- WordPress smoke پس از merge: Run 53157513283 — دو job موفق.
- Reproducible ZIP پس از merge: Run 53157513341 — success.

تمام artifactها و مستندات baseline فنی اکنون در main قرار دارند. موانع release-level حقوقی و امنیتی همچنان مطابق بخش‌های بالا باز هستند.


پیگیری موارد باز: [Issue #2 — Phase 0 exit gates](https://github.com/mydsoftware/MYD-duplicator-/issues/2).