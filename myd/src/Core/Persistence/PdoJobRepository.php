<?php
namespace MYD\Duplicator\Core\Persistence;

use MYD\Duplicator\Core\JobState;
use MYD\Duplicator\Core\JobStateMachine;
use PDO;
use RuntimeException;

final class PdoJobRepository
{
    private $pdo;
    private $table;
    private $stateMachine;

    public function __construct(PDO $pdo, $tableName = 'myd_jobs')
    {
        if (!is_string($tableName) || !preg_match('/^[A-Za-z0-9_]{1,48}$/', $tableName)) {
            throw new RuntimeException('Invalid job table name.');
        }
        $this->pdo = $pdo;
        $this->table = '`' . $tableName . '`';
        $this->stateMachine = new JobStateMachine();
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function install()
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS ' . $this->table . ' (
                job_id CHAR(32) NOT NULL PRIMARY KEY,
                job_type VARCHAR(64) NOT NULL,
                status VARCHAR(16) NOT NULL,
                payload_json LONGTEXT NOT NULL,
                progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
                version INT UNSIGNED NOT NULL DEFAULT 0,
                error_message TEXT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                started_at DATETIME NULL,
                finished_at DATETIME NULL,
                KEY idx_myd_jobs_status_updated (status, updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    /** @return string */
    public function create($type, array $payload = array())
    {
        if (!is_string($type) || $type === '' || strlen($type) > 64) {
            throw new RuntimeException('Invalid job type.');
        }
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) { throw new RuntimeException('Job payload is not JSON encodable.'); }
        $jobId = bin2hex(random_bytes(16));
        $statement = $this->pdo->prepare(
            'INSERT INTO ' . $this->table . ' (job_id, job_type, status, payload_json, progress, version, created_at, updated_at)
             VALUES (?, ?, ?, ?, 0, 0, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
        );
        $statement->execute(array($jobId, $type, JobState::PENDING, $json));
        return $jobId;
    }

    /** @return array<string,mixed>|null */
    public function find($jobId)
    {
        $this->assertJobId($jobId);
        $statement = $this->pdo->prepare('SELECT * FROM ' . $this->table . ' WHERE job_id = ? LIMIT 1');
        $statement->execute(array($jobId));
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();
        if (!is_array($row)) { return null; }
        $payload = json_decode($row['payload_json'], true);
        if (!is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('Stored job payload is malformed.');
        }
        $row['payload'] = $payload;
        unset($row['payload_json']);
        return $row;
    }

    /**
     * Atomic optimistic transition. Returns false if another worker changed the row.
     *
     * @param int|null $progress
     * @return bool
     */
    public function transition($jobId, $expectedState, $nextState, $progress = null, $errorMessage = null)
    {
        $this->assertJobId($jobId);
        $this->stateMachine->transition($expectedState, $nextState);
        if ($progress !== null && (!is_int($progress) || $progress < 0 || $progress > 100)) {
            throw new RuntimeException('Job progress must be between 0 and 100.');
        }
        if ($errorMessage !== null && (!is_string($errorMessage) || strlen($errorMessage) > 4000)) {
            throw new RuntimeException('Job error message is invalid or too long.');
        }
        if ($nextState === JobState::COMPLETED) { $progress = 100; }
        $current = $this->find($jobId);
        if ($current === null || $current['status'] !== $expectedState) { return false; }

        $statement = $this->pdo->prepare(
            'UPDATE ' . $this->table . '
             SET status = ?,
                 progress = COALESCE(?, progress),
                 error_message = CASE WHEN ? = ? THEN ? ELSE error_message END,
                 started_at = CASE WHEN ? = ? THEN COALESCE(started_at, UTC_TIMESTAMP()) ELSE started_at END,
                 finished_at = CASE WHEN ? IN (?, ?, ?) THEN UTC_TIMESTAMP() ELSE NULL END,
                 updated_at = UTC_TIMESTAMP(),
                 version = version + 1
             WHERE job_id = ? AND status = ? AND version = ?'
        );
        $statement->execute(array(
            $nextState,
            $progress,
            $nextState,
            JobState::FAILED,
            $nextState === JobState::FAILED ? $errorMessage : null,
            $nextState,
            JobState::SCANNING,
            $nextState,
            JobState::COMPLETED,
            JobState::FAILED,
            JobState::CANCELLED,
            $jobId,
            $expectedState,
            (int) $current['version'],
        ));
        return $statement->rowCount() === 1;
    }

    /** @return array<int,array<string,mixed>> */
    public function recent($limit = 20)
    {
        if (!is_int($limit) || $limit < 1 || $limit > 100) {
            throw new RuntimeException('Recent job limit must be between 1 and 100.');
        }
        $statement = $this->pdo->query('SELECT * FROM ' . $this->table . ' ORDER BY created_at DESC, job_id DESC LIMIT ' . $limit);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $statement->closeCursor();
        foreach ($rows as &$row) {
            $payload = json_decode($row['payload_json'], true);
            if (!is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException('Stored job payload is malformed.');
            }
            $row['payload'] = $payload;
            unset($row['payload_json']);
        }
        unset($row);
        return $rows;
    }

    private function assertJobId($jobId)
    {
        if (!is_string($jobId) || !preg_match('/^[a-f0-9]{32}$/', $jobId)) {
            throw new RuntimeException('Invalid job identifier.');
        }
    }
}
