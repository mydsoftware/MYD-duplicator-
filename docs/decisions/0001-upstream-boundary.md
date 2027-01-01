# ADR-0001: مرز snapshot upstream و کد MYD

- وضعیت: پذیرفته‌شده
- تاریخ: 2027-01-01

## تصمیم

نسخه رسمی Duplicator Lite 5.3.1 در vendor/upstream/duplicator-lite/ به‌عنوان snapshot upstream نگهداری می‌شود. کدهای اختصاصی MYD خارج از این مسیر، در ماژول‌ها و adapterهای مستقل قرار می‌گیرند.

## دلایل

- حفظ قابلیت مقایسه با نسخه رسمی.
- کاهش conflict هنگام ارتقای upstream.
- امکان audit و checksum مستقل.
- جداسازی مالکیت و noticeهای حقوقی upstream از برند MYD.

## پیامدها

- هر patch ضروری upstream باید به‌صورت patch مستند و قابل بازپخش ثبت شود.
- بسته انتشار باید از روی snapshot و لایه MYD به‌صورت reproducible ساخته شود.
- تغییر مستقیم vendor/upstream ممنوع است مگر در فرآیند ارتقا.
