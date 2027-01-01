<?php
namespace MYD\Duplicator\Restore;

use MYD\Duplicator\Archive\ZipArchiveInspector;
use MYD\Duplicator\Core\Concurrency\FileLock;
use MYD\Duplicator\Core\JobState;
use MYD\Duplicator\Core\Persistence\PdoJobRepository;
use MYD\Duplicator\Database\PdoJsonlDatabaseImporter;
use RuntimeException;
use Throwable;

final class RestoreJobRunner
{
    private $jobs;
    private $inspector;
    private $extractor;
    private $lockDirectory;
    private $resourceKey;

    public function __construct(PdoJobRepository $jobs, ZipArchiveInspector $inspector, ZipArchiveExtractor $extractor, $lockDirectory, $resourceKey)
    {
        if (!is_string($lockDirectory) || $lockDirectory === '' || !is_string($resourceKey) || $resourceKey === '') {
            throw new RuntimeException('Restore runner lock configuration is invalid.');
        }
        if (is_link($lockDirectory)) { throw new RuntimeException('Restore lock directory must not be a symlink.'); }
        if (!is_dir($lockDirectory) && !@mkdir($lockDirectory, 0700, true)) { throw new RuntimeException('Unable to create restore lock directory.'); }
        $realDirectory = realpath($lockDirectory);
        if ($realDirectory === false || !is_dir($realDirectory)) { throw new RuntimeException('Restore lock directory is unavailable.'); }
        $this->jobs = $jobs;
        $this->inspector = $inspector;
        $this->extractor = $extractor;
        $this->lockDirectory = $realDirectory;
        $this->resourceKey = $resourceKey;
    }

    /** @return array<string,mixed> */
    public function run($jobId, $archivePath, $stagingDirectory, PdoJsonlDatabaseImporter $databaseImporter = null, $lockTimeout = 1.0)
    {
        $lockName = hash('sha256', $this->resourceKey) . '.lock';
        $lock = new FileLock($this->lockDirectory . DIRECTORY_SEPARATOR . $lockName);
        if (!$lock->acquire($lockTimeout)) { throw new RuntimeException('Another restore operation currently holds the site lock.'); }

        $stagingCreated = false;
        try {
            $job = $this->jobs->find($jobId);
            if ($job === null || $job['job_type'] !== 'restore' || $job['status'] !== JobState::PENDING) {
                throw new RuntimeException('Restore job is missing, has the wrong type, or is not pending.');
            }
            if (!$this->jobs->transition($jobId, JobState::PENDING, JobState::SCANNING, 5)) {
                throw new RuntimeException('Restore job was claimed by another worker.');
            }

            $inspection = $this->inspector->inspect($archivePath);
            $databaseArtifact = false;
            foreach ($inspection['files'] as $file) {
                if ($file['path'] === '__myd/database.jsonl') { $databaseArtifact = true; break; }
            }
            if ($databaseArtifact && $databaseImporter === null) {
                throw new RuntimeException('This package contains a database dump; a fresh staging database importer is required.');
            }
            if ($databaseArtifact) { $databaseImporter->assertTargetEmpty(); }

            if (!$this->jobs->transition($jobId, JobState::SCANNING, JobState::ARCHIVING, 55)) {
                throw new RuntimeException('Unable to advance restore job to extraction.');
            }
            $extractResult = $this->extractor->extract($archivePath, $stagingDirectory);
            $stagingCreated = true;

            if (!$this->jobs->transition($jobId, JobState::ARCHIVING, JobState::FINALIZING, 85)) {
                throw new RuntimeException('Unable to advance restore job to database import.');
            }
            $databaseResult = null;
            if ($databaseArtifact) {
                $databaseResult = $databaseImporter->import($stagingDirectory . DIRECTORY_SEPARATOR . '__myd' . DIRECTORY_SEPARATOR . 'database.jsonl');
            }

            if (!$this->jobs->transition($jobId, JobState::FINALIZING, JobState::COMPLETED, 100)) {
                throw new RuntimeException('Restore completed in staging but job finalization failed.');
            }
            return array(
                'files' => $extractResult,
                'database' => $databaseResult,
                'staging_path' => $stagingDirectory,
                'database_restored' => $databaseArtifact,
            );
        } catch (Throwable $e) {
            if ($stagingCreated) { $this->removeTree($stagingDirectory); }
            try {
                $job = $this->jobs->find($jobId);
                if ($job !== null && $job['job_type'] === 'restore' && !JobState::isTerminal($job['status'])) {
                    $this->jobs->transition($jobId, $job['status'], JobState::FAILED, null, substr($e->getMessage(), 0, 4000));
                }
            } catch (Throwable $ignored) {
                // Preserve the original restore error.
            }
            throw $e;
        } finally {
            $lock->release();
        }
    }

    private function removeTree($directory)
    {
        if (is_link($directory) || !is_dir($directory)) { return; }
        $items = scandir($directory);
        if (!is_array($items)) { return; }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') { continue; }
            $path = $directory . DIRECTORY_SEPARATOR . $item;
            if (is_link($path) || !is_dir($path)) { @unlink($path); }
            else { $this->removeTree($path); }
        }
        @rmdir($directory);
    }
}
