<?php
namespace MYD\Duplicator\Migration;

use PDO;
use RuntimeException;

final class PdoWordPressUrlMigrator
{
    private $reader;
    private $writer;
    private $rewriter;

    public function __construct(PDO $reader, PDO $writer, SerializedValueRewriter $rewriter)
    {
        if ($reader === $writer) { throw new RuntimeException('Migration requires separate read and write PDO connections.'); }
        if (!defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) { throw new RuntimeException('PDO MySQL driver is required.'); }
        $this->reader = $reader;
        $this->writer = $writer;
        $this->rewriter = $rewriter;
        $this->reader->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->reader->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->reader->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $this->writer->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
            $this->writer->setAttribute(PDO::MYSQL_ATTR_MULTI_STATEMENTS, false);
        }
    }

    /** @return array<string,mixed> */
    public function migrate($oldUrl, $newUrl, $dryRun = true, $batchSize = 500)
    {
        if (!is_string($oldUrl) || $oldUrl === '' || !is_string($newUrl) || $newUrl === '' || $oldUrl === $newUrl) {
            throw new RuntimeException('Source and destination URLs must be distinct non-empty strings.');
        }
        return $this->migrateTextValues($oldUrl, $newUrl, $dryRun, $batchSize);
    }

    /**
     * Rewrites exact filesystem path strings, including serialized WordPress option values.
     *
     * @return array<string,mixed>
     */
    public function migrateFilesystemPath($oldPath, $newPath, $dryRun = true, $batchSize = 500)
    {
        if (!is_string($oldPath) || $oldPath === '' || !is_string($newPath) || $newPath === '' || $oldPath === $newPath) {
            throw new RuntimeException('Source and destination filesystem paths must be distinct non-empty strings.');
        }
        return $this->migrateTextValues($oldPath, $newPath, $dryRun, $batchSize);
    }

    private function migrateTextValues($search, $replace, $dryRun, $batchSize)
    {
        if (!is_bool($dryRun) || !is_int($batchSize) || $batchSize < 1 || $batchSize > 10000) {
            throw new RuntimeException('Invalid migration execution options.');
        }

        $tablesStatement = $this->reader->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        $tableRows = $tablesStatement->fetchAll(PDO::FETCH_NUM);
        $tablesStatement->closeCursor();
        $tableNames = array();
        foreach ($tableRows as $row) { if (isset($row[0]) && is_string($row[0])) { $tableNames[] = $row[0]; } }
        sort($tableNames, SORT_STRING);

        $report = array('dry_run' => $dryRun, 'tables_scanned' => 0, 'tables_skipped' => array(), 'rows_scanned' => 0, 'rows_changed' => 0, 'values_changed' => 0, 'conflicts' => 0);
        foreach ($tableNames as $table) {
            $quotedTable = $this->quoteIdentifier($table);
            $columnsStatement = $this->reader->query('SHOW FULL COLUMNS FROM ' . $quotedTable);
            $columnRows = $columnsStatement->fetchAll(PDO::FETCH_NUM);
            $columnsStatement->closeCursor();

            $primaryKeys = array();
            $textColumns = array();
            foreach ($columnRows as $column) {
                if (!isset($column[0], $column[1])) { continue; }
                $name = $column[0];
                $type = strtolower($column[1]);
                $key = isset($column[4]) ? $column[4] : '';
                $extra = isset($column[6]) ? strtolower($column[6]) : '';
                if ($key === 'PRI') { $primaryKeys[] = $name; }
                if (preg_match('/^(char|varchar|tinytext|text|mediumtext|longtext)(\(|$)/', $type) && strpos($extra, 'generated') === false) {
                    $textColumns[] = $name;
                }
            }
            $textColumns = array_values(array_diff($textColumns, $primaryKeys));
            if (!$primaryKeys || !$textColumns) {
                $report['tables_skipped'][] = array('table' => $table, 'reason' => !$primaryKeys ? 'missing-primary-key' : 'no-supported-text-columns');
                continue;
            }

            $select = $this->reader->query('SELECT * FROM ' . $quotedTable);
            $report['tables_scanned']++;
            $pendingWrites = 0;
            if (!$dryRun) { $this->writer->beginTransaction(); }
            try {
                while (($row = $select->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $report['rows_scanned']++;
                    $changed = array();
                    foreach ($textColumns as $columnName) {
                        if (!isset($row[$columnName]) || !is_string($row[$columnName])) { continue; }
                        $updated = $this->rewriter->rewrite($row[$columnName], $search, $replace);
                        if ($updated !== $row[$columnName]) { $changed[$columnName] = array('old' => $row[$columnName], 'new' => $updated); }
                    }
                    if (!$changed) { continue; }

                    $report['rows_changed']++;
                    $report['values_changed'] += count($changed);
                    if ($dryRun) { continue; }

                    $sets = array();
                    $where = array();
                    $values = array();
                    foreach ($changed as $columnName => $change) {
                        $sets[] = $this->quoteIdentifier($columnName) . ' = ?';
                        $values[] = $change['new'];
                    }
                    foreach ($primaryKeys as $keyName) {
                        $where[] = $this->quoteIdentifier($keyName) . ' <=> ?';
                        $values[] = $row[$keyName];
                    }
                    // Optimistic comparison prevents overwriting a concurrently edited value.
                    foreach ($changed as $columnName => $change) {
                        $where[] = $this->quoteIdentifier($columnName) . ' <=> ?';
                        $values[] = $change['old'];
                    }
                    $update = $this->writer->prepare('UPDATE ' . $quotedTable . ' SET ' . implode(', ', $sets) . ' WHERE ' . implode(' AND ', $where));
                    $update->execute($values);
                    if ($update->rowCount() !== 1) { $report['conflicts']++; }
                    $pendingWrites++;
                    if ($pendingWrites >= $batchSize) {
                        $this->writer->commit();
                        $this->writer->beginTransaction();
                        $pendingWrites = 0;
                    }
                }
                $select->closeCursor();
                if (!$dryRun && $this->writer->inTransaction()) { $this->writer->commit(); }
            } catch (\Throwable $e) {
                $select->closeCursor();
                if (!$dryRun && $this->writer->inTransaction()) { $this->writer->rollBack(); }
                throw $e;
            }
        }
        return $report;
    }

    private function quoteIdentifier($identifier)
    {
        if (!is_string($identifier) || $identifier === '' || strpos($identifier, "\0") !== false) { throw new RuntimeException('Invalid database identifier.'); }
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
