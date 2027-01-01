<?php
use MYD\Duplicator\Database\PdoJsonlDatabaseDumper;
use MYD\Duplicator\Database\PdoJsonlDatabaseImporter;
require_once dirname(__DIR__, 2) . '/myd/src/Database/PdoJsonlDatabaseDumper.php';
require_once dirname(__DIR__, 2) . '/myd/src/Database/PdoJsonlDatabaseImporter.php';
$passed=0;$failed=0;
function dbCheck($condition,$message){global $passed,$failed;if($condition){$passed++;echo "PASS: ".$message.PHP_EOL;}else{$failed++;echo "FAIL: ".$message.PHP_EOL;}}
$dsn=getenv('MYD_TEST_DSN');$user=getenv('MYD_TEST_DB_USER');$password=getenv('MYD_TEST_DB_PASSWORD');
if(!$dsn){throw new RuntimeException('MYD_TEST_DSN is required.');}
$source=new PDO($dsn,$user,$password,array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION));
$source->exec('DROP TABLE IF EXISTS myd_z_child');
$source->exec('DROP TABLE IF EXISTS myd_parent');
$source->exec('CREATE TABLE myd_parent (id INT NOT NULL PRIMARY KEY, title VARCHAR(255) NOT NULL, payload LONGBLOB NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$source->exec('CREATE TABLE myd_z_child (id INT NOT NULL PRIMARY KEY, parent_id INT NOT NULL, note TEXT NULL, CONSTRAINT fk_myd_parent FOREIGN KEY (parent_id) REFERENCES myd_parent(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$insert=$source->prepare('INSERT INTO myd_parent (id,title,payload) VALUES (?,?,?)');
$insert->execute(array(1,'متن فارسی و newline'."\n".'semi;colon',"\0\x01binary\xff"));
$child=$source->prepare('INSERT INTO myd_z_child (id,parent_id,note) VALUES (?,?,?)');
$child->execute(array(1,1,'row one'));$child->execute(array(2,1,null));
$tmp=tempnam(sys_get_temp_dir(),'myd-db-');unlink($tmp);
$dump=(new PdoJsonlDatabaseDumper($source))->dump($tmp);
dbCheck($dump['tables']===2&&$dump['rows']===3,'database dumper streams two tables and three rows');
dbCheck(hash_file('sha256',$tmp)===$dump['sha256'],'database dump checksum matches');
$target=$source;
$target->exec('CREATE DATABASE IF NOT EXISTS myd_restore_test CHARACTER SET utf8mb4');
$target->exec('DROP DATABASE myd_restore_test');
$target->exec('CREATE DATABASE myd_restore_test CHARACTER SET utf8mb4');
$targetDsn=preg_replace('/dbname=[^;]+/','dbname=myd_restore_test',$dsn);
$restorePdo=new PDO($targetDsn,$user,$password,array(PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION));
$result=(new PdoJsonlDatabaseImporter($restorePdo))->import($tmp);
dbCheck($result['tables']===2&&$result['rows']===3,'database importer restores table and row counts');
$row=$restorePdo->query('SELECT title,payload FROM myd_parent WHERE id=1')->fetch(PDO::FETCH_NUM);
dbCheck($row[0]==='متن فارسی و newline'."\n".'semi;colon','database importer preserves unicode and newline text');
dbCheck($row[1]==="\0\x01binary\xff",'database importer preserves binary BLOB bytes');
$null=$restorePdo->query('SELECT note FROM myd_z_child WHERE id=2')->fetchColumn();
dbCheck($null===null,'database importer preserves SQL NULL');
unlink($tmp);
$restorePdo=null;
$target->exec('DROP DATABASE myd_restore_test');
$source->exec('DROP TABLE myd_z_child');$source->exec('DROP TABLE myd_parent');

echo sprintf('DATABASE RESULT: %d passed, %d failed'.PHP_EOL,$passed,$failed);
exit($failed===0?0:1);
