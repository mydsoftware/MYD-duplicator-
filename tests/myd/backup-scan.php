<?php
use MYD\Duplicator\Backup\BackupMode;
use MYD\Duplicator\Backup\BackupPlan;
use MYD\Duplicator\Backup\FileScanner;

$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'myd-scan-test-' . uniqid('', true);
mkdir($tmp . '/wp-content/uploads', 0700, true);
mkdir($tmp . '/cache', 0700, true);
file_put_contents($tmp . '/wp-config.php', 'config');
file_put_contents($tmp . '/wp-content/uploads/photo.jpg', 'image-bytes');
file_put_contents($tmp . '/cache/cache.bin', 'cache');
if (function_exists('symlink')) {
    @symlink($tmp . '/wp-config.php', $tmp . '/linked-config.php');
}

$scanner = new FileScanner();
$plan = new BackupPlan($tmp, BackupMode::FULL, array('cache'));
$paths = array();
foreach ($scanner->scan($plan) as $file) {
    $paths[] = $file['path'];
}
sort($paths);
check($paths === array('wp-config.php', 'wp-content/uploads/photo.jpg'), 'scanner yields canonical files and excludes directory subtree');
check(!in_array('linked-config.php', $paths, true), 'scanner skips symbolic links');

$filesPlan = new BackupPlan($tmp, BackupMode::FILES_ONLY, array(), 1, 0);
check(throwsException(function () use ($scanner, $filesPlan) {
    foreach ($scanner->scan($filesPlan) as $file) {
        // Iterate to trigger the configured resource limit.
    }
}), 'scanner enforces file-count limit');

$dbPlan = new BackupPlan($tmp, BackupMode::DATABASE_ONLY);
$dbFiles = iterator_to_array((function () use ($scanner, $dbPlan) {
    foreach ($scanner->scan($dbPlan) as $file) {
        yield $file;
    }
})());
check(count($dbFiles) === 0, 'database-only plan skips filesystem scan');

if (is_link($tmp . '/linked-config.php')) {
    unlink($tmp . '/linked-config.php');
}
unlink($tmp . '/wp-config.php');
unlink($tmp . '/wp-content/uploads/photo.jpg');
unlink($tmp . '/cache/cache.bin');
rmdir($tmp . '/wp-content/uploads');
rmdir($tmp . '/wp-content');
rmdir($tmp . '/cache');
rmdir($tmp);
