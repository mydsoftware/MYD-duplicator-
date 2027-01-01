<?php
use MYD\Duplicator\Database\PdoJsonlDatabaseDumper;
use MYD\Duplicator\Database\PdoJsonlDatabaseImporter;
require_once dirname(__DIR__, 2) . '/myd/src/Database/PdoJsonlDatabaseDumper.php';
require_once dirname(__DIR__, 2) . '/myd/src/Database/PdoJsonlDatabaseImporter.php';
require_once dirname(__DIR__, 2) . '/myd/src/Integrity/FileHasher.php';
require_once dirname(__DIR__, 2) . '/myd/src/Integrity/Manifest.php';
require_once dirname(__DIR__, 2) . '/myd/src/Backup/BackupMode.php';
require_once dirname(__DIR__, 2) . '/myd/src/Backup/BackupPlan.php';
require_once dirname(__DIR__, 2) . '/myd/src/Backup/FileScanner.php';
require_once dirname(__DIR__, 2) . '/myd/src/Backup/BackupManifestBuilder.php';
require_once dirname(__DIR__, 2) . '/myd/src/Backup/BackupPackageBuilder.php';
require_once dirname(__DIR__, 2) . '/myd/src/Archive/ZipArchiveWriter.php';
require_once dirname(__DIR__, 2) . '/myd/src/Archive/ZipArchiveInspector.php';
require_once dirname(__DIR__, 2) . '/myd/src/Restore/ZipArchiveExtractor.php';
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

$siteRoot=$tmp.'-site';mkdir($siteRoot,0700,true);mkdir($siteRoot.'/wp-content',0700,true);
file_put_contents($siteRoot.'/wp-content/sample.txt','MYD package file payload');
$hasher=new MYD\Duplicator\Integrity\FileHasher();
$manifestBuilder=new MYD\Duplicator\Backup\BackupManifestBuilder(new MYD\Duplicator\Backup\FileScanner(),$hasher);
$archiveWriter=new MYD\Duplicator\Archive\ZipArchiveWriter($hasher);
$packageBuilder=new MYD\Duplicator\Backup\BackupPackageBuilder($manifestBuilder,$archiveWriter,$hasher);
$inspector=new MYD\Duplicator\Archive\ZipArchiveInspector(1000,10485760,52428800,100);
$extractor=new MYD\Duplicator\Restore\ZipArchiveExtractor($inspector);

$fullPath=$tmp.'-full.zip';
$packageBuilder->create(new MYD\Duplicator\Backup\BackupPlan($siteRoot,MYD\Duplicator\Backup\BackupMode::FULL),$fullPath,$source);
$fullInspection=$inspector->inspect($fullPath);$fullNames=array_column($fullInspection['files'],'path');
dbCheck(in_array('wp-content/sample.txt',$fullNames,true)&&in_array('__myd/database.jsonl',$fullNames,true),'full package combines site files and database dump');
$fullStage=$tmp.'-full-stage';$extractor->extract($fullPath,$fullStage);
dbCheck(file_get_contents($fullStage.'/wp-content/sample.txt')==='MYD package file payload'&&is_file($fullStage.'/__myd/database.jsonl'),'full package restores file and database artifacts');

$filesPath=$tmp.'-files.zip';
$packageBuilder->create(new MYD\Duplicator\Backup\BackupPlan($siteRoot,MYD\Duplicator\Backup\BackupMode::FILES_ONLY),$filesPath);
$filesInspection=$inspector->inspect($filesPath);
dbCheck(count($filesInspection['files'])===1&&$filesInspection['files'][0]['path']==='wp-content/sample.txt','files-only package excludes database artifact');

$dbOnlyPath=$tmp.'-db-only.zip';
$packageBuilder->create(new MYD\Duplicator\Backup\BackupPlan($siteRoot,MYD\Duplicator\Backup\BackupMode::DATABASE_ONLY),$dbOnlyPath,$source);
$dbOnlyInspection=$inspector->inspect($dbOnlyPath);
dbCheck(count($dbOnlyInspection['files'])===1&&$dbOnlyInspection['files'][0]['path']==='__myd/database.jsonl','database-only package contains only database artifact');
unlink($tmp);
$restorePdo=null;
$target->exec('DROP DATABASE myd_restore_test');
$source->exec('DROP TABLE myd_z_child');$source->exec('DROP TABLE myd_parent');

function dbRemoveTree($path){if(!is_dir($path)){@unlink($path);return;}foreach(scandir($path)as$item){if($item==='.'||$item==='..'){continue;}dbRemoveTree($path.DIRECTORY_SEPARATOR.$item);}@rmdir($path);}
dbRemoveTree($siteRoot);dbRemoveTree($fullStage);@unlink($fullPath);@unlink($filesPath);@unlink($dbOnlyPath);
echo sprintf('DATABASE RESULT: %d passed, %d failed'.PHP_EOL,$passed,$failed);
exit($failed===0?0:1);
