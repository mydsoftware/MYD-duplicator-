# معماری اجرایی مشاهده‌شده در Duplicator Lite 5.3.1

## مرز کد

- Snapshot رسمی و تغییرنیافته: vendor/upstream/duplicator-lite/
- نقطه ورود افزونه: duplicator.php
- bootstrap افزونه: duplicator-main.php
- autoload و define: src/Utils/Autoloader.php و define.php
- bootstrap مرکزی: src/Core/Bootstrap.php
- installer مستقل: installer/dup-installer/

تمام توسعه MYD باید بیرون از snapshot upstream انجام شود. تغییر upstream فقط از طریق ارتقای snapshot و ثبت diff/ADR مجاز است.

## جریان ساخت Backup

1. کاربر از رابط مدیریت عملیات ساخت package را آغاز می‌کند.
2. handlerهای AJAX در src/Ajax/ServicesPackage.php مسیرهای scan، build، توقف، حذف و وضعیت package را مدیریت می‌کنند. Wrapper مرکزی برای مسیرهای بررسی‌شده nonce و capability را اعمال می‌کند.
3. مدل package و گزینه‌های build در لایه src/Package و src/Models نگهداری می‌شوند.
4. scan و فیلتر فایل/دایرکتوری در src/Package/Create/Scan و src/Package/Archive/Filters انجام می‌شود.
5. Runner در src/Package/Runner.php چرخه اجرای job، وضعیت، worker، cancellation و انتقال storage را هماهنگ می‌کند.
6. BuildStepIterator توالی build را بر اساس state انتخاب می‌کند؛ filterهای توسعه‌پذیر برای تعیین مرحله بعد و action اجرای مرحله وجود دارد.
7. داده DB از لایه src/Package/Database/Dump و archive از PackageArchiveZip یا PackageDupArchive تولید می‌شود.
8. descriptorها، index و وضعیت package در لایه Package و مدل‌ها ذخیره می‌شوند.
9. پس از تکمیل archive، لایه Storage و traitهای package عملیات انتقال، retry و cancellation را مدیریت می‌کنند.

## جریان Restore / Migration

1. restore point از مسیر package و رابط مدیریتی درخواست می‌شود.
2. BackupPackage در src/Package/Restore/BackupPackage.php به AbstractPackageDeployer متصل است و اطلاعات package/archive را برای مسیر بازیابی بارگذاری می‌کند.
3. archive و installer مستقل در کنار package مستقر می‌شوند.
4. installer با main.installer.php و BootstrapRunner راه‌اندازی می‌شود؛ اطلاعات package، hash، مسیرها و CSRF state مقداردهی می‌شوند.
5. Security::check() تطبیق package hash، نسخه archive/installer و tokenهای درخواست را بررسی می‌کند.
6. اعتبارسنجی محیط، archive و دیتابیس در classes/validation و src/Core/Deploy انجام می‌شود.
7. استخراج فایل در ctrls/classes/class.ctrl.extraction.php و موتورهای ZipArchive/DupArchive انجام می‌شود.
8. دیتابیس در src/Core/Deploy/Database و کلاس‌های database installer وارد/اصلاح می‌شود؛ سپس path/URL mapping و cleanup اجرا می‌شوند.

این نقشه از ساختار و نمونه‌خوانی کلاس‌ها استخراج شده است؛ تمام مسیرهای اجرایی و حالت‌های شکست هنوز با trace runtime تأیید نشده‌اند.

## لایه‌های توسعه‌پذیر مشاهده‌شده

| Hook / API | محل | کاربرد مشاهده‌شده |
|---|---|---|
| duplicator_addons_loaded | Core/Bootstrap.php | lifecycle بارگذاری addonها |
| duplicator_daily_actions | Core/Bootstrap.php | عملیات دوره‌ای روزانه |
| duplicator_build_next_step | Package/Create/BuildStepIterator.php | تغییر مرحله بعد build از طریق filter |
| duplicator_backup_build_step | Package/Create/BuildStepIterator.php | hook اجرای build step |
| REST namespace duplicator/v1 | Core/REST/AbstractRESTPoint.php | routeهای REST با permission callback |
| AjaxWrapper::json | src/Ajax | ثبت handlerهای AJAX همراه nonce/capability |

## اصول معماری MYD

1. Core upstream را با patchهای پراکنده تغییر ندهیم.
2. قابلیت‌های MYD به adapter/module مستقل تقسیم شوند.
3. هر extension point با تست قرارداد و نسخه upstream پوشش داده شود.
4. state machine و storage provider مستقل بمانند.
5. installer امنیتی باید از محصول مدیریت‌شده جدا و حداقل‌سازی شود.
6. AI integration در V1 فعال نشود؛ پیش از حذف فایل‌های AI upstream، dependency graph و build artifact بررسی شود.
7. هر ارتقای upstream باید با checksum verification، PHP lint، WordPress smoke و regression suite همراه باشد.

## موارد نیازمند trace و تست عملی

- lifecycle کامل build و persistence هر state.
- زمان‌بندی workerها و رفتار چند job هم‌زمان.
- انتقال storage و retry/failover.
- مسیر کامل restore و cleanup installer.
- مسیرهای مختلف استخراج ZIP/DupArchive و رفتار symlink.
- قرارداد permission تمام AJAX/REST endpointها.
