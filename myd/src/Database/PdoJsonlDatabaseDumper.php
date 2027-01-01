<?php
namespace MYD\Duplicator\Database;

use PDO;
use RuntimeException;

final class PdoJsonlDatabaseDumper
{
    private $pdo;
    private $maxRowBytes;
    private $excludedTables;

    public function __construct(PDO $pdo, $maxRowBytes = 536870912, array $excludedTables = array())
    {
        if (!is_int($maxRowBytes) || $maxRowBytes < 1024) { throw new RuntimeException('Invalid database row limit.'); }
        if (!defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) { throw new RuntimeException('PDO MySQL driver is required.'); }
        $this->pdo = $pdo;
        $this->maxRowBytes = $maxRowBytes;
        $this->excludedTables = array_values(array_unique($excludedTables));
        foreach ($this->excludedTables as $excludedTable) {
            if (!is_string($excludedTable) || $excludedTable === '' || strpos($excludedTable, "\\0") !== false) { throw new RuntimeException('Invalid excluded database table name.'); }
        }
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_NUM);
        $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
    }

    /** @return array{path:string,size:int,sha256:string,tables:int,rows:int} */
    public function dump($targetPath)
    {
        $directory = realpath(dirname($targetPath));
        if ($directory === false || !is_dir($directory) || file_exists($targetPath) || is_link($targetPath)) {
            throw new RuntimeException('Database dump target must be a new file in an existing directory.');
        }
        $targetPath = $directory . DIRECTORY_SEPARATOR . basename($targetPath);
        $temporary = $directory . DIRECTORY_SEPARATOR . '.myd-db-' . bin2hex(random_bytes(16)) . '.tmp';
        $output = @fopen($temporary, 'xb');
        if ($output === false) { throw new RuntimeException('Unable to reserve database dump file.'); }

        $tablesCount = 0;
        $rowsCount = 0;
        $transactionStarted = false;
        try {
            if ($this->pdo->inTransaction()) { throw new RuntimeException('Database dump requires a connection without an active transaction.'); }
            $this->pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->pdo->beginTransaction();
            $transactionStarted = true;
            $tablesStatement = $this->pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tableRows = $tablesStatement->fetchAll(PDO::FETCH_NUM);
            $tablesStatement->closeCursor();
            $tables = array();
            foreach ($tableRows as $row) {
                if (isset($row[0]) && is_string($row[0])) { $tables[] = $row[0]; }
            }
            sort($tables, SORT_STRING);

            foreach ($tables as $table) {
                if (in_array($table, $this->excludedTables, true)) { continue; }
                $quotedTable = $this->quoteIdentifier($table);
                $createStatement = $this->pdo->query('SHOW CREATE TABLE ' . $quotedTable);
                $createRow = $createStatement->fetch(PDO::FETCH_NUM);
                $createStatement->closeCursor();
                if (!isset($createRow[1]) || !is_string($createRow[1]) || stripos(ltrim($createRow[1]), 'CREATE TABLE') !== 0) {
                    throw new RuntimeException('Unable to obtain CREATE TABLE statement for ' . $table);
                }

                $columnStatement = $this->pdo->query('SHOW FULL COLUMNS FROM ' . $quotedTable);
                $columnRows = $columnStatement->fetchAll(PDO::FETCH_NUM);
                $columnStatement->closeCursor();
                $columns = array();
                foreach ($columnRows as $column) {
                    if (!isset($column[0]) || !is_string($column[0])) { throw new RuntimeException('Malformed column metadata for ' . $table); }
                    $columns[] = $column[0];
                }
                if (!$columns) { throw new RuntimeException('Table has no columns: ' . $table); }

                $this->writeRecord($output, array(
                    'kind' => 'table',
                    'name' => base64_encode($table),
                    'create_sql' => base64_encode($createRow[1]),
                    'columns' => array_map('base64_encode', $columns),
                ));
                $tablesCount++;

                $select = $this->pdo->query('SELECT * FROM ' . $quotedTable);
                while (($values = $select->fetch(PDO::FETCH_NUM)) !== false) {
                    if (count($values) !== count($columns)) { throw new RuntimeException('Unexpected row shape in ' . $table); }
                    $encoded = array();
                    foreach ($values as $value) {
                        $encoded[] = $value === null ? null : base64_encode((string) $value);
                    }
                    $record = array('kind' => 'row', 'table' => base64_encode($table), 'values' => $encoded);
                    $json = json_encode($record);
                    if (!is_string($json) || strlen($json) > $this->maxRowBytes) { throw new RuntimeException('Database row exceeds configured dump limit.'); }
                    $this->writeRaw($output, $json . "\n");
                    $rowsCount++;
                }
                $select->closeCursor();
            }
            if ($transactionStarted) { $this->pdo->commit(); $transactionStarted = false; }
            if (!fflush($output)) { throw new RuntimeException('Unable to flush database dump.'); }
            fclose($output);
            $output = null;
            $size = filesize($temporary);
            $digest = hash_file('sha256', $temporary);
            if ($size === false || $digest === false || !@link($temporary, $targetPath)) {
                throw new RuntimeException('Unable to publish database dump without overwriting an existing file.');
            }
            @unlink($temporary);
            return array('path' => $targetPath, 'size' => $size, 'sha256' => $digest, 'tables' => $tablesCount, 'rows' => $rowsCount, 'consistency' => 'repeatable-read snapshot for transactional tables; non-transactional engines are best-effort');
        } catch (\Throwable $e) {
            if ($transactionStarted && $this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            if (is_resource($output)) { fclose($output); }
            @unlink($temporary);
            throw $e;
        }
    }

    private function writeRecord($handle, array $record)
    {
        $json = json_encode($record);
        if (!is_string($json)) { throw new RuntimeException('Unable to encode database dump record.'); }
        $this->writeRaw($handle, $json . "\n");
    }

    private function writeRaw($handle, $data)
    {
        $offset = 0;
        $length = strlen($data);
        while ($offset < $length) {
            $written = fwrite($handle, substr($data, $offset));
            if ($written === false || $written === 0) { throw new RuntimeException('Database dump write failed.'); }
            $offset += $written;
        }
    }

    private function quoteIdentifier($identifier)
    {
        if (!is_string($identifier) || $identifier === '' || strpos($identifier, "\0") !== false) { throw new RuntimeException('Invalid database identifier.'); }
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
