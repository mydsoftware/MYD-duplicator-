<?php
namespace MYD\Duplicator\Backup;

use InvalidArgumentException;
use MYD\Duplicator\Integrity\Manifest;

final class BackupPlan
{
    /** @var string */
    private $root;

    /** @var string */
    private $mode;

    /** @var string[] */
    private $exclusions;

    /** @var int */
    private $maxFiles;

    /** @var int */
    private $maxBytes;

    /**
     * @param string $root
     * @param string $mode
     * @param string[] $exclusions
     * @param int $maxFiles Zero means unlimited.
     * @param int $maxBytes Zero means unlimited.
     */
    public function __construct($root, $mode = BackupMode::FULL, array $exclusions = array(), $maxFiles = 0, $maxBytes = 0)
    {
        $realRoot = realpath($root);
        if ($realRoot === false || !is_dir($realRoot)) {
            throw new InvalidArgumentException('Backup root must be an existing directory.');
        }
        if (!BackupMode::isValid($mode)) {
            throw new InvalidArgumentException('Unsupported backup mode.');
        }
        if (!is_int($maxFiles) || $maxFiles < 0 || !is_int($maxBytes) || $maxBytes < 0) {
            throw new InvalidArgumentException('Backup resource limits must be non-negative integers.');
        }
        $normalized = array();
        foreach ($exclusions as $path) {
            $normalized[] = Manifest::normalizeRelativePath($path);
        }
        $this->root = $realRoot;
        $this->mode = $mode;
        $this->exclusions = array_values(array_unique($normalized));
        $this->maxFiles = $maxFiles;
        $this->maxBytes = $maxBytes;
    }

    public function root() { return $this->root; }
    public function mode() { return $this->mode; }
    public function exclusions() { return $this->exclusions; }
    public function maxFiles() { return $this->maxFiles; }
    public function maxBytes() { return $this->maxBytes; }
}
