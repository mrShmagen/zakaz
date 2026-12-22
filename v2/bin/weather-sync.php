<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/weather.php';
// Optional licensed HTTPS CSV feed. The URL is provided by the operator outside the web root.
try{
    $c=cfg();$url=$c['weather_csv_url']??'';
    if(!$url)throw new RuntimeException('Configure weather_csv_url (licensed provider/own gateway).');
    if(!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https'||!function_exists('curl_init'))throw new RuntimeException('HTTPS and PHP cURL required.');
    $file=tempnam(sys_get_temp_dir(),'orders-wx-');
    try{
        $h=fopen($file,'wb');$ch=curl_init($url);$size=0;
        curl_setopt_array($ch,[CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>30,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_FAILONERROR=>true,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>function($ch,$data)use($h,&$size){$n=strlen($data);$size+=$n;return $size>1048576?0:fwrite($h,$data);}]);
        $ok=curl_exec($ch);curl_close($ch);fclose($h);
        if(!$ok)throw new RuntimeException('Weather feed unavailable.');
        echo importWeatherCsv(db(),$file)." days updated.\n";
    }finally{unlink($file);}
}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
