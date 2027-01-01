<?php
namespace MYD\Duplicator\Integrity;

use InvalidArgumentException;
use RuntimeException;

final class Manifest
{
    const FORMAT_VERSION = 1;
    private $entries;

    public function __construct(array $entries)
    {
        $normalized = array();
        $seen = array();
        foreach ($entries as $entry) {
            if (!is_array($entry) || !isset($entry['path'], $entry['size'], $entry['sha256'])) {
                throw new InvalidArgumentException('Manifest entry is incomplete.');
            }
            $path = self::normalizeRelativePath($entry['path']);
            if (isset($seen[$path])) { throw new InvalidArgumentException('Duplicate manifest path: ' . $path); }
            if (!is_int($entry['size']) || $entry['size'] < 0) { throw new InvalidArgumentException('Invalid manifest file size.'); }
            if (!is_string($entry['sha256']) || !preg_match('/^[a-f0-9]{64}$/', $entry['sha256'])) { throw new InvalidArgumentException('Invalid SHA-256 digest.'); }
            $seen[$path] = true;
            $normalized[] = array('path' => $path, 'size' => $entry['size'], 'sha256' => $entry['sha256']);
        }
        usort($normalized, static function ($a, $b) { return strcmp($a['path'], $b['path']); });
        $this->entries = $normalized;
    }

    public static function normalizeRelativePath($path)
    {
        if (!is_string($path) || $path === '' || strpos($path, "\0") !== false || strpos($path, '\\') !== false) { throw new InvalidArgumentException('Invalid manifest path.'); }
        if ($path[0] === '/' || preg_match('/^[a-zA-Z]:/', $path)) { throw new InvalidArgumentException('Absolute paths are not allowed.'); }
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.' || $part === '..') { throw new InvalidArgumentException('Non-canonical path segment.'); }
        }
        return $path;
    }

    public static function fromJson($json)
    {
        if (!is_string($json) || $json === '') { throw new InvalidArgumentException('Manifest JSON is empty.'); }
        $data = json_decode($json, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE || !isset($data['format_version'], $data['entries']) || $data['format_version'] !== self::FORMAT_VERSION || !is_array($data['entries'])) {
            throw new InvalidArgumentException('Unsupported or malformed manifest JSON.');
        }
        return new self($data['entries']);
    }

    public function entries() { return $this->entries; }

    public function toJson()
    {
        $json = json_encode(array('format_version' => self::FORMAT_VERSION, 'entries' => $this->entries), JSON_UNESCAPED_SLASHES);
        if ($json === false) { throw new RuntimeException('Unable to encode manifest.'); }
        return $json;
    }

    public function checksum() { return hash('sha256', $this->toJson()); }

    public function verifyFiles($root)
    {
        $rootReal = realpath($root);
        if ($rootReal === false || !is_dir($rootReal)) { throw new RuntimeException('Manifest root directory is unavailable.'); }
        $prefix = rtrim($rootReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        foreach ($this->entries as $entry) {
            $candidate = $rootReal;
            foreach (explode('/', $entry['path']) as $part) {
                $candidate .= DIRECTORY_SEPARATOR . $part;
                if (is_link($candidate)) { return false; }
            }
            $real = realpath($candidate);
            if ($real === false || strpos($real, $prefix) !== 0 || !is_file($real) || filesize($real) !== $entry['size']) { return false; }
            $digest = hash_file('sha256', $real);
            if (!is_string($digest) || !hash_equals($entry['sha256'], $digest)) { return false; }
        }
        return true;
    }
}
