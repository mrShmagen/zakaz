<?
session_start();	
?>
﻿<html>
<head>
<style>
  .mail-container {
    margin: 20px;
	text-align:right;
  }
  .mail-btn {
    padding: 12px 25px;
    background: #ff8e00;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 3px 6px rgba(0,0,0,0.1);
  }
  .mail-btn:hover {
    background: #c0392b;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
  }
  .shops-grid {
    display: none;
    grid-template-columns: repeat(7, 1fr);
    gap: 15px;
    margin-top: 20px;
    animation: fadeIn 0.5s ease;
	text-align:center;
  }
  .shop-btn {
    display: block;
    padding: 12px;
    background: #33ab63;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
    transition: all 0.3s ease;
  }
  .shop-btn:hover {
    background: #2980b9;
    transform: translateY(-3px);
  }
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
  }
</style>
<meta charset="UTF-8">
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
<style>
	tr:hover { background-color: #ffff99 };
</style>
</head>
<body>
<div class="mail-container">
  <button class="mail-btn" id="mailButton">ОТПРАВКА ПОЧТЫ</button>
  
  <div class="shops-grid" id="shopsGrid">
    <a href="https://pivland.ru/byfer_shop_dak_mail.php?shop=Астраханская&diler=<?=htmlspecialchars($_GET['diler'])?>" 
       class="shop-btn" target="_blank">Астраханская</a>
       
    <a href="https://pivland.ru/byfer_shop_dak_mail.php?shop=Богдановка&diler=<?=htmlspecialchars($_GET['diler'])?>" 
       class="shop-btn" target="_blank">Богдановка</a>
       
    <a href="https://pivland.ru/byfer_shop_dak_mail.php?shop=ГРЭС&diler=<?=htmlspecialchars($_GET['diler'])?>" 
       class="shop-btn" target="_blank">ГРЭС</a>
       
    <a href="https://pivland.ru/byfer_shop_dak_mail.php?shop=Гурзуфская&diler=<?=htmlspecialchars($_GET['diler'])?>" 
       class="shop-btn" target="_blank">Гурзуфская</a>
       
    <a href="https://pivland.ru/byfer_shop_dak_mail.php?shop=Заречное&diler=<?=htmlspecialchars($_GET['diler'])?>" 
       class="shop-btn" target="_blank">Заречное</a>
       
    <a href="https://pivland.ru/byfer_shop_dak_mail.php?shop=Киевская&diler=<?=htmlspecialchars($_GET['diler'])?>" 
       class="shop-btn" target="_blank">Киевская</a>
       
    <a href="https://pivland.ru/byfer_shop_dak_mail.php?shop=Никанорова&diler=<?=htmlspecialchars($_GET['diler'])?>" 
       class="shop-btn" target="_blank">Никанорова</a>
  </div>
</div>

<script>
  document.getElementById('mailButton').addEventListener('click', function() {
    const shopsGrid = document.getElementById('shopsGrid');
    if (shopsGrid.style.display === 'grid') {
      shopsGrid.style.display = 'none';
    } else {
      shopsGrid.style.display = 'grid';
    }
  });
</script>

<?
// Проверяем, был ли файл отправлен и является ли 'pictures' массивом
if (isset($_FILES["pictures"]) && is_array($_FILES["pictures"]["error"])) {
    foreach ($_FILES["pictures"]["error"] as $key => $error) {
        if ($error == UPLOAD_ERR_OK) {
            $tmp_name = $_FILES["pictures"]["tmp_name"][$key];
            $name = basename($_FILES["pictures"]["name"][$key]);
            
            // Дополнительная проверка имени файла
            $name = preg_replace('/[^a-zA-Z0-9\._-]/', '', $name);
            
            // Полный путь к файлу
            $target_path = "../r.pivland.ru/" . $name;
            
            // Проверяем, является ли файл загруженным через HTTP POST
            if (is_uploaded_file($tmp_name)) {
                if (move_uploaded_file($tmp_name, $target_path)) {
                    // Файл успешно загружен
                } else {
                    error_log("Не удалось переместить загруженный файл: " . $name);
                }
            }
        } else {
            // Обработка ошибок загрузки
            switch ($error) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    error_log("Файл слишком большой: " . $_FILES["pictures"]["name"][$key]);
                    break;
                case UPLOAD_ERR_PARTIAL:
                    error_log("Файл загружен частично: " . $_FILES["pictures"]["name"][$key]);
                    break;
                case UPLOAD_ERR_NO_FILE:
                    error_log("Файл не был загружен");
                    break;
                default:
                    error_log("Неизвестная ошибка загрузки: " . $error);
            }
        }
    }
} else {
    error_log("Файлы не были отправлены или неправильный формат данных");
}

// Получаем значение из $_GET
$diler = isset($_GET['diler']) ? $_GET['diler'] : null; // Проверяем наличие параметра

// Формируем значение $filedann
if ($diler) {
    $filedann = "o_" . $diler; // Подставляем значение в "o_"
} else {
    $filedann = null; // Если параметр не передан
}

error_reporting(E_ERROR);
require_once 'Classes/PHPExcel.php';
// Открываем файл
if($_GET[diler] == "brovar") $excel = PHPExcel_IOFactory::load('../pivland.ru/otchet/' . $filedann . '.xlsx');
else $excel = PHPExcel_IOFactory::load('otchet/'.$filedann.'.xlsx');

mysql_connect('');
mysql_select_db('u1677858_kod');
mysql_query("SET NAMES utf8");

mysql_query("TRUNCATE item_1");
mysql_query("TRUNCATE item_dann");
mysql_query("ALTER TABLE item_1 AUTO_INCREMENT=0");
mysql_query("ALTER TABLE item_dann AUTO_INCREMENT=0");

Foreach($excel ->getWorksheetIterator() as $worksheet) {
 $lists[] = $worksheet->toArray();
}
if($_GET[diler] == "hadyz") {
    ?>
        <a href="byfer_shop_dak_hadyz.php?diler=<?=$_GET[diler]?>" target="_blank">Показать заявку</a>
    <?
}else{
    if($_GET[diler] == "brovar"){
    ?>  
	<br />
	<br />
    <a href="https://pivland.ru/byfer_shop_dak_brovar.php?shop=Астраханская&diler=<?=$_GET[diler]?>" target="_blank">Астраханская</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar.php?shop=Богдановка&diler=<?=$_GET[diler]?>" target="_blank">Богдановка</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar.php?shop=ГРЭС&diler=<?=$_GET[diler]?>" target="_blank">ГРЭС</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar.php?shop=Гурзуфская&diler=<?=$_GET[diler]?>" target="_blank">Гурзуфская</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar.php?shop=Заречное&diler=<?=$_GET[diler]?>" target="_blank">Заречное</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar.php?shop=Киевская&diler=<?=$_GET[diler]?>" target="_blank">Киевская</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar.php?shop=Никанорова&diler=<?=$_GET[diler]?>" target="_blank">Никанорова</a>
	<br />
	<br />
	ОТПРАВКА НА ПОЧТУ
	<br />
	<a href="https://pivland.ru/byfer_shop_dak_brovar_mail.php?shop=Астраханская&diler=<?=$_GET[diler]?>" target="_blank">Астраханская</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar_mail.php?shop=Богдановка&diler=<?=$_GET[diler]?>" target="_blank">Богдановка</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar_mail.php?shop=ГРЭС&diler=<?=$_GET[diler]?>" target="_blank">ГРЭС</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar_mail.php?shop=Гурзуфская&diler=<?=$_GET[diler]?>" target="_blank">Гурзуфская</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar_mail.php?shop=Заречное&diler=<?=$_GET[diler]?>" target="_blank">Заречное</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar_mail.php?shop=Киевская&diler=<?=$_GET[diler]?>" target="_blank">Киевская</a>
    <a href="https://pivland.ru/byfer_shop_dak_brovar_mail.php?shop=Никанорова&diler=<?=$_GET[diler]?>" target="_blank">Никанорова</a>
    <?
    }else{
?>
	<br />
	<br />
	<a href="https://r.pivland.ru/byfer_shop_dak.php?shop=Астраханская&diler=<?=$_GET[diler]?>" target="_blank">Астраханская</a>
	<a href="https://r.pivland.ru/byfer_shop_dak.php?shop=Богдановка&diler=<?=$_GET[diler]?>" target="_blank">Богдановка</a>
	<a href="https://r.pivland.ru/byfer_shop_dak.php?shop=ГРЭС&diler=<?=$_GET[diler]?>" target="_blank">ГРЭС</a>
	<a href="https://r.pivland.ru/byfer_shop_dak.php?shop=Гурзуфская&diler=<?=$_GET[diler]?>" target="_blank">Гурзуфская</a>
	<a href="https://r.pivland.ru/byfer_shop_dak.php?shop=Заречное&diler=<?=$_GET[diler]?>" target="_blank">Заречное</a>
	<a href="https://r.pivland.ru/byfer_shop_dak.php?shop=Киевская&diler=<?=$_GET[diler]?>" target="_blank">Киевская</a>
	<a href="https://r.pivland.ru/byfer_shop_dak.php?shop=Никанорова&diler=<?=$_GET[diler]?>" target="_blank">Никанорова</a>
<?
}
}
?>
<br />
<br />
<?
if($_GET["data"] == NULL){
	$dateG = date('Y-m-d', strtotime('-14 day'));
	
	if(substr($lists[0][4][0], 0, 14) == "РУСЛАНА") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Руслана";}
	if(substr($lists[0][4][0], 0, 14) == "Федоров") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Федоров";}
	if(substr($lists[0][4][0], 0, 20) == "ИнвестТорг") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "ИнвестТорг";}
	if(substr($lists[0][4][0], 0, 12) == "Корона") {$dateG = date('Y-m-d', strtotime('-8 day'));$postavshik = "Корона";}
	if(substr($lists[0][4][0], 0, 18) == "Крятченко") {$dateG = date('Y-m-d', strtotime('-8 day'));$postavshik = "Крятченко";}
	if(substr($lists[0][4][0], 0, 25) == "Крымский Барс"){$dateG = date('Y-m-d', strtotime('-7 day'));$postavshik = "Крымский Барс";}
    if(substr($lists[0][4][0], 0, 8) == "СОЮЗ") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "СОЮЗ";}
	if(substr($lists[0][4][0], 0, 12) == "Ориент") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Ориент";}
	if(substr($lists[0][4][0], 0, 12) == "Дакорт") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Дакорт";}
	if(substr($lists[0][4][0], 0, 14) == "Партнер") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Партнер";}
	if(substr($lists[0][4][0], 0, 28) == "Партнер Юг, ООО") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Партнер Юг";}
	if(substr($lists[0][4][0], 0, 10) == "Игорь") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Игорь";}
	if(substr($lists[0][4][0], 0, 12) == "Пионер") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Пионер";}
	if(substr($lists[0][4][0], 0, 42) == "ЮГ Сервис Логистик, ООО") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Юг Сервис";}
	if(substr($lists[0][4][0], 0, 11) == "Юг Опт") {$dateG = date('Y-m-d', strtotime('-14 day'));$postavshik = "Юг Опт";}
	if($_GET[diler] == "hadyz") {$dateG = date('Y-m-d', strtotime('-7 day'));$postavshik = "Крымский Барс";}
	
}else{
	$dateG = $_GET["data"];
}

$dateGM = date('Y-m-d', strtotime('-30 day'));
$dateG2M = date('Y-m-d', strtotime('-60 day'));
$dateG3M = date('Y-m-d', strtotime('-90 day'));

echo "<br /><br />".date("d.m.Y",strtotime($dateG));

$global_test = array();

for($i=0;$i<=count($lists[0]);$i++){
	if(substr($lists[0][$i][0], -9) == "з НДС"){
		
			$kod = NULL;
			$item_red_name = NULL;
			$item_red = NULL;
			$sql = NULL;
			$byfer = NULL;
			
			$kod = explode(',', $lists[0][$i][0], 2);
			$item_red = substr($kod[1], 0, -15);
			$item_red_name = ltrim($item_red);
			$sql = mysql_query("SELECT * FROM byfer WHERE kod='$kod[0]' LIMIT 1");
			$byfer = mysql_fetch_assoc($sql);
			if($byfer[kod] == $kod[0]){
				if($item_red_name != $byfer[name_byfer]){
					mysql_query("UPDATE byfer SET name_byfer='$item_red_name' WHERE kod='$kod[0]'");
					$sql = NULL;
					$byfer = NULL;
					$sql = mysql_query("SELECT * FROM byfer WHERE kod='$kod[0]' LIMIT 1");
					$byfer = mysql_fetch_assoc($sql);
				}
			}else{	
				mysql_query("INSERT INTO byfer(kod,name_byfer) VALUES('$kod[0]','$item_red_name')");;
			}
			mysql_query("INSERT INTO item_1(name) VALUES('$item_red_name')");
			$ai = mysql_fetch_row(mysql_query("SELECT id FROM item_1 ORDER BY id DESC LIMIT 1"));
			
			$global_test[$kod[0]] = array(); // 1111111111
			$global_test[$kod[0]]['kod'] = $kod[0]; // 1111111111
			$global_test[$kod[0]]['name'] = $item_red_name; // 1111111111
			$global_test[$kod[0]]['byfer'] = $byfer; // 1111111111
			
	}elseif(substr($lists[0][$i][0], -1) == "%"){
			$kod = NULL;
			$item_red_name = NULL;
			$item_red = NULL;
			$sql = NULL;
			$byfer = NULL;
			
			$kod = explode(',', $lists[0][$i][0], 2);
			$item_red = substr($kod[1], 0, -5);
			$item_red_name = ltrim($item_red);
			$sql = mysql_query("SELECT * FROM byfer WHERE kod='$kod[0]' LIMIT 1");
			$byfer = mysql_fetch_assoc($sql);
			
			if($byfer[kod] == $kod[0]){
				if($item_red_name != $byfer[name_byfer]){
					mysql_query("UPDATE byfer SET name_byfer='$item_red_name' WHERE kod='$kod[0]'");
					$sql = NULL;
					$byfer = NULL;
					$sql = mysql_query("SELECT * FROM byfer WHERE kod='$kod[0]' LIMIT 1");
					$byfer = mysql_fetch_assoc($sql);
				}
			}else{	
				mysql_query("INSERT INTO byfer(kod,name_byfer) VALUES('$kod[0]','$item_red_name')");;
			}
			mysql_query("INSERT INTO item_1(name) VALUES('$item_red_name')");
			$ai = mysql_fetch_row(mysql_query("SELECT id FROM item_1 ORDER BY id DESC LIMIT 1"));
			
			$global_test[$kod[0]] = array(); // 1111111111
			$global_test[$kod[0]]['name'] = $item_red_name; // 1111111111
			$global_test[$kod[0]]['byfer'] = $byfer; // 1111111111
			
	}
		
	$prefix = substr($lists[0][$i][0], 0, 8);
	$shop_map = [
		"Гурз" => "Гурзуфская",
		"Киев" => "Киевская",
		"Астр" => "Астраханская",
		"Богд" => "Богдановка",
		"Заре" => "Заречное",
		"Грэс" => "ГРЭС",
		"Ника" => "Никанорова",
		"Цент" => "Центральный"
	];

	if (isset($shop_map[$prefix])) {
		$shop = $shop_map[$prefix];
		$ostatok = str_replace([' ', ','], ['', ''], $lists[0][$i][1]);
		mysql_query("INSERT INTO item_dann(id,name,shop,ostatok) VALUES('$ai[0]','$item_red_name','$shop','$ostatok')");
			
			$global_test[$kod[0]][$shop] = array(); // 22222222222
			$global_test[$kod[0]][$shop]['ostatok'] = intval($ostatok); // 22222222222
				
	}
	
	if(	substr($lists[0][$i][0], 0, 8) == "Отче" OR
		substr($lists[0][$i][0], 0, 10) == "Перем" OR 
		substr($lists[0][$i][0], 0, 8) == "Пост" OR 
		substr($lists[0][$i][0], 0, 8) == "Спис" OR 
		substr($lists[0][$i][0], 0, 6) == "Чек" 
		){
			$d = explode('от ', $lists[0][$i][0]);
			$d2 = explode(' ', $d[1]);
			$date = date('Y-m-d', strtotime($d2[0]));
			$colvo = str_replace(',', '', str_replace(' ', '', $lists[0][$i][2]));
			if(substr($lists[0][$i][0], 0, 8) == "Отче"){
				$oper = 'Продажа';
				$oper2 = 'Продажа';
			}elseif(substr($lists[0][$i][0], 0, 10) == "Перем"){
				$oper = 'Перемещение';
				if(str_replace(',', '', str_replace(' ', '', $lists[0][$i][2])) != 0){
					$oper2 = 'Перемещение из';
					$colvo = str_replace(',', '', str_replace(' ', '', $lists[0][$i][2]));
				}else{
					$oper2 = 'Перемещение в';
					$colvo2 = str_replace(',', '', str_replace(' ', '', $lists[0][$i][3]));
				}
			}elseif(substr($lists[0][$i][0], 0, 8) == "Пост"){
				$oper = 'Поступление';
				$oper2 = 'Поступление';
				$colvo2 = str_replace(',', '', str_replace(' ', '', $lists[0][$i][3]));
			}elseif(substr($lists[0][$i][0], 0, 8) == "Спис"){
				$oper = 'Списание';
				$oper2 = 'Списание';
			}elseif(substr($lists[0][$i][0], 0, 6) == "Чек"){
				$oper = 'Продажа';
				$oper2 = 'Продажа';
			}
			mysql_query("INSERT INTO item_dann(id,name,shop,ostatok,oper,date,colvo,prihod) VALUES('$ai[0]','$item_red_name','$shop','$ostatok','$oper','$date','$colvo','$colvo2')");
			
			// Инициализируем массивы только если они еще не существуют
			if (!isset($global_test[$kod[0]][$shop][$oper2])) {
				$global_test[$kod[0]][$shop][$oper2] = array();
			}
			if (!isset($global_test[$kod[0]][$shop][$oper2][$date])) {
				$global_test[$kod[0]][$shop][$oper2][$date] = 0; // Инициализируем нулем
			}

			// Добавляем значение к существующему
			if ($oper2 == "Поступление") {
				$global_test[$kod[0]][$shop][$oper2][$date] += intval($colvo2);
			} elseif ($oper2 == 'Перемещение из') {
				$global_test[$kod[0]][$shop][$oper2][$date] += intval($colvo);
			} elseif ($oper2 == 'Перемещение в') {
				$global_test[$kod[0]][$shop][$oper2][$date] += intval($colvo2);
			} else {
				$global_test[$kod[0]][$shop][$oper2][$date] += intval($colvo);
			}
			
			$colvo2 = 0;
	}
}
/*
			echo '<pre>';
			print_r($global_test);
			echo '</pre>';
			die();
	*/		
$c = mysql_query("select count(1) FROM item_shop");
$count = mysql_fetch_row($c);
$s = mysql_query("SELECT * FROM item_shop ORDER BY CASE WHEN shops = 'Центральный' THEN 0 ELSE 1 END, shops");
while($row = mysql_fetch_row($s))
{
    $shops[] = $row[1];
    $shops_byf[] = $row;
}
if(substr($lists[0][4][0], 0, 18) == "Крятченко") $result = mysql_query("SELECT * FROM item_1 ORDER BY name");
else $result = mysql_query("SELECT * FROM item_1 WHERE name <> 'яяАрхив'");


$sql = mysql_query("SELECT SUM(colvo) FROM item_dann WHERE id=$row[0] AND oper='Продажа' AND shop='$shops[$i]' AND date >= '$dateG'");
	$prodaz = mysql_result($sql,0); //Продажи

// ГЛАВНЫЙ ЦИКЛ

foreach ($global_test as $item) {
    if (isset($item['name'])) {
		
		
		
		?>
	<form method="POST" action="funct_update.php">
	<table border=1 cellpadding=3 cellspacing=0>
		<tr>
			<td colspan=12 onclick="copy(this)"><?=$item['name'];?></td>
			<td><input type="text" size="10" value="<?=$item[byfer][kratnost]?>" name="krat"></td>
			<input type="hidden" value="<?=$item[byfer][id]?>" name="id">
			<td><?="<<<<";?> Кратность</td>
			<td><input type="submit" name="byfer_red" value="Изменить" formtarget="_blank" /></td>
		</tr>
		<tr>
			<td>Магазин</td>
			<td>Остаток</td>
			<td>Продажи</td>
			<td>Продажи Месяц</td>
			<td>Продажи 2 месяца</td>
			<td>Продажи 3 месяца</td>
			<td>Прод Все</td>
			<td>Первая продажа</td>
			<td><b style="color:red">Заказать</b></td>
			<!--td><b style="color:red">Заказать Коэфф</b></td-->
			<td><<<<</td>
			<td>>>>></td>
			<td>Списано</td>
			<td>Поступление</td>
			<td>Посл продажа</td>
			<td>Буфер</td>
		</tr>

	<?
		for($i=0;$i<$count[0];$i++){
			$today = new DateTime();
			if($_GET[diler] == "hadyz") $date14 = (new DateTime())->modify('-7 days');
			else $date14 = (new DateTime())->modify('-15 days');
			$dateM = (new DateTime())->modify('-1 month');
			$date2M = (new DateTime())->modify('-2 months');
			$date3M = (new DateTime())->modify('-3 months');
			$dateV = (new DateTime())->modify('-365 days');
			unset($prodaz, $prodazM, $prodaz2M, $prodaz3M, $prodazV, $sred, $sredM, $sred2M, $sred3M, $sredV, $spis);
			
			foreach ($item[$shops[$i]]['Продажа'] as $date => $quantity) {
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
			foreach ($item[$shops[$i]]['Списание'] as $date => $quantity) {
				$spisDate = new DateTime($date);
				if ($spisDate >= $dateV && $spisDate <= $today) {
					$spis += $quantity;
				}
			}
			// Находим самую раннюю дату
			$prodazFirst = min(array_keys($item[$shops[$i]]['Продажа']));
			
			// Находим самую последнюю поставку
			$postyp_date = max(array_keys($item[$shops[$i]]['Поступление']));
			$postyp_kol = $item[$shops[$i]]['Поступление'][$postyp_date];
			
			// Находим самую последнюю продажу
			$prod_date = max(array_keys($item[$shops[$i]]['Продажа']));
			$prod_kol = $item[$shops[$i]]['Продажа'][$prod_date];
			
			// Находим последнее перемещение из
			$perem_iz_date = max(array_keys($item[$shops[$i]]['Перемещение из']));
			$perem_iz_kol = $item[$shops[$i]]['Перемещение из'][$perem_iz_date];
			
			// Находим последнее перемещение в
			$perem_v_date = max(array_keys($item[$shops[$i]]['Перемещение в']));
			$perem_v_kol = $item[$shops[$i]]['Перемещение в'][$perem_v_date];
			
			if($item[byfer][shop_.$shops_byf[$i][0]] == 0) $videl_td = " style=background:#e6e6e6; ";
			else $videl_td = NULL;
			
			?>
			<tr <?=$videl?>>
			<td <?=$videl_td?>><?=$shops[$i]?></td>
			<td><?
				if($item[$shops[$i]][ostatok] == 0) echo "<strong style=color:white></strong>";
				else echo $item[$shops[$i]][ostatok];
			?></td>
			<td <?=$koef2?>>
				<?
				echo $prodaz;;
				if($sred) echo " (".$sred.")";
				?>
			</td>
			<td>
				<?
				echo $prodazM;
				if($sredM) echo " (".$sredM.")";
				?>
			</td>
			<td>
				<?
				echo $prodaz2M;
				if($sred2M) echo " (".$sred2M.")";
				?>				
			</td>
			<td>
				<?
				echo $prodaz3M;
				if($sred3M) echo " (".$sred3M.")";
				?>				
			</td>
			<td>
				<?
				echo $prodazV;
				if($sredV) echo " (".$sredV.")";
				?>
			</td>
			<td>
				<?
				if($prodazFirst){
					$fp = strtotime(date('d.m.Y')) - strtotime($prodazFirst);
					echo round($fp/86400, 0)." дн назад";
					if($prodazV != 0 AND $prodazV / round($fp/86400, 0)*30 >= $item[byfer][kratnost]/4) {
						$predloz = ceil($prodazV / round($fp/86400, 0)*7);
					}elseif($prodazV != 0 AND $prodazV / round($fp/86400, 0)*30 < $item[byfer][kratnost]/4){
						$predloz = "ВЫВОД";
					}
				}
				?>
			</td>
			<?
			if($prodaz-$item[$shops[$i]][ostatok] > 0){
				$zakaz = $prodaz-$item[$shops[$i]][ostatok];
			}
			?>
			<td BGCOLOR="#FFFFCC" <?=$videl_td?>><b><?=$zakaz?></b></td>
			<!--td><b><?=ceil($zakazK)?></b></td-->
			<?
			unset($zakaz, $sred, $sredM, $sred2M, $sred3M, $sredV, $koef2, $zakazK);
			?>
			<td><b style="color:orange"><?=$perem_v_kol."</b> ".$perem_v_date?></td>
			<td><b style="color:orange"><?=$perem_iz_kol."</b> ".$perem_iz_date?></td>
			<td><b style="color:red"><?=$spis?></b></td>
			<td><b style="color:blue"><?=$postyp_kol."</b> ".$postyp_date?></td>
			<td <?=$videl_td?>><b><?=$prod_kol."</b> ".$prod_date?></td>
			<td><input name="shop_byf_<?=$shops_byf[$i][0];?>" type="text" size="10" value="<?=$item[byfer][shop_.$shops_byf[$i][0]];?>"></td>
			<td width="15" align="center" <?=$videl_td?>><?=$predloz?></td>
			<td <?=$videl_td?>><?=$shops[$i]?></td>
		</tr>
		<?
		unset($videl, $predloz);
		}
		?>
			</table>
		</form>
		<br />
		<br />
		<?
    }
}
	mysql_close();
	$_SESSION['global_test'] = $global_test; // Сохраняем в сессию
?>

</body>
</html>





