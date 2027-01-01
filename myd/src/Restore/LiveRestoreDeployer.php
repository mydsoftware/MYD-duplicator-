<?php
namespace MYD\\Duplicator\\Restore;

use RuntimeException;

final class LiveRestoreDeployer
{
    private $privateRoot;
    private $documentRoot;

    public function __construct($privateRoot, $documentRoot)
    {
        if (!is_string($privateRoot) || $privateRoot === '' || is_link($privateRoot) || !is_dir($privateRoot)) {
            throw new RuntimeException('Live restore private root must be an existing non-symlink directory.');
        }
        if (!is_string($documentRoot) || $documentRoot === '' || is_link($documentRoot) || !is_dir($documentRoot)) {
            throw new RuntimeException('HTTP document root must be an existing non-symlink directory.');
        }
        $private = realpath($privateRoot);
        $document = realpath($documentRoot);
        if ($private === false || $document === false || $this->isWithin($document, $private)) {
            throw new RuntimeException('Private storage must be outside the HTTP document root.');
        }
        $this->privateRoot = $private;
        $this->documentRoot = $document;
    }

    /** @return array<string,mixed> */
    public function preflight($stagingRoot, $liveRoot)
    {
        $stage = $this->resolveStagingRoot($stagingRoot);
        $live = $this->resolveLiveRoot($liveRoot);
        if (!$this->isWithin($this->documentRoot, $live)) {
            throw new RuntimeException('Live WordPress root must be inside the configured HTTP document root.');
        }
        $parent = realpath(dirname($this->documentRoot));
        if ($parent === false || !is_writable($parent)) {
            throw new RuntimeException('Parent of the HTTP document root must be writable for protected deployment staging.');
        }
        $liveStat = @stat($live);
        $parentStat = @stat($parent);
        if (!is_array($liveStat) || !is_array($parentStat) || $liveStat['dev'] !== $parentStat['dev']) {
            throw new RuntimeException('Live root and protected deployment workspace must be on the same filesystem.');
        }
        if ($this->isWithin($live, $stage) || $stage === $live) {
            throw new RuntimeException('Staging root cannot be inside the live root.');
        }
        $required = array('index.php', 'wp-config.php', 'wp-admin', 'wp-includes');
        foreach ($required as $item) {
            $path = $stage . DIRECTORY_SEPARATOR . $item;
            if (is_link($path) || !file_exists($path)) {
                throw new RuntimeException('Staging root is incomplete; missing required WordPress item: ' . $item);
            }
        }
        if (file_exists($live . DIRECTORY_SEPARATOR . '.maintenance') || is_link($live . DIRECTORY_SEPARATOR . '.maintenance')) {
            throw new RuntimeException('Live site is already in maintenance mode; refusing overlapping deployment.');
        }
        $tree = $this->measureTree($stage, true);
        $free = @disk_free_space($parent);
        if (!is_float($free) && !is_int($free)) {
            throw new RuntimeException('Unable to determine free disk space on the live filesystem.');
        }
        if ($free < $tree['bytes'] + 16 * 1024 * 1024) {
            throw new RuntimeException('Insufficient free disk space for a safe staged deployment copy.');
        }
        return array(
            'document_root' => $this->documentRoot,
            'staging_root' => $stage,
            'live_root' => $live,
            'live_parent' => $parent,
            'files' => $tree['files'],
            'bytes' => $tree['bytes'],
            'free_bytes' => (int) $free,
            'excluded' => array('__myd', '.maintenance'),
        );
    }

    /** @return array<string,mixed> */
    public function deploy($stagingRoot, $liveRoot, $confirmation)
    {
        if ($confirmation !== 'DEPLOY TO LIVE') {
            throw new RuntimeException('Explicit deployment confirmation phrase is required.');
        }
        $report = $this->preflight($stagingRoot, $liveRoot);
        $parent = $report['live_parent'];
        $prepared = $parent . DIRECTORY_SEPARATOR . '.myd-prepared-' . bin2hex(random_bytes(8));
        $rollback = $parent . DIRECTORY_SEPARATOR . '.myd-rollback-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(8));
        if (file_exists($prepared) || file_exists($rollback) || is_link($prepared) || is_link($rollback)) {
            throw new RuntimeException('Deployment working path collision.');
        }

        if (!@mkdir($prepared, 0700)) {
            throw new RuntimeException('Unable to create prepared deployment directory on the live filesystem.');
        }
        $maintenancePath = $report['live_root'] . DIRECTORY_SEPARATOR . '.maintenance';
        $oldRootMoved = false;
        $newRootMoved = false;
        try {
            $this->copyTree($report['staging_root'], $prepared, true);
            $this->writeMaintenanceFile($maintenancePath);
            $this->writeMaintenanceFile($prepared . DIRECTORY_SEPARATOR . '.maintenance');

            if (!@rename($report['live_root'], $rollback)) {
                throw new RuntimeException('Unable to move current live root to rollback location.');
            }
            $oldRootMoved = true;
            if (!@rename($prepared, $report['live_root'])) {
                throw new RuntimeException('Unable to promote prepared staging directory to live root.');
            }
            $newRootMoved = true;
            if (!@unlink($report['live_root'] . DIRECTORY_SEPARATOR . '.maintenance')) {
                throw new RuntimeException('Deployment promoted, but maintenance marker could not be removed; rollback is preserved.');
            }
            return array(
                'deployed' => true,
                'live_root' => $report['live_root'],
                'rollback_root' => $rollback,
                'files_copied' => $report['files'],
                'bytes_copied' => $report['bytes'],
                'database_switch' => 'wp-config.php points to the staged database; no database rename was performed',
            );
        } catch (\Throwable $e) {
            if ($newRootMoved && is_dir($report['live_root'])) {
                $failedRoot = $parent . DIRECTORY_SEPARATOR . '.myd-failed-' . bin2hex(random_bytes(8));
                @rename($report['live_root'], $failedRoot);
            }
            if ($oldRootMoved && is_dir($rollback) && !file_exists($report['live_root'])) {
                @rename($rollback, $report['live_root']);
                @unlink($report['live_root'] . DIRECTORY_SEPARATOR . '.maintenance');
            }
            if (!$oldRootMoved && is_file($maintenancePath)) { @unlink($maintenancePath); }
            if (is_dir($prepared)) { $this->removeTree($prepared); }
            throw $e;
        }
    }

    /** @return array<string,mixed> */
    public function rollback($liveRoot, $rollbackRoot, $confirmation)
    {
        if ($confirmation !== 'ROLLBACK LIVE') {
            throw new RuntimeException('Explicit rollback confirmation phrase is required.');
        }
        $live = $this->resolveLiveRoot($liveRoot);
        if (!is_string($rollbackRoot) || $rollbackRoot === '' || is_link($rollbackRoot) || !is_dir($rollbackRoot)) {
            throw new RuntimeException('Rollback directory is unavailable or unsafe.');
        }
        $rollback = realpath($rollbackRoot);
        if ($rollback === false || $rollback === $live || dirname($rollback) !== dirname($this->documentRoot) || $this->isWithin($this->documentRoot, $rollback)) {
            throw new RuntimeException('Rollback directory must be a sibling of the live root.');
        }
        foreach (array('index.php', 'wp-config.php', 'wp-admin', 'wp-includes') as $item) {
            $path = $rollback . DIRECTORY_SEPARATOR . $item;
            if (is_link($path) || !file_exists($path)) {
                throw new RuntimeException('Rollback directory is incomplete; missing: ' . $item);
            }
        }
        if (file_exists($live . DIRECTORY_SEPARATOR . '.maintenance') || is_link($live . DIRECTORY_SEPARATOR . '.maintenance')) {
            throw new RuntimeException('Live site is already in maintenance mode; refusing overlapping rollback.');
        }
        $failed = dirname($live) . DIRECTORY_SEPARATOR . '.myd-failed-' . bin2hex(random_bytes(8));
        $this->writeMaintenanceFile($live . DIRECTORY_SEPARATOR . '.maintenance');
        if (!@rename($live, $failed)) {
            @unlink($live . DIRECTORY_SEPARATOR . '.maintenance');
            throw new RuntimeException('Unable to move current live root aside for rollback.');
        }
        if (!@rename($rollback, $live)) {
            @rename($failed, $live);
            @unlink($live . DIRECTORY_SEPARATOR . '.maintenance');
            throw new RuntimeException('Rollback promotion failed; current live root was restored if possible.');
        }
        @unlink($live . DIRECTORY_SEPARATOR . '.maintenance');
        return array('rolled_back' => true, 'live_root' => $live, 'failed_root' => $failed);
    }

    private function resolveStagingRoot($path)
    {
        if (!is_string($path) || $path === '' || is_link($path) || !is_dir($path)) {
            throw new RuntimeException('Staging root must be an existing non-symlink directory.');
        }
        $real = realpath($path);
        if ($real === false || $real === $this->privateRoot || !$this->isWithin($this->privateRoot, $real)) {
            throw new RuntimeException('Staging root must be located inside MYD private storage.');
        }
        return $real;
    }

    private function resolveLiveRoot($path)
    {
        if (!is_string($path) || $path === '' || is_link($path) || !is_dir($path)) {
            throw new RuntimeException('Live root must be an existing non-symlink directory.');
        }
        $real = realpath($path);
        if ($real === false || $real === DIRECTORY_SEPARATOR || $real === $this->privateRoot || $this->isWithin($this->privateRoot, $real) || $this->isWithin($real, $this->privateRoot)) {
            throw new RuntimeException('Live root path is invalid or overlaps private storage.');
        }
        foreach (array('index.php', 'wp-config.php', 'wp-admin', 'wp-includes') as $item) {
            $path = $real . DIRECTORY_SEPARATOR . $item;
            if (is_link($path) || !file_exists($path)) {
                throw new RuntimeException('Existing live root is not a complete WordPress directory: ' . $item);
            }
        }
        return $real;
    }

    private function isWithin($parent, $candidate)
    {
        $parent = rtrim($parent, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        return strpos($candidate . DIRECTORY_SEPARATOR, $parent) === 0;
    }

    private function measureTree($root, $excludeInternal)
    {
        $files = 0;
        $bytes = 0;
        $this->walk($root, $root, $excludeInternal, function ($path) use (&$files, &$bytes) {
            $files++;
            $size = filesize($path);
            if (!is_int($size) || $size < 0) { throw new RuntimeException('Unable to measure staged file size.'); }
            $bytes += $size;
        });
        return array('files' => $files, 'bytes' => $bytes);
    }

    private function copyTree($source, $destination, $excludeInternal)
    {
        $this->walk($source, $source, $excludeInternal, function ($sourceFile, $relative) use ($destination) {
            $target = $destination . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $targetDirectory = dirname($target);
            if (!is_dir($targetDirectory) && !@mkdir($targetDirectory, 0755, true)) {
                throw new RuntimeException('Unable to create deployment directory.');
            }
            if (!@copy($sourceFile, $target)) { throw new RuntimeException('Unable to copy staged deployment file: ' . $relative); }
            $sourceHash = hash_file('sha256', $sourceFile);
            $targetHash = hash_file('sha256', $target);
            if (!is_string($sourceHash) || !is_string($targetHash) || !hash_equals($sourceHash, $targetHash)) {
                throw new RuntimeException('Copied deployment file failed SHA-256 verification: ' . $relative);
            }
            @chmod($target, fileperms($sourceFile) & 0644);
            @touch($target, filemtime($sourceFile));
        });
        $this->copyDirectories($source, $source, $destination, $excludeInternal);
        @chmod($destination, fileperms($source) & 0755);
    }

    private function copyDirectories($root, $current, $destination, $excludeInternal)
    {
        $items = scandir($current);
        if (!is_array($items)) { throw new RuntimeException('Unable to enumerate staging directory.'); }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..' || ($current === $root && $excludeInternal && in_array($item, array('__myd', '.maintenance'), true))) { continue; }
            $path = $current . DIRECTORY_SEPARATOR . $item;
            if (is_link($path)) { throw new RuntimeException('Symbolic links are not allowed in live deployment staging.'); }
            if (!is_dir($path)) { continue; }
            $relative = ltrim(substr($path, strlen($root)), DIRECTORY_SEPARATOR);
            $target = $destination . DIRECTORY_SEPARATOR . $relative;
            if (!is_dir($target) && !@mkdir($target, 0755, true)) { throw new RuntimeException('Unable to create staged directory during deployment copy.'); }
            @chmod($target, fileperms($path) & 0755);
            $this->copyDirectories($root, $path, $destination, $excludeInternal);
        }
    }

    private function walk($root, $current, $excludeInternal, $callback)
    {
        $items = scandir($current);
        if (!is_array($items)) { throw new RuntimeException('Unable to enumerate staging directory.'); }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..' || ($current === $root && $excludeInternal && in_array($item, array('__myd', '.maintenance'), true))) { continue; }
            $path = $current . DIRECTORY_SEPARATOR . $item;
            if (is_link($path)) { throw new RuntimeException('Symbolic links are not allowed in live deployment staging.'); }
            if (is_dir($path)) {
                $this->walk($root, $path, false, $callback);
            } elseif (is_file($path)) {
                $relative = ltrim(substr($path, strlen($root)), DIRECTORY_SEPARATOR);
                $callback($path, str_replace(DIRECTORY_SEPARATOR, '/', $relative));
            } else {
                throw new RuntimeException('Unsupported filesystem entry in staging directory.');
            }
        }
    }

    private function writeMaintenanceFile($path)
    {
        $content = '<?php $upgrading = time();';
        $handle = @fopen($path, 'x');
        if ($handle === false) { throw new RuntimeException('Unable to create WordPress maintenance marker.'); }
        $written = fwrite($handle, $content);
        fflush($handle);
        fclose($handle);
        if ($written !== strlen($content)) {
            @unlink($path);
            throw new RuntimeException('Unable to enable WordPress maintenance mode.');
        }
        @chmod($path, 0644);
    }

    private function removeTree($path)
    {
        if (is_link($path) || !is_dir($path)) { return; }
        $items = scandir($path);
        if (!is_array($items)) { return; }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') { continue; }
            $child = $path . DIRECTORY_SEPARATOR . $item;
            if (is_link($child) || !is_dir($child)) { @unlink($child); }
            else { $this->removeTree($child); }
        }
        @rmdir($path);
    }
}
