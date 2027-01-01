# ممیزی ایستای امنیتی فاز صفر — Duplicator Lite 5.3.1

تاریخ: 2027-01-01  
دامنه: snapshot در vendor/upstream/duplicator-lite  
روش: بررسی ساختار و نمونه‌خوانی نقاط ورود حساس؛ بدون exploit، fuzzing یا آزمون runtime.

## خلاصه

کد upstream دارای لایه‌های مجزای package builder، archive engine، installer مستقل، AJAX و REST است. چند کنترل امنیتی در نمونه‌های بررسی‌شده مشاهده شد؛ این بازبینی ایستا و نمونه‌محور است و گواهی نبود آسیب‌پذیری محسوب نمی‌شود.

## کنترل‌های مشاهده‌شده

| حوزه | شواهد | ارزیابی |
|---|---|---|
| AJAX | ServicesPackage از AjaxWrapper::json با action nonce و CapMng::CAP_CREATE استفاده می‌کند؛ در مسیر دیگری check_ajax_referer وجود دارد. | کنترل مرکزی مشاهده شد؛ تمام callbackها باید جداگانه بررسی شوند. |
| REST | AbstractRESTPoint برای هر route، permission_callback را به permission() همان endpoint متصل می‌کند. | الگوی مناسب؛ صحت authorization به پیاده‌سازی هر endpoint وابسته است. |
| Installer CSRF | Security::check() تطبیق package hash و نسخه installer/archive را بررسی می‌کند و حداقل یک token معتبر را الزام می‌کند. | کنترل وجود دارد؛ مسیرهای bypass و lifecycle توکن نیازمند تست runtime هستند. |
| Installer REST | RESTPoints وجود nonce را الزام می‌کند و RESTAuth آن را به درخواست متصل می‌کند. | نمونه کنترل مشاهده شد؛ ماتریس endpointها کامل بررسی نشده است. |
| Archive extraction | class.ctrl.extraction.php هم ZipArchive::extractTo و هم استخراج stream سفارشی دارد. | سطح حمله حساس؛ canonicalization و جلوگیری از Zip Slip باید با archive آزمایشی تأیید شود. |
| Package build | موتورهای ZIP و DupArchive و scan/filter مجزا هستند. | نیازمند تست archive بزرگ، symlink، نام غیرعادی و قطع عملیات. |

## یافته‌های نیازمند سخت‌سازی/تأیید

### SEC-0-01 — مقایسه token با عملگر غیرثابت

در installer/dup-installer/src/Utils/SecureCsrf.php متد check() مقدار token را با == مقایسه می‌کند. این مشاهده به‌تنهایی آسیب‌پذیری قابل بهره‌برداری را اثبات نمی‌کند؛ بااین‌حال برای token امنیتی، hash_equals() الگوی ترجیحی است. snapshot upstream تغییر نمی‌کند. هر اصلاح در fork محصول باید مستقل، با تست رگرسیون و تحلیل سازگاری انجام شود.

### SEC-0-02 — Zip Slip و مسیرهای استخراج

در installer/dup-installer/ctrls/classes/class.ctrl.extraction.php تابع extractFile() در حالت استاندارد از ZipArchive::extractTo() استفاده می‌کند و در حالت دیگر stream سفارشی می‌سازد. این تابع باید همراه کد تولید newFilePath، فیلتر ورودی archive، رفتار symlink و تنظیم root_path به‌صورت end-to-end بررسی شود. در این مرحله exploit اثبات نشده و وضعیت «نیازمند آزمون» است.

### SEC-0-03 — Authorization در سطح AJAX/REST

نمونه callbackهای AJAX از nonce و capability مرکزی استفاده می‌کنند و REST base class، permission callback اجباری تعریف می‌کند. audit تمام handlerها و کلاس‌های REST point در این مرحله تکمیل نشده است. تست باید با کاربر فاقد مجوز، نقش محدود، nonce منقضی و درخواست بدون nonce اجرا شود.

### SEC-0-04 — اسرار و داده‌های installer

Installer مقادیر حساس مانند archive password، token، package hash و مسیرها را در فایل CSRF/descriptor نگهداری می‌کند. مجوز فایل، محل ذخیره، عدم دسترسی مستقیم وب، حذف پس از نصب و عدم ثبت secret در log باید در تست استقرار بررسی شود.

## ماتریس آزمون امنیتی باقی‌مانده

1. archive شامل ../، مسیر مطلق، backslash، drive prefix، نام تکراری، Unicode normalization و symlink.
2. استخراج روی فایل/دایرکتوری موجود و مسیرهای دارای symlink.
3. درخواست AJAX با nonce غایب/نامعتبر و capability ناکافی.
4. تمام REST routeها با نقش‌های مختلف و nonce نامعتبر.
5. CSRF installer در هر مرحله و پس از restart session.
6. دسترسی HTTP مستقیم به descriptor، log، installer state و فایل موقت.
7. archive خراب، compression bomb، تعداد فایل زیاد، sparse file و کمبود فضا.
8. race condition بین build، delete، download و cleanup.
9. عدم افشای credential در log، error response، URL و telemetry.

## نتیجه

کنترل‌های پایه در چند مسیر نمونه مشاهده شده‌اند؛ اما به‌دلیل نبود تست‌های منفی، archive adversarial و آزمون runtime، ممیزی امنیتی عملیاتی کامل نیست. در این سند آسیب‌پذیری قطعی اعلام نشده و ادعای امنیت کامل مطرح نمی‌شود.


## نتیجه تلاش برای REST authorization smoke

در workflow آزمایشی، درخواست ناشناس به مسیر REST با HTTP redirect/HTML پاسخ داده شد، نه پاسخ JSON قابل اتکای REST. به‌دلیل نبود route/response قابل تأیید در آن harness، این تلاش inconclusive ثبت شد و از smoke workflow حذف شد. هیچ نتیجه pass برای REST authorization ادعا نمی‌شود. تست endpointها باید در harness دارای rewrite/REST routing درست و با بررسی route registration تکرار شود.
