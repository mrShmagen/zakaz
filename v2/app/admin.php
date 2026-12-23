<?php
declare(strict_types=1);
require_once __DIR__.'/orders.php';
require_once __DIR__.'/auto-import.php';
require_once __DIR__.'/weather.php';
function sessionStart(): void {
    session_name('pivland_orders_v2');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Strict']);
    ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_start();
    $_SESSION['csrf']??=bin2hex(random_bytes(32));
}
function csrf(): void {
    if(!hash_equals($_SESSION['csrf']??'',(string)($_POST['_csrf']??'')))throw new RuntimeException('Сессия истекла. Обновите страницу.');
}
function token(): string{return '<input type="hidden" name="_csrf" value="'.e($_SESSION['csrf']).'">';}
function redirect(string $page=''): never{header('Location: index.php'.$page);exit;}
function flash(string $msg): void{$_SESSION['flash']=$msg;}
function postInt(string $k,int $min=1,int $max=2147483647): int {
    $s=$_POST[$k]??null;
    if(!is_scalar($s)||!preg_match('/^\d+$/',(string)$s))throw new InvalidArgumentException('Некорректное поле '.$k);
    return (int)safeNumber($s,$min,$max);
}
function optnum(mixed $v,float $max=1000000): ?float {return $v===''||$v===null?null:safeNumber($v,0,$max);}
function enumval(mixed $v,array $list): string {
    if(!is_string($v)||!in_array($v,$list,true))throw new InvalidArgumentException('Недопустимый вариант.');
    return $v;
}
function upload(string $key): array{
    $f=$_FILES[$key]??null;
    if(!$f||!is_int($f['error'])||$f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']))throw new RuntimeException('Файл не получен или превышен лимит загрузки.');
    return $f;
}
function previewManualSupported(): bool {return function_exists('previewManualLines');}
function previewCoverageSupported(): bool {return function_exists('orderCoverageSupported')&&orderCoverageSupported();}
function handlePost(PDO $db): string {
    csrf();$action=(string)($_POST['action']??'');
    switch($action){
        case 'import':
            $_SESSION['import_results']=importUploadedFiles($db);
            flash('Обработка файлов завершена.');return '?page=imports';
        case 'generate':
            $p=createOrder($db,postInt('supplier'),(array)($_POST['shops']??[]),date('Y-m-d'),'manual',null,true);
            $p['token']=bin2hex(random_bytes(16));$p['expires']=time()+1800;
            $_SESSION['order_preview']=$p;
            return '?page=preview&key='.$p['token'];
        case 'preview_days':
            $p=$_SESSION['order_preview']??null;
            if(!previewCoverageSupported())throw new RuntimeException('Обновите серверную часть.');
            if(!$p||$p['expires']<time()||!hash_equals($p['token'],(string)($_POST['key']??'')))throw new RuntimeException('Расчет устарел. Рассчитайте заявку заново.');
            $days=isset($_POST['reset_coverage'])||($_POST['coverage_days']??'')===''?null:postInt('coverage_days',1,366);
            $next=createOrder($db,$p['supplier_id'],$p['shop_ids'],$p['day'],'manual',null,true,null,null,[],$days);
            $next['token']=bin2hex(random_bytes(16));$next['expires']=time()+1800;
            $_SESSION['order_preview']=$next;
            return '?page=preview&key='.$next['token'];
        case 'preview_save':
            $p=$_SESSION['order_preview']??null;
            if(!$p||$p['expires']<time()||!hash_equals($p['token'],(string)($_POST['key']??'')))throw new RuntimeException('Расчет устарел. Рассчитайте заявку заново.');
            $manual=(array)($_POST['manual']??[]);
            if($manual&&!previewManualSupported())throw new RuntimeException('Обновите серверную часть.');
            if(isset($_POST['manual_count'])&&postInt('manual_count',0)!==array_sum(array_map(fn($v)=>is_array($v)?count($v):0,$manual)))throw new RuntimeException('Не все добавленные позиции получены.');
            $id=createOrder($db,$p['supplier_id'],$p['shop_ids'],$p['day'],'manual',null,false,$p['hash'],(array)($_POST['qty']??[]),$manual,$p['coverage_days']??null);
            unset($_SESSION['order_preview']);
            flash('Заявка сохранена.');return '?page=order&id='.$id;
        case 'preview_cancel':
            $p=$_SESSION['order_preview']??null;
            if($p&&hash_equals($p['token'],(string)($_POST['key']??'')))unset($_SESSION['order_preview']);
            return '?page=orders';
        case 'order_delete':
            $id=postInt('id');
            if(($_POST['confirm']??'')!=='1')throw new RuntimeException('Подтвердите удаление.');
            deleteManualOrder($db,$id);flash('Заявка №'.$id.' удалена.');return '?page=orders';
        case 'order_save':
            $id=postInt('id');saveOrder($db,$id,(array)($_POST['qty']??[]),isset($_POST['approve']));
            flash('Заявка сохранена.');return '?page=order&id='.$id;
        case 'order_add':
            $id=postInt('id');addOrderLine($db,$id,postInt('shop'),postInt('product'),safeNumber($_POST['amount']??null,0.001,10000000));
            flash('Позиция добавлена.');return '?page=order&id='.$id;
        case 'order_send':
            $id=postInt('id');sendOrder($db,$id,false);flash('Письмо принято почтовым транспортом.');return '?page=order&id='.$id;
        case 'order_refresh':
            $id=refreshOrder($db,postInt('id'));flash('Заявка рассчитана заново.');return '?page=order&id='.$id;
        case 'supplier_add':
            $slug=(string)($_POST['slug']??'');$name=trim((string)($_POST['name']??''));
            if(!preg_match('/^[a-z0-9_]{2,50}$/',$slug)||$name===''||mb_strlen($name)>120)throw new InvalidArgumentException('Укажите название и латинский код.');
            q($db,'INSERT INTO pv_suppliers(slug,name) VALUES (?,?)',[$slug,$name]);flash('Поставщик создан.');return '?page=suppliers&supplier='.$db->lastInsertId();
        case 'supplier':
            $id=postInt('supplier');$name=trim((string)$_POST['name']);$email=trim((string)$_POST['email']);
            if($name===''||mb_strlen($name)>120||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)))throw new InvalidArgumentException('Проверьте реквизиты поставщика.');
            $days=optnum($_POST['analysis_days']??'',365);if($days!==null&&($days<14||$days!=floor($days)))throw new InvalidArgumentException('Период анализа от 14 до 365 полных дней.');
            q($db,'UPDATE pv_suppliers SET name=?,email=?,order_type=?,buffer_kind=?,enabled=?,analysis_days=?,safety_days=?,suspicious_policy=? WHERE id=?',
                [$name,$email,enumval($_POST['order_type'],['shop','total']),enumval($_POST['buffer_kind'],['min','category']),isset($_POST['enabled'])?1:0,$days,optnum($_POST['safety_days']??'',30),enumval($_POST['policy'],['review','normal','zero']),$id]);
            flash('Поставщик сохранен.');return '?page=suppliers&supplier='.$id;
        case 'routes':
            $sid=postInt('supplier');$rows=(array)($_POST['routes']??[]);
            tx($db,function()use($db,$sid,$rows){
                foreach(routes($db,$sid) as $r){
                    $id=(int)$r['shop_id'];$v=$rows[$id]??null;if(!$v||!is_array($v))continue;
                    $mask=0;foreach((array)($v['days']??[]) as $d)$mask|=1<<(int)safeNumber($d,0,6);
                    $time=(string)($v['time']??'');if(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$time))throw new InvalidArgumentException('Неверное время.');
                    $mode=enumval($v['mode']??'', ['manual','review','auto']);
                    if($mode!=='manual'&&$mask===0)throw new InvalidArgumentException('Для авто/полуавто укажите хотя бы один день.');
                    q($db,'INSERT INTO pv_routes(supplier_id,shop_id,days_mask,order_time,lead_days,fallback_days,mode,enabled,category_1_days,category_2_days,category_3_days,category_4_days) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
                        ON DUPLICATE KEY UPDATE days_mask=VALUES(days_mask),order_time=VALUES(order_time),lead_days=VALUES(lead_days),
                        fallback_days=VALUES(fallback_days),mode=VALUES(mode),enabled=VALUES(enabled),category_1_days=VALUES(category_1_days),category_2_days=VALUES(category_2_days),category_3_days=VALUES(category_3_days),category_4_days=VALUES(category_4_days)',
                        [$sid,$id,$mask,$time.':00',(int)safeNumber($v['lead']??null,0,30),(int)safeNumber($v['fallback']??null,1,90),$mode,isset($v['enabled'])?1:0,...array_map(fn($i)=>(int)safeNumber($v['cat'.$i]??$r['category_'.$i.'_days'],1,90),[1,2,3,4])]);
                }
            });
            flash('Расписание сохранено.');return '?page=suppliers&supplier='.$sid;
        case 'product':
            $sid=postInt('supplier');$pid=postInt('product');$shop=postInt('shop');
            $p=one($db,'SELECT p.id FROM pv_products p JOIN pv_supplier_products sp ON sp.product_id=p.id WHERE p.id=? AND sp.supplier_id=?',[$pid,$sid]);
            if(!$p)throw new RuntimeException('Товар отсутствует у поставщика.');
            $pack=optnum($_POST['pack']??'');if($pack!==null&&$pack<=0)throw new InvalidArgumentException('Кратность должна быть положительной.');
            $orderName=trim((string)($_POST['order_name']??''));
            if(mb_strlen($orderName)>255)throw new InvalidArgumentException('Название слишком длинное.');
            tx($db,function()use($db,$sid,$pid,$shop,$pack,$orderName){
                q($db,'UPDATE pv_supplier_products SET pack=?,order_name=?,order_unit=?,enabled=? WHERE supplier_id=? AND product_id=?',[$pack,$orderName,enumval($_POST['order_unit'],['base','pack']),isset($_POST['supplier_enabled'])?1:0,$sid,$pid]);
                q($db,'UPDATE pv_products SET unit=?,unit_confirmed=1 WHERE id=?',[enumval($_POST['unit'],['шт','л','кг']),$pid]);
                q($db,'INSERT INTO pv_product_shop(product_id,shop_id,enabled,legacy_buffer,min_qty,max_order) VALUES (?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),legacy_buffer=VALUES(legacy_buffer),min_qty=VALUES(min_qty),max_order=VALUES(max_order)',
                    [$pid,$shop,isset($_POST['enabled'])?1:0,optnum($_POST['buffer']??''),optnum($_POST['min_qty']??''),optnum($_POST['max_order']??'')]);
            });
            flash('Настройки товара сохранены.');return '?page=products&supplier='.$sid.'&shop='.$shop.'&q='.rawurlencode((string)($_POST['q']??''));
        case 'blackout':
            $a=isoDate((string)$_POST['from']);$b=isoDate((string)$_POST['to']);
            if($a>$b)throw new InvalidArgumentException('Период указан неверно.');
            $shop=postInt('shop',0);$sid=postInt('supplier');
            q($db,'INSERT INTO pv_blackouts(supplier_id,shop_id,date_from,date_to,label) VALUES (?,?,?,?,?)',[$sid,$shop?:null,$a,$b,mb_substr(trim((string)$_POST['label']),0,200)]);
            flash('Выходные поставщика сохранены.');return '?page=calendar';
        case 'blackout_delete':
            q($db,'DELETE FROM pv_blackouts WHERE id=?',[postInt('id')]);flash('Период удален.');return '?page=calendar';
        case 'event':
            $a=isoDate((string)$_POST['from']);$b=isoDate((string)$_POST['to']);$label=trim((string)$_POST['label']);
            if($a>$b||$label==='')throw new InvalidArgumentException('Укажите название и период.');
            q($db,'INSERT INTO pv_events(label,date_from,date_to,category,factor) VALUES (?,?,?,?,?)',
                [mb_substr($label,0,160),$a,$b,mb_substr(trim((string)$_POST['category']),0,100),safeNumber($_POST['factor']??null,.1,4)]);
            flash('Событие сохранено.');return '?page=calendar';
        case 'event_delete':
            q($db,'DELETE FROM pv_events WHERE id=?',[postInt('id')]);flash('Событие удалено.');return '?page=calendar';
        case 'weather':
            $f=upload('csv');if(filesize($f['tmp_name'])>1024*1024)throw new RuntimeException('CSV превышает 1 МБ.');
            flash('Загружено дней погоды: '.importWeatherCsv($db,$f['tmp_name']));return '?page=weather';
        case 'settings':
            $values=['auto_send'=>isset($_POST['auto_send'])?'1':'0','weather_enabled'=>isset($_POST['weather_enabled'])?'1':'0',
                'analysis_days'=>(string)postInt('analysis_days',14,365),'fresh_hours'=>(string)postInt('fresh_hours',1,72),
                'absence_threshold'=>(string)safeNumber($_POST['absence_threshold']??null,.001,.20),
                'safety_days'=>(string)safeNumber($_POST['safety_days']??null,0,30)];
            tx($db,function()use($db,$values){foreach($values as $k=>$v)q($db,'INSERT INTO pv_settings(name,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',[$k,$v]);});
            logEvent($db,'settings','Настройки изменены; автоматическая отправка: '.$values['auto_send']);
            flash('Настройки сохранены.');return '?page=settings';
        default:throw new RuntimeException('Неизвестное действие.');
    }
}
