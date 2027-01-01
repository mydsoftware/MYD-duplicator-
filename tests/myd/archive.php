<?php
use MYD\Duplicator\Archive\ZipArchiveWriter;
use MYD\Duplicator\Backup\BackupManifestBuilder;
use MYD\Duplicator\Backup\BackupPlan;
use MYD\Duplicator\Backup\FileScanner;
use MYD\Duplicator\Integrity\FileHasher;

if (!class_exists('ZipArchive')) {
    throw new RuntimeException('CI must install the PHP zip extension.');
}
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'myd-archive-test-' . uniqid('', true);
mkdir($tmp, 0700, true);
mkdir($tmp . '/source', 0700, true);
file_put_contents($tmp . '/source/one.txt', str_repeat('one-', 2048));
file_put_contents($tmp . '/source/two.txt', 'second-file');
$hasher = new FileHasher();
$builder = new BackupManifestBuilder(new FileScanner(), $hasher);
$manifest = $builder->build(new BackupPlan($tmp . '/source'));
check(count($manifest->entries()) === 2, 'backup manifest contains scanned files');
$target = $tmp . '/backup.zip';
$writer = new ZipArchiveWriter($hasher);
$archive = $writer->create($tmp . '/source', $target, $manifest);
check(is_file($target) && $archive['size'] > 0, 'ZIP archive created');
check(hash_file('sha256', $target) === $archive['sha256'], 'archive SHA-256 matches returned metadata');
$zip = new ZipArchive();
check($zip->open($target) === true, 'created ZIP archive opens');
check($zip->locateName('manifest.json') !== false, 'archive contains manifest');
check($zip->locateName('one.txt') !== false && $zip->locateName('two.txt') !== false, 'archive contains all manifest files');
$zip->close();
check(throwsException(function () use ($writer, $tmp, $manifest) {
    $writer->create($tmp . '/source', $tmp . '/backup.zip', $manifest);
}), 'existing archive destination is not overwritten');
file_put_contents($tmp . '/source/one.txt', 'tampered');
check(throwsException(function () use ($writer, $tmp, $manifest) {
    $writer->create($tmp . '/source', $tmp . '/second.zip', $manifest);
}), 'archive writer rejects source that no longer matches manifest');

unlink($tmp . '/backup.zip');
unlink($tmp . '/source/one.txt');
unlink($tmp . '/source/two.txt');
rmdir($tmp . '/source');
rmdir($tmp);
