# گزارش ممیزی اولیه فاز صفر — Duplicator Lite 5.3.1

تاریخ: 2027-01-01  
وضعیت: ممیزی اولیه انجام شد؛ فاز صفر هنوز باز است.

## 1. منشأ و صحت ورود سورس

- منبع: https://plugins.svn.wordpress.org/duplicator/
- مسیر رسمی نسخه: `tags/5.3.1`
- روش دریافت: `svn export` روی GitHub Actions
- مسیر ثبت: `vendor/upstream/duplicator-lite/`
- تعداد فایل ثبت‌شده در Manifest: 1,990
- فایل اصلی: `duplicator.php`
- نسخه اعلام‌شده در هدر فایل اصلی: 5.3.1
- مجوز اعلام‌شده: GPLv2 or later
- Manifest: `vendor/upstream/UPSTREAM-MANIFEST.md`
- Checksum list: `vendor/upstream/SHA256SUMS.txt`
- Workflow run موفق: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53152281393

Job تمام مراحل checkout، نصب Subversion، بررسی تگ، export، تولید manifest/checksum و commit را با conclusion=success تمام کرده است. وجود فایل اصلی، Manifest و Checksum در شاخه main نیز با GitHub API بررسی شد.

**محدودیت تأیید:** Checksumها در Workflow تولید و commit شده‌اند؛ هنوز یک فرایند مستقل دوم برای محاسبه مجدد همه checksumها و مقایسه با SVN اجرا نشده است.

## 2. الزامات محیط اجرا

از هدر و readme:
- حداقل PHP: 7.4
- حداقل WordPress: 6.2
- Stable tag: 5.3.1
- Tested up to در فایل‌های فعلی: WordPress 7.1

این مقادیر metadata upstream هستند و به‌تنهایی تضمین سازگاری عملی با تمام نسخه‌های PHP/WordPress نیستند؛ تست ماتریسی لازم است.

## 3. معماری مشاهده‌شده

ساختار اصلی:
- `src/Core`: Bootstrap، مدیریت افزونه‌ها، capability، migration و کنترلرها
- `src/Package`: دامنه ساخت و مدیریت package/backup
- `src/Libs`: موتورهای archive، chunking، scan، search/replace و ابزارهای فایل/DB
- `src/Models`: مدل‌ها و تنظیمات
- `src/Controllers`: صفحات مدیریت
- `src/Ajax`: عملیات AJAX
- `src/RESTPoints`: REST endpoints
- `src/Utils`: ابزارها، الزامات و helperها
- `installer/dup-installer`: کد installer مستقل برای فرایند بازیابی/مهاجرت
- `vendor-prefixed`: کتابخانه‌های ثالث با namespace prefix شده
- `addons`: افزونه‌های جانبی و لایه Lite

نقطه شروع افزونه `duplicator.php` است؛ فایل `duplicator-main.php` ابتدا ConflictChecker و سپس Autoloader و Bootstrap را بارگذاری می‌کند. در طراحی MYD باید bootstrap و هسته upstream تا حد امکان بدون patch باقی بمانند و قابلیت‌های جدید از hook/adapter/moduleهای مستقل اضافه شوند.

## 4. قابلیت‌های Lite که از مستندات و ساختار سورس قابل شناسایی‌اند

Readme رسمی و ساختار سورس به این قابلیت‌ها اشاره دارند:
- ساخت package شامل فایل‌ها و دیتابیس
- archive engineهای ZIP/DupArchive و پردازش قطعه‌ای
- موتورهای dump دیتابیس
- فیلترهای فایل/دایرکتوری/دیتابیس
- encryption برای archive
- installer و migration
- search & replace
- restore و recovery points/restore flows
- ذخیره‌سازی محلی و Duplicator Cloud

این موارد در این مرحله فقط baseline مستنداتی/ساختاری‌اند؛ هنوز اجرای عملی آن‌ها روی WordPress آزمایش نشده است.

## 5. یافته مهم Scope هوش مصنوعی

در snapshot رسمی 5.3.1 مسیرهایی مانند `addons/aireadyaddon`، `addons/litebase/src/LiteAiAbilityIntegration.php` و templateهای AI وجود دارند. با این حال، تصمیم محصول MYD V1 صریحاً عدم ارائه قابلیت AI است.

اقدام معماری:
- snapshot upstream تغییر نکند.
- کد MYD از AI upstream مستقل باشد.
- در بسته MYD V1، AI integration باید از طریق registry/loader یا build allowlist غیرفعال شود.
- حذف فیزیکی فایل‌ها تنها پس از تحلیل وابستگی و تست نصب/فعال‌سازی انجام شود.

## 6. مجوز و مالکیت فکری

- فایل اصلی و readme، GPLv2-or-later را اعلام می‌کنند و `license.txt` متن GPLv2 را دارد.
- copyright upstream در فایل اصلی به Snapcreek LLC نسبت داده شده است.
- vendor-prefixed شامل کتابخانه‌هایی از Guzzle، Symfony، phpseclib، PSR، Paragonie و Dragonmantank است.
- inventory مجوزهای dependencyها و assetها کامل نشده و مانع بستن حقوقی فاز صفر است.
- مجوز GPL با توزیع تجاری ناسازگار نیست، اما تعهدات GPL هنگام توزیع نسخه مشتق‌شده باید رعایت شوند.
- نام/نشان Duplicator و ظاهر/متن برند upstream باید از برند محصول MYD تفکیک شوند؛ حفظ copyright و license notice الزامی است.
- هیچ کدی از Duplicator Pro وارد این مخزن نشده است؛ قابلیت‌های Pro باید مستقل توسعه یابند، مگر مجوز روشن و مستند احراز شود.

## 7. ریسک‌ها و بررسی‌های ضروری بعدی

| حوزه | ریسک/نیاز بررسی | وضعیت |
|---|---|---|
| Restore/Installer | استخراج archive، path traversal، symlink، overwrite و پاک‌سازی فایل‌های installer | باز |
| AJAX/REST | nonce، capability، ورودی، authorization و rate limiting | باز |
| Archive | integrity، رمزنگاری، محدودیت منابع و رفتار فایل‌های بزرگ | باز |
| Database | dump/import، query safety، encoding و search/replace داده serialized | باز |
| Storage | secret handling، TLS، retry و حذف امن remote object | باز |
| Dependencies | نسخه و مجوز تمام dependencyها و SBOM | باز |
| Runtime | PHP lint و تست ماتریسی WordPress/PHP | باز |
| Distribution | build reproducibility و بسته‌های مجزای ژاکت/راست‌چین | باز |

## 8. دروازه خروج فاز صفر

فاز صفر فقط زمانی بسته می‌شود که:
1. SBOM و inventory مجوز dependencyها/assetها تکمیل شود.
2. معماری واقعی backup/restore/installer و extension points مستند شود.
3. ممیزی امنیتی اولیه مسیرهای حساس انجام شود.
4. PHP lint و تست smoke روی محیط WordPress اجرا و نتایج ثبت شود.
5. baseline upstream و روش build قابل تکرار تثبیت شوند.
6. تصمیمات معماری MYD و مرز تغییرات upstream در ADRها ثبت شوند.

## 9. جمع‌بندی

دریافت و ثبت snapshot رسمی Duplicator Lite 5.3.1 موفق است. بررسی اولیه نشان می‌دهد کدبیس ساختار ماژولار قابل استفاده‌ای برای Backup/Migration دارد؛ با این حال، هنوز ممیزی امنیتی عمیق، inventory مجوز dependencyها و تست عملی اجرا نشده است. بنابراین شروع پیاده‌سازی قابلیت‌های MYD باید پس از تکمیل دروازه خروج فاز صفر یا با ثبت ریسک‌های صریح انجام شود.


## 10. نتیجه PHP syntax lint — 2027-01-01

Workflow: https://github.com/mydsoftware/MYD-duplicator-/actions/runs/53153758936

تمام 6 job برای PHP 7.4، 8.0، 8.1، 8.2، 8.3 و 8.4 با conclusion=success پایان یافتند.
- PHP 7.4: تعداد 1,766 فایل موفق، صفر خطا، دو فایل نسخه‌ای `bootstrap80.php` به‌دلیل syntax مختص PHP 8 skip شدند.
- PHP 8.0 تا 8.4: هر نسخه 1,768 فایل موفق، صفر خطا و صفر فایل skip.
- دو فایل bootstrap80 در نسخه‌های PHP 8.x نیز lint شدند.
- فایل‌های upstream برای عبور از lint دست‌کاری نشدند.

این نتیجه فقط صحت نحوی فایل‌های PHP را در این ماتریس تأیید می‌کند؛ تست بارگذاری افزونه، سازگاری WordPress، تست DB و سناریوهای Backup/Restore هنوز انجام نشده‌اند.
