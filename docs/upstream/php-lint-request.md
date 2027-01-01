# درخواست ممیزی نحوی PHP

این فایل trigger کنترل‌شده Workflow بررسی syntax تمام فایل‌های PHP در snapshot رسمی Duplicator Lite 5.3.1 است.

ماتریس هدف: PHP 7.4 تا PHP 8.4
مسیر بررسی: vendor/upstream/duplicator-lite/


Retry: diagnostic output enabled; each file is linted with explicit failure reporting.


Diagnostic handling updated on 2027-01-01: wrap php -l in an if-condition so Bash errexit does not terminate before parser output is captured.
