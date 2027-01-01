<?php
namespace MYD\Duplicator\Core\Concurrency;

use RuntimeException;

final class FileLock
{
    /** @var resource|null */
    private $handle;

    /** @var string */
    private $path;

    /** @var bool */
    private $acquired = false;

    public function __construct($path)
    {
        if (!is_string($path) || $path === '' || strpos($path, "\0") !== false) {
            throw new RuntimeException('Invalid lock path.');
        }
        $parent = realpath(dirname($path));
        if ($parent === false || !is_dir($parent)) {
            throw new RuntimeException('Lock directory does not exist.');
        }
        $this->path = $parent . DIRECTORY_SEPARATOR . basename($path);
        if (is_link($this->path)) {
            throw new RuntimeException('Lock path must not be a symbolic link.');
        }
    }

    /**
     * @param float $timeoutSeconds
     * @return bool
     */
    public function acquire($timeoutSeconds = 10.0)
    {
        if ($this->acquired) {
            return true;
        }
        if (!is_numeric($timeoutSeconds) || $timeoutSeconds < 0) {
            throw new RuntimeException('Invalid lock timeout.');
        }
        $before = @lstat($this->path);
        if ($before !== false && (($before['mode'] & 0170000) !== 0100000)) {
            throw new RuntimeException('Lock path is not a regular file.');
        }
        $handle = @fopen($this->path, 'c');
        if ($handle === false) {
            throw new RuntimeException('Unable to open lock file.');
        }
        $after = @fstat($handle);
        $current = @lstat($this->path);
        if ($after === false || $current === false || $after['ino'] !== $current['ino'] || $after['dev'] !== $current['dev']) {
            fclose($handle);
            throw new RuntimeException('Lock file changed while opening.');
        }

        $deadline = microtime(true) + (float) $timeoutSeconds;
        do {
            if (flock($handle, LOCK_EX | LOCK_NB)) {
                $this->handle = $handle;
                $this->acquired = true;
                return true;
            }
            if (microtime(true) >= $deadline) {
                fclose($handle);
                return false;
            }
            usleep(50000);
        } while (true);
    }

    /** @return void */
    public function release()
    {
        if (is_resource($this->handle)) {
            flock($this->handle, LOCK_UN);
            fclose($this->handle);
        }
        $this->handle = null;
        $this->acquired = false;
    }

    public function __destruct()
    {
        $this->release();
    }
}
