<?php
declare(strict_types=1);
require is_file(__DIR__.'/../app/auto-import.php')?__DIR__.'/../app/auto-import.php':__DIR__.'/../../../private/zakaz/app/auto-import.php';
header('Content-Type: application/json; charset=utf-8');
try{
    if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);throw new RuntimeException('POST required.');}
    $c=cfg();$expected=(string)($c['import_token']??'');
    if(strlen($expected)<32||!hash_equals($expected,(string)($_SERVER['HTTP_X_IMPORT_TOKEN']??''))){http_response_code(401);throw new RuntimeException('Unauthorized.');}
    $db=db();$f=$_FILES['xlsx']??null;
    if(!$f||!is_int($f['error'])||$f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']))throw new RuntimeException('Поле xlsx обязательно.');
    $metadata=null;
    if(isset($_POST['date_from'])||isset($_POST['date_to'])||isset($_POST['as_of'])){
        $metadata=[(string)($_POST['date_from']??''),(string)($_POST['date_to']??''),(string)($_POST['as_of']??'')];
    }
    $result=autoImportReport($db,$f['tmp_name'],$f['name'],$metadata,isset($_POST['supplier'])?(string)$_POST['supplier']:null);
    echo json_encode(['ok'=>true]+$result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){
    if(http_response_code()<400)http_response_code(400);
    $msg=$e instanceof PDOException?'Ошибка базы данных. Проверьте журнал хостинга.':$e->getMessage();
    error_log('Orders import: '.$msg);
    echo json_encode(['ok'=>false,'error'=>$msg],JSON_UNESCAPED_UNICODE);
}
