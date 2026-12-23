<?php
declare(strict_types=1);
require is_file(__DIR__.'/../app/admin.php')?__DIR__.'/../app/admin.php':__DIR__.'/../../../private/zakaz/app/admin.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
try{cfg();sessionStart();}
catch(Throwable $ex){http_response_code(503);echo 'Система закупок не настроена. См. v2/README.md.';exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='login'){
    try{
        csrf();
        $hash=(string)(cfg()['admin_password_hash']??'');
        if(!$hash||!password_verify((string)($_POST['password']??''),$hash)){usleep(700000);throw new RuntimeException('Неверный пароль.');}
        session_regenerate_id(true);$_SESSION['auth']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));redirect();
    }catch(Throwable $ex){$error=$ex->getMessage();}
}
if(isset($_SESSION['auth'])&&time()-(int)$_SESSION['auth']>43200)unset($_SESSION['auth']);
if(!isset($_SESSION['auth'])){?>
<!doctype html><html lang="ru"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Вход | Пивляндия Закупки</title><link rel="stylesheet" href="style.css">
<body class="login"><div class="card"><div class="mark">П</div><h1>Пивляндия · Закупки</h1><p class="sub">Внутренняя система управления заявками</p><?php if($error):?><div class="flash error"><?=e($error)?></div><?php endif?>
<form method="post" class="field"><?=token()?><input type="hidden" name="action" value="login"><label for="password">Пароль администратора</label><input id="password" type="password" name="password" autocomplete="current-password" required autofocus><button class="primary">Войти</button></form></div></body></html><?php exit;}
$_SESSION['auth']=time();
try{$db=db();}
catch(Throwable $ex){http_response_code(503);error_log($ex->getMessage());echo 'Нет подключения к базе. Проверьте конфигурацию.';exit;}
$page=(string)($_GET['page']??'home');
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        if(($_POST['action']??'')==='logout'){csrf();$_SESSION=[];session_destroy();redirect();}
        if(($_POST['action']??'')==='import_ajax'){
            csrf();header('Content-Type: application/json; charset=utf-8');
            try{echo json_encode(importUploadedFiles($db),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}
            catch(Throwable $ex){http_response_code(400);echo json_encode([['file'=>'','ok'=>false,'error'=>'Не удалось получить файлы.']],JSON_UNESCAPED_UNICODE);}
            exit;
        }
        if(($_POST['action']??'')==='preview_save'&&!empty($_POST['manual'])&&(!function_exists('previewManualSupported')||!previewManualSupported()))throw new RuntimeException('Обновите серверную часть для добавления товаров.');
        if(($_POST['action']??'')==='preview_days'&&(!function_exists('previewCoverageSupported')||!previewCoverageSupported()))throw new RuntimeException('Обновите серверную часть для изменения дней запаса.');
        redirect(handlePost($db));
    }catch(Throwable $ex){error_log('Orders admin: '.$ex->getMessage());$error=$ex instanceof PDOException?'Ошибка базы данных. Проверьте журнал хостинга.':$ex->getMessage();}
}
$flash=$_SESSION['flash']??'';unset($_SESSION['flash']);
$suppliers=all($db,'SELECT * FROM pv_suppliers ORDER BY name');
$shops=all($db,'SELECT * FROM pv_shops WHERE enabled=1 ORDER BY id');
$sid=(int)($_GET['supplier']??($suppliers[0]['id']??0));$supplier=null;
foreach($suppliers as $a)if((int)$a['id']===$sid)$supplier=$a;
$shopId=(int)($_GET['shop']??($shops[0]['id']??0));
$nav=['home'=>['▦','Обзор'],'orders'=>['▤','Заявки'],'suppliers'=>['↔','Поставщики'],'products'=>['▧','Товары и буферы'],'calendar'=>['▦','Календарь'],'imports'=>['⇧','Выгрузки 1С'],'weather'=>['☀','Погода'],'settings'=>['⚙','Настройки'],'logs'=>['≡','Журнал']];
function selectOptions(array $rows,string $key,string $label,int $selected=0): void{
    foreach($rows as $r)echo '<option value="'.e($r[$key]).'"'.((int)$r[$key]===$selected?' selected':'').'>'.e($r[$label]).'</option>';
}
function orderRowAction(): void {echo '<td class="order-action"><button type="button" class="order-row-action" data-toggle-row hidden aria-label="Исключить товар" title="Исключить товар">×</button></td>';}
function check(bool $c): string{return $c?' checked':'';}
function selected(mixed $v,mixed $actual): string{return (string)$v===(string)$actual?' selected':'';}
function statusLabel(string $s): array{return match($s){
    'draft'=>['Черновик',''], 'review'=>['Проверить','amber'],'ready'=>['Готова','green'],'sending'=>['Статус отправки неясен','amber'],
    'sent'=>['Отправлена','green'],'failed'=>['Ошибка почты','red'],'empty'=>['Нет потребности',''],default=>[$s,'']};}
function statusChip(string $s): string{[$t,$c]=statusLabel($s);return '<span class="chip '.e($c).'">'.e($t).'</span>';}
function ordersTable(array $rows): void{
    if(!$rows){echo '<div class="empty">Заявок пока нет</div>';return;}?>
    <div class="table-wrap"><table><thead><tr><th>Заявка</th><th>Поставщик / магазины</th><th>Дата</th><th>Позиций</th><th>Состояние</th><th></th></tr></thead><tbody>
    <?php foreach($rows as $r):?><tr><td><strong>№<?=e($r['id'])?></strong><small class="tag"><?=e(['manual'=>'Ручная','review'=>'С проверкой','auto'=>'Автоматическая'][$r['mode']]??$r['mode'])?></small></td>
    <td><strong><?=e($r['name'])?></strong><small class="tag"><?=e($r['shops'])?></small></td><td class="nowrap"><?=e($r['order_date'])?></td><td><?=e($r['lines'])?></td><td><?=statusChip($r['status'])?></td><td><a class="btn" href="?page=order&id=<?=e($r['id'])?>">Открыть</a></td></tr><?php endforeach?>
    </tbody></table></div><?php
}
function getOrders(PDO $db,int $limit=40): array{return all($db,'SELECT o.*,s.name,
    (SELECT GROUP_CONCAT(sh.name ORDER BY sh.id SEPARATOR ", ") FROM pv_order_shops os JOIN pv_shops sh ON sh.id=os.shop_id WHERE os.order_id=o.id) shops,
    (SELECT COUNT(*) FROM pv_order_lines l WHERE l.order_id=o.id AND qty>0) `lines`
    FROM pv_orders o JOIN pv_suppliers s ON s.id=o.supplier_id ORDER BY o.id DESC LIMIT '.max(1,min(250,$limit)));}
if($page==='order'&&isset($_GET['export'])){
    $id=(int)($_GET['id']??0);$o=orderInfo($db,$id);
    if(!$o){http_response_code(404);exit;}
    $lines=orderLines($db,$id);
    if($_GET['export']==='html'){
        header('Content-Type: text/html; charset=utf-8');echo emailTable($o,$lines);exit;
    }
    header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="order-'.$id.'.csv"');
    $f=fopen('php://output','wb');fwrite($f,"\xEF\xBB\xBF");
    fputcsv($f,['Магазин','Товар','Количество','Единица'],';','"','\\');
    foreach($lines as $l)if($l['qty']>0){
        $pack=$l['order_unit']==='pack'&&$l['pack']>0;
        $safe=fn($s)=>preg_match('/^[=+\-@\t\r]/u',$s)?"'".$s:$s;
        fputcsv($f,[$safe($l['shop_name']),$safe($l['product_name']),qty($pack?$l['qty']/$l['pack']:(float)$l['qty']),$pack?'уп. / кег':$l['unit']],';','"','\\');
    }
    fclose($f);exit;
}
$title=$page==='preview'?'Предварительная заявка':($page==='order'?'Заявка №'.(int)($_GET['id']??0):($nav[$page][1]??'Обзор'));
?><!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=e($title)?> | Пивляндия Закупки</title><link rel="stylesheet" href="style.css?v=3"><script src="ui.js?v=4" defer></script></head>
<body><div class="shell"><aside><div class="brand"><div class="mark">П</div><div><strong>Пивляндия</strong><small>Управление закупками</small></div></div>
<nav class="nav"><?php foreach($nav as $k=>[$symbol,$text]):?><a href="?page=<?=e($k)?>" class="<?=($page===$k||(in_array($page,['order','preview'],true)&&$k==='orders'))?'active':''?>"><i><?=e($symbol)?></i><?=e($text)?></a><?php endforeach?></nav>
<div class="sidefoot"><span>Версия 2.0 · рабочая среда</span><form method="post"><?=token()?><input type="hidden" name="action" value="logout"><button>Выйти</button></form></div></aside>
<main><header class="top"><div><div class="eyebrow">Закупки / Пивляндия</div><h1><?=e($title)?></h1></div><div class="row"><span class="chip <?=setting($db,'auto_send','0')==='1'?'green':'amber'?>">Автоотправка <?=setting($db,'auto_send','0')==='1'?'разрешена':'выключена'?></span><span class="muted tiny"><?=date('d.m.Y')?></span></div></header>
<?php if($flash):?><div class="flash"><?=e($flash)?></div><?php endif;if($error):?><div class="flash error"><?=e($error)?></div><?php endif;
if($page==='home'):
    $day=date('Y-m-d');$counts=one($db,'SELECT COUNT(*) total,SUM(status="sent") sent,SUM(status="review") review,SUM(status="sending" OR status="failed") errors FROM pv_orders WHERE order_date=?',[$day]);
    $latest=all($db,'SELECT s.name,s.id,(SELECT MAX(as_of) FROM pv_imports i WHERE i.supplier_id=s.id) as_of FROM pv_suppliers s WHERE enabled=1 ORDER BY s.name');
    $fresh=0;foreach($latest as $l)if($l['as_of']&&time()-strtotime($l['as_of'])<=(int)setting($db,'fresh_hours','30')*3600)$fresh++;
?>
<div class="grid"><?php foreach([['Заявок сегодня',$counts['total']??0,'Все режимы'],['Отправлено',$counts['sent']??0,'Принято почтой'],['На проверке',$counts['review']??0,'Требуют решения'],['Свежие выгрузки',$fresh.' / '.count($latest),'Активные поставщики']] as $m):?><div class="card metric"><small><?=e($m[0])?></small><strong><?=e($m[1])?></strong><p><?=e($m[2])?></p></div><?php endforeach?></div>
<div class="card"><div class="row spread"><h2>Последние заявки</h2><a href="?page=orders#new" class="btn primary">+ Новая заявка</a></div><?php ordersTable(getOrders($db,10));?></div>
<div class="split"><div class="card"><h2>Расписание на сегодня</h2><?php
$planned=all($db,'SELECT s.name supplier,sh.name shop,r.order_time,r.mode
 FROM pv_routes r JOIN pv_suppliers s ON s.id=r.supplier_id JOIN pv_shops sh ON sh.id=r.shop_id
 WHERE (r.days_mask & ?)<>0 AND r.enabled=1 AND s.enabled=1 AND sh.enabled=1 AND NOT EXISTS
 (SELECT 1 FROM pv_blackouts b WHERE b.supplier_id=r.supplier_id AND (b.shop_id IS NULL OR b.shop_id=r.shop_id) AND ? BETWEEN b.date_from AND b.date_to)
 ORDER BY r.order_time,s.name', [1<<weekday($day),$day]);
if(!$planned):?><div class="empty">Нет запланированных заявок. Настройте дни поставщиков.</div><?php else:?><div class="table-wrap"><table><thead><tr><th>Время</th><th>Поставщик</th><th>Магазин</th></tr></thead><tbody><?php foreach($planned as $r):?><tr><td><?=e(substr($r['order_time'],0,5))?></td><td><?=e($r['supplier'])?></td><td><?=e($r['shop'])?></td></tr><?php endforeach?></tbody></table></div><?php endif?></div>
<div class="card"><div class="row spread"><h2>Контроль загрузки</h2><a href="?page=imports" class="btn">Выгрузки</a></div><?php foreach(array_slice($latest,0,10) as $l):?><div class="row spread spaced"><span><?=e($l['name'])?></span><span class="chip <?=$l['as_of']&&time()-strtotime($l['as_of'])<=(int)setting($db,'fresh_hours','30')*3600?'green':'amber'?>"><?=e($l['as_of']?:'Нет данных')?></span></div><?php endforeach?><p class="hint">Полный список доступен в разделе «Выгрузки 1С».</p></div></div>
<?php elseif($page==='orders'):?>
<div class="card" id="new"><h2>Новая заявка</h2><form method="get" class="row" data-auto-filter><input type="hidden" name="page" value="orders"><div class="field"><label>Поставщик</label><select name="supplier" data-auto-submit><?php selectOptions($suppliers,'id','name',$sid)?></select></div><button type="submit" data-filter-fallback>Выбрать</button></form>
<?php if($supplier):?><form method="post" class="spaced"><?=token()?><input type="hidden" name="action" value="generate"><input type="hidden" name="supplier" value="<?=$sid?>">
<div class="row"><?php foreach($shops as $s):?><label class="check"><input type="<?=$supplier['order_type']==='shop'?'radio':'checkbox'?>" name="shops[]" value="<?=e($s['id'])?>" <?= $supplier['order_type']==='shop'?'required':''?>><?=e($s['name'])?></label><?php endforeach?></div><div class="actions"><button class="primary">Рассчитать заявку</button></div><p class="hint">Расчет использует последние загруженные остатки. В историю заявка попадает только после нажатия «Сохранить».</p></form><?php endif?></div>
<div class="card"><h2>История заявок</h2><?php ordersTable(getOrders($db,200))?></div>
<?php elseif($page==='preview'):
$p=$_SESSION['order_preview']??null;
if(!$p||$p['expires']<time()||!hash_equals($p['token'],(string)($_GET['key']??''))):?>
<div class="card"><p>Предварительный расчет отсутствует или устарел.</p><a class="btn" href="?page=orders">Новый расчет</a></div>
<?php else:$shopNames=array_column($shops,'name','id');$manualSupported=function_exists('previewManualSupported')&&previewManualSupported();
$manualProducts=$manualSupported?all($db,'SELECT p.id,p.name,p.code,p.unit,sp.pack,sp.order_name FROM pv_supplier_products sp JOIN pv_products p ON p.id=sp.product_id WHERE sp.supplier_id=? AND sp.enabled=1 AND p.archived=0 AND sp.pack>0 ORDER BY p.name',[$p['supplier_id']]):[];?>
<div class="card"><div class="row spread"><div><h2><?=e($p['supplier_name'])?></h2><p class="sub"><?=nl2br(e(implode("\n",$p['notes'])))?></p></div><span class="chip amber">Не сохранена</span></div>
<?php if(function_exists('previewCoverageSupported')&&previewCoverageSupported()&&isset($p['coverage_range'])):
[$coverageMin,$coverageMax]=$p['coverage_range'];$coverageOverride=$p['coverage_days']??null;
$coverageValue=$coverageOverride??($coverageMin===$coverageMax&&$coverageMin<=366?$coverageMin:'');
$coverageLabel=$coverageMin===$coverageMax?(string)$coverageMin:$coverageMin.'–'.$coverageMax;
?>
<form method="post" class="preview-coverage spaced" data-preview-coverage>
<?=token()?><input type="hidden" name="action" value="preview_days"><input type="hidden" name="key" value="<?=e($p['token'])?>">
<div class="field"><label for="coverage-days">Дней запаса</label><input id="coverage-days" type="number" name="coverage_days" min="1" max="366" step="1" value="<?=e($coverageValue)?>" placeholder="<?=e($coverageLabel)?>" inputmode="numeric"></div>
<div class="coverage-info"><strong><?=e($coverageLabel)?> дн. <?= $coverageOverride!==null?'в этой заявке':'по графику и категориям'?></strong><small>Период с <?=e($p['day'])?>, включая сегодня. Изменение действует только на эту заявку.</small></div>
<button type="submit" class="primary" data-coverage-fallback>Пересчитать</button><button type="submit" name="reset_coverage" value="1" formnovalidate>По графику</button>
<div class="coverage-feedback" data-coverage-feedback role="status" aria-live="polite"></div>
</form>
<?php endif?>
<?php if($p['review']):?><div class="warning">Есть позиции, требующие проверки.</div><?php endif?>
<p class="hint">Это предварительный расчет. Он не занимает заказ на сегодня и не появится в истории, пока вы не сохраните его.</p>
<div class="actions"><form method="post"><?=token()?><input type="hidden" name="action" value="preview_cancel"><input type="hidden" name="key" value="<?=e($p['token'])?>"><button>Отменить расчет</button></form><a class="btn" href="?page=orders&supplier=<?=e($p['supplier_id'])?>#new">Рассчитать заново</a></div></div>
<div class="card"><h2>Позиции заявки</h2><form method="post" data-order-editor><?=token()?><input type="hidden" name="action" value="preview_save"><input type="hidden" name="manual_count" value="0"><input type="hidden" name="key" value="<?=e($p['token'])?>"><div class="table-wrap"><table><thead><tr><th>Товар / магазин</th><th class="number">Остаток</th><th class="number">Спрос</th><th class="number">Расчет</th><th class="number">Заказать</th><th>Причины</th><th aria-label="Действия"></th></tr></thead><tbody data-order-rows>
<?php foreach($p['lines'] as $i=>$l):?><tr data-order-row data-shop="<?=e($l['shop_id'])?>" data-product="<?=e($l['product_id'])?>" data-restore-qty="<?=e(qty((float)$l['pack']))?>"><td><strong><?=e($l['name'])?></strong><span class="tag"><?=e($shopNames[$l['shop_id']]??$l['shop_id'])?> · <?=e($l['unit'])?> · кратность <?=e(qty((float)$l['pack']))?></span><?php if($l['suspicious']):?><span class="chip amber">Ложный остаток?</span><?php endif?></td><td class="number"><?=e(qty((float)$l['stock']))?><?php if($l['stock']!=$l['used']):?><small class="tag">Расч. <?=e(qty((float)$l['used']))?></small><?php endif?></td><td class="number"><?=e(qty((float)$l['forecast']))?></td><td class="number"><?=e(qty((float)$l['qty']))?></td><td class="number"><input type="number" step="0.001" min="0" name="qty[<?=e($i)?>]" value="<?=e(qty((float)$l['qty']))?>" data-order-qty data-pack="<?=e(qty((float)$l['pack']))?>" max="10000000" required></td><td><details><summary><?= $l['review']?'Требует проверки':'Расчет'?></summary><div class="details"><?=e($l['reason'])?></div></details></td><?php orderRowAction()?></tr><?php endforeach?></tbody></table></div>
<?php if(!$p['lines']):?><div class="empty" data-order-empty>Нет позиций для закупки.</div><?php endif?>
<?php if($manualProducts):?><div class="order-add-panel spaced" data-order-add hidden>
<div class="field"><label for="order-add-search">Добавить товар</label><input id="order-add-search" type="search" placeholder="Поиск по названию или коду" autocomplete="off" data-product-search><select data-product-select aria-label="Товар поставщика"><option value="">Выберите товар</option><?php foreach($manualProducts as $item):?><option value="<?=e($item['id'])?>" data-name="<?=e($item['order_name']?:$item['name'])?>" data-unit="<?=e($item['unit'])?>" data-pack="<?=e(qty((float)$item['pack']))?>"><?=e($item['name'].' · '.$item['code'])?></option><?php endforeach?></select></div>
<div class="field"><label>Магазин</label><select data-shop-select><?php foreach($p['shop_ids'] as $id):?><option value="<?=e($id)?>"><?=e($shopNames[$id]??$id)?></option><?php endforeach?></select></div>
<button type="button" data-add-row>＋ Добавить</button><div class="order-add-message" data-add-message role="status"></div>
</div><?php endif?>
<div class="actions"><button class="primary">Сохранить заявку</button></div></form></div><?php endif?>
<?php elseif($page==='order'):
$id=(int)($_GET['id']??0);$o=orderInfo($db,$id);
if(!$o):?><div class="card">Заявка не найдена.</div><?php else:$lines=orderLines($db,$id);$editable=in_array($o['status'],['draft','review','ready','empty'],true);?>
<div class="card"><div class="row spread"><div><h2><?=e($o['supplier_name'])?></h2><p class="sub"><?=nl2br(e($o['note']))?></p></div><?=statusChip($o['status'])?></div>
<?php if($o['status']==='review'):?><div class="warning">Есть неопределенные или нестандартные позиции. Проверьте причины перед подтверждением.</div><?php endif;if(in_array($o['status'],['sending','failed'],true)):?><div class="warning">Отправка уже была попытана. Проверьте почтовый журнал; автоматический повтор заблокирован.</div><?php endif?>
<div class="actions"><a class="btn" href="?page=order&id=<?=$id?>&export=csv">↓ CSV для Excel</a><a class="btn" href="?page=order&id=<?=$id?>&export=html" target="_blank" rel="noopener">Печатная версия / PDF</a>
<?php if($editable):?><form method="post"><?=token()?><input type="hidden" name="action" value="order_refresh"><input type="hidden" name="id" value="<?=$id?>"><button>Пересчитать сохраненную заявку</button></form><?php endif?>
<?php if($editable&&$o['mode']==='manual'&&$o['mail_message_id']===null&&$o['sent_at']===null):?><details><summary>Удалить заявку</summary><form method="post" class="spaced"><?=token()?><input type="hidden" name="action" value="order_delete"><input type="hidden" name="id" value="<?=$id?>"><label class="check"><input type="checkbox" name="confirm" value="1" required>Удалить заявку №<?=e($id)?> без возможности восстановления</label><button>Подтвердить удаление</button></form></details><?php endif?>
<?php if($o['status']==='ready'):?><form method="post"><?=token()?><input type="hidden" name="action" value="order_send"><input type="hidden" name="id" value="<?=$id?>"><button class="primary">Отправить на <?=e($o['email']?:'ненастроенную почту')?></button></form><?php endif?></div></div>
<div class="card"><h2>Позиции заявки</h2><form method="post"<?= $editable?' data-order-editor':''?>><?=token()?><input type="hidden" name="action" value="order_save"><input type="hidden" name="id" value="<?=$id?>"><div class="table-wrap"><table><thead><tr><th>Товар / магазин</th><th class="number">Остаток</th><th class="number">Спрос</th><th class="number">Расчет</th><th class="number">Заказать</th><th>Причины</th><?php if($editable):?><th aria-label="Действия"></th><?php endif?></tr></thead><tbody data-order-rows><?php foreach($lines as $l):?><tr<?= $editable?' data-order-row':''?> data-restore-qty="<?=e(qty((float)($l['suggested']>0?$l['suggested']:$l['pack'])))?>"<?= $editable&&(float)$l['qty']===0.0?' data-initial-excluded':''?>><td><strong><?=e($l['product_name'])?></strong><span class="tag"><?=e($l['shop_name'])?> · <?=e($l['unit'])?> · кратность <?=e(qty((float)$l['pack']))?></span><?php if($l['suspicious']):?><span class="chip amber">Ложный остаток?</span><?php endif?></td><td class="number"><?=e(qty((float)$l['book_stock']))?><?php if($l['book_stock']!=$l['used_stock']):?><small class="tag">Расч. <?=e(qty((float)$l['used_stock']))?></small><?php endif?></td><td class="number"><?=e(qty((float)$l['forecast']))?></td><td class="number"><?=e(qty((float)$l['suggested']))?></td><td class="number"><?php if($editable):?><input type="number" step="0.001" min="0" name="qty[<?=e($l['id'])?>]" value="<?=e(qty((float)$l['qty']))?>" data-order-qty data-pack="<?=e(qty((float)$l['pack']))?>" max="10000000" required><?php else:echo e(qty((float)$l['qty']));endif?></td><td><details><summary><?= $l['needs_review']?'Требует проверки':'Расчет'?></summary><div class="details"><?=e($l['explanation'])?></div></details></td><?php if($editable)orderRowAction()?></tr><?php endforeach?></tbody></table></div>
<?php if(!$lines):?><div class="empty">Нет позиций для закупки.</div><?php endif;if($editable):?><div class="actions"><button>Сохранить</button><button name="approve" value="1" class="primary">Проверить и утвердить</button></div><?php endif?></form></div>
<?php if($editable):?><div class="card"><h2>Добавить позицию вручную</h2><form method="post" class="form-grid"><?=token()?><input type="hidden" name="action" value="order_add"><input type="hidden" name="id" value="<?=$id?>"><div class="field"><label>Магазин</label><select name="shop"><?php selectOptions(all($db,'SELECT sh.id,sh.name FROM pv_order_shops os JOIN pv_shops sh ON sh.id=os.shop_id WHERE os.order_id=?',[$id]),'id','name')?></select></div>
 <div class="field"><label>Товар поставщика</label><select name="product"><?php selectOptions(all($db,'SELECT p.id,p.name FROM pv_supplier_products sp JOIN pv_products p ON p.id=sp.product_id WHERE sp.supplier_id=? AND sp.enabled=1 AND p.archived=0 ORDER BY p.name',[$o['supplier_id']]),'id','name')?></select></div>
 <div class="field"><label>Количество в базовых единицах</label><input type="number" step=".001" min=".001" name="amount" required></div><button>Добавить</button></form></div><?php endif;endif?>
<?php elseif($page==='suppliers'):?>
<div class="card"><form method="get" class="row" data-auto-filter><input type="hidden" name="page" value="suppliers"><div class="field"><label>Поставщик</label><select name="supplier" data-auto-submit><?php selectOptions($suppliers,'id','name',$sid)?></select></div><button type="submit" data-filter-fallback>Открыть</button></form>
<details class="spaced"><summary>Добавить поставщика</summary><form method="post" class="form-grid spaced"><?=token()?><input type="hidden" name="action" value="supplier_add"><div class="field"><label>Код для выгрузки</label><input name="slug" type="text" required></div><div class="field"><label>Название</label><input name="name" type="text" required></div><button class="primary">Добавить</button></form></details></div>
<?php if($supplier):?><div class="card"><h2><?=e($supplier['name'])?></h2><form method="post"><?=token()?><input type="hidden" name="action" value="supplier"><input type="hidden" name="supplier" value="<?=$sid?>"><div class="form-grid">
<div class="field"><label>Название</label><input type="text" name="name" value="<?=e($supplier['name'])?>" required></div><div class="field"><label>Email для заявок</label><input type="email" name="email" value="<?=e($supplier['email'])?>"></div>
<div class="field"><label>Формат заявки</label><select name="order_type"><option value="shop"<?=selected('shop',$supplier['order_type'])?>>На магазин</option><option value="total"<?=selected('total',$supplier['order_type'])?>>Общая, по магазинам</option></select></div>
<div class="field"><label>Смысл старого буфера</label><select name="buffer_kind"><option value="min"<?=selected('min',$supplier['buffer_kind'])?>>Минимальный остаток</option><option value="category"<?=selected('category',$supplier['buffer_kind'])?>>Категория Бровара</option></select></div>
<div class="field"><label>Анализ, дней (пусто - общий)</label><input type="number" name="analysis_days" min="14" max="365" value="<?=e($supplier['analysis_days'])?>"></div><div class="field"><label>Страховой запас, дней</label><input type="number" name="safety_days" min="0" max="30" step=".1" value="<?=e($supplier['safety_days'])?>"></div>
<div class="field"><label>Подозрительные остатки</label><select name="policy"><option value="review"<?=selected('review',$supplier['suspicious_policy'])?>>Проверка менеджером</option><option value="normal"<?=selected('normal',$supplier['suspicious_policy'])?>>Использовать остаток 1С</option><option value="zero"<?=selected('zero',$supplier['suspicious_policy'])?>>Считать нулём с лимитом</option></select></div></div>
<div class="actions"><label class="check"><input type="checkbox" name="enabled"<?=check((bool)$supplier['enabled'])?>>Поставщик включен</label><button class="primary">Сохранить поставщика</button></div></form></div>
<div class="card"><h2>Расписание по магазинам</h2><form method="post"><?=token()?><input type="hidden" name="action" value="routes"><input type="hidden" name="supplier" value="<?=$sid?>"><div class="table-wrap"><table class="compact"><thead><tr><th>Магазин</th><th>Дни заявок</th><th>Время</th><th>Доставка, дн.</th><th>Запас без графика, дн.</th><th>Режим</th><?php if($supplier['buffer_kind']==='category'):?><th>Дни запаса по категориям 1–4</th><?php endif?><th>Вкл.</th></tr></thead><tbody>
<?php foreach(routes($db,$sid) as $r):$key='routes['.$r['shop_id'].']';?><tr><td><strong><?=e($r['shop_name'])?></strong></td><td class="days"><?php foreach(['Пн','Вт','Ср','Чт','Пт','Сб','Вс'] as $i=>$w):?><label class="daybox"><?=e($w)?><input type="checkbox" name="<?=$key?>[days][]" value="<?=$i?>"<?=check((bool)($r['days_mask']&(1<<$i)))?>></label><?php endforeach?></td>
<td><input type="time" name="<?=$key?>[time]" value="<?=e(substr($r['order_time'],0,5))?>" required></td><td><input type="number" name="<?=$key?>[lead]" value="<?=e($r['lead_days'])?>" min="0" max="30" required></td><td><input type="number" name="<?=$key?>[fallback]" value="<?=e($r['fallback_days'])?>" min="1" max="90" required></td><td><select name="<?=$key?>[mode]"><?php foreach(['manual'=>'Ручной','review'=>'С проверкой','auto'=>'Авто'] as $val=>$txt):?><option value="<?=$val?>"<?=selected($val,$r['mode'])?>><?=$txt?></option><?php endforeach?></select></td><?php if($supplier['buffer_kind']==='category'):?><td><?php foreach([1,2,3,4] as $i):?><label class="daybox"><?=$i?><input type="number" name="<?=$key?>[cat<?=$i?>]" value="<?=e($r['category_'.$i.'_days'])?>" min="1" max="90" required></label><?php endforeach?></td><?php endif?><td><input type="checkbox" name="<?=$key?>[enabled]"<?=check((bool)$r['enabled'])?>></td></tr><?php endforeach?></tbody></table></div>
<div class="actions"><button class="primary">Сохранить расписание</button></div><p class="hint">При общем формате магазины с одинаковым временем и режимом объединяются. Выходные настраиваются в календаре.</p></form></div><?php endif?>
<?php elseif($page==='products'):
$search=trim((string)($_GET['q']??''));$offset=max(0,(int)($_GET['offset']??0));?>
<div class="card"><form class="form-grid" method="get" data-auto-filter><input type="hidden" name="page" value="products"><div class="field"><label>Поставщик</label><select name="supplier" data-auto-submit><?php selectOptions($suppliers,'id','name',$sid)?></select></div><div class="field"><label>Магазин</label><select name="shop" data-auto-submit><?php selectOptions($shops,'id','name',$shopId)?></select></div><div class="field"><label>Название или код</label><input type="search" name="q" value="<?=e($search)?>"></div><button class="primary">Найти</button></form></div>
<div class="card"><h2>Настройки номенклатуры</h2><p class="sub">Старый буфер 0 означает исключение из ассортимента. Кратность и название заявки задаются для поставщика, наличие в ассортименте и лимиты - для магазина.</p>
<?php $rows=all($db,'SELECT p.*,sp.pack,sp.order_name,sp.order_unit,sp.enabled supplier_enabled,ps.enabled policy_enabled,ps.legacy_buffer,ps.min_qty,ps.max_order,st.qty stock
 FROM pv_supplier_products sp JOIN pv_products p ON p.id=sp.product_id LEFT JOIN pv_product_shop ps ON ps.product_id=p.id AND ps.shop_id=?
 LEFT JOIN pv_stock st ON st.supplier_id=sp.supplier_id AND st.product_id=p.id AND st.shop_id=?
 WHERE sp.supplier_id=? AND (p.name LIKE ? OR p.code LIKE ?) ORDER BY p.archived,p.name LIMIT 51 OFFSET '.max(0,min($offset,100000)),[$shopId,$shopId,$sid,'%'.$search.'%','%'.$search.'%']);
if(!$rows):?><div class="empty">Товары появятся после первой выгрузки этого поставщика.</div><?php endif;
foreach(array_slice($rows,0,50) as $p):?><details class="product-row"><summary><div style=""><?php echo e($p['name']);?><span class="tag"><?=e($p['code'])?> · <?=e($p['category'])?></span></div><span class="chip <?=$p['policy_enabled']&&$p['supplier_enabled']&&!$p['archived']?'green':''?>"><?= $p['archived']?'Архив':($p['policy_enabled']&&$p['supplier_enabled']?'В закупке':'Исключен')?></span><small>Остаток: <?=e($p['stock']===null?'-':qty((float)$p['stock']))?> · Буфер: <?=e($p['legacy_buffer']??'-')?> · Кратность: <?=e($p['pack']??'-')?></small></summary>
<form method="post"><?=token()?><input type="hidden" name="action" value="product"><input type="hidden" name="supplier" value="<?=$sid?>"><input type="hidden" name="product" value="<?=e($p['id'])?>"><input type="hidden" name="shop" value="<?=$shopId?>"><input type="hidden" name="q" value="<?=e($search)?>">
<div class="form-grid"><div class="field"><label>Старый буфер / категория</label><input type="number" step=".001" min="0" name="buffer" value="<?=e($p['legacy_buffer'])?>"></div><div class="field"><label>Минимальный остаток (если нужен)</label><input type="number" step=".001" min="0" name="min_qty" value="<?=e($p['min_qty'])?>"></div><div class="field"><label>Максимальная закупка за заявку</label><input type="number" step=".001" min="0" name="max_order" value="<?=e($p['max_order'])?>"></div><div class="field"><label>Кратность</label><input type="number" step=".001" min=".001" name="pack" value="<?=e($p['pack'])?>"></div><div class="field"><label>Единица остатка</label><select name="unit"><?php foreach(['шт','л','кг'] as $x):?><option<?=selected($x,$p['unit'])?>><?=e($x)?></option><?php endforeach?></select></div><div class="field"><label>Единица отправки поставщику</label><select name="order_unit"><option value="base"<?=selected('base',$p['order_unit'])?>>Базовая</option><option value="pack"<?=selected('pack',$p['order_unit'])?>>Упаковка/кег</option></select></div><div class="field"><label>Название для поставщика</label><input type="text" name="order_name" value="<?=e($p['order_name'])?>"></div></div>
<div class="actions"><label class="check"><input type="checkbox" name="enabled"<?=check((bool)$p['policy_enabled'])?>>Закупать в магазин</label><label class="check"><input name="supplier_enabled" type="checkbox"<?=check((bool)$p['supplier_enabled'])?>>Закупать у поставщика</label><button class="primary">Сохранить</button></div></form></details><?php endforeach?>
<div class="actions"><?php if($offset>0):?><a class="btn" href="?page=products&supplier=<?=$sid?>&shop=<?=$shopId?>&q=<?=e(rawurlencode($search))?>&offset=<?=max(0,$offset-50)?>">Предыдущие</a><?php endif;if(count($rows)>50):?><a class="btn" href="?page=products&supplier=<?=$sid?>&shop=<?=$shopId?>&q=<?=e(rawurlencode($search))?>&offset=<?=$offset+50?>">Следующие 50</a><?php endif?></div></div>
<?php elseif($page==='imports'):?>
<div class="card"><h2>Импорт отчета 1С</h2><form id="xlsx-upload" method="post" enctype="multipart/form-data" class="field"><?=token()?><input type="hidden" name="action" value="import"><label for="xlsx-files">Excel-файлы поставщиков</label><input id="xlsx-files" type="file" name="xlsx[]" accept=".xlsx" multiple required><button class="primary">Загрузить файлы</button></form><p class="hint">Поставщик и даты определяются автоматически. Для прежних XLSX период и дата свежести оцениваются по датам движений, а не по моменту загрузки. Для точных дат 1С может передавать их в имени файла.</p><div id="xlsx-results" aria-live="polite"></div><script src="import-ui.js" defer></script></div>
<?php if(!empty($_SESSION['import_results'])): ?><div class="card"><h2>Результаты загрузки</h2><?php foreach($_SESSION['import_results'] as $r):?><p><?=e($r['file'])?> - <?=e($r['ok']?($r['duplicate']?'Уже загружен':$r['supplier'].': '.$r['from'].' - '.$r['to']):$r['error'])?></p><?php endforeach;unset($_SESSION['import_results']);?></div><?php endif?>
<div class="card"><h2>Свежесть данных по поставщикам</h2><div class="table-wrap"><table><thead><tr><th>Поставщик</th><th>Дата данных (отчет / движения)</th><th>Период выгрузки</th><th>Остатков</th><th></th></tr></thead><tbody>
<?php foreach($suppliers as $s):$i=one($db,'SELECT * FROM pv_imports WHERE supplier_id=? ORDER BY as_of DESC,id DESC LIMIT 1',[$s['id']]);$fresh=$i&&time()-strtotime($i['as_of'])<=(int)setting($db,'fresh_hours','30')*3600;?><tr><td><?=e($s['name'])?></td><td><?=e($i['as_of']??'Нет данных')?></td><td><?=e($i?($i['date_from'].' - '.$i['date_to']):'-')?></td><td><?=e($i['pair_count']??0)?></td><td><span class="chip <?=$fresh?'green':'amber'?>"><?=$fresh?'Актуально':'Нужна выгрузка'?></span></td></tr><?php endforeach?></tbody></table></div></div>
<div class="card"><h2>История импорта</h2><div class="table-wrap"><table><thead><tr><th>Время</th><th>Поставщик</th><th>Файл</th><th>Строк</th><th>Остатков</th></tr></thead><tbody><?php foreach(all($db,'SELECT i.*,s.name FROM pv_imports i JOIN pv_suppliers s ON s.id=i.supplier_id ORDER BY id DESC LIMIT 100') as $i):?><tr><td><?=e($i['created_at'])?></td><td><?=e($i['name'])?></td><td><?=e($i['filename'])?></td><td><?=e($i['row_count'])?></td><td><?=e($i['pair_count'])?></td></tr><?php endforeach?></tbody></table></div></div>
<?php elseif($page==='calendar'):?>
<div class="card"><h2>Выходные поставщиков</h2><form method="post" class="form-grid"><?=token()?><input type="hidden" name="action" value="blackout"><div class="field"><label>Поставщик</label><select name="supplier"><?php selectOptions($suppliers,'id','name')?></select></div><div class="field"><label>Магазин</label><select name="shop"><option value="0">Все магазины</option><?php selectOptions($shops,'id','name')?></select></div><div class="field"><label>С</label><input name="from" type="date" required></div><div class="field"><label>По включительно</label><input name="to" type="date" required></div><div class="field"><label>Причина</label><input name="label" type="text" placeholder="Новогодний отпуск"></div><button class="primary">Добавить</button></form>
<div class="table-wrap spaced"><table><thead><tr><th>Поставщик</th><th>Магазин</th><th>Период</th><th>Причина</th><th></th></tr></thead><tbody><?php foreach(all($db,'SELECT b.*,s.name,sh.name shop_name FROM pv_blackouts b JOIN pv_suppliers s ON s.id=b.supplier_id LEFT JOIN pv_shops sh ON sh.id=b.shop_id ORDER BY date_from DESC') as $b):?><tr><td><?=e($b['name'])?></td><td><?=e($b['shop_name']??'Все')?></td><td><?=e($b['date_from'].' - '.$b['date_to'])?></td><td><?=e($b['label'])?></td><td><form method="post"><?=token()?><input type="hidden" name="action" value="blackout_delete"><input type="hidden" name="id" value="<?=e($b['id'])?>"><button class="danger">Удалить</button></form></td></tr><?php endforeach?></tbody></table></div></div>
<div class="card"><h2>Праздники, акции и события</h2><form method="post" class="form-grid"><?=token()?><input type="hidden" name="action" value="event"><div class="field"><label>Событие</label><input name="label" type="text" required></div><div class="field"><label>С</label><input name="from" type="date" required></div><div class="field"><label>По включительно</label><input name="to" type="date" required></div><div class="field"><label>Категория (пусто - все)</label><input name="category" type="text"></div><div class="field"><label>Множитель спроса</label><input name="factor" type="number" step=".01" min=".1" max="4" value="1.00" required></div><button class="primary">Добавить</button></form><p class="hint">1.2 = +20%. Задавайте коэффициенты на основе наблюдений; прошлые события используются для нормализации, будущие - для прогноза.</p>
<div class="table-wrap"><table><thead><tr><th>Событие</th><th>Период</th><th>Категория</th><th>Множитель</th><th></th></tr></thead><tbody><?php foreach(all($db,'SELECT * FROM pv_events ORDER BY date_from DESC') as $b):?><tr><td><?=e($b['label'])?></td><td><?=e($b['date_from'].' - '.$b['date_to'])?></td><td><?=e($b['category']?:'Все')?></td><td><?=e($b['factor'])?>×</td><td><form method="post"><?=token()?><input type="hidden" name="action" value="event_delete"><input type="hidden" name="id" value="<?=e($b['id'])?>"><button class="danger">Удалить</button></form></td></tr><?php endforeach?></tbody></table></div></div>
<?php elseif($page==='weather'):?>
<div class="card"><h2>История и прогноз погоды</h2><p class="sub">В расчете используются температурные группы по 5 °C. При недостатке исторических наблюдений поправка равна 1. Осадки сохраняются для последующей калибровки.</p><form method="post" enctype="multipart/form-data" class="row"><?=token()?><input type="hidden" name="action" value="weather"><div class="field"><label>CSV с погодой</label><input type="file" name="csv" accept=".csv" required></div><button class="primary">Импортировать</button></form><p class="hint">Заголовок: date;temp_max;precip_mm;observed. Дата YYYY-MM-DD, температура °C, осадки мм, 1 - фактическая, 0 - прогноз. </p></div>
<div class="card"><h2>Данные по дням</h2><div class="table-wrap"><table><thead><tr><th>Дата</th><th>Макс. температура</th><th>Осадки</th><th>Тип</th><th>Обновлено</th></tr></thead><tbody><?php foreach(all($db,'SELECT * FROM pv_weather WHERE day>=? ORDER BY day DESC LIMIT 200',[dateShift(date('Y-m-d'),-90)]) as $w):?><tr><td><?=e($w['day'])?></td><td><?=e($w['temp_max'])?> °C</td><td><?=e($w['precip_mm'])?> мм</td><td><span class="chip <?=$w['observed']?'green':''?>"><?=$w['observed']?'Факт':'Прогноз'?></span></td><td><?=e($w['updated_at'])?></td></tr><?php endforeach?></tbody></table></div></div>
<?php elseif($page==='settings'):?>
<div class="card"><h2>Общие параметры расчета</h2><form method="post"><?=token()?><input type="hidden" name="action" value="settings"><div class="form-grid">
<div class="field"><label>История для анализа, дней</label><input type="number" min="14" max="365" name="analysis_days" value="<?=e(setting($db,'analysis_days'))?>" required></div>
<div class="field"><label>Допустимый возраст Excel, часов</label><input type="number" min="1" max="72" name="fresh_hours" value="<?=e(setting($db,'fresh_hours'))?>" required></div>
<div class="field"><label>Порог аномальной паузы (0.02 = 2%)</label><input type="number" min=".001" max=".2" step=".001" name="absence_threshold" value="<?=e(setting($db,'absence_threshold'))?>" required></div>
<div class="field"><label>Страховой запас, дней спроса</label><input type="number" min="0" max="30" step=".1" name="safety_days" value="<?=e(setting($db,'safety_days'))?>" required></div></div>
<div class="spaced"><label class="check"><input type="checkbox" name="weather_enabled"<?=check(setting($db,'weather_enabled')==='1')?>>Учитывать погоду при наличии достаточных данных</label></div>
<div class="warning"><label class="check"><input type="checkbox" name="auto_send"<?=check(setting($db,'auto_send')==='1')?>>Разрешить реальную автоматическую отправку по расписанию</label><p class="hint">Также необходимы mail_enabled в конфигурации, настоящий email, режим «Авто» у маршрута и актуальная выгрузка. По умолчанию оба выключателя выключены.</p></div>
<button class="primary">Сохранить настройки</button></form></div><div class="card"><h2>Техническая среда</h2><p>PHP <?=e(PHP_VERSION)?> · MySQL <?=e($db->getAttribute(PDO::ATTR_SERVER_VERSION))?></p><p class="hint">Почтовый транспорт: <?=empty(cfg()['mail_enabled'])?'отключен':'разрешен в конфигурации'?>. Для загрузки из 1С используется отдельный защищенный endpoint.</p></div>
<?php elseif($page==='logs'):?><div class="card"><h2>Последние события</h2><div class="table-wrap"><table><thead><tr><th>Время</th><th>Тип</th><th>Сообщение</th></tr></thead><tbody><?php foreach(all($db,'SELECT * FROM pv_log ORDER BY id DESC LIMIT 200') as $l):?><tr><td class="nowrap"><?=e($l['created_at'])?></td><td><?=e($l['event'])?></td><td><?=e($l['message'])?></td></tr><?php endforeach?></tbody></table></div></div>
<?php else:?><div class="card">Неизвестный раздел.</div><?php endif?>
</main></div></body></html>
