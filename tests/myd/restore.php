<?php
use MYD\Duplicator\Archive\ZipArchiveInspector;
use MYD\Duplicator\Restore\ZipArchiveExtractor;
$tmp=sys_get_temp_dir().DIRECTORY_SEPARATOR.'myd-restore-test-'.uniqid('',true);
mkdir($tmp,0700,true);mkdir($tmp.'/source',0700,true);mkdir($tmp.'/source/nested',0700,true);
file_put_contents($tmp.'/source/nested/data.txt',str_repeat('restore-check-',100));
$hasher=new MYD\Duplicator\Integrity\FileHasher();
$manifest=(new MYD\Duplicator\Backup\BackupManifestBuilder(new MYD\Duplicator\Backup\FileScanner(),$hasher))->build(new MYD\Duplicator\Backup\BackupPlan($tmp.'/source'));
$zipPath=$tmp.'/package.zip';(new MYD\Duplicator\Archive\ZipArchiveWriter($hasher))->create($tmp.'/source',$zipPath,$manifest);
$inspector=new ZipArchiveInspector(100,1048576,2097152,100);$extractor=new ZipArchiveExtractor($inspector);
$result=$extractor->extract($zipPath,$tmp.'/staging');
check($result['files']===1&&$result['bytes']===filesize($tmp.'/source/nested/data.txt'),'safe archive extraction reports exact file and byte counts');
check(file_get_contents($tmp.'/staging/nested/data.txt')===file_get_contents($tmp.'/source/nested/data.txt'),'extracted content matches source');
if(function_exists('symlink')&&@symlink($zipPath,$tmp.'/archive-link.zip')){
    check(throwsException(function()use($inspector,$tmp){$inspector->inspect($tmp.'/archive-link.zip');}),'inspector rejects archive file symlink');
    unlink($tmp.'/archive-link.zip');
}
check(throwsException(function()use($extractor,$tmp,$zipPath){$extractor->extract($zipPath,$tmp.'/staging');}),'extractor refuses existing staging directory');
$badPath=$tmp.'/malicious.zip';$bad=new ZipArchive();$bad->open($badPath,ZipArchive::CREATE);$bad->addFromString('../outside.txt','escape');$bad->addFromString('manifest.json','{"format_version":1,"entries":[]}');$bad->close();
check(throwsException(function()use($inspector,$badPath){$inspector->inspect($badPath);}), 'inspector rejects traversal entry before extraction');
check(throwsException(function()use($extractor,$badPath,$tmp){$extractor->extract($badPath,$tmp.'/bad-staging');}), 'extractor refuses traversal archive before creating staging directory');
check(!file_exists($tmp.'/outside.txt')&&!file_exists($tmp.'/bad-staging'),'traversal archive did not create outside or staging files');
$zip=new ZipArchive();$zip->open($zipPath);$zip->addFromString('unexpected.txt','extra');$zip->close();
check(throwsException(function()use($inspector,$zipPath){$inspector->inspect($zipPath);}),'inspector rejects archive entries not covered by manifest');
$ratioInspector=new ZipArchiveInspector(100,1048576,2097152,2);
check(throwsException(function()use($ratioInspector,$zipPath){$ratioInspector->inspect($zipPath);}),'inspector rejects excessive compression ratio');
$symlinkPath=$tmp.'/symlink-entry.zip';
$symlinkBytes=base64_decode('UEsDBBQAAAAAAAAAIQBJuqQACgAAAAoAAAAIAAAAbGluay50eHR0YXJnZXQudHh0UEsDBBQAAAAIAFqZIV42gO+xIwAAACEAAAANAAAAbWFuaWZlc3QuanNvbqtWSssvyk0siS9LLSrOzM9TsjLUUUrNKynKTC1WsoqOrQUAUEsBAhQDFAAAAAAAAAAhAEm6pAAKAAAACgAAAAgAAAAAAAAAAAAAAP+hAAAAAGxpbmsudHh0UEsBAhQDFAAAAAgAWpkhXjaA77EjAAAAIQAAAA0AAAAAAAAAAAAAAIABMAAAAG1hbmlmZXN0Lmpzb25QSwUGAAAAAAIAAgBxAAAAfgAAAAAA');
file_put_contents($symlinkPath,$symlinkBytes);
check(throwsException(function()use($inspector,$symlinkPath){$inspector->inspect($symlinkPath);}), 'inspector rejects Unix symbolic-link archive entry');
unlink($symlinkPath);
function removeTestTree($path){if(!is_dir($path)){@unlink($path);return;}foreach(scandir($path)as$item){if($item==='.'||$item==='..'){continue;}removeTestTree($path.DIRECTORY_SEPARATOR.$item);}@rmdir($path);}
removeTestTree($tmp);
