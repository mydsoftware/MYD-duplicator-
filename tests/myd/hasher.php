<?php
use MYD\Duplicator\Integrity\FileHasher;

$tmp = tempnam(sys_get_temp_dir(), 'myd-hash-');
file_put_contents($tmp, str_repeat('stream-hash-', 10000));
$hasher = new FileHasher();
check($hasher->sha256($tmp, 4096) === hash_file('sha256', $tmp), 'streaming SHA-256 matches PHP reference digest');
check(throwsException(function () use ($hasher) {
    $hasher->sha256('/path/that/does/not/exist');
}), 'hasher rejects missing files');
unlink($tmp);
