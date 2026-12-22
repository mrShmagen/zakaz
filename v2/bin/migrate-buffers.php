<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/import.php';
// Read ONLY byfer/item_shop inserts, never execute the legacy SQL. MySQL dump tuple syntax.
function dumpRows(string $file,string $table): Generator {
    $h=fopen($file,'rb');if(!$h)throw new RuntimeException('Не открыт дамп.');
    $in=false;
    try{
        while(($line=fgets($h))!==false){
            if(str_starts_with($line,'INSERT INTO `'.$table.'` ')){$in=true;continue;}
            if(!$in)continue;
            $line=trim($line);
            if(!str_starts_with($line,'('))throw new RuntimeException('Неожиданный формат INSERT '.$table);
            $last=str_ends_with($line,';');
            $body=substr(rtrim($line,',;'),1,-1);
            // Split values outside quoted SQL strings, respecting mysqldump escapes and doubled quotes.
            $fields=[];$buf='';$quoted=false;$len=strlen($body);
            for($i=0;$i<$len;$i++){
                $ch=$body[$i];
                if($quoted&&$ch==="\\"){
                    if(++$i>=$len)throw new RuntimeException('Неверное экранирование.');
                    $buf.=match($body[$i]){'n'=>"\n",'r'=>"\r",'t'=>"\t",'0'=>"\0",default=>$body[$i]};continue;
                }
                if($ch==="'"){
                    if($quoted&&($body[$i+1]??'')==="'"){$buf.="'";$i++;continue;}
                    $quoted=!$quoted;continue;
                }
                if($ch===','&&!$quoted){$fields[]=trim($buf);$buf='';}else $buf.=$ch;
            }
            if($quoted)throw new RuntimeException('Незакрытая строка дампа.');
            $fields[]=trim($buf);yield $fields;
            if($last)$in=false;
        }
    }finally{fclose($h);}
}
try{
    $file=$argv[1]??'';if(!is_file($file))throw new RuntimeException('Usage: php bin/migrate-buffers.php /path/u1677858_kod_old.sql [--apply]');
    $map=[];
    foreach(dumpRows($file,'item_shop') as $row){
        if(count($row)!==2)throw new RuntimeException('Неверная структура item_shop.');
        $code=shopCode($row[1]);if($code===null)throw new RuntimeException('Неизвестный магазин из старой базы: '.$row[1]);
        $map[(int)$row[0]]=$code;
    }
    if(count($map)<7)throw new RuntimeException('Неполная карта магазинов.');
    $records=[];
    foreach(dumpRows($file,'byfer') as $r){
        if(count($r)!==14)throw new RuntimeException('Неверная структура byfer.');
        $code=$r[1];if(isset($records[$code]))throw new RuntimeException('Дублирующий код в старой базе: '.$code);
        $records[$code]=$r;
    }
    if(!$records)throw new RuntimeException('Нет строк byfer.');
    echo count($records)." products, ".count($map)." shop mappings. No legacy history will be imported.\n";
    if(!in_array('--apply',$argv,true)){echo "Dry run. To apply, add --apply.\n";exit;}
    $pdo=db();
    tx($pdo,function()use($pdo,$map,$records){
        $shops=array_column(all($pdo,'SELECT id,code FROM pv_shops'),'id','code');
        foreach($records as $code=>$r){
            $pack=(float)$r[3];$arch=preg_match('/яяАрхив|НЕ ЗАКАЗЫВАТЬ|\(ВЫВОД\)/iu',$r[2])?1:0;
            q($pdo,'INSERT INTO pv_products(code,name,legacy_pack,archived) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE legacy_pack=COALESCE(legacy_pack,VALUES(legacy_pack))',[$code,$r[2],$pack>0?$pack:null,$arch]);
            $p=(int)q($pdo,'SELECT id FROM pv_products WHERE code=?',[$code])->fetchColumn();
            foreach($map as $old=>$store){
                if($old<0||$old>7||!isset($shops[$store]))throw new RuntimeException('Неверная карта магазинов.');
                $b=(float)$r[4+$old];
                q($pdo,'INSERT INTO pv_product_shop(product_id,shop_id,enabled,legacy_buffer) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE enabled=IF(legacy_buffer IS NULL,VALUES(enabled),enabled),legacy_buffer=COALESCE(legacy_buffer,VALUES(legacy_buffer))',[$p,$shops[$store],$b>0&&!$arch?1:0,$b]);
            }
        }
        logEvent($pdo,'migration','Перенесены только буферы и кратности: '.count($records).' товаров.');
    });
    echo "Imported buffers. Review assortment and pack sizes before enabling automation.\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
