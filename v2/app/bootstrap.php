<?php
declare(strict_types=1);
function cfg(): array {
    static $c;
    if ($c !== null) return $c;
    $path = getenv('PIVLAND_ORDERS_CONFIG') ?: dirname(__DIR__).'/config.php';
    if (!is_file($path)) throw new RuntimeException('Настройте config.php вне public.');
    $c = require $path;
    date_default_timezone_set($c['timezone'] ?? 'Europe/Moscow');
    return $c;
}
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $c=cfg();
    $pdo=new PDO($c['dsn'],$c['db_user'],$c['db_password'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false
    ]);
    return $pdo;
}
function q(PDO $db,string $sql,array $args=[]): PDOStatement {
    $s=$db->prepare($sql);$s->execute($args);return $s;
}
function all(PDO $db,string $sql,array $args=[]): array {return q($db,$sql,$args)->fetchAll();}
function one(PDO $db,string $sql,array $args=[]): ?array {return q($db,$sql,$args)->fetch()?:null;}
function setting(PDO $db,string $key,string $default=''): string {return (string)(one($db,'SELECT value FROM pv_settings WHERE name=?',[$key])['value']??$default);}
function logEvent(PDO $db,string $event,string $message): void {q($db,'INSERT INTO pv_log(created_at,event,message) VALUES (?,?,?)',[now(),$event,$message]);}
function now(): string {return date('Y-m-d H:i:s');}
function isoDate(string $s): string {
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);
    if(!$d || $d->format('Y-m-d')!==$s) throw new InvalidArgumentException('Некорректная дата.');
    return $s;
}
function dateShift(string $date,int $days): string {return (new DateTimeImmutable($date))->modify(sprintf('%+d days',$days))->format('Y-m-d');}
function daysBetween(string $a,string $b): int {return (int)(new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->format('%r%a');}
function e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function qty(float $v): string {return rtrim(rtrim(number_format($v,3,'.',''),'0'),'.');}
function lock(PDO $db,string $key,callable $fn): mixed {
    $key='pivland2:'.substr(hash('sha256',$key),0,40);
    if((int)q($db,'SELECT GET_LOCK(?,5)',[$key])->fetchColumn()!==1) throw new RuntimeException('Операция уже выполняется. Повторите позже.');
    try{return $fn();}finally{q($db,'SELECT RELEASE_LOCK(?)',[$key]);}
}
function tx(PDO $db, callable $fn): mixed {
    $db->beginTransaction();
    try{$result=$fn();$db->commit();return $result;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function safeNumber(mixed $v,float $min,float $max): float {
    if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max) throw new InvalidArgumentException('Число вне допустимого диапазона.');
    return (float)$v;
}
