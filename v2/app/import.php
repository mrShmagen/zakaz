<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
function numberCell(mixed $v): float {
    if($v===null||$v==='')return 0.0;
    $s=str_replace(["\xc2\xa0","\xe2\x80\xaf",' '], '', trim((string)$v));
    $s=str_replace(',','.',$s);
    if(!is_numeric($s)||!is_finite((float)$s)||abs((float)$s)>1e10)throw new RuntimeException('Неверное количество в Excel.');
    return round((float)$s,3);
}
function shopCode(string $name): ?string {
    $s=mb_strtolower(trim($name),'UTF-8');
    foreach(['гурз'=>'00П1','киев'=>'00П2','астр'=>'00П3','богд'=>'00ПБ','заре'=>'00P5','грэс'=>'00PG','ника'=>'00P7','цент'=>'CENTRAL'] as $prefix=>$code)
        if(str_starts_with($s,$prefix))return $code;
    return null;
}
function xmlDoc(string $s): SimpleXMLElement {
    if(stripos($s,'<!DOCTYPE')!==false || stripos($s,'<!ENTITY')!==false)throw new RuntimeException('Недопустимый XML.');
    $x=simplexml_load_string($s,SimpleXMLElement::class,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
    if($x===false) throw new RuntimeException('Поврежден XML в Excel.');
    return $x;
}
function xlsxRows(string $filename): Generator {
    if(!class_exists(ZipArchive::class)||!class_exists(XMLReader::class)||!function_exists('simplexml_load_string'))throw new RuntimeException('На хостинге нужны zip, XMLReader, SimpleXML.');
    $zip=new ZipArchive();
    if($zip->open($filename)!==true)throw new RuntimeException('Файл не является XLSX.');
    try{
        $size=0;
        for($i=0;$i<$zip->numFiles;$i++){
            $st=$zip->statIndex($i);$size+=(int)$st['size'];
            if($size>128*1024*1024||$zip->numFiles>5000)throw new RuntimeException('Слишком большой распакованный XLSX.');
        }
        // Both existing 1C reports use one worksheet; reject other layouts rather than silently reading the wrong sheet.
        $workbook=$zip->getFromName('xl/workbook.xml');
        if($workbook===false)throw new RuntimeException('Не найден workbook.xml.');
        $w=xmlDoc($workbook);$sheets=$w->xpath('//*[local-name()="sheet"]');
        if(count($sheets)!==1)throw new RuntimeException('Ожидается один лист отчета 1С.');
        $sheet=$zip->getFromName('xl/worksheets/sheet1.xml');
        if($sheet===false)throw new RuntimeException('Не найден лист sheet1.xml.');
        $strings=[];
        $raw=$zip->getFromName('xl/sharedStrings.xml');
        if($raw!==false){
            $x=xmlDoc($raw);
            foreach($x->xpath('//*[local-name()="si"]') as $si){
                $value='';foreach($si->xpath('.//*[local-name()="t"]') as $t)$value.=(string)$t;
                $strings[]=$value;
            }
            unset($x,$raw);
        }
        if(stripos($sheet,'<!DOCTYPE')!==false||stripos($sheet,'<!ENTITY')!==false)throw new RuntimeException('Недопустимый XML.');
        $reader=new XMLReader();
        if(!$reader->XML($sheet,null,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING))throw new RuntimeException('Не удалось прочитать лист.');
        unset($sheet);
        $count=0;
        try{
            while($reader->read()){
                if($reader->nodeType!==XMLReader::ELEMENT||$reader->localName!=='row')continue;
                if(++$count>300000)throw new RuntimeException('Слишком много строк отчета.');
                $row=xmlDoc($reader->readOuterXml());
                $out=[null,null,null,null];
                foreach($row->xpath('./*[local-name()="c"]') as $cell){
                    $ref=(string)$cell['r'];$col=preg_replace('/\d+$/','',$ref);
                    if(!in_array($col,['A','B','C','D'],true))continue;
                    $type=(string)$cell['t'];$vs=$cell->xpath('./*[local-name()="v"]');
                    $v=count($vs)?(string)$vs[0]:null;
                    if($type==='s'){
                        if(!isset($strings[(int)$v]))throw new RuntimeException('Неверная ссылка на строку XLSX.');
                        $v=$strings[(int)$v];
                    }elseif($type==='inlineStr'){
                        $v='';foreach($cell->xpath('.//*[local-name()="t"]') as $t)$v.=(string)$t;
                    }elseif($type==='e'){
                        // 1C exports blank cells as t="e" with no value. A real error is still rejected.
                        if($v!==null&&$v!=='')throw new RuntimeException('Excel содержит ошибку ячейки '.$ref);
                        $v=null;
                    }
                    if(count($cell->xpath('./*[local-name()="f"]')))throw new RuntimeException('Отчет должен содержать значения, не формулы.');
                    $out[ord($col)-65]=$v;
                }
                yield $out;
            }
        }finally{$reader->close();}
    }finally{$zip->close();}
}
/** Strict parser for the actual four-column 1C inventory movement report. */
function parseReport(iterable $rows,?string $from=null,?string $to=null): array {
    $items=[];$pairs=[];$rowNumber=0;$product=null;$shop=null;$category='';$movementCount=0;$header=[];$producer='';$first=null;$last=null;
    $pendingSales=[];$lastPairDate=[];$undatedCount=0;
    foreach($rows as $r){
        $rowNumber++;$a=trim((string)($r[0]??''));
        if($rowNumber<=4){$header[]=$a;continue;}
        if($rowNumber===5){$producer=$a;continue;} // report producer / supplier group
        if($a===''||$a==='Итого'){if($a==='Итого')break;if(numberCell($r[2]??null)!=0||numberCell($r[3]??null)!=0)throw new RuntimeException("Движение без подписи, строка $rowNumber");continue;}
        if(preg_match('/^([^,\s]+-\d+),\s*(.*),\s*(Без НДС|\d+(?:[.,]\d+)?%)$/ui',$a,$m)){
            $product=$m[1];$shop=null;
            $items[$product]=['name'=>trim($m[2]),'category'=>$category];continue;
        }
        if(preg_match('/^([^,\s]+-\d+),\s*(.*),\s*$/u',$a,$m)){
            $category=trim($m[2]);$product=null;$shop=null;continue;
        }
        // 1C may retain inventory movements after their registrar was deleted.
        // The user treats these as sales. Keep the amount in its current product/shop,
        // using the previous dated movement of that pair, or the next if none precedes it.
        if(preg_match('/^<Объект не найден>(?:\s|\(|$)/u',$a)){
            if(!$product||!$shop)throw new RuntimeException("Движение без товара или магазина, строка $rowNumber");
            $key=$product.'|'.$shop;
            $amount=numberCell($r[2]??null)-numberCell($r[3]??null);
            if(isset($lastPairDate[$key]))addUndatedReportSale($pairs[$key],$lastPairDate[$key],$amount);
            else $pendingSales[$key]=($pendingSales[$key]??0.0)+$amount;
            $undatedCount++;$movementCount++;continue;
        }
        if(preg_match('/\sот\s+(\d{2}\.\d{2}\.\d{4})(?:\s|$)/u',$a,$m)){
            if(!$product||!$shop)throw new RuntimeException("Движение без товара или магазина, строка $rowNumber");
            $dt=DateTimeImmutable::createFromFormat('!d.m.Y',$m[1]);
            if(!$dt||$dt->format('d.m.Y')!==$m[1])throw new RuntimeException("Неверная дата, строка $rowNumber");
            $date=$dt->format('Y-m-d');
            if(($from!==null&&$date<$from)||($to!==null&&$date>$to))throw new RuntimeException("Дата движения вне заявленного периода, строка $rowNumber");
            $clock=preg_match('/\sот\s+\d{2}\.\d{2}\.\d{4}\s+((?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d)(?:\s|$)/u',$a,$tm)?$tm[1]:'00:00:00';
            $stamp=$date.' '.$clock;
            $first=$first===null?$date:min($first,$date);$last=$last===null?$stamp:max($last,$stamp);
            $out=numberCell($r[2]??null);$in=numberCell($r[3]??null);
            $key=$product.'|'.$shop;
            $d=&$pairs[$key]['daily'][$date];
            if(!is_array($d))$d=['sold'=>0.0,'received'=>0.0,'written_off'=>0.0,'other_out'=>0.0];
            if(array_key_exists($key,$pendingSales)){$d['sold']+=$pendingSales[$key];unset($pendingSales[$key]);}
            $lastPairDate[$key]=$date;
            if(preg_match('/^(Отчет о розничных продажах|Отчёт о розничных продажах|Чек|Реализация товаров)(\s|$)/u',$a)){
                // Retail reports, individual checks and goods sales are distinct sales registrators.
                // A return recorded by negative out or positive in offsets sales.
                $d['sold'] += $out-$in;
            }elseif(preg_match('/^(Списание|Перемещение|Поступление|Оприходование|Возврат|Инвентаризация|Корректировка)/u',$a)){
                if(str_starts_with($a,'Списание'))$d['written_off']+=$out-$in;
                else {$d['received']+=$in;$d['other_out']+=$out;}
            }else throw new RuntimeException("Неизвестный вид движения, строка $rowNumber");
            unset($d);$movementCount++;continue;
        }
        $code=shopCode($a);
        if($code!==null && $product!==null){
            $shop=$code;$key=$product.'|'.$shop;
            if(isset($pairs[$key]))throw new RuntimeException("Повтор товара/магазина, строка $rowNumber");
            $pairs[$key]=['code'=>$product,'shop'=>$shop,'stock'=>numberCell($r[1]??null),'daily'=>[]];continue;
        }
        throw new RuntimeException("Не удалось распознать строку $rowNumber. Проверьте структуру выгрузки.");
    }
    if(count($header)!==4 || !str_contains($header[0],'Номенклатура') || !str_contains($header[1],'Код') || $header[2]!=='Магазин' || $header[3]!=='Регистратор')
        throw new RuntimeException('Ожидается отчет 1С: Производитель / Код, Номенклатура, Ставка НДС / Магазин / Регистратор.');
    if(!$pairs)throw new RuntimeException('Не найдено ни одного остатка по магазинам.');
    // Only pairs with no dated movements remain unresolved.
    // Use the beginning of the report (not today).
    foreach($pendingSales as $key=>$amount){
        $date=$lastPairDate[$key]??$from??$first;
        if($date===null)continue; // An explicit report period may still be supplied later.
        addUndatedReportSale($pairs[$key],$date,$amount);
        unset($pendingSales[$key]);
    }
    return ['items'=>$items,'pairs'=>$pairs,'rows'=>$rowNumber,'movements'=>$movementCount,'producer'=>$producer,'first_day'=>$first,'last_movement'=>$last,'undated_count'=>$undatedCount,'undated_sales'=>$pendingSales];
}
function addUndatedReportSale(array &$pair,string $date,float $amount): void {
    $pair['daily'][$date]??=['sold'=>0.0,'received'=>0.0,'written_off'=>0.0,'other_out'=>0.0];
    $pair['daily'][$date]['sold']+=$amount;
}
function importReport(PDO $db,int $supplierId,string $path,string $name,string $from,string $to,string $asOf,?array $parsed=null,?string $expectedHash=null): array {
    isoDate($from);isoDate($to);
    $d=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$asOf);
    if(!$d||$d->format('Y-m-d H:i:s')!==$asOf||$from>$to||$to!==substr($asOf,0,10)||$asOf>now()||daysBetween($from,$to)>1100)
        throw new InvalidArgumentException('Период/время отчета некорректны. Конец периода должен совпадать с датой остатков.');
    if(!is_file($path)||filesize($path)>25*1024*1024)throw new InvalidArgumentException('XLSX не найден или превышает 25 МБ.');
    $hash=hash_file('sha256',$path);
    if($expectedHash!==null&&!hash_equals($expectedHash,$hash))throw new RuntimeException('Файл изменился во время чтения.');
    $parsed??=parseReport(xlsxRows($path),$from,$to);
    // When all registrars lack dates, an explicit report period supplies the fallback.
    foreach($parsed['undated_sales']??[] as $key=>$amount)addUndatedReportSale($parsed['pairs'][$key],$from,$amount);
    if(($parsed['first_day']!==null&&$parsed['first_day']<$from)||($parsed['last_movement']!==null&&$parsed['last_movement']>$asOf))throw new RuntimeException('Движения выходят за пределы периода отчета.');
    return lock($db,'supplier:'.$supplierId,function()use($db,$supplierId,$parsed,$hash,$name,$from,$to,$asOf){
        return tx($db,function()use($db,$supplierId,$parsed,$hash,$name,$from,$to,$asOf){
            if(!one($db,'SELECT id FROM pv_suppliers WHERE id=? AND enabled=1',[$supplierId]))throw new RuntimeException('Поставщик отключен или не найден.');
            $duplicate=one($db,'SELECT id,date_from,date_to,as_of FROM pv_imports WHERE supplier_id=? AND file_hash=UNHEX(?)',[$supplierId,$hash]);
            if($duplicate&&($duplicate['date_from']!==$from||$duplicate['date_to']!==$to||$duplicate['as_of']!==$asOf))throw new RuntimeException('Этот же файл уже загружен с другими датами.');
            if($duplicate)return ['id'=>$duplicate['id'],'duplicate'=>true,'pairs'=>count($parsed['pairs'])];
            $latest=one($db,'SELECT id,as_of FROM pv_imports WHERE supplier_id=? ORDER BY as_of DESC,id DESC LIMIT 1',[$supplierId]);
            if($latest&&$latest['as_of']>$asOf)throw new RuntimeException('Нельзя заменить свежий отчет более старым. Загрузите актуальную выгрузку.');
            q($db,'INSERT INTO pv_imports(supplier_id,file_hash,filename,date_from,date_to,as_of,created_at,row_count,pair_count) VALUES (?,UNHEX(?),?,?,?,?,?,?,?)',
                [$supplierId,$hash,mb_substr(basename($name),0,255),$from,$to,$asOf,now(),$parsed['rows'],count($parsed['pairs'])]);
            $id=(int)$db->lastInsertId();
            $shops=array_column(all($db,'SELECT id,code FROM pv_shops'),'id','code');$ids=[];
            foreach($parsed['items'] as $code=>$item){
                $unit=preg_match('/разлив/iu',$item['category'])?'л':'шт';
                $arch=preg_match('/яяАрхив|НЕ ЗАКАЗЫВАТЬ|\(ВЫВОД\)/iu',$item['name'])?1:0;
                q($db,'INSERT INTO pv_products(code,name,category,unit,archived) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),category=IF(VALUES(category)="",category,VALUES(category)),unit=IF(unit_confirmed=0,VALUES(unit),unit),archived=GREATEST(archived,VALUES(archived))',[$code,$item['name'],$item['category'],$unit,$arch]);
                $p=one($db,'SELECT id,legacy_pack FROM pv_products WHERE code=?',[$code]);$ids[$code]=(int)$p['id'];
                q($db,'INSERT IGNORE INTO pv_supplier_products(supplier_id,product_id,pack) VALUES (?,?,?)',[$supplierId,$ids[$code],$p['legacy_pack']]);
            }
            // Replace the latest stock feed and overlapping daily records atomically. No additive imports.
            // Deleted/absent pairs are not treated as physical zero; the latest snapshot simply has no trustworthy row.
            q($db,'DELETE FROM pv_stock WHERE supplier_id=?',[$supplierId]);
            $delDaily=$db->prepare('DELETE FROM pv_daily WHERE supplier_id=? AND product_id=? AND shop_id=? AND day BETWEEN ? AND ?');
            $stock=$db->prepare('INSERT INTO pv_stock(supplier_id,product_id,shop_id,qty,import_id) VALUES (?,?,?,?,?)');
            $cover=$db->prepare('INSERT INTO pv_coverage(import_id,product_id,shop_id) VALUES (?,?,?)');
            $daily=$db->prepare('INSERT INTO pv_daily(supplier_id,product_id,shop_id,day,sold,received,written_off,other_out) VALUES (?,?,?,?,?,?,?,?)');
            $policy=$db->prepare('INSERT IGNORE INTO pv_product_shop(product_id,shop_id,enabled) VALUES (?,?,0)');
            foreach($parsed['pairs'] as $pair){
                $p=$ids[$pair['code']];$s=$shops[$pair['shop']]??null;
                if(!$s)throw new RuntimeException('Неизвестный код магазина.');
                $delDaily->execute([$supplierId,$p,$s,$from,$to]);
                $stock->execute([$supplierId,$p,$s,$pair['stock'],$id]);$cover->execute([$id,$p,$s]);$policy->execute([$p,$s]);
                foreach($pair['daily'] as $day=>$v)$daily->execute([$supplierId,$p,$s,$day,round($v['sold'],3),round($v['received'],3),round($v['written_off'],3),round($v['other_out'],3)]);
            }
            logEvent($db,'import',"Поставщик $supplierId, импорт $id, ".count($parsed['pairs']).' остатков.');
            if(!empty($parsed['undated_count']))logEvent($db,'import',"Импорт $id: продаж без даты с пометкой «Объект не найден»: ".$parsed['undated_count'].'. Даты оценены по движениям или началу периода.');
            return ['id'=>$id,'duplicate'=>false,'pairs'=>count($parsed['pairs']),'movements'=>$parsed['movements']];
        });
    });
}
