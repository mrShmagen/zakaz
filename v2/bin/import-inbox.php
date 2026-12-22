<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/auto-import.php';
try{
    $c=cfg();$db=db();$root=dirname(__DIR__);
    $private=dirname($root);$home=dirname($private);
    $inbox=$root.'/inbox';
    if(!is_dir($inbox)&&!mkdir($inbox,0700,true))throw new RuntimeException('Не создать папку входящих файлов.');
    // Old application reads otchet/ and pivland.ru/otchet; it also accepts uploads to r.pivland.ru.
    // No files are moved, deleted, or modified in those directories.
    $dirs=$c['import_dirs']??[$inbox,$home.'/www/r.pivland.ru/otchet',$home.'/www/r.pivland.ru',$home.'/www/pivland.ru/otchet'];
    $lock=fopen($root.'/import-inbox.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))exit;
    $files=[];
    foreach($dirs as $dir){
        if(!is_dir($dir))continue;
        foreach(glob(rtrim($dir,'/').'/o_*.xlsx')?:[] as $f){
            if(is_link($f)||!is_file($f)||time()-filemtime($f)<60)continue;
            $files[$f]=filemtime($f);
        }
    }
    asort($files);
    $done=0;$skipped=0;$failed=0;
    foreach($files as $file=>$mtime){
        $tmp=null;
        try{
            clearstatcache(true,$file);$size=filesize($file);
            if($size===false||$size>25*1024*1024||filemtime($file)!==$mtime)throw new RuntimeException('Файл слишком большой или еще записывается.');
            $hash=hash_file('sha256',$file);
            $slug=supplierSlug(basename($file));
            // Already imported byte-for-byte, same supplier: avoid expensive XLSX re-parsing each cron run.
            if($slug!==null&&one($db,'SELECT i.id FROM pv_imports i JOIN pv_suppliers s ON s.id=i.supplier_id WHERE i.file_hash=UNHEX(?) AND s.slug=?',[$hash,$slug])){$skipped++;continue;}
            $tmp=tempnam($inbox,'scan-');
            if(!$tmp||!copy($file,$tmp))throw new RuntimeException('Не удалось создать копию отчета.');
            clearstatcache(true,$file);
            if(filemtime($file)!==$mtime||filesize($file)!==$size||!hash_equals($hash,hash_file('sha256',$tmp)))throw new RuntimeException('Файл изменился во время копирования.');
            $r=autoImportReport($db,$tmp,basename($file));
            if($r['duplicate'])$skipped++;else{$done++;echo basename($file).': '.$r['supplier'].' '.$r['from'].' - '.$r['to'].PHP_EOL;}
        }catch(Throwable $e){
            $failed++;$msg=basename($file).': '.($e instanceof PDOException?'Ошибка базы данных.':$e->getMessage());
            fwrite(STDERR,$msg.PHP_EOL);
            if(!one($db,'SELECT id FROM pv_log WHERE event=? AND message=? AND created_at>=?', ['import_error',$msg,date('Y-m-d H:i:s',time()-3600)]))logEvent($db,'import_error',$msg);
        }finally{if($tmp!==null&&is_file($tmp))unlink($tmp);}
    }
    echo "Imported: $done; duplicates: $skipped; errors: $failed".PHP_EOL;
    flock($lock,LOCK_UN);fclose($lock);
    exit($failed?1:0);
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
