# درخواست ممیزی نحوی PHP

این فایل trigger کنترل‌شده Workflow بررسی syntax تمام فایل‌های PHP در snapshot رسمی Duplicator Lite 5.3.1 است.

ماتریس هدف: PHP 7.4 تا PHP 8.4
مسیر بررسی: vendor/upstream/duplicator-lite/


Retry: diagnostic output enabled; each file is linted with explicit failure reporting.


Diagnostic handling updated on 2027-01-01: wrap php -l in an if-condition so Bash errexit does not terminate before parser output is captured.


## PHP 7.4 lint compatibility note (2027-01-01)

The diagnostic run identified exactly two PHP 8-only Symfony polyfill bootstrap files:
- `vendor-prefixed/symfony/polyfill-iconv/bootstrap80.php` (union return types such as `string|false`)
- `vendor-prefixed/symfony/polyfill-mbstring/bootstrap80.php` (union types such as `array|string|null`)

These files are intentionally PHP 8 syntax and are version-specific bootstrap files, not PHP 7.4-compatible source. The PHP 7.4 lint job now excludes only files named `bootstrap80.php`, records each exclusion, and continues linting all other PHP files. The PHP 8.0–8.4 jobs continue to lint the full tree, including these files. No upstream source files are modified.
