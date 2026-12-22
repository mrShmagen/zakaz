<?
session_start();
    if(getenv('REMOTE_ADDR') == "195.93.160.17" OR strpos($_SERVER['REMOTE_ADDR'], '178.219.') === 0){
	if (isset($_SESSION['global_test'])) {
		$global_test = $_SESSION['global_test'];
	} else {
		echo "Данные не переданы";
	}
?>
<html>
<head>
<meta charset="UTF-8">
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
function copy(that){
var inp =document.createElement('input');
document.body.appendChild(inp)
inp.value =that.textContent
inp.select();
document.execCommand('copy',false);
inp.remove();
}
</script>
</head>
<body>
<?
error_reporting(E_ERROR);
require_once 'Classes/PHPExcel.php';
//require_once 'functions.php';



mysql_connect('');
mysql_select_db('u1677858_kod');
mysql_query("SET NAMES utf8");




if($_GET["data"] == NULL){
	$dateG = date('Y-m-d', strtotime('-14 day'));
    if($_GET[diler] == "brovar") {
        if(date( 'N' ) == "1"){
            $date_razliv_end = date('Y-m-d', strtotime($_GET["data_razliv"] . '-7 day'));
            $dateG = date('Y-m-d', strtotime('-7 day'));
        }elseif(date( 'N' ) == "5"){
			$dateG = date('Y-m-d', strtotime('-7 day'));
        }
        $postavshik = "Крымский Барс";
    }//12
    
    if($_GET[diler] == "aprel") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Апрель";}//14
    if($_GET[diler] == "baranov") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Баранов";}//14
    if($_GET[diler] == "dakort") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Дакорт";}//14
    if($_GET[diler] == "dakort_pivo") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Дакорт";}//14
    if($_GET[diler] == "investtorg") {$dateG = date('Y-m-d', strtotime('-9 day'));$postavshik = "ИнвестТорг";}//14
    if($_GET[diler] == "kamelot") {$dateG = date('Y-m-d', strtotime('-12 day'));$postavshik = "Камелот";}//14
    if($_GET[diler] == "korona") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Корона";}//14
    if($_GET[diler] == "kyndys") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Кундус";}//14
    if($_GET[diler] == "metro") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Метро";}//14
    if($_GET[diler] == "mysaev") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Мусаев";}//14
    if($_GET[diler] == "onishenko") {$dateG = date('Y-m-d', strtotime('-20 day'));$postavshik = "Онищенко";}//20
    if($_GET[diler] == "partner") {$dateG = date('Y-m-d', strtotime('-9 day'));$postavshik = "Партнер";}//9
    if($_GET[diler] == "pioner") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Пионер";}//14
    if($_GET[diler] == "ryslana") {$dateG = date('Y-m-d', strtotime('-12 day'));$postavshik = "Руслана";}//12
    if($_GET[diler] == "satyrn") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Сатурн";}//14
    if($_GET[diler] == "sapfir") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Сапфир";}//14
    if($_GET[diler] == "santalov") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Санталов";}//14
    if($_GET[diler] == "siplus") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Си Плюс";}//14
    if($_GET[diler] == "fedorov") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Федоров";}//14
    if($_GET[diler] == "fenixug") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Феникс Юг";}//14
    if($_GET[diler] == "ug_opt") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Юг Опт";}//12
    if($_GET[diler] == "ug_servis") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Юг Сервис";}//14
    if($_GET[diler] == "ug_treid") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Юг Трейд";}//14
    if($_GET[diler] == "mgo") {$dateG = date('Y-m-d', strtotime('-10 day'));$postavshik = "Электронки";}//14
    if($_GET[diler] == "kryatchenko") {$dateG = date('Y-m-d', strtotime('-8 day'));$postavshik = "Крятченко";}//8
    }else{
	$dateG = $_GET["data"];
}
// Задаем начальную дату
$startDate = new DateTime($dateG);
// Получаем текущую дату
$endDate = new DateTime();

// Вычисляем разницу между датами
$interval = $startDate->diff($endDate);

// Получаем количество дней
$days = $interval->days;

if($_GET["data_razliv"]){
	//$date_razliv_start = date('Y-m-d');
	$date_razliv_end = date('Y-m-d', strtotime($_GET["data_razliv"] . '-7 day'));
}

if($postavshik == "Партнер") $dateGM = date('Y-m-d', strtotime('-20 day'));
else $dateGM = date('Y-m-d', strtotime('-30 day'));
$dateG2M = date('Y-m-d', strtotime('-60 day'));
$dateG3M = date('Y-m-d', strtotime('-90 day'));

date("d.m.Y",strtotime($dateG));

$s = mysql_query("select * FROM item_shop ORDER BY shops");
while($row = mysql_fetch_row($s))
{
    $shops[] = $row[1];
}

if($_GET[shop] == "Гурзуфская") $adres = "Гурзуфская 1";
if($_GET[shop] == "Киевская") $adres = "Киевская 101";
if($_GET[shop] == "Астраханская") $adres = "Астраханская 51";
if($_GET[shop] == "Богдановка") $adres = "Богдановка, Евпаторийская 73А/1";
if($_GET[shop] == "Заречное") $adres = "Заречное, Просторная 24";
if($_GET[shop] == "ГРЭС") $adres = "ГРЭС, Парковая 1, к.2";
if($_GET[shop] == "Никанорова") $adres = "Никанорова 1";

$shop_org = "<strong style='color:red'>Глушенков Д.В.</strong>";
?>
<form>
<table id="myTable" border=1 style="font-family:calibri;">
	<tr>
		<td>
		</td>
		<th style="height:40px;padding-left:10px;padding-right:10px;"><?=$postavshik;?> -> ИП <?=$shop_org?> Пивляндия, <?=$adres?></th>
		<?
			$excel_postavshik = $postavshik." -> ИП Глушенков Д.В. Пивляндия, ".$adres;
		?>
		<th style="padding-left:10px;padding-right:10px;">Количество, шт</th>
		<th style="padding-left:10px;padding-right:10px;">Продажи за <?=$days;?> дней</th>
		<th style="padding-left:10px;padding-right:10px;">Остаток</th>
		<th style="padding-left:10px;padding-right:10px;">Категория?</th>
	</tr>
	<!--th>Продажи</th>
	<th>Заказ, уп/кег</th-->
<?
foreach ($global_test as $item) {
    if (isset($item['name'])) {
		if($_GET[diler] == "brovar") {
			$sql = mysql_query("select id FROM item_shop WHERE shops='$_GET[shop]'");
			$shop_ = mysql_fetch_row($sql);
			$shop_b = "shop_".$shop_[0];
			if($_GET[shop] == "Астраханская" OR $_GET[shop] == "ГРЭС"){
				if($byfer["$shop_b"] == 1) $dateG = date('Y-m-d', strtotime('-14 day'));
				elseif($byfer["$shop_b"] == 2) $dateG = date('Y-m-d', strtotime('-10 day'));
				elseif($byfer["$shop_b"] == 3) $dateG = date('Y-m-d', strtotime('-7 day'));
				elseif($byfer["$shop_b"] == 4) $dateG = date('Y-m-d', strtotime('-5 day'));
				else $dateG = date('Y-m-d', strtotime('-7 day'));
				//}elseif($_GET[shop] == "Киевская" OR $_GET[shop] == "Никанорова"){
			}elseif($_GET[shop] == "Киевская"){
				if($byfer["$shop_b"] == 1) $dateG = date('Y-m-d', strtotime('-10 day'));
				elseif($byfer["$shop_b"] == 2) $dateG = date('Y-m-d', strtotime('-8 day'));
				elseif($byfer["$shop_b"] == 3) $dateG = date('Y-m-d', strtotime('-7 day'));
				elseif($byfer["$shop_b"] == 4) $dateG = date('Y-m-d', strtotime('-5 day'));
				else $dateG = date('Y-m-d', strtotime('-7 day'));
			}else{
				if($byfer["$shop_b"] == 1) $dateG = date('Y-m-d', strtotime('-8 day'));
				elseif($byfer["$shop_b"] == 2) $dateG = date('Y-m-d', strtotime('-7 day'));
				elseif($byfer["$shop_b"] == 3) $dateG = date('Y-m-d', strtotime('-6 day'));
				elseif($byfer["$shop_b"] == 4) $dateG = date('Y-m-d', strtotime('-5 day'));
				else $dateG = date('Y-m-d', strtotime('-7 day'));
			}
        $postavshik = "Крымский Барс";
		}
		
			// Находим самую раннюю дату продажи
			$prodazFirst = min(array_keys($item[$_GET[shop]]['Продажа']));
			
			$today = new DateTime();
			$date14 = (new DateTime())->modify($dateG);
			$dateM = (new DateTime())->modify('-1 month');
			$date2M = (new DateTime())->modify('-2 months');
			$date3M = (new DateTime())->modify('-3 months');
			$dateV = (new DateTime())->modify($prodazFirst);
			unset($prodaz, $prodazM, $prodaz2M, $prodaz3M, $prodazV, $sred, $sredM, $sred2M, $sred3M, $sredV);
			
			foreach ($item[$_GET[shop]]['Продажа'] as $date => $quantity) {
				$saleDate = new DateTime($date);
				if ($saleDate >= $date14 && $saleDate <= $today) {
					$prodaz += $quantity;
					$sred += 1;
				}
				if ($saleDate >= $dateM && $saleDate <= $today) {
					$prodazM += $quantity;
					$sredM += 1;
				}
				if ($saleDate >= $date2M && $saleDate <= $today) {
					$prodaz2M += $quantity;
					$sred2M += 1;
				}
				if ($saleDate >= $date3M && $saleDate <= $today) {
					$prodaz3M += $quantity;
					$sred3M += 1;
				}
				if ($saleDate >= $dateV && $saleDate <= $today) {
					$prodazV += $quantity;
					$sredV += 1;
				}
			}
		
	
	if($item['name'] == "Хугарден н/ф Бельгия 4,9% / 12%") $name_tovar = "Хугарден КЕГ";
	elseif($item['name'] == "Стелла Артуа светлое 5% / 12%") $name_tovar = "Стелла КЕГ";
	else $name_tovar = $item['name'];
	
	if($item[$_GET[shop]][ostatok] < 1){
	    $vivod0 = "<td align=center>Ноль</td>";
	}else{
	    $vivod0 = "<td align=center>".$item[$_GET[shop]][ostatok]."</td>";
	}
	
		$fp = strtotime(date('d.m.Y')) - strtotime($prodazFirst);
		if($prodazV != 0 AND $prodazV / round($fp/86400, 0)*30 >= $item[byfer][kratnost]/4) {
			$predloz = "<td align=center>".ceil($prodazV / round($fp/86400, 0)*7)."</td>";
		}elseif($prodazV != 0 AND $prodazV / round($fp/86400, 0)*30 < $item[byfer][kratnost]/4){
			$predloz = "<td align=center>ВЫВОД</td>";
		}else{
			$predloz = "<td align=center>см. главный код</td>";
		}
			$vivod = $prodaz3M / 90;
			
			$sql = mysql_query("select id FROM item_shop WHERE shops='$_GET[shop]'");
			$shop_ = mysql_fetch_row($sql);
			$shop_b = "shop_".$shop_[0];
			
			if($vivod < 0.07 AND $item[byfer]["$shop_b"] > 2) $byfer_shop = ceil($item[byfer]["$shop_b"]/2);
			else $byfer_shop = $item[byfer]["$shop_b"];
/////////////////////////////////////////////////////////////////////////////////////////////////////
			//Логика заявки Бровар
			if($postavshik == "Крымский Барс"){
			    if($item[byfer]["$shop_b"] != 0){
            		if($prodaz-$item[$_GET[shop]][ostatok] > 0){ // Если остаток меньше буфера или Продажи больше 0
                		if($item[$_GET[shop]][ostatok] <= -5) {
    					
						$to = "antoalen@yandex.ru, dir.pivland@yandex.ru"; // Адрес получателя
    					$subject = "Отрицательный остаток! ".$item[$_GET[shop]][ostatok]." - ".$name_tovar; // Тема письма
						$message = "Внимание: Остаток. ".$name_tovar." на магазине ".$_GET[shop]; // Содержимое письма
    					$headers = "From: info@pivland.ru\r\n"; // Отправитель (замените на ваш адрес)
    					// Отправка письма
						mail($to, $subject, $message, $headers);
    					/*if() {
    						echo "Письмо успешно отправлено!";
    					} else {
    						echo "Ошибка при отправке письма.";
    					}*/
    					continue;
						}
            			if($prodaz-$item[$_GET[shop]][ostatok] <= 0) $zakaz = $item[byfer][kratnost];
            			else $zakaz = ceil(($prodaz-$item[$_GET[shop]][ostatok])/$item[byfer][kratnost]) * $item[byfer][kratnost];
            			?>
            				<tr><td><?=preg_replace("/\([^)]+\)/","",$name_tovar);?><th><? 
            				    echo $zakaz;
            			?></th>
            			<!--td><?=$prodaz;?></td-->
            			<?/*
            			echo $vivod0;
            			echo $predloz;*/
            			$predloz = NULL;
            			$vivod0 = NULL;
        		    }
			    }
////////////////////////////////////////////
			}elseif(substr($row[1], -11) != "ВЫВОД)"){
			if($item[byfer]["$shop_b"] != 0){
	if($prodazM <= $prodaz*2){ // Если продажи за месяц меньше или равны
		if($item[$_GET[shop]][ostatok] < $byfer_shop OR $prodaz-$item[$_GET[shop]][ostatok] > 0){ // Если остаток меньше буфера или Продажи больше 0
			if($prodaz-$item[$_GET[shop]][ostatok] <= 0) $zakaz = ceil($item[byfer]["$shop_b"]/10)*$item[byfer][kratnost];
			else $zakaz = ceil(($prodaz-$item[$_GET[shop]][ostatok])/$item[byfer][kratnost]) * $item[byfer][kratnost];
			?>
				<tr>
					<td onclick="this.querySelector('input[type=checkbox]').click()" 
						style="cursor: pointer; padding: 7px;">
					  <input type="checkbox" name="row1" id="row1" checked 
							 style="pointer-events: none; margin: 0;">
					</td>
				<td><?=preg_replace("/\([^)]+\)/","",$name_tovar);?></td><th style="text-align: center;"><? 
					if($name_tovar == "Хугарден КЕГ" OR $name_tovar == "Стелла КЕГ"){
						$zakazz = $zakaz/20;
						echo "<input onclick='this.select()' type=text value=$zakazz min=0 style='display: block; margin: 0 auto; text-align: center; width: 70px;'>";
					}else {
						echo "<input onclick='this.select()' type=text value=$zakaz min=0 style='display: block; margin: 0 auto; text-align: center; width: 70px;'>";
					}
			?></th>
			<td align="center"><?=$prodaz;?></td>
			<?
			echo $vivod0;
			echo $predloz;
			$predloz = NULL;
			$vivod0 = NULL;
		}
	}elseif($prodazM > $prodaz*2 AND $prodazM/2-$item[$_GET[shop]][ostatok] >= 0){
		if($item[$_GET[shop]][ostatok] < $byfer_shop OR $prodazM/2-$item[$_GET[shop]][ostatok] > 0){ // Если остаток меньше буфера или Продажи больше 0
			if($prodazM/2-$item[$_GET[shop]][ostatok] <= 0) $zakaz = $item[byfer][kratnost];
			else $zakaz = ceil(($prodazM/2-$item[$_GET[shop]][ostatok])/$item[byfer][kratnost]) * $item[byfer][kratnost];
			?>
				<tr>
					<td onclick="this.querySelector('input[type=checkbox]').click()" 
						style="cursor: pointer; padding: 7px;">
					  <input type="checkbox" name="row1" id="row1" checked 
							 style="pointer-events: none; margin: 0;">
					</td>
				<td><?=preg_replace("/\([^)]+\)/","",$name_tovar);?></td><th style="text-align: center;"><? 
					if($name_tovar == "Хугарден КЕГ" OR $name_tovar == "Стелла КЕГ"){
						$zakazz = $zakaz/20;
						echo "<input onclick='this.select()' type=text value=$zakazz min=0 style='display: block; margin: 0 auto; text-align: center; width: 70px;'>";
					}else {
						echo "<input onclick='this.select()' type=text value=$zakaz min=0 style='display: block; margin: 0 auto; text-align: center; width: 70px;'>";
					}
			?></th>
			<td align="center"><?=$prodaz;?></td>
			<?
			echo $vivod0;
			echo $predloz;
			$predloz = NULL;
			$vivod0 = NULL;
		}
	}elseif($item[$_GET[shop]][ostatok] < $item[byfer]["$shop_b"]){
		$zakaz = $item[byfer][kratnost];
		?>
				<tr>
					<td onclick="this.querySelector('input[type=checkbox]').click()" 
						style="cursor: pointer; padding: 7px;">
					  <input type="checkbox" name="row1" id="row1" checked 
							 style="pointer-events: none; margin: 0;">
					</td>
				<td><?=preg_replace("/\([^)]+\)/","",$name_tovar);?></td><th style="text-align: center;"><? 
					if($name_tovar == "Хугарден КЕГ" OR $name_tovar == "Стелла КЕГ"){
						$zakazz = $zakaz/20;
						echo "<input onclick='this.select()' type=text value=$zakazz min=0 style='display: block; margin: 0 auto; text-align: center; width: 70px;'>";
					}else {
						echo "<input onclick='this.select()' type=text value=$zakaz min=0 style='display: block; margin: 0 auto; text-align: center; width: 70px;'>";
					}
			?></th>
			<td align="center"><?=$prodaz;?></td>
			<?
			echo $vivod0;
			echo $predloz;
			$predloz = NULL;
			$vivod0 = NULL;
	}
	$vivod0 = NULL;
	$predloz = NULL;
	
			}
			}
	}

/////////////////////////////////////////////////////////////////////////////////////////////////////

if($item['kod'] == 'PM-00000190') $name_tovar = 'Баланс Белого';
if($item['kod'] == 'П1-00000003') $name_tovar = 'Как раньше фильтр светлое';
if($item['kod'] == 'П3-00000010') $name_tovar = 'Как раньше фильтр светлое';
if($item['kod'] == 'ПД-00001723') $name_tovar = 'Как раньше фильтр н/ф';
if($item['kod'] == 'ПМ-00000152') $name_tovar = 'Милл Фауз Жигулевское';
if($item['kod'] == 'PI-00000182') $name_tovar = 'Балтика Крон Бланш Бир';

if($zakaz) $body[] = array(preg_replace("/\([^)]+\)/","",$name_tovar) => $zakaz);
			$zakaz = NULL;
			$sred = NULL;
			$sredM = NULL;
			$sred2M = NULL;
			$sred3M = NULL;
			$sredV = NULL;
			$koef2 = NULL;
			$zakazK = NULL;
			$ostatok = NULL;
			$vivod0 = NULL;
			$name_tovar = NULL;
			
}

	$to = "antoalen@yandex.ru, dir.pivland@yandex.ru"; // Адрес получателя


// Текст письма
	for($i=0;$i<count($body);$i++){
	    foreach($body[$i] as $key=>$kol){
		$mess_body[$i] = "<tr><td>".$key."</td><td align=center><b>".$kol."</b></td></tr>";
	    }
	}

$message = '
<html>
<body>
  <table border=1 style="font-family:calibri;">
	<th style="height:40px;padding-left:10px;padding-right:10px;">'.$postavshik.' -> ИП Глушенков Д.В.	Пивляндия, <br /><strong style=color:red>'.$adres.'</strong></th>
	<th style="padding-left:10px;padding-right:10px;">Количество<br />шт/л</th>'.$mess_body[0].
	$mess_body[1].
	$mess_body[2].
	$mess_body[3].
	$mess_body[4].
	$mess_body[5].
	$mess_body[6].
	$mess_body[7].
	$mess_body[8].
	$mess_body[9].
	$mess_body[10].
	$mess_body[11].
	$mess_body[12].
	$mess_body[13].
	$mess_body[14].
	$mess_body[15].
	$mess_body[16].
	$mess_body[17].
	$mess_body[18].
	$mess_body[19].
	$mess_body[20].
	$mess_body[21].
	$mess_body[22].
	$mess_body[23].
	$mess_body[24].
	$mess_body[25].
	$mess_body[26].
	$mess_body[27].
	$mess_body[28].
	$mess_body[29].
	$mess_body[30].
	$mess_body[31].
	$mess_body[32].
	$mess_body[33].
	$mess_body[34].
	$mess_body[35].
	$mess_body[36].
	$mess_body[37].
	$mess_body[38].
	$mess_body[39].
	$mess_body[40].
	$mess_body[41].
	$mess_body[42].
	$mess_body[43].
	$mess_body[44].
	$mess_body[45].
	$mess_body[46].
	$mess_body[47].
	$mess_body[48].
	$mess_body[49].
	$mess_body[50].'
  </table>
</body>
</html>
';

// Для отправки HTML-письма должен быть установлен заголовок Content-type
$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-type: text/html; charset=utf8\r\n";

// Дополнительные заголовки
$headers .= "From: Pivland <info@r.pivland.ru>";

// Тема письма
$subject = "=?utf-8?B?".base64_encode('Заявка '.$adres)."?=";
//mail($to, $subject, $message, $headers);
/* Отправляем
if(mail($to, $subject, $message, $headers)) {
    						echo "Письмо успешно отправлено!";
    					} else {
    						echo "Ошибка при отправке письма.";
    					}
    					*/
?>
	</table>
</form>
	<br />
	<br />
	<!--
    const dilerName = "<?php echo $postavshik; ?>";
    const shop = "<?php echo $adres; ?>";
    const fileName = "Заявка " + dilerName + " " + dateString + " " + shop;
	-->
	
<button onclick="saveHighQualityPDF()">Сохранить в HQ PDF</button>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>
// Поддержка кириллицы
pdf.addFont('https://fonts.gstatic.com/s/roboto/v20/KFOmCnqEu92Fr1Mu4mxK.woff', 'Roboto', 'normal');
pdf.setFont('Roboto');
function addNewRow() {
  const table = document.querySelector("#myTable");
  const newRow = document.createElement('tr');
  
  // Создаем новую строку с чекбоксом в начале и двумя колонками для ввода
  newRow.innerHTML = `
    <td><input type="checkbox" checked></td>
    <td><input type="text" style="width:100%; padding:5px; box-sizing:border-box;"></td>
    <td><input type="text" style="width:100%; padding:5px; box-sizing:border-box;"></td>
  `;
  
  // Добавляем строку после последней существующей строки
  table.appendChild(newRow);
}
function saveHighQualityPDF() {
  // Создаем временный контейнер
  const tempDiv = document.createElement('div');
  tempDiv.style.position = 'absolute';
  tempDiv.style.left = '-9999px';
  document.body.appendChild(tempDiv);

  // Создаем новую таблицу для PDF
  const newTable = document.createElement('table');
  newTable.setAttribute('border', '1');
  newTable.style.fontFamily = 'calibri';
  
  // Копируем заголовок
  const originalTable = document.querySelector("#myTable");
  const headerRow = originalTable.querySelector('tr:first-child');
  const newHeader = document.createElement('tr');
  
  newHeader.innerHTML = `
    <th style="height:40px;padding-left:10px;padding-right:10px;">
      ${headerRow.children[1].textContent.replace("Глушенков Д.В.", "<span style='color:red; font-weight:bold;'>Глушенков Д.В.</span>")}
    </th>
    <th style="padding-left:10px;padding-right:10px;text-align:center;">
      ${headerRow.children[2].textContent}
    </th>
  `;
  newTable.appendChild(newHeader);

  // Обрабатываем строки данных
  const dataRows = originalTable.querySelectorAll('tr:not(:first-child)');
  dataRows.forEach(row => {
    const checkbox = row.querySelector('input[type="checkbox"]');
    if (checkbox && checkbox.checked) {
      const newRow = document.createElement('tr');
      
      const firstColumn = row.children[1].querySelector('input[type="text"]') 
                          ? row.children[1].querySelector('input[type="text"]').value 
                          : row.children[1].textContent;
      
      const secondColumn = row.children[2].querySelector('input[type="text"]') 
                           ? row.children[2].querySelector('input[type="text"]').value 
                           : row.children[2].textContent;
      
      newRow.innerHTML = `
        <td style="padding-left:10px;padding-right:10px;">
          ${firstColumn.replace("Глушенков Д.В.", "<span style='color:red; font-weight:bold;'>Глушенков Д.В.</span>")}
        </td>
        <td style="padding-left:10px;padding-right:10px;text-align:center;font-weight:bold;">
          ${secondColumn}
        </td>
      `;
      newTable.appendChild(newRow);
    }
  });

  // Добавляем таблицу в документ
  tempDiv.appendChild(newTable);

  const { jsPDF } = window.jspdf;
  const pdf = new jsPDF({
    orientation: 'portrait',
    unit: 'mm',
    format: 'a4'
  });

  const pageHeight = pdf.internal.pageSize.height - 20;
  let position = 10;
  const imgWidth = 190;
  let remainingTable = newTable.cloneNode(true);

  const today = new Date();
  const dateString = today.getFullYear() + '.' + 
                    String(today.getMonth() + 1).padStart(2, '0') + '.' + 
                    String(today.getDate()).padStart(2, '0');
  const dilerName = "<?php echo $postavshik; ?>";
  const shop = "<?php echo $adres; ?>";
  const fileName = "Заявка " + dilerName + " " + dateString + " " + shop;

  // Функция для добавления подписи "Продолжение..."
	const addContinueText = (pdf, position) => {
	  pdf.setFontSize(15);
	  pdf.setTextColor(150, 0, 0);
	  pdf.text("↓ Prodolzenie na sledyuschem liste...", 70, position + 5, { align: 'center' });
	  pdf.setTextColor(0, 0, 0);
	};

  const processTablePart = (tablePart, isLastPart) => {
    return new Promise((resolve) => {
      const tempPartDiv = document.createElement('div');
      tempPartDiv.style.position = 'absolute';
      tempPartDiv.style.left = '-9999px';
      tempPartDiv.appendChild(tablePart);
      document.body.appendChild(tempPartDiv);

      html2canvas(tablePart, {
        scale: 3,
        useCORS: true,
        allowTaint: true,
        logging: true
      }).then(canvas => {
        const imgHeight = (canvas.height * imgWidth) / canvas.width;
        
        if (position + imgHeight > pageHeight && position !== 10) {
          // Добавляем подпись о продолжении перед новой страницей
          if (!isLastPart) {
            addContinueText(pdf, position);
          }
          pdf.addPage();
          position = 10;
        }
        
        pdf.addImage(
          canvas,
          'JPEG',
          10,
          position,
          imgWidth,
          imgHeight,
          null,
          'SLOW'
        );
        
        position += imgHeight + 5;
        
        // Добавляем подпись о продолжении, если это не последняя часть
        if (!isLastPart && position + 10 < pageHeight) {
          addContinueText(pdf, position);
          position += 10;
        }
        
        document.body.removeChild(tempPartDiv);
        resolve();
      });
    });
  };

  const processInChunks = async () => {
    const rows = remainingTable.querySelectorAll('tr');
    const header = rows[0];
    let currentChunk = document.createElement('table');
    currentChunk.setAttribute('border', '1');
    currentChunk.style.fontFamily = 'calibri';
    currentChunk.appendChild(header.cloneNode(true));
    
    let currentHeight = 0;
    const rowHeight = 10;
    const totalRows = rows.length - 1; // минус заголовок
    let processedRows = 0;
    
    for (let i = 1; i < rows.length; i++) {
      const row = rows[i];
      const newChunk = currentChunk.cloneNode(true);
      newChunk.appendChild(row.cloneNode(true));
      
      if (currentHeight + rowHeight > pageHeight - 40) { // 40 - отступы + место для подписи
        await processTablePart(currentChunk, false);
        currentChunk = document.createElement('table');
        currentChunk.setAttribute('border', '1');
        currentChunk.style.fontFamily = 'calibri';
        currentChunk.appendChild(header.cloneNode(true));
        currentHeight = 0;
      }
      
      currentChunk.appendChild(row.cloneNode(true));
      currentHeight += rowHeight;
      processedRows++;
      
      // Если это последняя строка
      if (i === rows.length - 1) {
        await processTablePart(currentChunk, true);
      }
    }
    
    document.body.removeChild(tempDiv);
    pdf.save(fileName + ".pdf");
  };

  processInChunks().catch(error => {
    console.error("Ошибка:", error);
    document.body.removeChild(tempDiv);
  });
}
</script>

<!-- Кнопка для добавления строки -->
<button onclick="addNewRow()" style="padding: 8px 15px; margin: 10px 0; background-color: #4CAF50; color: white; border: none; border-radius: 4px; cursor: pointer;">
  Добавить строку
</button>
	
</body>
</html>
<?
}
?>