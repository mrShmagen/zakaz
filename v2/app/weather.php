<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
function putWeather(PDO $db,array $rows): int {
    return tx($db,function()use($db,$rows){
        $n=0;
        foreach($rows as $r){
            $day=isoDate((string)$r[0]);$temp=safeNumber($r[1],-60,65);$rain=safeNumber($r[2],0,500);$obs=(int)safeNumber($r[3],0,1);
            if($obs&&$day>=date('Y-m-d'))throw new InvalidArgumentException('Фактическая погода только за завершенные дни.');
            // Never replace a recorded observation with forecast data.
            q($db,'INSERT INTO pv_weather(day,temp_max,precip_mm,observed,updated_at) VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE temp_max=IF(observed>VALUES(observed),temp_max,VALUES(temp_max)),
                precip_mm=IF(observed>VALUES(observed),precip_mm,VALUES(precip_mm)),
                updated_at=IF(observed>VALUES(observed),updated_at,VALUES(updated_at)),observed=GREATEST(observed,VALUES(observed))',
                [$day,$temp,$rain,$obs,now()]);$n++;
        }
        logEvent($db,'weather',"Сохранено $n дней погоды.");return $n;
    });
}
function importWeatherCsv(PDO $db,string $path): int {
    $f=fopen($path,'rb');if(!$f)throw new RuntimeException('Не прочитать CSV.');
    $rows=[];
    try{
        $header=fgetcsv($f,0,';', '"', '\\');
        if($header)$header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);
        if($header!==['date','temp_max','precip_mm','observed'])throw new RuntimeException('Заголовок: date;temp_max;precip_mm;observed');
        while(($r=fgetcsv($f,0,';', '"', '\\'))!==false){
            if($r===[null])continue;
            if(count($r)!==4||count($rows)>4000)throw new RuntimeException('Неверные строки CSV.');
            $r[1]=str_replace(',','.',$r[1]);$r[2]=str_replace(',','.',$r[2]);$rows[]=$r;
        }
    }finally{fclose($f);}
    return putWeather($db,$rows);
}
