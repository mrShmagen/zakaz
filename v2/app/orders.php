<?php
declare(strict_types=1);
require_once __DIR__.'/forecast.php';
function routes(PDO $db,int $supplierId): array {
    return all($db,'SELECT sh.id shop_id,sh.code shop_code,sh.name shop_name,sh.address,
      COALESCE(r.days_mask,0) days_mask,COALESCE(r.order_time,"09:00:00") order_time,
      COALESCE(r.lead_days,1) lead_days,COALESCE(r.fallback_days,7) fallback_days,
      COALESCE(r.category_1_days,sh.category_1_days) category_1_days,COALESCE(r.category_2_days,sh.category_2_days) category_2_days,
      COALESCE(r.category_3_days,sh.category_3_days) category_3_days,COALESCE(r.category_4_days,sh.category_4_days) category_4_days,
      COALESCE(r.mode,"manual") mode,COALESCE(r.enabled,1) enabled
      FROM pv_shops sh LEFT JOIN pv_routes r ON r.shop_id=sh.id AND r.supplier_id=? WHERE sh.enabled=1 ORDER BY sh.id',[$supplierId]);
}
function orderCoverageSupported(): bool {return function_exists('orderCoverageEnd');}
function createOrder(PDO $db,int $sid,array $shopIds,string $day,string $mode,?int $replaceId=null,bool $previewOnly=false,?string $previewHash=null,?array $quantities=null,array $manual=[],?int $coverageDays=null): int|array {
    if($coverageDays!==null&&(!orderCoverageSupported()||$coverageDays<1||$coverageDays>366||$mode!=='manual'||$replaceId!==null||(!$previewOnly&&$previewHash===null)))throw new InvalidArgumentException('Дни запаса от 1 до 366 допустимы только для предварительной заявки.');
    isoDate($day);if($day!==date('Y-m-d'))throw new InvalidArgumentException('Заказ формируется на текущую дату.');
    if(!in_array($mode,['manual','review','auto'],true)||!$shopIds)throw new InvalidArgumentException('Выберите магазин.');
    $shopIds=array_values(array_unique(array_map('intval',$shopIds)));sort($shopIds);
    return lock($db,'supplier:'.$sid,function()use($db,$sid,$shopIds,$day,$mode,$replaceId,$previewOnly,$previewHash,$quantities,$manual,$coverageDays){
        $sup=one($db,'SELECT * FROM pv_suppliers WHERE id=? AND enabled=1',[$sid]);
        if(!$sup)throw new RuntimeException('Поставщик отключен.');
        if($sup['order_type']==='shop'&&count($shopIds)!==1)throw new InvalidArgumentException('Для этого поставщика заявка оформляется на один магазин.');
        $allRoutes=array_column(routes($db,$sid),null,'shop_id');
        $lines=[];$notes=[];$hasReview=false;$coverageRange=[];
        foreach($shopIds as $shop){
            $r=$allRoutes[$shop]??null;
            if(!$r||!(int)$r['enabled'])throw new RuntimeException('Маршрут поставщик-магазин отключен.');
            $existing=one($db,'SELECT order_id FROM pv_order_shops WHERE supplier_id=? AND shop_id=? AND order_date=?',[$sid,$shop,$day]);
            if($existing&&(int)$existing['order_id']!==$replaceId)throw new RuntimeException('Заявка на этот магазин сегодня уже существует: №'.$existing['order_id']);
            if($mode!=='manual'&&$r['mode']!==$mode)throw new RuntimeException('Настройка автоматизации изменилась.');
            $calc=calculateShop($db,$sup,$r,$day,$coverageDays);
            $coverageRange=array_merge($coverageRange,$calc['coverage_range']??[$calc['plan']['days']]);
            $notes[]=$r['shop_name'].': '.($coverageDays===null?'до '.$calc['plan']['next_arrival']:'запас '.$coverageDays.' дн., до '.dateShift($day,$coverageDays).' (не включая)');
            foreach($calc['warnings'] as $w){$hasReview=true;$notes[]=$r['shop_name'].': '.$w;}
            foreach($calc['lines'] as $l){if($l['review'])$hasReview=true;$lines[]=$l;}
        }
        $import=one($db,'SELECT id FROM pv_imports WHERE supplier_id=? ORDER BY as_of DESC,id DESC LIMIT 1',[$sid]);
        // Stable ordering and snapshot fingerprint: save only exactly the calculation the operator saw.
        usort($lines,fn($a,$b)=>[$a['shop_id'],$a['product_id']]<=>[$b['shop_id'],$b['product_id']]);
        $snapshot=[$sid,$shopIds,$day,$import['id']??null,$notes,$lines,$hasReview];
        if($coverageDays!==null)$snapshot[]=$coverageDays;
        $fingerprint=hash('sha256',serialize($snapshot));
        if($previewOnly){
            if($mode!=='manual'||$replaceId!==null)throw new RuntimeException('Недопустимый режим предварительного расчета.');
            return ['supplier_id'=>$sid,'supplier_name'=>$sup['name'],'shop_ids'=>$shopIds,'day'=>$day,'lines'=>$lines,'notes'=>$notes,'hash'=>$fingerprint,'review'=>$hasReview,'coverage_days'=>$coverageDays,'coverage_range'=>[min($coverageRange),max($coverageRange)]];
        }
        if($previewHash!==null){
            if($mode!=='manual'||!hash_equals($fingerprint,$previewHash))throw new RuntimeException('Данные или настройки изменились. Рассчитайте заявку заново.');
            $lines=previewQuantities($lines,$quantities??[]);
            $lines=array_merge($lines,previewManualLines($shopIds,$lines,$manual,function(int $shop,int $product)use($db,$sid){
                return one($db,'SELECT p.name,p.unit,sp.pack,sp.order_unit,sp.order_name,st.qty stock FROM pv_supplier_products sp JOIN pv_products p ON p.id=sp.product_id LEFT JOIN pv_stock st ON st.supplier_id=sp.supplier_id AND st.product_id=p.id AND st.shop_id=? WHERE sp.supplier_id=? AND sp.product_id=? AND p.archived=0 AND sp.enabled=1',[$shop,$sid,$product]);
            }));
        }
        $positive=(bool)array_filter($lines,fn($l)=>$l['qty']>0);
        $status=$hasReview?'review':(!$positive?'empty':($mode==='auto'?'ready':'draft'));
        return tx($db,function()use($db,$sid,$shopIds,$day,$mode,$status,$lines,$notes,$replaceId,$import){
            if($replaceId!==null){
                $old=one($db,'SELECT status FROM pv_orders WHERE id=? FOR UPDATE',[$replaceId]);
                if(!$old||!in_array($old['status'],['draft','review','ready','empty'],true))throw new RuntimeException('Заявка закрыта.');
                q($db,'DELETE FROM pv_order_lines WHERE order_id=?',[$replaceId]);
                q($db,'DELETE FROM pv_order_shops WHERE order_id=?',[$replaceId]);
                q($db,'DELETE FROM pv_orders WHERE id=?',[$replaceId]);
            }
            q($db,'INSERT INTO pv_orders(supplier_id,order_date,mode,status,source_import_id,created_at,updated_at,note) VALUES (?,?,?,?,?,?,?,?)',[$sid,$day,$mode,$status,$import['id']??null,now(),now(),implode("\n",$notes)]);
            $id=(int)$db->lastInsertId();
            foreach($shopIds as $shop)q($db,'INSERT INTO pv_order_shops(order_id,supplier_id,shop_id,order_date) VALUES (?,?,?,?)',[$id,$sid,$shop,$day]);
            $stmt=$db->prepare('INSERT INTO pv_order_lines(order_id,shop_id,product_id,product_name,unit,pack,order_unit,book_stock,used_stock,forecast,suggested,qty,suspicious,needs_review,explanation) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            foreach($lines as $l)$stmt->execute([$id,$l['shop_id'],$l['product_id'],$l['name'],$l['unit'],$l['pack'],$l['order_unit'],$l['stock'],$l['used'],$l['forecast'],$l['suggested']??$l['qty'],$l['qty'],$l['suspicious'],$l['review'],$l['reason']]);
            logEvent($db,'order',"Создана заявка №$id ($mode, $status).");
            return $id;
        });
    });
}
function previewQuantities(array $lines,array $quantities): array {
    if(count($lines)!==count($quantities))throw new RuntimeException('Не все количества получены.');
    foreach($lines as $i=>&$l){
        if(!array_key_exists($i,$quantities))throw new RuntimeException('Отсутствует количество позиции.');
        $amount=safeNumber($quantities[$i],0,10000000);$pack=(float)$l['pack'];
        if($amount>0&&($pack<=0||abs($amount/$pack-round($amount/$pack))>0.00001))throw new RuntimeException('Количество не кратно упаковке: '.$l['name']);
        $l['suggested']=$l['qty'];$l['qty']=$amount;
    }
    unset($l);return $lines;
}
// Build only permitted, unique, positive manual lines before the order transaction.
function previewManualLines(array $shopIds,array $lines,array $manual,callable $lookup): array {
    $seen=[];$result=[];
    foreach($lines as $l)$seen[(int)$l['shop_id'].':'.(int)$l['product_id']]=true;
    foreach($manual as $shop=>$products){
        if(!is_int($shop)||!in_array($shop,$shopIds,true)||!is_array($products))throw new RuntimeException('Магазин не включен в заявку.');
        foreach($products as $product=>$value){
            if(!is_int($product)||$product<1)throw new RuntimeException('Некорректный товар.');
            $amount=safeNumber($value,0,10000000);
            if($amount===0.0)continue;
            $key=$shop.':'.$product;
            if(isset($seen[$key]))throw new RuntimeException('Товар уже присутствует в заявке.');
            $p=$lookup($shop,$product);
            if(!$p)throw new RuntimeException('Товар недоступен у этого поставщика.');
            $pack=(float)$p['pack'];
            if($pack<=0||abs($amount/$pack-round($amount/$pack))>0.00001)throw new RuntimeException('Количество не кратно упаковке: '.$p['name']);
            $stock=(float)($p['stock']??0);
            $result[]=['shop_id'=>$shop,'product_id'=>$product,'name'=>$p['order_name']?:$p['name'],'unit'=>$p['unit'],
                'pack'=>$pack,'order_unit'=>$p['order_unit'],'stock'=>$stock,'used'=>$stock,'forecast'=>0.0,'suggested'=>0.0,
                'qty'=>$amount,'suspicious'=>false,'review'=>false,'reason'=>'Добавлено менеджером вручную.'.($p['stock']===null?' Данные об остатке отсутствуют.':'')];
            $seen[$key]=true;
        }
    }
    return $result;
}
function deleteManualOrder(PDO $db,int $id): void {
    lock($db,'order:'.$id,function()use($db,$id){
        tx($db,function()use($db,$id){
            $o=one($db,'SELECT mode,status,mail_message_id,sent_at FROM pv_orders WHERE id=? FOR UPDATE',[$id]);
            if(!$o||$o['mode']!=='manual'||!in_array($o['status'],['draft','review','ready','empty'],true)||$o['mail_message_id']!==null||$o['sent_at']!==null)
                throw new RuntimeException('Удалить можно только ручную заявку без попыток отправки.');
            q($db,'DELETE FROM pv_order_lines WHERE order_id=?',[$id]);
            q($db,'DELETE FROM pv_order_shops WHERE order_id=?',[$id]);
            q($db,'DELETE FROM pv_orders WHERE id=?',[$id]);
            logEvent($db,'order_delete',"Удалена ручная заявка №$id.");
        });
    });
}
function orderInfo(PDO $db,int $id): ?array {
    return one($db,'SELECT o.*,s.name supplier_name,s.email,s.enabled supplier_enabled FROM pv_orders o JOIN pv_suppliers s ON s.id=o.supplier_id WHERE o.id=?',[$id]);
}
function orderLines(PDO $db,int $id): array{
    return all($db,'SELECT l.*,sh.name shop_name,sh.address FROM pv_order_lines l JOIN pv_shops sh ON sh.id=l.shop_id WHERE l.order_id=? ORDER BY sh.name,l.product_name',[$id]);
}
function saveOrder(PDO $db,int $id,array $quantities,bool $approve): void {
    lock($db,'order:'.$id,function()use($db,$id,$quantities,$approve){
        tx($db,function()use($db,$id,$quantities,$approve){
            $o=orderInfo($db,$id);
            if(!$o||!in_array($o['status'],['draft','review','ready','empty'],true))throw new RuntimeException('Заявка уже закрыта для изменения.');
            $lines=orderLines($db,$id);if(count($quantities)!==count($lines))throw new RuntimeException('Не все количества получены. Проверьте max_input_vars на хостинге.');$nonzero=false;$stillReview=false;
            foreach($lines as $l){
                $qty=isset($quantities[$l['id']])?safeNumber($quantities[$l['id']],0,10000000):(float)$l['qty'];
                $pack=(float)$l['pack'];
                if($qty>0&&($pack<=0||abs($qty/$pack-round($qty/$pack))>0.00001))throw new RuntimeException('Количество не кратно упаковке: '.$l['product_name']);
                if($qty>0)$nonzero=true;
                if((int)$l['needs_review']&&!$approve)$stillReview=true;
                q($db,'UPDATE pv_order_lines SET qty=?,needs_review=? WHERE id=? AND order_id=?',[$qty,$approve?0:$l['needs_review'],$l['id'],$id]);
            }
            if($o['status']==='review'&&!$approve)$stillReview=true;
            $status=$stillReview?'review':(!$nonzero?'empty':($approve?'ready':'draft'));
            q($db,'UPDATE pv_orders SET status=?,updated_at=? WHERE id=?',[$status,now(),$id]);
            logEvent($db,'edit',"Изменена заявка №$id".($approve?' (проверена менеджером).':'.'));
        });
    });
}
function addOrderLine(PDO $db,int $id,int $shop,int $product,float $amount): void {
    lock($db,'order:'.$id,function()use($db,$id,$shop,$product,$amount){
        tx($db,function()use($db,$id,$shop,$product,$amount){
            $o=orderInfo($db,$id);
            if(!$o||!in_array($o['status'],['draft','review','ready','empty'],true))throw new RuntimeException('Заявка закрыта.');
            if(!one($db,'SELECT shop_id FROM pv_order_shops WHERE order_id=? AND shop_id=?',[$id,$shop]))throw new RuntimeException('Магазин не включен в заявку.');
            $p=one($db,'SELECT p.name,p.unit,sp.pack,sp.order_unit,sp.order_name FROM pv_supplier_products sp JOIN pv_products p ON p.id=sp.product_id WHERE sp.supplier_id=? AND sp.product_id=? AND p.archived=0 AND sp.enabled=1',[$o['supplier_id'],$product]);
            if(!$p||$p['pack']<=0||$amount<=0||abs($amount/$p['pack']-round($amount/$p['pack']))>0.00001)throw new RuntimeException('Проверьте товар и кратность.');
            q($db,'INSERT INTO pv_order_lines(order_id,shop_id,product_id,product_name,unit,pack,order_unit,book_stock,used_stock,forecast,suggested,qty,explanation) VALUES (?,?,?,?,?,?,?,0,0,0,0,?,?)',
                [$id,$shop,$product,$p['order_name']?:$p['name'],$p['unit'],$p['pack'],$p['order_unit'],$amount,'Добавлено менеджером вручную.']);
            q($db,'UPDATE pv_orders SET status=IF(status="review","review","draft"),updated_at=? WHERE id=?',[now(),$id]);
            logEvent($db,'edit',"Добавлена позиция в заявку №$id.");
        });
    });
}
function emailTable(array $order,array $lines): string {
    $out='<html><body><h2>Пивляндия: заявка №'.e($order['id']).'</h2><p>'.e($order['supplier_name']).' • '.e($order['order_date']).'</p>';
    $last=null;
    foreach($lines as $l){
        if($l['qty']<=0)continue;
        if($l['shop_id']!==$last){
            if($last!==null)$out.='</table>';
            $last=$l['shop_id'];$out.='<h3>'.e($l['shop_name']).' - '.e($l['address']).'</h3><table border="1" cellpadding="6" cellspacing="0"><tr><th>Товар</th><th>Количество</th><th>Ед.</th></tr>';
        }
        $inPacks=$l['order_unit']==='pack'&&(float)$l['pack']>0;
        $out.='<tr><td>'.e($l['product_name']).'</td><td>'.e(qty($inPacks?$l['qty']/$l['pack']:(float)$l['qty'])).'</td><td>'.e($inPacks?'уп. / кег':$l['unit']).'</td></tr>';
    }
    if($last!==null)$out.='</table>';
    return $out.'</body></html>';
}
/** Exactly one local send attempt. A crash after handing mail to MTA leaves 'sending' for operator
 * review, never blindly retried. 'sent' means accepted by local mail transport, not vendor confirmation.
 */
function sendOrder(PDO $db,int $id,bool $automatic): void {
    lock($db,'order:'.$id,function()use($db,$id,$automatic){
        $o=orderInfo($db,$id);
        if(!$o)throw new RuntimeException('Заявка не найдена.');
        lock($db,'supplier:'.$o['supplier_id'],function()use($db,$id,$automatic,$o){
        if($o['status']!=='ready')throw new RuntimeException('Заявка не готова к отправке.');
        if(!(int)$o['supplier_enabled'])throw new RuntimeException('Поставщик отключен.');
        if($o['order_date']!==date('Y-m-d'))throw new RuntimeException('Заявка не сегодняшняя.');
        if($automatic){
            if($o['mode']!=='auto'||setting($db,'auto_send','0')!=='1')throw new RuntimeException('Автоматическая отправка отключена.');
            $rs=all($db,'SELECT os.shop_id,r.mode,r.enabled FROM pv_order_shops os LEFT JOIN pv_routes r ON r.supplier_id=os.supplier_id AND r.shop_id=os.shop_id WHERE os.order_id=?',[$id]);
            foreach($rs as $r){
                if($r['mode']!=='auto'||!(int)$r['enabled'])throw new RuntimeException('Режим магазина изменился.');
                if(isClosed($o['order_date'],all($db,'SELECT date_from,date_to FROM pv_blackouts WHERE supplier_id=? AND (shop_id IS NULL OR shop_id=?)',[$o['supplier_id'],$r['shop_id']])))throw new RuntimeException('Поставщик сегодня закрыт.');
            }
            $imp=one($db,'SELECT id,as_of FROM pv_imports WHERE supplier_id=? ORDER BY as_of DESC,id DESC LIMIT 1',[$o['supplier_id']]);
            if(!$imp||time()-strtotime($imp['as_of'])>(int)setting($db,'fresh_hours','30')*3600)throw new RuntimeException('Выгрузка устарела.');
            if((string)$imp['id']!==(string)$o['source_import_id'])throw new RuntimeException('После расчета получена новая выгрузка. Пересоздайте заявку, прежде чем отправить.');
        }
        $lines=orderLines($db,$id);
        if(!array_filter($lines,fn($l)=>$l['qty']>0))throw new RuntimeException('Пустая заявка.');
        if(array_filter($lines,fn($l)=>(int)$l['needs_review']))throw new RuntimeException('Есть позиции, требующие проверки.');
        $c=cfg();$to=trim($o['email']);$from=trim($c['mail_from']??'');
        if(empty($c['mail_enabled']))throw new RuntimeException('Отправка почты отключена в конфигурации.');
        if(!filter_var($to,FILTER_VALIDATE_EMAIL)||!filter_var($from,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Настройте действительные адреса получателя и отправителя.');
        if(preg_match('/(^|@)(test\.ru|example\.(com|org|net))$/i',$to))throw new RuntimeException('Тестовый адрес получателя.');
        $msgId='<pivland-order-'.$id.'-'.bin2hex(random_bytes(6)).'@'.substr(strrchr($from,'@'),1).'>';
        $body=emailTable($o,$lines);$subject='=?UTF-8?B?'.base64_encode('Заявка Пивляндия №'.$id).' ?=';$subject=str_replace(' ?=','?=',$subject);
        $headers=['From'=>$from,'MIME-Version'=>'1.0','Content-Type'=>'text/html; charset=UTF-8','Message-ID'=>$msgId];
        q($db,'UPDATE pv_orders SET status="sending",mail_to=?,mail_message_id=?,updated_at=? WHERE id=? AND status="ready"',[$to,$msgId,now(),$id]);
        $ok=mail($to,$subject,$body,$headers);
        q($db,'UPDATE pv_orders SET status=?,sent_at=?,updated_at=? WHERE id=?',[$ok?'sent':'failed',$ok?now():null,now(),$id]);
        logEvent($db,'mail',"Заявка №$id: ".($ok?'почтовый транспорт принял сообщение.':'почтовый транспорт отказал.'));
        if(!$ok)throw new RuntimeException('Отправка не удалась. Повторять автоматически не будем.');
        });
    });
}
function refreshOrder(PDO $db,int $id): int {
    return lock($db,'order:'.$id,function()use($db,$id){
        $o=orderInfo($db,$id);
        if(!$o||!in_array($o['status'],['draft','review','ready','empty'],true)||$o['order_date']!==date('Y-m-d'))throw new RuntimeException('Пересчет возможен только для сегодняшнего черновика.');
        $shops=array_column(all($db,'SELECT shop_id FROM pv_order_shops WHERE order_id=?',[$id]),'shop_id');
        return createOrder($db,(int)$o['supplier_id'],$shops,date('Y-m-d'),'manual',$id);
    });
}
function scheduler(PDO $db): array {
    $day=date('Y-m-d');$minute=date('H:i:s');$report=[];
    return lock($db,'scheduler',function()use($db,$day,$minute,&$report){
        $suppliers=all($db,'SELECT * FROM pv_suppliers WHERE enabled=1');
        foreach($suppliers as $s){
            $due=[];
            foreach(routes($db,(int)$s['id']) as $r){
                if(!$r['enabled']||$r['mode']==='manual'||!((int)$r['days_mask']&(1<<weekday($day)))||$r['order_time']>$minute)continue;
                // Do not catch up yesterday's missed orders; today's slots remain eligible.
                $closed=all($db,'SELECT date_from,date_to FROM pv_blackouts WHERE supplier_id=? AND (shop_id IS NULL OR shop_id=?)',[$s['id'],$r['shop_id']]);
                if(isClosed($day,$closed))continue;
                $exists=one($db,'SELECT order_id FROM pv_order_shops WHERE supplier_id=? AND shop_id=? AND order_date=?',[$s['id'],$r['shop_id'],$day]);
                if($exists)continue;
                $key=$s['order_type']==='total'?$r['order_time'].'/'.$r['mode']:(string)$r['shop_id'];
                $due[$key]['mode']=$r['mode'];$due[$key]['shops'][]=$r['shop_id'];
            }
            foreach($due as $job){
                try{
                    $id=createOrder($db,(int)$s['id'],$job['shops'],$day,$job['mode']);
                    $report[]="Заявка №$id";
                }catch(Throwable $e){$report[]=$s['name'].': '.$e->getMessage();logEvent($db,'scheduler_warning',end($report));}
            }
        }
        if(setting($db,'auto_send','0')==='1'&&!empty(cfg()['mail_enabled'])){
            foreach(all($db,'SELECT id FROM pv_orders WHERE order_date=? AND mode="auto" AND status="ready"',[$day]) as $o){
                try{sendOrder($db,(int)$o['id'],true);$report[]='Отправлена №'.$o['id'];}
                catch(Throwable $e){$report[]='№'.$o['id'].': '.$e->getMessage();logEvent($db,'scheduler_warning',end($report));}
            }
        }
        return $report;
    });
}
