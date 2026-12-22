<?php
declare(strict_types=1);
require __DIR__.'/../app/import.php';
header('Content-Type: application/json; charset=utf-8');
try{
    if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);throw new RuntimeException('POST required.');}
    $c=cfg();$expected=(string)($c['import_token']??'');
    if(strlen($expected)<32||!hash_equals($expected,(string)($_SERVER['HTTP_X_IMPORT_TOKEN']??''))){http_response_code(401);throw new RuntimeException('Unauthorized.');}
    $db=db();$s=one($db,'SELECT id FROM pv_suppliers WHERE slug=? AND enabled=1',[(string)($_POST['supplier']??'')]);
    if(!$s)throw new RuntimeException('Неизвестный поставщик.');
    $f=$_FILES['xlsx']??null;
    if(!$f||!is_int($f['error'])||$f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']))throw new RuntimeException('Поле xlsx обязательно.');
    $result=importReport($db,(int)$s['id'],$f['tmp_name'],$f['name'],(string)($_POST['date_from']??''),(string)($_POST['date_to']??''),(string)($_POST['as_of']??''));
    echo json_encode(['ok'=>true]+$result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){
    if(http_response_code()<400)http_response_code(400);
    $msg=$e instanceof PDOException?'Ошибка базы данных. Проверьте журнал хостинга.':$e->getMessage();
    error_log('Orders import: '.$msg);
    echo json_encode(['ok'=>false,'error'=>$msg],JSON_UNESCAPED_UNICODE);
}
