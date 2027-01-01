<?php
namespace MYD\Duplicator\Restore;
use MYD\Duplicator\Archive\ZipArchiveInspector;
use RuntimeException;
final class ZipArchiveExtractor
{
    private $inspector;
    public function __construct(ZipArchiveInspector $inspector){$this->inspector=$inspector;}
    public function extract($archivePath,$stagingDirectory)
    {
        $parent=realpath(dirname($stagingDirectory));
        if($parent===false||!is_dir($parent)||file_exists($stagingDirectory)||is_link($stagingDirectory)){throw new RuntimeException('Staging directory must be a new child of an existing directory.');}
        $inspection=$this->inspector->inspect($archivePath);
        if(!@mkdir($stagingDirectory,0700)){throw new RuntimeException('Unable to create staging directory.');}
        $root=realpath($stagingDirectory);
        if($root===false||dirname($root)!==$parent){@rmdir($stagingDirectory);throw new RuntimeException('Staging directory escaped its parent.');}
        $zip=new \ZipArchive();
        if($zip->open($archivePath,\ZipArchive::RDONLY)!==true){@rmdir($stagingDirectory);throw new RuntimeException('Unable to reopen archive.');}
        $files=0;$bytes=0;
        try{
            foreach($inspection['files'] as $file){
                $parts=explode('/',$file['path']);$leaf=array_pop($parts);$directory=$root;
                foreach($parts as $part){
                    $directory.=DIRECTORY_SEPARATOR.$part;
                    if(is_link($directory)){throw new RuntimeException('Symlink found in staging path.');}
                    if(!is_dir($directory)&&!@mkdir($directory,0700)){throw new RuntimeException('Unable to create staging subdirectory.');}
                }
                $destination=$directory.DIRECTORY_SEPARATOR.$leaf;
                if(file_exists($destination)||is_link($destination)){throw new RuntimeException('Refusing to overwrite staging file.');}
                $input=$zip->getStream($zip->getNameIndex($file['index']));$output=@fopen($destination,'xb');
                if($input===false||$output===false){if(is_resource($input)){fclose($input);}if(is_resource($output)){fclose($output);}throw new RuntimeException('Unable to open archive entry or staging file.');}
                $context=hash_init('sha256');$written=0;
                try{
                    while(!feof($input)){
                        $chunk=fread($input,1048576);
                        if($chunk===false){throw new RuntimeException('Archive entry read failed.');}
                        if($chunk===''){continue;}
                        $length=strlen($chunk);
                        if($written>$file['size']-$length){throw new RuntimeException('Archive entry expanded beyond declared size.');}
                        $offset=0;
                        while($offset<$length){$n=fwrite($output,substr($chunk,$offset));if($n===false||$n===0){throw new RuntimeException('Staging file write failed.');}$offset+=$n;}
                        hash_update($context,$chunk);$written+=$length;
                    }
                }finally{fclose($input);fclose($output);}
                $digest=hash_final($context);$expected=null;
                foreach($inspection['manifest']->entries() as $entry){if($entry['path']===$file['path']){$expected=$entry;break;}}
                if($expected===null||$written!==$expected['size']||!hash_equals($expected['sha256'],$digest)){throw new RuntimeException('Extracted file failed manifest verification: '.$file['path']);}
                @chmod($destination,0600);$files++;$bytes+=$written;
            }
            $zip->close();
            return array('files'=>$files,'bytes'=>$bytes);
        }catch(\Throwable $e){
            $zip->close();$this->removeTree($root);throw $e;
        }
    }
    private function removeTree($directory)
    {
        if(is_link($directory)||!is_dir($directory)){return;}
        $items=scandir($directory);if(!is_array($items)){return;}
        foreach($items as $item){if($item==='.'||$item==='..'){continue;}$path=$directory.DIRECTORY_SEPARATOR.$item;if(is_link($path)||!is_dir($path)){@unlink($path);}else{$this->removeTree($path);}}
        @rmdir($directory);
    }
}
