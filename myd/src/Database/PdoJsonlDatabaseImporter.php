<?php
namespace MYD\Duplicator\Database;

use PDO;
use RuntimeException;
use Throwable;

final class PdoJsonlDatabaseImporter
{
    private $pdo;
    private $maxLineBytes;
    private $batchSize;

    public function __construct(PDO $pdo, $maxLineBytes = 536870912, $batchSize = 500)
    {
        if (!is_int($maxLineBytes) || $maxLineBytes < 1024 || !is_int($batchSize) || $batchSize < 1 || $batchSize > 10000) { throw new RuntimeException('Invalid database import limits.'); }
        $this->pdo = $pdo;
        $this->maxLineBytes = $maxLineBytes;
        $this->batchSize = $batchSize;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
            $this->pdo->setAttribute(PDO::MYSQL_ATTR_MULTI_STATEMENTS, false);
        }
    }

    /** @return array{tables:int,rows:int} */
    public function assertTargetEmpty()
    {
        $statement = $this->pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        $row = $statement->fetch(PDO::FETCH_NUM);
        $statement->closeCursor();
        if (is_array($row)) {
            throw new RuntimeException('Database restore target must be an empty staging database.');
        }
    }

    public function import($dumpPath)
    {
        $this->assertTargetEmpty();
        if (is_link($dumpPath) || !is_file($dumpPath) || !is_readable($dumpPath)) { throw new RuntimeException('Database dump is not a readable regular file.'); }
        $input = fopen($dumpPath, 'rb');
        if ($input === false) { throw new RuntimeException('Unable to open database dump.'); }
        $tables = array();
        $tableCount = 0;
        $rowCount = 0;
        $foreignKeysDisabled = false;
        $pendingRows = 0;
        try {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            $foreignKeysDisabled = true;
            while (($line = fgets($input, $this->maxLineBytes + 2)) !== false) {
                if (strlen($line) > $this->maxLineBytes || substr($line, -1) !== "\n") { throw new RuntimeException('Database dump record exceeds configured limit or is truncated.'); }
                $record = json_decode(rtrim($line, "\r\n"), true);
                if (!is_array($record) || json_last_error() !== JSON_ERROR_NONE || !isset($record['kind'])) { throw new RuntimeException('Malformed database dump record.'); }

                if ($record['kind'] === 'table') {
                    if (!isset($record['name'], $record['create_sql'], $record['columns']) || !is_array($record['columns'])) { throw new RuntimeException('Incomplete table record.'); }
                    $table = $this->decode($record['name']);
                    $createSql = $this->decode($record['create_sql']);
                    $expectedCreatePrefix = 'CREATE TABLE ' . $this->quoteIdentifier($table) . ' (';
                    if ($table === '' || isset($tables[$table]) || strpos(ltrim($createSql), $expectedCreatePrefix) !== 0 || strpos($createSql, "\0") !== false) {
                        throw new RuntimeException('Invalid or duplicate table definition.');
                    }
                    $columns = array();
                    foreach ($record['columns'] as $encodedColumn) {
                        $column = $this->decode($encodedColumn);
                        if ($column === '' || strpos($column, "\0") !== false) { throw new RuntimeException('Invalid column name.'); }
                        $columns[] = $column;
                    }
                    if (!$columns) { throw new RuntimeException('Table definition has no columns.'); }
                    if ($this->pdo->inTransaction()) { $this->pdo->commit(); }
                    $this->pdo->exec($createSql);
                    $this->pdo->beginTransaction();
                    $placeholders = implode(',', array_fill(0, count($columns), '?'));
                    $quotedColumns = array();
                    foreach ($columns as $column) { $quotedColumns[] = $this->quoteIdentifier($column); }
                    $sql = 'INSERT INTO ' . $this->quoteIdentifier($table) . ' (' . implode(',', $quotedColumns) . ') VALUES (' . $placeholders . ')';
                    $tables[$table] = array('columns' => $columns, 'statement' => $this->pdo->prepare($sql));
                    $tableCount++;
                } elseif ($record['kind'] === 'row') {
                    if (!isset($record['table'], $record['values']) || !is_array($record['values'])) { throw new RuntimeException('Incomplete row record.'); }
                    $table = $this->decode($record['table']);
                    if (!isset($tables[$table]) || count($record['values']) !== count($tables[$table]['columns'])) { throw new RuntimeException('Row references an unknown table or has the wrong number of values.'); }
                    $values = array();
                    foreach ($record['values'] as $value) { $values[] = $value === null ? null : $this->decode($value); }
                    $tables[$table]['statement']->execute($values);
                    $rowCount++;
                    $pendingRows++;
                    if ($pendingRows >= $this->batchSize) {
                        $this->pdo->commit();
                        $this->pdo->beginTransaction();
                        $pendingRows = 0;
                    }
                } else {
                    throw new RuntimeException('Unknown database dump record type.');
                }
            }
            if (!feof($input)) { throw new RuntimeException('Database dump read failed.'); }
            if ($this->pdo->inTransaction()) { $this->pdo->commit(); }
            return array('tables' => $tableCount, 'rows' => $rowCount);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $e;
        } finally {
            fclose($input);
            if ($foreignKeysDisabled) { $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1'); }
        }
    }

    private function decode($value)
    {
        if (!is_string($value)) { throw new RuntimeException('Invalid base64 database field.'); }
        $decoded = base64_decode($value, true);
        if ($decoded === false) { throw new RuntimeException('Invalid base64 database field.'); }
        return $decoded;
    }

    private function quoteIdentifier($identifier)
    {
        if (!is_string($identifier) || $identifier === '' || strpos($identifier, "\0") !== false) { throw new RuntimeException('Invalid database identifier.'); }
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
