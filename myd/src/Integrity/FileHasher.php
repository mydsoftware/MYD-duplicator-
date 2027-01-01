<?php
namespace MYD\Duplicator\Integrity;

use RuntimeException;

final class FileHasher
{
    /** @return string */
    public function sha256($path, $chunkSize = 1048576)
    {
        if (!is_int($chunkSize) || $chunkSize < 4096) {
            throw new RuntimeException('Invalid hash chunk size.');
        }
        if (is_link($path) || !is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Hash source must be a readable regular file.');
        }

        $before = @stat($path);
        $handle = @fopen($path, 'rb');
        if ($before === false || $handle === false) {
            throw new RuntimeException('Unable to open hash source.');
        }

        $context = hash_init('sha256');
        try {
            while (!feof($handle)) {
                $chunk = fread($handle, $chunkSize);
                if ($chunk === false) {
                    throw new RuntimeException('Unable to read hash source.');
                }
                if ($chunk !== '') {
                    hash_update($context, $chunk);
                }
            }
        } finally {
            fclose($handle);
        }

        clearstatcache(true, $path);
        $after = @stat($path);
        if ($after === false || $before['size'] !== $after['size'] || $before['mtime'] !== $after['mtime'] || $before['ino'] !== $after['ino']) {
            throw new RuntimeException('Source file changed while hashing.');
        }
        return hash_final($context);
    }
}
