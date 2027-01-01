<?php
namespace MYD\Duplicator\Backup;

use MYD\Duplicator\Archive\ZipArchiveWriter;
use MYD\Duplicator\Database\PdoJsonlDatabaseDumper;
use MYD\Duplicator\Integrity\FileHasher;
use MYD\Duplicator\Integrity\Manifest;
use PDO;
use RuntimeException;

final class BackupPackageBuilder
{
    private $manifestBuilder;
    private $archiveWriter;
    private $hasher;
    private $excludedDatabaseTables;

    public function __construct(BackupManifestBuilder $manifestBuilder, ZipArchiveWriter $archiveWriter, FileHasher $hasher, array $excludedDatabaseTables = array())
    {
        $this->manifestBuilder = $manifestBuilder;
        $this->archiveWriter = $archiveWriter;
        $this->hasher = $hasher;
        $this->excludedDatabaseTables = $excludedDatabaseTables;
    }

    /**
     * Full mode requires a PDO MySQL connection. Files-only mode does not.
     *
     * @return array<string,mixed>
     */
    public function create(BackupPlan $plan, $archivePath, PDO $database = null, $onStage = null)
    {
        $this->notifyStage($onStage, 'scanning');
        $manifest = $this->manifestBuilder->build($plan);
        $entries = $manifest->entries();
        $additionalFiles = array();
        $databaseMetadata = null;
        $databaseTemporary = null;

        if ($plan->mode() === BackupMode::FULL || $plan->mode() === BackupMode::DATABASE_ONLY) {
            if ($database === null) {
                throw new RuntimeException('Full and database-only backups require a PDO MySQL connection.');
            }
            $targetDirectory = realpath(dirname($archivePath));
            if ($targetDirectory === false || !is_dir($targetDirectory)) {
                throw new RuntimeException('Backup package destination directory is unavailable.');
            }
            $databaseTemporary = $targetDirectory . DIRECTORY_SEPARATOR . '.myd-db-' . bin2hex(random_bytes(16)) . '.jsonl';
            $databaseMetadata = (new PdoJsonlDatabaseDumper($database, 536870912, $this->excludedDatabaseTables))->dump($databaseTemporary);
            $databaseRelativePath = '__myd/database.jsonl';
            $entries[] = array(
                'path' => $databaseRelativePath,
                'size' => $databaseMetadata['size'],
                'sha256' => $databaseMetadata['sha256'],
            );
            $additionalFiles[$databaseRelativePath] = $databaseTemporary;
        }

        try {
            $completeManifest = new Manifest($entries);
            $this->notifyStage($onStage, 'archiving');
            $archiveMetadata = $this->archiveWriter->create($plan->root(), $archivePath, $completeManifest, $additionalFiles);
            $this->notifyStage($onStage, 'finalizing');
            return array(
                'archive' => $archiveMetadata,
                'manifest_checksum' => $completeManifest->checksum(),
                'file_count' => count($manifest->entries()),
                'database' => $databaseMetadata,
                'mode' => $plan->mode(),
            );
        } finally {
            if ($databaseTemporary !== null && is_file($databaseTemporary)) {
                @unlink($databaseTemporary);
            }
        }
    }

    private function notifyStage($callback, $stage)
    {
        if ($callback === null) { return; }
        if (!is_callable($callback)) { throw new RuntimeException('Backup stage callback must be callable.'); }
        call_user_func($callback, $stage);
    }
}
