<?php
namespace MYD\Duplicator\Backup;

use DirectoryIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class FileScanner
{
    /**
     * Yields metadata only; file contents are never loaded into memory.
     *
     * @param BackupPlan $plan
     * @return iterable<array{path:string,absolute_path:string,size:int,mtime:int}>
     */
    public function scan(BackupPlan $plan)
    {
        if ($plan->mode() === BackupMode::DATABASE_ONLY) {
            return;
        }

        $root = $plan->root();
        $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, DirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        $count = 0;
        $totalBytes = 0;

        try {
            foreach ($iterator as $item) {
                $absolute = $item->getPathname();
                if ($item->isLink()) {
                    if ($item->isDir()) {
                        $iterator->next();
                    }
                    continue;
                }
                $real = realpath($absolute);
                if ($real === false || strpos($real, $rootPrefix) !== 0) {
                    continue;
                }
                if (!$item->isFile()) {
                    continue;
                }
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($rootPrefix)));
                if ($this->isExcluded($relative, $plan->exclusions())) {
                    continue;
                }
                $size = $item->getSize();
                if ($plan->maxFiles() > 0 && $count + 1 > $plan->maxFiles()) {
                    throw new RuntimeException('Backup file-count limit exceeded.');
                }
                if ($plan->maxBytes() > 0 && $totalBytes + $size > $plan->maxBytes()) {
                    throw new RuntimeException('Backup byte limit exceeded.');
                }
                $count++;
                $totalBytes += $size;
                yield array(
                    'path' => $relative,
                    'absolute_path' => $real,
                    'size' => $size,
                    'mtime' => $item->getMTime(),
                );
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new RuntimeException('File scan failed: ' . $e->getMessage(), 0, $e);
        }
    }

    /** @param string[] $exclusions */
    private function isExcluded($path, array $exclusions)
    {
        foreach ($exclusions as $excluded) {
            if ($path === $excluded || strpos($path, rtrim($excluded, '/') . '/') === 0) {
                return true;
            }
        }
        return false;
    }
}
