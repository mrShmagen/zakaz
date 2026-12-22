<?php
declare(strict_types=1);
require_once __DIR__.'/import.php';
function supplierSlug(string $filename): ?string {
    $filename=mb_strtolower(basename($filename),'UTF-8');
    // Browser downloads may append " (1)"; period-qualified files use a double underscore separator.
    if(preg_match('/^o_([a-z0-9_]+?)(?:__\d{4}-\d{2}-\d{2}__\d{4}-\d{2}-\d{2}__\d{6})?(?: \(\d+\))?\.xlsx$/D',$filename,$m))return $m[1];
    return null;
}
function producerKey(string $s): string {
    return trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',str_replace('ё','е',mb_strtolower($s,'UTF-8'))));
}
function matchProducer(string $producer,array $suppliers): array {
    $key=producerKey($producer);$matches=[];$longest=0;
    $aliases=['brovar'=>['Крымский Барс','Бровар'],'hadyz'=>['Крымский Барс','Хадыженское'],'dakort_pivo'=>['Дакорт','Дакорт ПИВО'],'partner'=>['Партнер Юг'],'ug_servis'=>['ЮГ Сервис Логистик'],'mysaev'=>['Мусаев'],'ryslana'=>['Руслана']];
    foreach($suppliers as $s){
        foreach(array_merge([$s['name']],$aliases[$s['slug']]??[]) as $label){
            $prefix=producerKey($label);
            if($prefix===''||!($key===$prefix||str_starts_with($key,$prefix.' ')))continue;
            $len=mb_strlen($prefix);
            if($len>$longest){$matches=[];$longest=$len;}
            if($len===$longest)$matches[$s['slug']]=$s;
        }
    }
    return $matches;
}
function resolveReportSupplier(string $filename,string $producer,array $suppliers): array {
    $slug=supplierSlug($filename);$bySlug=array_column($suppliers,null,'slug');$matches=matchProducer($producer,$suppliers);
    if($slug!==null){
        if(!isset($bySlug[$slug]))throw new RuntimeException('Неизвестный код поставщика в имени файла: '.$slug);
        if($matches&&!isset($matches[$slug]))throw new RuntimeException('Имя файла не соответствует производителю в Excel: '.$producer);
        return $bySlug[$slug];
    }
    if(count($matches)===1)return reset($matches);
    throw new RuntimeException('Не удалось однозначно определить поставщика: '.$producer.'. Используйте o_код.xlsx.');
}
function reportPeriod(string $filename,array $parsed,?array $metadata=null): array {
    $explicit=false;
    if($metadata!==null){
        [$from,$to,$asOf]=$metadata;$explicit=true;
    }elseif(preg_match('/__(\d{4}-\d{2}-\d{2})__(\d{4}-\d{2}-\d{2})__(\d{2})(\d{2})(\d{2})(?: \(\d+\))?\.xlsx$/iD',$filename,$m)){
        $from=$m[1];$to=$m[2];$asOf=$to.' '.$m[3].':'.$m[4].':'.$m[5];$explicit=true;
    }else{
        $from=$parsed['first_day'];$asOf=$parsed['last_movement'];
        if(!$from||!$asOf)throw new RuntimeException('В отчете нет движений и точного периода. Нужен файл с датами в имени.');
        $to=substr($asOf,0,10);
    }
    return ['from'=>$from,'to'=>$to,'as_of'=>$asOf,'explicit'=>$explicit];
}
function autoImportReport(PDO $db,string $path,string $filename,?array $metadata=null,?string $expectedSlug=null): array {
    if(!preg_match('/\.xlsx$/iD',$filename)||!is_file($path)||filesize($path)>25*1024*1024)throw new RuntimeException('Нужен XLSX до 25 МБ.');
    $hash=hash_file('sha256',$path);
    $parsed=parseReport(xlsxRows($path));
    $s=resolveReportSupplier($filename,$parsed['producer'],all($db,'SELECT id,slug,name FROM pv_suppliers WHERE enabled=1'));
    if($expectedSlug!==null&&$expectedSlug!==$s['slug'])throw new RuntimeException('Код поставщика не соответствует отчету.');
    // One lock for automatic uploads, including cross-supplier duplicate detection.
    return lock($db,'auto-import-hash:'.$hash,function()use($db,$path,$filename,$metadata,$hash,$parsed,$s){
        $old=one($db,'SELECT id,supplier_id,date_from,date_to,as_of,pair_count FROM pv_imports WHERE file_hash=UNHEX(?) ORDER BY id LIMIT 1',[$hash]);
        if($old){
            if((int)$old['supplier_id']!==(int)$s['id'])throw new RuntimeException('Этот файл уже импортирован для другого поставщика.');
            return ['id'=>$old['id'],'duplicate'=>true,'pairs'=>$old['pair_count'],'supplier'=>$s['name'],'from'=>$old['date_from'],'to'=>$old['date_to'],'as_of'=>$old['as_of'],'explicit'=>null];
        }
        $p=reportPeriod($filename,$parsed,$metadata);
        $r=importReport($db,(int)$s['id'],$path,$filename,$p['from'],$p['to'],$p['as_of'],$parsed,$hash);
        logEvent($db,'import_period',$s['name'].': '.$p['from'].' - '.$p['to'].($p['explicit']?' (точный период)':' (оценка по движениям; время последнего движения, не время выгрузки)'));
        return $r+$p+['supplier'=>$s['name']];
    });
}
function importUploadedFiles(PDO $db): array {
    $f=$_FILES['xlsx']??null;if(!$f)throw new RuntimeException('Файлы не получены. Проверьте лимит загрузки PHP.');
    $names=(array)$f['name'];$results=[];
    foreach($names as $i=>$name){
        $error=((array)$f['error'])[$i]??UPLOAD_ERR_NO_FILE;$path=((array)$f['tmp_name'])[$i]??'';
        try{
            if($error!==UPLOAD_ERR_OK||!is_uploaded_file($path))throw new RuntimeException('Файл не получен или превышен лимит загрузки.');
            $r=autoImportReport($db,$path,(string)$name);
            $results[]=['file'=>$name,'ok'=>true]+$r;
        }catch(Throwable $e){$results[]=['file'=>$name,'ok'=>false,'error'=>$e instanceof PDOException?'Ошибка базы данных.':$e->getMessage()];}
    }
    return $results;
}
