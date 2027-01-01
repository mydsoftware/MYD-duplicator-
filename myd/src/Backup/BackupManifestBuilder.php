<?php
namespace MYD\Duplicator\Backup;

use MYD\Duplicator\Integrity\FileHasher;
use MYD\Duplicator\Integrity\Manifest;
use RuntimeException;

final class BackupManifestBuilder
{
    /** @var FileScanner */
    private $scanner;

    /** @var FileHasher */
    private $hasher;

    public function __construct(FileScanner $scanner, FileHasher $hasher)
    {
        $this->scanner = $scanner;
        $this->hasher = $hasher;
    }

    /** @return Manifest */
    public function build(BackupPlan $plan)
    {
        $entries = array();
        foreach ($this->scanner->scan($plan) as $file) {
            $digest = $this->hasher->sha256($file['absolute_path']);
            clearstatcache(true, $file['absolute_path']);
            $size = @filesize($file['absolute_path']);
            if ($size === false || $size !== $file['size']) {
                throw new RuntimeException('Source file changed after scan: ' . $file['path']);
            }
            $entries[] = array(
                'path' => $file['path'],
                'size' => $size,
                'sha256' => $digest,
            );
        }
        return new Manifest($entries);
    }
}
