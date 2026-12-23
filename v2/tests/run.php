<?php
declare(strict_types=1);
require __DIR__.'/../app/forecast.php';
require __DIR__.'/../app/import.php';
date_default_timezone_set('Europe/Moscow');
function expect(bool $ok,string $label): void {if(!$ok)throw new RuntimeException('FAIL: '.$label);echo "OK: $label\n";}
$route=['days_mask'=>1<<2,'lead_days'=>1,'fallback_days'=>7];
$plan=calendarPlan('2026-12-23',$route,[['date_from'=>'2026-12-28','date_to'=>'2027-01-11']]);
expect($plan['arrival']==='2026-12-24'&&$plan['next_arrival']==='2027-01-14','Closure extends coverage until the next delivery');
$route['days_mask']=0;
expect(calendarPlan('2026-12-23',$route,[['date_from'=>'2026-12-28','date_to'=>'2027-01-11']])['next_order']==='2027-01-12','Fallback skips closures');
$r=recommendation(81.0,12.0,20.0,30.0,0.0,0.5,null);
expect($r['qty']===90.0,'Pack rounding');
expect(recommendation(81,12,20,30,0,.5,60)['qty']===60.0,'Maximum order');
$series=[];for($i=0;$i<42;$i++)$series[dateShift('2026-11-01',$i)]=['sold'=>$i<35?3.0:0.0,'received'=>0.0];
$future=['2026-12-13','2026-12-14','2026-12-15'];
$f=forecastProduct($series,10,$future);
expect($f['suspicious']&&$f['gap']===7&&$f['training_days']===35,'Unexpected sales stop with positive stock');
expect(!forecastProduct($series,10,$future,['store_active'=>false])['suspicious'],'Store-wide data gap not classified as false stock');
$series[dateShift('2026-11-01',41)]['received']=20;
expect(!forecastProduct($series,10,$future)['suspicious'],'Recent replenishment prevents false alarm');
$series=[];for($i=0;$i<42;$i++)$series[dateShift('2026-11-01',$i)]=['sold'=>$i%7===0?1.0:0.0,'received'=>0.0];
expect(!forecastProduct($series,10,$future)['suspicious'],'Normal sparse sales');
$root=is_dir(dirname(__DIR__).'/test-fixtures')?dirname(__DIR__).'/test-fixtures':dirname(__DIR__,2);
foreach([['o_brovar.xlsx','2026-09-01','2026-12-22',332],['o_mysaev.xlsx','2026-08-01','2026-12-21',117]] as [$file,$from,$to,$pairs]){
    if(!is_file($root.'/'.$file)){echo "SKIP: $file absent\n";continue;}
    $parsed=parseReport(xlsxRows($root.'/'.$file),$from,$to);
    expect(count($parsed['pairs'])===$pairs,"Real report $file ($pairs pairs)");
}
echo "All executed tests passed.\n";
require_once __DIR__.'/../app/auto-import.php';
expect(supplierSlug('o_dakort_pivo.xlsx')==='dakort_pivo','Supplier with underscore');
expect(supplierSlug('o_mysaev (1).xlsx')==='mysaev','Browser duplicate name');
expect(supplierSlug('o_brovar__2026-09-01__2026-12-22__235959.xlsx')==='brovar','Filename with exact period');
$vendors=[['id'=>1,'slug'=>'brovar','name'=>'Крымский Барс / Бровар'],['id'=>2,'slug'=>'hadyz','name'=>'Хадыженское'],['id'=>3,'slug'=>'mysaev','name'=>'Мусаев']];
expect(resolveReportSupplier('o_brovar.xlsx','Крымский Барс, ООО',$vendors)['id']===1,'Split vendor selected by filename');
expect(resolveReportSupplier('report.xlsx','Мусаев Алим Энверович',$vendors)['id']===3,'Supplier from Excel');
try{resolveReportSupplier('o_mysaev.xlsx','Крымский Барс, ООО',$vendors);throw new LogicException('Expected mismatch');}catch(RuntimeException $e){echo "OK: supplier mismatch rejected\n";}
foreach([['o_brovar.xlsx','2026-09-01','2026-12-22'],['o_mysaev.xlsx','2026-08-01','2026-12-21']] as [$file,$from,$to]){
    $path=is_file($root.'/'.$file)?$root.'/'.$file:sys_get_temp_dir().'/'.$file;
    if(!is_file($path))continue;
    $parsed=parseReport(xlsxRows($path));$p=reportPeriod($file,$parsed);
    expect($p['from']===$from&&$p['to']===$to&&!$p['explicit'],'Detected period '.$file);
    $p=reportPeriod(str_replace('.xlsx','__'.$from.'__'.$to.'__235959.xlsx',$file),$parsed);
    expect($p['as_of']===$to.' 23:59:59'&&$p['explicit'],'Exact filename period '.$file);
}

require_once __DIR__.'/../app/orders.php';
$previewLines=[['qty'=>12.0,'pack'=>6.0,'name'=>'Test']];
$edited=previewQuantities($previewLines,[0=>'18']);
expect($edited[0]['qty']===18.0&&$edited[0]['suggested']===12.0,'Preview edits preserve calculated suggestion');
expect(previewQuantities([],[])===[],'Explicit empty preview save');
try{previewQuantities($previewLines,[0=>'7']);throw new LogicException('Expected pack rejection');}catch(RuntimeException $e){echo "OK: invalid preview pack rejected\n";}
try{previewQuantities($previewLines,[1=>'12']);throw new LogicException('Expected missing line rejection');}catch(RuntimeException $e){echo "OK: unknown preview line rejected\n";}

$manualLookup=fn(int $shop,int $product)=>$product===99?null:['name'=>'Test manual','unit'=>'шт','pack'=>5,'order_unit'=>'base','order_name'=>'','stock'=>2];
$existing=[['shop_id'=>1,'product_id'=>7,'qty'=>0]];
$manual=previewManualLines([1,2],$existing,[1=>[8=>'10',9=>'0'],2=>[7=>'5']],$manualLookup);
expect(count($manual)===2&&$manual[0]['qty']===10.0&&$manual[0]['stock']===2.0&&$manual[0]['suggested']===0.0,'Manual additions retain quantity, stock and zero forecast; excluded additions omitted');
foreach([[3=>[8=>'10']],[1=>[7=>'5']],[1=>[8=>'7']],[1=>[99=>'5']]] as $invalid){
    $rejected=false;
    try{previewManualLines([1,2],$existing,$invalid,$manualLookup);}catch(RuntimeException $e){$rejected=true;}
    expect($rejected,'Invalid manual addition rejected');
}

$salesRows=[
    ['Номенклатура / Производитель'],['Код, Номенклатура, Ставка НДС'],['Магазин'],['Регистратор'],
    ['Партнер'],['00-000001, Тестовый товар, Без НДС'],['Богдановка','5,000'],
    ['Реализация товаров 00ПЦ-000001 от 20.01.2026 21:54:53','1,000','1,000'],
    ['Отчет о розничных продажах 00ПБ-000020 от 20.01.2026 23:17:31','','1,000'],
    ['Реализация товаров 00ПЦ-000002 от 21.01.2026 12:00:00','','','1,000'],
    ['Поступление товаров 00ПБ-000027 от 22.01.2026 15:58:15','10,000','','10,000'],
    ['Итого']
];
$sales=parseReport($salesRows,'2026-01-20','2026-01-22');
$pair=$sales['pairs']['00-000001|00ПБ'];
expect($pair['daily']['2026-01-20']['sold']===2.0&&$pair['daily']['2026-01-20']['other_out']===0.0,'Goods sale and retail report both count as daily sales');
expect($pair['daily']['2026-01-21']['sold']===-1.0&&$pair['daily']['2026-01-21']['received']===0.0,'Goods sale reversal offsets sales');
expect($pair['daily']['2026-01-22']['received']===10.0&&$pair['stock']===5.0,'Receipt and final stock unchanged');
expect($sales['movements']===4&&$sales['first_day']==='2026-01-20'&&$sales['last_movement']==='2026-01-22 15:58:15','Goods sale participates in report dates and movement count');
$salesRows[7][0]='Неизвестный документ 00ПЦ-000001 от 20.01.2026 21:54:53';
$rejected=false;
try{parseReport($salesRows);}catch(RuntimeException $e){$rejected=str_contains($e->getMessage(),'Неизвестный вид движения');}
expect($rejected,'Unknown movements still rejected');

$missingRows=[
    ['Номенклатура / Производитель'],['Код, Номенклатура, Ставка НДС'],['Магазин'],['Регистратор'],
    ['Партнер'],['00-000001, Тестовый товар, Без НДС'],['Богдановка','29,000'],
    ['Отчет о розничных продажах 00ПБ-000024 от 24.01.2026 23:11:40','32,000','5,000'],
    ['<Объект не найден> (439:bc1f08bfb81ccb5211f0f9eeae5f02d9)','30,000','2,000'],
    ['Отчет о розничных продажах 00ПБ-000025 от 25.01.2026 23:16:34','29,000','1,000'],
    ['<Объект не найден> (439:a)','28,000','1,000'],
    ['Киевская','8,000'],
    ['<Объект не найден> (439:b)','8,000','4,000'],
    ['Отчет о розничных продажах 00П2-000026 от 26.01.2026 23:10:54','6,000','2,000'],
    ['00-000002, Другой товар, Без НДС'],['Богдановка','5,000'],
    ['<Объект не найден> (439:c)','5,000','3,000'],
    ['Итого']
];
$missing=parseReport($missingRows);
$bog=$missing['pairs']['00-000001|00ПБ'];$kiev=$missing['pairs']['00-000001|00П2'];$other=$missing['pairs']['00-000002|00ПБ'];
expect($bog['daily']['2026-01-24']['sold']===7.0&&$bog['daily']['2026-01-25']['sold']===2.0,'Missing registrars prefer previous movement of the same pair');
expect($kiev['daily']['2026-01-26']['sold']===6.0&&$kiev['stock']===8.0,'Missing registrars before first movement stay in own shop');
expect($other['daily']['2026-01-24']['sold']===3.0,'Pair with no dates uses report start');
expect($missing['undated_count']===4&&$missing['movements']===7&&$missing['first_day']==='2026-01-24'&&$missing['last_movement']==='2026-01-26 23:10:54','Estimated sales do not alter freshness timestamps');
$onlyMissing=array_merge(array_slice($missingRows,0,7),[['<Объект не найден> (439:d)','','2,000'],['Итого']]);
$onlyParsed=parseReport($onlyMissing,'2026-01-01','2026-01-31');
expect($onlyParsed['pairs']['00-000001|00ПБ']['daily']['2026-01-01']['sold']===2.0&&$onlyParsed['last_movement']===null,'Explicit period supports report with only missing registrars');
$deferred=parseReport($onlyMissing);
expect($deferred['undated_sales']['00-000001|00ПБ']===2.0&&$deferred['first_day']===null,'Undated-only auto import defers to explicit report period');

$coveragePlan=['until'=>'2026-12-30','arrival'=>'2026-12-24','days'=>7];
$coverageRoute=['category_1_days'=>14,'category_2_days'=>5];
$categorySupplier=['buffer_kind'=>'category'];$minSupplier=['buffer_kind'=>'min'];
expect(orderCoverageEnd('2026-12-23',$coveragePlan,$coverageRoute,$categorySupplier,1.0)==='2027-01-06','Default category reserve extends schedule');
expect(orderCoverageEnd('2026-12-23',$coveragePlan,$coverageRoute,$categorySupplier,2.0)==='2026-12-30','Default category never shortens schedule');
expect(orderCoverageEnd('2026-12-23',$coveragePlan,$coverageRoute,$minSupplier,1.0)==='2026-12-30','Default min-buffer supplier follows schedule');
expect(orderCoverageEnd('2026-12-23',$coveragePlan,$coverageRoute,$categorySupplier,1.0,3)==='2026-12-26','Preview override can shorten category and schedule horizon');
expect(orderCoverageEnd('2026-12-23',$coveragePlan,$coverageRoute,$minSupplier,1.0,30)==='2027-01-22','Preview override extends horizon');
expect(orderCoverageEnd('2026-12-23',$coveragePlan,$coverageRoute,$categorySupplier,1.0)==='2027-01-06','Override does not mutate route defaults');
foreach([0,367] as $invalid){
    $rejected=false;
    try{orderCoverageEnd('2026-12-23',$coveragePlan,$coverageRoute,$minSupplier,1.0,$invalid);}catch(InvalidArgumentException $e){$rejected=true;}
    expect($rejected,'Invalid preview horizon rejected');
}
