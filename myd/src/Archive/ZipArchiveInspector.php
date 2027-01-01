<?php
namespace MYD\Duplicator\Archive;
use MYD\Duplicator\Integrity\Manifest;
use RuntimeException;
final class ZipArchiveInspector
{
    private $maxEntries; private $maxFileBytes; private $maxExpandedBytes; private $maxRatio;
    public function __construct($maxEntries = 100000, $maxFileBytes = 5368709120, $maxExpandedBytes = 21474836480, $maxRatio = 200)
    {
        foreach (array($maxEntries,$maxFileBytes,$maxExpandedBytes,$maxRatio) as $limit) {
            if (!is_int($limit) || $limit < 1) { throw new RuntimeException('Archive limits must be positive integers.'); }
        }
        $this->maxEntries=$maxEntries; $this->maxFileBytes=$maxFileBytes; $this->maxExpandedBytes=$maxExpandedBytes; $this->maxRatio=$maxRatio;
    }
    public function inspect($archivePath)
    {
        if (!is_string($archivePath) || is_link($archivePath) || !is_file($archivePath) || !is_readable($archivePath)) { throw new RuntimeException('Archive must be a readable regular file, not a symlink.'); }
        if (!class_exists('ZipArchive')) { throw new RuntimeException('PHP Zip extension is required.'); }
        $zip=new \ZipArchive();
        if ($zip->open($archivePath, \ZipArchive::RDONLY)!==true) { throw new RuntimeException('Unable to open ZIP archive.'); }
        try {
            if ($zip->numFiles<1 || $zip->numFiles>$this->maxEntries) { throw new RuntimeException('Archive entry-count limit exceeded.'); }
            $seen=array(); $files=array(); $manifestJson=null; $expanded=0;
            for($i=0;$i<$zip->numFiles;$i++){
                $stat=$zip->statIndex($i);
                if(!is_array($stat)||!isset($stat['name'],$stat['size'],$stat['comp_size'])){throw new RuntimeException('Malformed ZIP entry metadata.');}
                $name=$stat['name']; $isDirectory=substr($name,-1)==='/';
                $normalized=Manifest::normalizeRelativePath($isDirectory?substr($name,0,-1):$name);
                if(isset($seen[$normalized])){throw new RuntimeException('Duplicate ZIP entry path: '.$normalized);}
                $seen[$normalized]=true;
                $opsys=0;$attributes=0;
                if($zip->getExternalAttributesIndex($i,$opsys,$attributes)&&defined('ZipArchive::OPSYS_UNIX')&&$opsys===\ZipArchive::OPSYS_UNIX){
                    $type=($attributes>>16)&0170000;
                    if($type===0120000){throw new RuntimeException('Symbolic links are not allowed in archives.');}
                }
                if($isDirectory){if($stat['size']!==0){throw new RuntimeException('Directory entry has unexpected data.');}continue;}
                if($stat['size']>$this->maxFileBytes){throw new RuntimeException('Archive file-size limit exceeded.');}
                if($stat['size']>0&&($stat['comp_size']<1||$stat['size']/max(1,$stat['comp_size'])>$this->maxRatio)){throw new RuntimeException('Archive compression-ratio limit exceeded.');}
                if($expanded>$this->maxExpandedBytes-$stat['size']){throw new RuntimeException('Archive expanded-size limit exceeded.');}
                $expanded+=$stat['size'];
                if($normalized==='manifest.json'){
                    if($stat['size']>16777216){throw new RuntimeException('Manifest is too large.');}
                    $manifestJson=$zip->getFromIndex($i);
                    if(!is_string($manifestJson)){throw new RuntimeException('Unable to read archive manifest.');}
                }else{$files[]=array('path'=>$normalized,'size'=>$stat['size'],'index'=>$i);}
            }
            if(!is_string($manifestJson)){throw new RuntimeException('Archive manifest is missing.');}
            $manifest=Manifest::fromJson($manifestJson);$expected=array();
            foreach($manifest->entries() as $entry){$expected[$entry['path']]=$entry['size'];}
            if(count($expected)!==count($files)){throw new RuntimeException('Archive contents do not match manifest.');}
            foreach($files as $file){if(!array_key_exists($file['path'],$expected)||$expected[$file['path']]!==$file['size']){throw new RuntimeException('Archive entry does not match manifest: '.$file['path']);}}
            return array('manifest'=>$manifest,'files'=>$files,'expanded_bytes'=>$expanded);
        } finally {$zip->close();}
    }
}
