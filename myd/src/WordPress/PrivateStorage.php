<?php
namespace MYD\Duplicator\WordPress;

use RuntimeException;

final class PrivateStorage
{
    public function directory()
    {
        $configured = defined('MYD_DUPLICATOR_PRIVATE_DIR')
            ? MYD_DUPLICATOR_PRIVATE_DIR
            : dirname(rtrim(ABSPATH, DIRECTORY_SEPARATOR . '/')) . DIRECTORY_SEPARATOR . 'myd-duplicator-private';

        if (!is_string($configured) || $configured === '') {
            throw new RuntimeException('Private storage path is not configured.');
        }
        if (is_link($configured)) {
            throw new RuntimeException('Private storage directory must not be a symbolic link.');
        }
        if (!is_dir($configured) && !@mkdir($configured, 0700, true)) {
            throw new RuntimeException('Unable to create private storage directory. Configure MYD_DUPLICATOR_PRIVATE_DIR outside the web root.');
        }
        $real = realpath($configured);
        $webRoot = realpath(ABSPATH);
        if ($real === false || $webRoot === false || !is_dir($real)) {
            throw new RuntimeException('Private storage directory is unavailable.');
        }
        $prefix = rtrim($webRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($real === $webRoot || strpos($real . DIRECTORY_SEPARATOR, $prefix) === 0) {
            throw new RuntimeException('Private storage must be outside the WordPress document root.');
        }
        if (is_link($real) || !@chmod($real, 0700)) {
            throw new RuntimeException('Private storage permissions could not be secured.');
        }
        return $real;
    }

    public function archivePath($filename)
    {
        if (!is_string($filename) || !preg_match('/^myd-backup-[0-9]{8}-[0-9]{6}-[a-f0-9]{12}\\.zip$/', $filename)) {
            throw new RuntimeException('Invalid backup archive name.');
        }
        $directory = $this->directory();
        $path = $directory . DIRECTORY_SEPARATOR . $filename;
        if (is_link($path) || !is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Backup archive is unavailable.');
        }
        $real = realpath($path);
        if ($real === false || dirname($real) !== $directory) {
            throw new RuntimeException('Backup archive path is invalid.');
        }
        return $real;
    }

    public function listArchives()
    {
        $directory = $this->directory();
        $items = glob($directory . DIRECTORY_SEPARATOR . 'myd-backup-*.zip');
        if (!is_array($items)) { return array(); }
        $archives = array();
        foreach ($items as $path) {
            if (is_link($path) || !is_file($path)) { continue; }
            $name = basename($path);
            try {
                $this->archivePath($name);
                $archives[] = array('name' => $name, 'size' => filesize($path), 'modified' => filemtime($path));
            } catch (RuntimeException $ignored) {
                continue;
            }
        }
        usort($archives, static function ($a, $b) { return $b['modified'] <=> $a['modified']; });
        return $archives;
    }
}
