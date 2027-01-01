<?php
namespace MYD\Duplicator\Archive;

use MYD\Duplicator\Integrity\FileHasher;
use MYD\Duplicator\Integrity\Manifest;
use RuntimeException;

final class ZipArchiveWriter
{
    /** @var FileHasher */
    private $hasher;

    public function __construct(FileHasher $hasher)
    {
        $this->hasher = $hasher;
    }

    /**
     * Create an archive atomically where hard-link publication is supported.
     *
     * @param string $root Trusted source root.
     * @param string $target Absolute destination path; it must not exist.
     * @param Manifest $manifest
     * @return array{path:string,size:int,sha256:string}
     */
    public function create($root, $target, Manifest $manifest, array $additionalFiles = array())
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('PHP Zip extension is required.');
        }
        $rootReal = realpath($root);
        if ($rootReal === false || !is_dir($rootReal)) {
            throw new RuntimeException('Archive source root is unavailable.');
        }
        $targetDir = realpath(dirname($target));
        if ($targetDir === false || !is_dir($targetDir) || file_exists($target) || is_link($target)) {
            throw new RuntimeException('Archive destination must be a new file in an existing directory.');
        }
        $target = $targetDir . DIRECTORY_SEPARATOR . basename($target);
        if (basename($target) === '' || basename($target) === '.' || basename($target) === '..') {
            throw new RuntimeException('Invalid archive destination.');
        }

        $temporary = $targetDir . DIRECTORY_SEPARATOR . '.myd-' . bin2hex(random_bytes(16)) . '.tmp';
        $reservation = @fopen($temporary, 'x+b');
        if ($reservation === false) {
            throw new RuntimeException('Unable to reserve temporary archive path.');
        }
        fclose($reservation);

        $extra = array();
        foreach ($additionalFiles as $relative => $sourcePath) {
            $normalized = Manifest::normalizeRelativePath($relative);
            if ($normalized !== $relative || !is_string($sourcePath) || is_link($sourcePath) || !is_file($sourcePath)) {
                @unlink($temporary);
                throw new RuntimeException('Invalid additional archive file mapping.');
            }
            $extra[$normalized] = $sourcePath;
        }
        $manifestPaths = array();
        foreach ($manifest->entries() as $entry) { $manifestPaths[$entry['path']] = true; }
        foreach ($extra as $relative => $sourcePath) {
            if (!isset($manifestPaths[$relative])) {
                @unlink($temporary);
                throw new RuntimeException('Additional archive file is missing from manifest.');
            }
        }

        $zip = new \ZipArchive();
        $opened = false;
        try {
            $result = $zip->open($temporary, \ZipArchive::OVERWRITE);
            if ($result !== true) {
                throw new RuntimeException('Unable to initialize ZIP archive: ' . $result);
            }
            $opened = true;
            $prefix = rtrim($rootReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            foreach ($manifest->entries() as $entry) {
                $relative = Manifest::normalizeRelativePath($entry['path']);
                if ($relative === 'manifest.json') {
                    throw new RuntimeException('manifest.json is a reserved archive entry.');
                }
                $candidate = isset($extra[$relative])
                    ? $extra[$relative]
                    : $rootReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $real = realpath($candidate);
                $isExternal = isset($extra[$relative]);
                if ($real === false || (!$isExternal && strpos($real, $prefix) !== 0) || is_link($candidate) || !is_file($real)) {
                    throw new RuntimeException('Unsafe or missing archive source: ' . $relative);
                }
                if (filesize($real) !== $entry['size'] || !hash_equals($entry['sha256'], $this->hasher->sha256($real))) {
                    throw new RuntimeException('Archive source failed manifest verification: ' . $relative);
                }
                if (!$zip->addFile($real, $relative)) {
                    throw new RuntimeException('Unable to add archive entry: ' . $relative);
                }
            }
            if (!$zip->addFromString('manifest.json', $manifest->toJson())) {
                throw new RuntimeException('Unable to add archive manifest.');
            }
            if (!$zip->close()) {
                $opened = false;
                throw new RuntimeException('Unable to finalize ZIP archive.');
            }
            $opened = false;

            // Recheck sources after ZipArchive has consumed them to detect concurrent mutation.
            foreach ($manifest->entries() as $entry) {
                $source = isset($extra[$entry['path']])
                    ? $extra[$entry['path']]
                    : $rootReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $entry['path']);
                if (is_link($source) || !is_file($source) || filesize($source) !== $entry['size'] || !hash_equals($entry['sha256'], $this->hasher->sha256($source))) {
                    throw new RuntimeException('Archive source changed during ZIP creation: ' . $entry['path']);
                }
            }
            $size = filesize($temporary);
            $digest = hash_file('sha256', $temporary);
            if ($size === false || $digest === false) {
                throw new RuntimeException('Unable to fingerprint completed archive.');
            }

            // link() fails rather than overwriting an existing destination.
            if (!@link($temporary, $target)) {
                throw new RuntimeException('Unable to publish archive without overwriting an existing file.');
            }
            @unlink($temporary);
            return array('path' => $target, 'size' => $size, 'sha256' => $digest);
        } catch (\Throwable $e) {
            if ($opened) {
                $zip->close();
            }
            @unlink($temporary);
            throw $e;
        }
    }
}
