# عملیات مدیریتی WordPress در MYD Duplicator

## دامنه فعلی

این لایه در مسیر مستقل `myd/src/WordPress/` قرار دارد و فایل‌های snapshot زیر `vendor/upstream/duplicator-lite/` را تغییر نمی‌دهد.

- صفحه مدیریت در Tools با capability برابر `manage_options`.
- درخواست‌های Backup، Restore و Download فقط از `admin_post_*` عبور می‌کنند؛ هیچ handler عمومی `admin_post_nopriv_*` ثبت نشده است.
- فرم‌های Backup و Restore از nonce وردپرس استفاده می‌کنند.
- نام آرشیو Restore به الگوی تولیدشده توسط MYD محدود و مسیر نهایی با `realpath` بررسی می‌شود.
- دانلود آرشیو از handler کنترل‌شده و پس از بررسی capability، nonce و فایل regular انجام می‌شود.
- ذخیره‌سازی در مسیری خارج از `ABSPATH` با permission هدف 0700 انجام می‌شود. مسیر قابل تنظیم با `MYD_DUPLICATOR_PRIVATE_DIR` است. اگر document root واقعی وب‌سرور با `ABSPATH` متفاوت است، این ثابت باید به مسیر خارج از document root واقعی اشاره کند.
- درخواست Backup یک job پایدار ایجاد و با WP-Cron زمان‌بندی می‌کند؛ worker پس از دریافت job ID، Full backup را اجرا می‌کند. جدول job-control از dump سایت حذف می‌شود.
- Restore نیز پس از بررسی آرشیو و database خالی، به‌صورت job صف‌بندی می‌شود؛ worker آن را فقط به staging filesystem و database اجرا می‌کند.
- صفحه مدیریت 20 job اخیر، وضعیت، درصد پیشرفت، زمان ایجاد و خطا را نشان می‌دهد؛ برای مشاهده تغییر وضعیت باید صفحه refresh شود.
- در صورت برخورد قفل سایت، worker job را برای تلاش مجدد بعدی زمان‌بندی می‌کند.
- Restore صرفاً staged است: فایل‌ها در دایرکتوری جدید داخل private storage استخراج می‌شوند و دیتابیس در یک database جداگانه و از قبل ایجادشده و کاملاً خالی import می‌شود. در پایان، DB_NAME literal در wp-config.php همان staging به database مقصد تغییر می‌کند.
- دیتابیس زنده WordPress به‌عنوان مقصد Restore رد می‌شود. اطلاعات اتصال از تنظیمات فعلی WordPress استفاده می‌شود و credential جدیدی از طریق UI دریافت یا ذخیره نمی‌شود.

## پیش‌نیازهای عملیاتی

1. PHP extensions: `zip` و `pdo_mysql`.
2. کاربر دیتابیس WordPress باید اجازه خواندن دیتابیس مبدأ و ساخت/نوشتن جدول job-control را داشته باشد.
3. برای Restore، یک database خالی جداگانه باید از قبل ایجاد شده باشد و همان DB user باید اجازه ساخت جدول در آن را داشته باشد.
4. کاربر PHP باید بتواند private storage و زیرشاخه lock/staging را ایجاد و بنویسد.
5. در محیط‌هایی که `ABSPATH` با document root واقعی متفاوت است، `MYD_DUPLICATOR_PRIVATE_DIR` را صریحاً به مسیر خارج از document root وب‌سرور تنظیم کنید.

## محدودیت‌ها و Release gates

- درخواست HTTP مدیریت اکنون فقط job را صف‌بندی می‌کند؛ اجرای job از WP-Cron callback آغاز می‌شود. با این حال کل Backup/Restore درون همان درخواست cron به‌صورت synchronous اجرا می‌شود و هنوز worker مستقل CLI/daemon نیست.
- WP-Cron به ترافیک سایت وابسته است. اگر `DISABLE_WP_CRON` فعال باشد یا ترافیک کم باشد، باید system cron برای اجرای `wp-cron.php` تنظیم شود؛ در غیر این صورت job ممکن است pending بماند.
- lease/heartbeat، bounded retry policy، stale-job recovery، cancellation، checkpoint/resume و recovery پس از قطع process هنوز پیاده‌سازی نشده‌اند. قطع process پس از claim می‌تواند job را در وضعیت غیرنهایی باقی بگذارد.
- Restore هیچ فایلی را روی document root زنده deploy نمی‌کند. فقط DB_NAME literal در wp-config.php staging بازنویسی می‌شود؛ DB_HOST/DB_USER/DB_PASSWORD، ABSPATH و custom path constants تغییر نمی‌کنند.
- Import دیتابیس اتمیک در سطح کل schema نیست. در صورت شکست import، دیتابیس staging را بررسی و قبل از retry از نو ایجاد کنید.
- در این مرحله retention، quota، free-space guard، زمان‌بندی دوره‌ای Backup و cleanup خودکار staging/backup وجود ندارد.
- مسیر private خارج از `ABSPATH` به‌تنهایی تضمین‌کننده تنظیمات همه وب‌سرورها نیست؛ document root واقعی و policyهای دسترسی باید در deployment بررسی شوند.
- اگر `wp-config.php` بیرون از `ABSPATH` باشد و داخل آرشیو قرار نگرفته باشد، rewrite مقصد staging fail-closed خواهد شد؛ capture config خارج از root هنوز وجود ندارد.
- filesystem path migration فقط در DB text/serialized values است؛ فایل‌ها یا custom PHP path constants را جابه‌جا/بازنویسی نمی‌کند.
- عملیات destructive روی سایت زنده ارائه نشده است؛ این محدودیت عمدی است تا live deployment و rollback جداگانه ممیزی شوند.

## ممیزی و تست

تست WordPress E2E ثبت handlerها، فرم‌های مدیریتی، private-storage path و permission، Full backup، staged restore، WP-Cron worker و DB_NAME rewrite را در هر دو ماتریس بررسی می‌کند. Run 53190624352 در هر دو ماتریس PHP 7.4 + WP 6.2 و PHP 8.4 + WP latest دارای 36 assertion موفق و صفر شکست است. تست HTTP واقعی با nonce معتبر/redirect/download و deployment واقعی همچنان باز است.
