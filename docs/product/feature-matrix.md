# ماتریس قابلیت‌های محصول

وضعیت‌ها: «نیازمندی» یعنی در دامنه محصول است؛ «در انتظار» یعنی پیاده‌سازی/تست نشده؛ «خارج از V1» یعنی فعلاً ساخته نمی‌شود.

| حوزه | قابلیت | اولویت | وضعیت |
|---|---|---:|---|
| Backup | Full backup | P0 | در انتظار |
| Backup | Database-only / Files-only / Media-only | P0 | در انتظار |
| Backup | Custom backup types و فیلتر فایل/جدول | P0 | در انتظار |
| Archive | ZIP/DupArchive و پردازش قطعه‌ای | P0 | در انتظار ممیزی |
| Archive | رمزنگاری آرشیو | P0 | در انتظار |
| Integrity | Manifest و SHA-256 verification | P0 | پیشنهاد MYD؛ در انتظار |
| Restore | Restore محلی و recovery point | P0 | در انتظار |
| Migration | Drag & Drop و Server-to-Server | P1 | در انتظار |
| Migration | Search & Replace و shared database | P1 | در انتظار |
| Migration | Prefix، Regenerate SALTS و انتقال تنظیمات | P1 | در انتظار |
| Scheduler | زمان‌بندی ساعتی/روزانه/هفتگی/ماهانه | P1 | در انتظار |
| Scheduler | Retention و backup پیش از بروزرسانی | P1 | پیشنهاد MYD؛ در انتظار |
| Storage | Local، Dropbox، Google Drive، OneDrive | P1 | در انتظار |
| Storage | S3، S3-compatible، FTP/SFTP | P1 | در انتظار |
| Storage | MediaFire | P1 | نیازمندی اختصاصی؛ در انتظار |
| Storage | چند مقصد، retry و failover | P1 | پیشنهاد MYD؛ در انتظار |
| Incremental | Incremental backup و مدیریت زنجیره | P1 | در انتظار طراحی |
| Multisite | Network و subsite migration | P2 | در انتظار |
| Staging | ساخت و مدیریت staging site | P2 | در انتظار |
| Admin | Advanced permissions | P1 | در انتظار |
| Maintenance | Media cleanup و DB optimizer | P2 | در انتظار |
| Audit | Activity log، فیلتر، export و اعلان | P1 | در انتظار |
| Integration | WP-CLI و hooks | P1 | در انتظار |
| UX | فارسی/انگلیسی، RTL و تاریخ شمسی | P1 | در انتظار |
| Reliability | Dry-run restore و تست‌پذیری بکاپ | P0 | پیشنهاد MYD؛ در انتظار |
| Operations | Storage dashboard و health monitor | P2 | پیشنهاد MYD؛ در انتظار |
| AI | هرگونه قابلیت هوش مصنوعی | — | خارج از V1 |

## ملاحظات تطبیق با Pro
این ماتریس، فهرست نیازمندی محصول است و به معنی تأیید جزئیات پیاده‌سازی یا برابری رفتاری با Pro نیست. قابلیت‌ها باید در فاز صفر با مستندات رسمی جاری تطبیق داده شوند. Incremental storage در نسخه رسمی ممکن است به سرویس ابری خود Duplicator وابسته باشد؛ طراحی مستقل MYD باید جداگانه اعتبارسنجی شود.
