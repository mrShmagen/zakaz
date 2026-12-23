<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
function weekday(string $day): int {return (int)(new DateTimeImmutable($day))->format('N')-1;}
function median(array $a): float {
    if(!$a)return 0.0;sort($a,SORT_NUMERIC);$n=count($a);return $n%2?(float)$a[intdiv($n,2)]:($a[$n/2-1]+$a[$n/2])/2;
}
function isClosed(string $day,array $blackouts): bool {
    foreach($blackouts as $b)if($day>=$b['date_from']&&$day<=$b['date_to'])return true;
    return false;
}
function deliveryDate(string $orderDate,int $lead,array $blackouts): string {
    $day=dateShift($orderDate,$lead);
    for($i=0;$i<366;$i++,$day=dateShift($day,1))if(!isClosed($day,$blackouts))return $day;
    throw new RuntimeException('Нет доступной даты доставки в течение года.');
}
function calendarPlan(string $today,array $route,array $blackouts): array {
    $lead=(int)$route['lead_days'];$mask=(int)$route['days_mask'];
    if(isClosed($today,$blackouts))throw new RuntimeException('Поставщик не работает в выбранную дату.');
    $arrival=deliveryDate($today,$lead,$blackouts);
    $next=dateShift($today,$mask===0?(int)$route['fallback_days']:1);
    for($i=0;$i<366;$i++,$next=dateShift($next,1)){
        if(isClosed($next,$blackouts)||($mask!==0&&!($mask&(1<<weekday($next)))))continue;
        $nextArrival=deliveryDate($next,$lead,$blackouts);
        if($nextArrival>$arrival)break;
    }
    if($i===366)throw new RuntimeException('Нет следующей даты поставки.');
    return ['arrival'=>$arrival,'next_order'=>$next,'next_arrival'=>$nextArrival,'until'=>$nextArrival,'days'=>daysBetween($today,$nextArrival)];
}
function dayFactor(string $day,string $category,array $events): float {
    $factor=1.0;foreach($events as $ev)if($day>=$ev['date_from']&&$day<=$ev['date_to']&&($ev['category']===''||$ev['category']===$category))$factor*=(float)$ev['factor'];
    return max(0.1,min(4.0,$factor));
}
function mean(array $a): float {return $a?array_sum($a)/count($a):0.0;}
/**
 * Deterministic baseline: capped quantities + recency, smoothed weekday factors;
 * sparse series retain their real zeros. Absence is an anomaly score, not a calibrated probability of stockout.
 * $series is complete known calendar days ONLY, in order, closed days excluded by caller if available.
 */
function forecastProduct(array $series,float $book, array $future,array $options=[]): array {
    ksort($series);$days=array_keys($series);$n=count($days);
    $lastPositive=null;$lastReceipt=null;
    foreach($series as $day=>$v){
        if($v['sold']>0)$lastPositive=$day;
        if(($v['received']??0)>0)$lastReceipt=$day;
    }
    $tail=0;for($i=$n-1;$i>=0 && $series[$days[$i]]['sold']<=0;$i--)$tail++;
    $before=$tail>0?array_slice($series,0,-$tail,true):$series;
    $gaps=[];$prev=null;
    foreach($before as $day=>$v)if($v['sold']>0){if($prev!==null)$gaps[]=daysBetween($prev,$day);$prev=$day;}
    $positive=count($gaps)+($prev!==null?1:0);
    $baseN=count($before);
    $pZero=1.0;
    $regular=$baseN>=21 && $positive>=6;
    if($regular){
        $counts=array_fill(0,7,0);$hits=$counts;
        foreach($before as $day=>$v){$w=weekday($day);$counts[$w]++;if($v['sold']>0)$hits[$w]++;}
        $overall=($positive+1)/($baseN+2);
        foreach(array_slice($days,$n-$tail) as $day){
            $w=weekday($day);$p=($hits[$w]+4*$overall)/($counts[$w]+4);$pZero*=max(.001,1-$p);
        }
    }
    // A broad absence of sales across the store / source should not be diagnosed as stockout.
    $storeActive=(bool)($options['store_active']??true);
    $recentReceipt=$tail>0&&$lastReceipt!==null&&($lastPositive===null||$lastReceipt>$lastPositive)&&daysBetween($lastReceipt,$days[$n-1])<max(2,ceil(median($gaps)));
    $suspect=$book>0&&$tail>=2&&$regular&&$storeActive&&!$recentReceipt&&$pZero<(float)($options['threshold']??.02)&&$tail>=max(2,ceil(median($gaps)*1.5));
    // Known stockouts are also censored after the final sale; do not erase routine sparse zeros.
    $knownZero=$book<=0 && $tail>=2 && $regular && $pZero<.05 && !$recentReceipt;
    $training=$suspect||$knownZero?$before:$series;
    $positiveQty=[];
    foreach($training as $v)if($v['sold']>0)$positiveQty[]=$v['sold'];
    $cap=$positiveQty?max(median($positiveQty)*4,max(1.0,median($positiveQty))):0.0;
    $sum=0.0;$weight=0.0;$byWeek=array_fill(0,7,0.0);$weekN=array_fill(0,7,0.0);$hist=[];
    $end=$days[$n-1]??date('Y-m-d');
    foreach($training as $day=>$v){
        $raw=max(0.0,(float)$v['sold']);$x=min($raw,$cap);
        $event=dayFactor($day,$options['category']??'', $options['events']??[]);
        $x/=$event;
        $age=max(0,daysBetween($day,$end));$w=pow(0.5,$age/35.0);
        $sum+=$x*$w;$weight+=$w;$wd=weekday($day);$byWeek[$wd]+=$x*$w;$weekN[$wd]+=$w;
        $hist[$day]=$x;
    }
    $avg=$weight?$sum/$weight:0.0;$week=[];
    for($i=0;$i<7;$i++)$week[$i]=($byWeek[$i]+3*$avg)/($weekN[$i]+3);
    // Learn optional coarse temperature response from normalized demand, only with sufficient observations.
    // Backoff to 1 in an unsupported temperature band. Separate weekly and event effects.
    $temps=[];$weather=$options['weather']??[];
    if(($options['weather_enabled']??false)&&$avg>0){
        foreach($hist as $day=>$x){
            $wx=$weather[$day]??null;
            if(!$wx||!(int)$wx['observed']||$wx['temp_max']===null)continue;
            $base=$week[weekday($day)];if($base<=0)continue;
            $bucket=(int)floor((float)$wx['temp_max']/5);
            $temps[$bucket][]=max(0.0,min(3.0,$x/$base));
        }
    }
    $forecast=0.0;$daily=[];
    foreach($future as $day){
        $wx=$weather[$day]??null;$wf=1.0;
        if($wx&&$wx['temp_max']!==null&&(!(isset($wx['updated_at']))||time()-strtotime($wx['updated_at'])<=48*3600)){
            $bucket=(int)floor((float)$wx['temp_max']/5);$arr=$temps[$bucket]??[];
            if(count($arr)>=8)$wf=max(.65,min(1.5,(array_sum($arr)+8)/(count($arr)+8)));
        }
        $pred=$week[weekday($day)]*dayFactor($day,$options['category']??'', $options['events']??[])*$wf;
        $daily[$day]=round($pred,3);$forecast+=$pred;
    }
    return ['forecast'=>$forecast,'avg'=>$avg,'daily'=>$daily,'suspicious'=>$suspect,'gap'=>$tail,
        'typical_gap'=>median($gaps),'zero_likelihood'=>$regular?$pZero:null,'history_days'=>$n,'training_days'=>count($training),
        'positive_days'=>$positive,'last_sale'=>$lastPositive,'known_zero'=>$knownZero];
}
function recommendation(float $forecast,float $avg,float $stock,float $pack,float $buffer,float $safetyDays,?float $maxOrder): array{
    if($pack<=0)return ['qty'=>0.0,'limited'=>true];
    $target=max($buffer,$forecast+$avg*$safetyDays);
    $need=max(0.0,$target-max(0.0,$stock));
    $result=ceil(max(0,$need-1e-8)/$pack)*$pack;
    $limited=$maxOrder!==null && $result>$maxOrder+1e-8;
    if($limited)$result=floor(($maxOrder+1e-8)/$pack)*$pack;
    return ['qty'=>round($result,3),'limited'=>$limited,'target'=>$target];
}
function categoryDays(array $route,float $buffer): int {
    $i=(int)$buffer;
    if($buffer!=$i||$i<1||$i>4)throw new RuntimeException('Неизвестная категория буфера Бровара.');
    return (int)$route['category_'.$i.'_days'];
}
function contiguousStart(array $ranges,string $end,string $minimum): string {
    $start=dateShift($end,1);
    usort($ranges,fn($a,$b)=>strcmp($b['date_to'],$a['date_to']));
    foreach($ranges as $r){
        if($r['date_to']>=dateShift($start,-1)&&$r['date_from']<$start)$start=$r['date_from'];
    }
    return max($start,$minimum);
}
function orderCoverageEnd(string $today,array $plan,array $route,array $supplier,float $legacyBuffer,?int $coverageDays=null): string {
    if($coverageDays!==null){
        if($coverageDays<1||$coverageDays>366)throw new InvalidArgumentException('Дней запаса: от 1 до 366.');
        return dateShift($today,$coverageDays);
    }
    $end=$plan['until'];
    if($supplier['buffer_kind']==='category'&&$legacyBuffer>0)$end=max($end,dateShift($today,categoryDays($route,$legacyBuffer)));
    return $end;
}
function calculateShop(PDO $db,array $supplier,array $route,string $today,?int $coverageDays=null): array {
    $sid=(int)$supplier['id'];$shop=(int)$route['shop_id'];
    $imp=one($db,'SELECT * FROM pv_imports WHERE supplier_id=? ORDER BY as_of DESC,id DESC LIMIT 1',[$sid]);
    if(!$imp)throw new RuntimeException('Нет выгрузки для '.$supplier['name'].'.');
    $fresh=(int)setting($db,'fresh_hours','30');
    if(time()-strtotime($imp['as_of'])>$fresh*3600||$imp['as_of']>now())throw new RuntimeException('Устаревшие данные: '.$supplier['name'].' '.$imp['as_of']);
    $black=all($db,'SELECT date_from,date_to FROM pv_blackouts WHERE supplier_id=? AND (shop_id IS NULL OR shop_id=?)',[$sid,$shop]);
    $plan=calendarPlan($today,$route,$black);$analysis=(int)($supplier['analysis_days']??setting($db,'analysis_days','90'));
    $cutoff=dateShift(substr($imp['as_of'],0,10),-1); // only completed days: current snapshot can be intraday
    $oldest=dateShift($cutoff,-max(14,$analysis)+1);
    $policies=all($db,'SELECT p.id,p.code,p.name,p.category,p.unit,p.archived,sp.pack,sp.order_unit,sp.order_name,
        ps.legacy_buffer,ps.min_qty,ps.max_order,ps.enabled,st.qty AS stock
        FROM pv_supplier_products sp JOIN pv_products p ON p.id=sp.product_id
        JOIN pv_product_shop ps ON ps.product_id=p.id AND ps.shop_id=?
        LEFT JOIN pv_stock st ON st.supplier_id=sp.supplier_id AND st.product_id=p.id AND st.shop_id=ps.shop_id
        WHERE sp.supplier_id=? AND sp.enabled=1 AND ps.enabled=1 AND p.archived=0 ORDER BY p.name',[$shop,$sid]);
    $coverage=all($db,'SELECT c.product_id,i.date_from,i.date_to FROM pv_coverage c JOIN pv_imports i ON i.id=c.import_id
        WHERE i.supplier_id=? AND c.shop_id=? AND i.date_to>=?',[$sid,$shop,$oldest]);
    $covers=[];foreach($coverage as $r)$covers[$r['product_id']][]=$r;
    $rows=all($db,'SELECT product_id,day,sold,received FROM pv_daily WHERE supplier_id=? AND shop_id=? AND day BETWEEN ? AND ?',[$sid,$shop,$oldest,$cutoff]);
    $history=[];$activity=[];
    foreach($rows as $r){$history[$r['product_id']][$r['day']]=$r;if($r['sold']>0)$activity[$r['day']]=true;}
    $events=all($db,'SELECT * FROM pv_events WHERE date_to>=? AND date_from<=?',[$oldest,dateShift($today,366)]);
    $weather=array_column(all($db,'SELECT * FROM pv_weather WHERE day>=?',[$oldest]),null,'day');
    $threshold=(float)setting($db,'absence_threshold','0.02');$weatherEnabled=setting($db,'weather_enabled','0')==='1';
    $safety=(float)($supplier['safety_days']??setting($db,'safety_days','0.5'));
    $storeActive=false;for($i=0;$i<3;$i++)if(isset($activity[dateShift($cutoff,-$i)]))$storeActive=true;
    $ambiguous=array_flip(array_column(all($db,'SELECT sp.product_id FROM pv_supplier_products sp JOIN pv_suppliers s ON s.id=sp.supplier_id WHERE sp.enabled=1 AND s.enabled=1 GROUP BY sp.product_id HAVING COUNT(*)>1'),'product_id'));
    $lines=[];$warnings=[];$coverageRange=[];
    if($coverageDays!==null&&dateShift($today,$coverageDays)<=$plan['arrival'])$warnings[]='Заданный период запаса заканчивается до ближайшей поставки или в день поставки.';
    if(!$policies)$warnings[]='Нет разрешенного ассортимента: проверьте настройки буферов и выгрузку.';
    foreach($policies as $p){
        $pid=(int)$p['id'];$warn=[];$stock=$p['stock']!==null?(float)$p['stock']:0.0;$pack=(float)$p['pack'];
        $start=contiguousStart($covers[$pid]??[],$cutoff,$oldest);
        $series=[];
        for($day=$start;$day<=$cutoff;$day=dateShift($day,1))$series[$day]=$history[$pid][$day]??['sold'=>0.0,'received'=>0.0];
        $end=orderCoverageEnd($today,$plan,$route,$supplier,(float)$p['legacy_buffer'],$coverageDays);
        $coverageRange[]=daysBetween($today,$end);
        $buffer=$p['min_qty']!==null?(float)$p['min_qty']:($supplier['buffer_kind']==='min'?(float)$p['legacy_buffer']:0.0);
        $future=[];for($day=$today;$day<$end;$day=dateShift($day,1))$future[]=$day;
        $f=forecastProduct($series,$stock,$future,['category'=>$p['category'],'threshold'=>$threshold,'store_active'=>$storeActive,
            'events'=>$events,'weather'=>$weather,'weather_enabled'=>$weatherEnabled]);
        $used=$stock;
        if($p['stock']===null)$warn[]='Нет остатка в последнем отчете';
        if($stock<0)$warn[]='Отрицательный остаток';
        if($pack<=0)$warn[]='Не настроена кратность';
        if($f['history_days']<14)$warn[]='Мало непрерывной истории';
        if(isset($ambiguous[$pid]))$warn[]='Товар активен у нескольких поставщиков';
        if(!$storeActive)$warn[]='Нет продаж в выгрузке магазина за последние 3 закрытых дня';
        if($f['suspicious']){
            if($supplier['suspicious_policy']==='zero'){$used=0.0;if($p['max_order']===null)$warn[]='Для автоматической замены ложного остатка нужен лимит заказа';}
            elseif($supplier['suspicious_policy']==='review'){$warn[]='Возможен ложный остаток';$used=0.0;}
        }
        $r=recommendation($f['forecast'],$f['avg'],$used,$pack,$buffer,$safety,$p['max_order']===null?null:(float)$p['max_order']);
        if($r['limited']&&$pack>0)$warn[]='Достигнут лимит заказа';
        $before=0.0;foreach($f['daily'] as $day=>$pred)if($day<$plan['arrival'])$before+=$pred;
        $reason=['Период: '.$today.' - '.$end.' (не включая)','Следующая расчетная поставка: '.$plan['next_arrival'],
            'История: '.$f['history_days'].' дн.; среднее '.qty($f['avg']).' '.$p['unit'].'/день',
            'Без продаж: '.$f['gap'].' дн.; обычный интервал '.qty($f['typical_gap']).' дн.',
            'Оценка остатка: '.qty($used).'; минимум '.qty($buffer).'; страховой запас '.qty($f['avg']*$safety)];
        if($f['zero_likelihood']!==null)$reason[]='Условная вероятность такой паузы при прежнем режиме продаж: '.number_format($f['zero_likelihood']*100,2).'%';
        if($before>max(0,$used)&&$plan['arrival']>$today)$reason[]='Риск дефицита до ближайшей поставки';
        if($warn)$reason[]=implode('; ',$warn);
        if($warn||$r['qty']>0)$lines[]=['shop_id'=>$shop,'product_id'=>$pid,'name'=>$p['order_name']?:$p['name'],'unit'=>$p['unit'],'pack'=>$pack,
            'order_unit'=>$p['order_unit'],'stock'=>$stock,'used'=>$used,'forecast'=>$f['forecast'],'qty'=>$r['qty'],
            'suspicious'=>(int)$f['suspicious'],'review'=>(int)(bool)$warn,'reason'=>implode("\n",$reason)];
    }
    $coverageRange=$coverageRange?:[$coverageDays??$plan['days']];
    return ['lines'=>$lines,'warnings'=>$warnings,'plan'=>$plan,'coverage_range'=>[min($coverageRange),max($coverageRange)]];
}
