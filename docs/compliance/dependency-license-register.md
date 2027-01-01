# دفتر ثبت مجوز وابستگی‌ها و دارایی‌های ثالث

## دامنه و روش

این دفتر برای snapshot رسمی Duplicator Lite 5.3.1 در مسیر vendor/upstream/duplicator-lite تهیه شده است. packageها از ساختار واقعی vendor-prefixed استخراج شده‌اند. snapshot فاقد composer.lock یا manifest نسخه‌دار قابل اتکا برای این بسته‌هاست؛ بنابراین نسخه و مجوز دقیق packageها تا زمان تطبیق با release/commit متناظر upstream نامشخص است.

قاعده ممیزی: نام شناخته‌شده package یا مجوز رایج آن جایگزین evidence مربوط به همان نسخه vendored نیست. نبود فایل LICENSE در پوشه نیز به معنی نبود مجوز نیست؛ یعنی evidence محلی برای تأیید کافی نیست.

## بسته‌های شناسایی‌شده

| Package | مسیر vendored | نسخه | وضعیت مجوز |
|---|---|---|---|
| andreamk/jsonserialize | vendor-prefixed/andreamk/jsonserialize | نامشخص | نیازمند تطبیق |
| dragonmantank/cron-expression | vendor-prefixed/dragonmantank/cron-expression | نامشخص | نیازمند تطبیق |
| guzzlehttp/guzzle | vendor-prefixed/guzzlehttp/guzzle | نامشخص | نیازمند تطبیق |
| guzzlehttp/promises | vendor-prefixed/guzzlehttp/promises | نامشخص | نیازمند تطبیق |
| guzzlehttp/psr7 | vendor-prefixed/guzzlehttp/psr7 | نامشخص | نیازمند تطبیق |
| paragonie/constant_time_encoding | vendor-prefixed/paragonie/constant_time_encoding | نامشخص | نیازمند تطبیق |
| paragonie/random_compat | vendor-prefixed/paragonie/random_compat | نامشخص | نیازمند تطبیق |
| phpseclib/phpseclib | vendor-prefixed/phpseclib/phpseclib | نامشخص | نیازمند تطبیق |
| psr/cache | vendor-prefixed/psr/cache | نامشخص | نیازمند تطبیق |
| psr/http-client | vendor-prefixed/psr/http-client | نامشخص | نیازمند تطبیق |
| psr/http-factory | vendor-prefixed/psr/http-factory | نامشخص | نیازمند تطبیق |
| psr/http-message | vendor-prefixed/psr/http-message | نامشخص | نیازمند تطبیق |
| psr/log | vendor-prefixed/psr/log | نامشخص | نیازمند تطبیق |
| ralouphie/getallheaders | vendor-prefixed/ralouphie/getallheaders | نامشخص | نیازمند تطبیق |
| rmccue/requests | vendor-prefixed/rmccue/requests | نامشخص | نیازمند تطبیق |
| symfony/deprecation-contracts | vendor-prefixed/symfony/deprecation-contracts | نامشخص | نیازمند تطبیق |
| symfony/polyfill-iconv | vendor-prefixed/symfony/polyfill-iconv | نامشخص | نیازمند تطبیق |
| symfony/polyfill-mbstring | vendor-prefixed/symfony/polyfill-mbstring | نامشخص | نیازمند تطبیق |
| symfony/polyfill-php80 | vendor-prefixed/symfony/polyfill-php80 | نامشخص | نیازمند تطبیق |

تعداد package root شناسایی‌شده: ۱۹.

## دارایی‌های ایستا

اسکن شامل JavaScript، CSS، SVG، تصاویر raster، فونت‌ها و assetهای installer مستقل است.

### Font Awesome

فایل assets/css/font-awesome/css/all.css در سربرگ همراه، Font Awesome Free 6.5.1 را معرفی می‌کند و مجوزها را تفکیک می‌کند:
- کد: MIT
- آیکون‌ها: CC BY 4.0
- فونت‌ها: SIL OFL 1.1

این evidence فقط به دارایی‌های Font Awesome اعمال می‌شود و به سایر تصاویر، آیکون‌ها یا bundleها تعمیم داده نمی‌شود.

## تعهدات توزیع

- متن GPL upstream و noticeهای copyright باید در نسخه مشتق‌شده حفظ شوند.
- مجوز و notice هر package ثالث باید در بسته نهایی همراه آن باقی بماند.
- assetهای CC BY باید attribution لازم را داشته باشند.
- فونت‌های OFL باید همراه مجوز و شرایط توزیع مربوط ارائه شوند.
- asset فاقد evidence تا تکمیل تطبیق مجوز، مانع انتشار تجاری آن asset است.
- تغییر نام و برند رابط محصول، مجوز حذف copyright یا نسبت‌دادن مالکیت کد upstream به MYD ایجاد نمی‌کند.

## خروجی‌های ماشینی

Workflow با نام Upstream dependency and asset inventory این فایل‌ها را تولید می‌کند:
- docs/compliance/generated/dependency-inventory.json
- docs/compliance/generated/sbom.cdx.json
- docs/compliance/generated/asset-inventory.csv
- docs/compliance/generated/audit-summary.md

SBOM فعلی یک baseline ساختاری CycloneDX 1.6 است. اجزایی که نسخه یا مجوزشان با شواهد قابل اتکا تعیین نشده، عمداً بدون این مقادیر ثبت می‌شوند؛ بنابراین این خروجی تأیید حقوقی کامل نیست.
