<?php
namespace MYD\Duplicator\Backup;

use MYD\Duplicator\Core\Concurrency\FileLock;
use MYD\Duplicator\Core\JobState;
use MYD\Duplicator\Core\Persistence\PdoJobRepository;
use PDO;
use RuntimeException;
use Throwable;

final class BackupJobRunner
{
    private $jobs;
    private $builder;
    private $lockDirectory;
    private $resourceKey;

    public function __construct(PdoJobRepository $jobs, BackupPackageBuilder $builder, $lockDirectory, $resourceKey)
    {
        if (!is_string($lockDirectory) || $lockDirectory === '' || !is_string($resourceKey) || $resourceKey === '') {
            throw new RuntimeException('Backup runner lock configuration is invalid.');
        }
        if (is_link($lockDirectory)) { throw new RuntimeException('Backup lock directory must not be a symlink.'); }
        if (!is_dir($lockDirectory) && !@mkdir($lockDirectory, 0700, true)) {
            throw new RuntimeException('Unable to create backup lock directory.');
        }
        $realDirectory = realpath($lockDirectory);
        if ($realDirectory === false || !is_dir($realDirectory)) { throw new RuntimeException('Backup lock directory is unavailable.'); }
        $this->jobs = $jobs;
        $this->builder = $builder;
        $this->lockDirectory = $realDirectory;
        $this->resourceKey = $resourceKey;
    }

    /** @return array<string,mixed> */
    public function run($jobId, BackupPlan $plan, $archivePath, PDO $database = null, $lockTimeout = 1.0)
    {
        $lockName = hash('sha256', $this->resourceKey) . '.lock';
        $lock = new FileLock($this->lockDirectory . DIRECTORY_SEPARATOR . $lockName);
        if (!$lock->acquire($lockTimeout)) {
            throw new RuntimeException('Another backup operation currently holds the site lock.');
        }

        $currentState = JobState::PENDING;
        try {
            $job = $this->jobs->find($jobId);
            if ($job === null || $job['job_type'] !== 'backup' || $job['status'] !== JobState::PENDING) {
                throw new RuntimeException('Backup job is missing, has the wrong type, or is not pending.');
            }
            if (!$this->jobs->transition($jobId, JobState::PENDING, JobState::SCANNING, 5)) {
                throw new RuntimeException('Backup job was claimed by another worker.');
            }
            $currentState = JobState::SCANNING;

            $stageCallback = function ($stage) use ($jobId, &$currentState) {
                if ($stage === 'archiving' && $currentState === JobState::SCANNING) {
                    if (!$this->jobs->transition($jobId, JobState::SCANNING, JobState::ARCHIVING, 65)) {
                        throw new RuntimeException('Unable to advance backup job to archiving.');
                    }
                    $currentState = JobState::ARCHIVING;
                } elseif ($stage === 'finalizing' && $currentState === JobState::ARCHIVING) {
                    if (!$this->jobs->transition($jobId, JobState::ARCHIVING, JobState::FINALIZING, 95)) {
                        throw new RuntimeException('Unable to advance backup job to finalizing.');
                    }
                    $currentState = JobState::FINALIZING;
                }
            };

            $result = $this->builder->create($plan, $archivePath, $database, $stageCallback);
            if ($currentState !== JobState::FINALIZING || !$this->jobs->transition($jobId, JobState::FINALIZING, JobState::COMPLETED, 100)) {
                throw new RuntimeException('Backup package completed but job finalization failed.');
            }
            return $result;
        } catch (Throwable $e) {
            try {
                $job = $this->jobs->find($jobId);
                if ($job !== null && $job['job_type'] === 'backup' && !JobState::isTerminal($job['status'])) {
                    $this->jobs->transition($jobId, $job['status'], JobState::FAILED, null, substr($e->getMessage(), 0, 4000));
                }
            } catch (Throwable $ignored) {
                // Preserve the original operational failure; repository state remains inspectable.
            }
            throw $e;
        } finally {
            $lock->release();
        }
    }
}
