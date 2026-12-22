<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
try {
    cfg(); $pdo=db();
    foreach(explode(';',file_get_contents(__DIR__.'/../sql/schema.sql')) as $sql) if(trim($sql)!=='') $pdo->exec($sql);
    echo "Schema installed. Check configuration and import buffers.\n";
} catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
