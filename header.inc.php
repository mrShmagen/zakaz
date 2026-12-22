<?
session_start();
include("bazz.php");
include("function.inc.php");
if(!$_SESSION[user][id]){
	header("Location: indexadmin.php");
}
error_reporting(E_ERROR | E_PARSE);
if($_GET[sess] == "end"){
	session_destroy();
	header("Location: indexadmin.php");
}
if($_POST[subReport]){
    $data = striptags($_POST[data]);
    $shop = striptags($_POST[shop]);
	$kassa_ytro = striptags($_POST[kassa_ytro]);
	$zakypka = striptags($_POST[zakypka]);
	$rashod = striptags($_POST[rashod]);
	$prihod = striptags($_POST[prihod]);
	$inkassaciya = striptags($_POST[inkassaciya]);
	$virychka = striptags($_POST[virychka]);
	$bn = striptags($_POST[bn]);
	$kassa_vecher = striptags($_POST[kassa_vecher]);
	if($_SESSION[user][shop] == 7777){
	    $userid = striptags($_POST[sotr]);
	}else{
	    $userid = $_SESSION[user][id];
	}
	$dat = date("Y-m-d");
	//$vremya = striptags($_POST[sytki]);
	mysql_query("INSERT INTO report_avtik ( data_report,
	                                        shop,
	                                        kassa_ytro,
	                                        zakypka,
	                                        rashod,
	                                        prihod,
	                                        inkassaciya,
	                                        virychka,
	                                        bn,
	                                        kassa_vecher,
	                                        otvetstvennyi,
	                                        data_real
	                                        ) VALUES (
	                                            '$data',
	                                            $shop,
	                                            $kassa_ytro,
	                                            $zakypka,
	                                            $rashod,
	                                            $prihod,
	                                            $inkassaciya,
	                                            $virychka,
	                                            $bn,
	                                            $kassa_vecher,
	                                            $userid,
	                                            '$dat'
	                                            )") or die(mysql_error());
	
	$last_id = mysql_fetch_assoc(mysql_query("SELECT id FROM report_avtik ORDER BY id DESC LIMIT 1"));
	$last_i = $last_id[id];
	
	$comm_kassa_ytro = striptags($_POST[comm_kassa_ytro]);
	$comm_zakypka = striptags($_POST[comm_zakypka]);
	$comm_rashod = striptags($_POST[comm_rashod]);
	$comm_prihod = striptags($_POST[comm_prihod]);
	$comm_inkassaciya = striptags($_POST[comm_inkassaciya]);
	$comm_virychka = striptags($_POST[comm_virychka]);
	$comm_bn = striptags($_POST[comm_bn]);
	$comm_kassa_vecher = striptags($_POST[comm_kassa_vecher]);
	
	mysql_query("INSERT INTO comm_report_avtik (id_report,
	                                        comm_kassa_ytro,
	                                        comm_zakypka,
	                                        comm_rashod,
	                                        comm_prihod,
	                                        comm_inkassaciya,
	                                        comm_virychka,
	                                        comm_bn,
	                                        comm_kassa_vecher
	                                        ) VALUES (
	                                            '$last_i',
	                                            '$comm_kassa_ytro',
	                                            '$comm_zakypka',
	                                            '$comm_rashod',
	                                            '$comm_prihod',
	                                            '$comm_inkassaciya',
	                                            '$comm_virychka',
	                                            '$comm_bn',
	                                            '$comm_kassa_vecher'
	                                            )");
	 $shop_name = mysql_fetch_assoc(mysql_query("SELECT id,shop_name FROM shops WHERE id=$shop"));
	 
	 header("Location: ".$_SERVER["REQUEST_URI"]."?form=suc");

}











?>
<!DOCTYPE html>
<html lang="Ru"><head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no"> <meta name="theme-color" content="#000000"> <link rel="shortcut icon" href="https://www.moedelo.org/favicon.ico"> <title>Пивляндия || Отчет, цены</title> <!-- Code snippet to speed up Google Fonts rendering: googlefonts.3perf.com --> <link rel="dns-prefetch" href="https://fonts.gstatic.com/"> <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin="anonymous"> <link rel="preload" href="https://fonts.googleapis.com/css?family=Roboto:400,700&amp;display=swap" as="fetch" crossorigin="anonymous"> <!-- End of code snippet for Google Fonts --> <link rel="stylesheet" type="text/css" href="./files/md.55f586357fd3bf266f74.css"> <link rel="prefetch" href="./files/md.55f586357fd3bf266f74.css" as="style"> <link rel="stylesheet" type="text/css" href="./files/main.a6c52cee269fb5caa4f9.css"> <link rel="prefetch" href="./files/main.a6c52cee269fb5caa4f9.css" as="style"><link rel="prefetch" href="./files/headerStyle.1cf115370316de474846.css" as="style"><link rel="stylesheet" type="text/css" href="./files/headerStyle.1cf115370316de474846.css" class="webStaticResources"><link rel="prefetch" href="./files/mdStyle.fd499cd829955dcdb5ba.css" as="style"><link rel="stylesheet" type="text/css" href="./files/mdStyle.fd499cd829955dcdb5ba.css" class="webStaticResources"><link rel="prefetch" href="./files/md.64c88f54c8ee21ef8c96.css" as="style"><link rel="stylesheet" type="text/css" href="./files/md.64c88f54c8ee21ef8c96.css" class="webStaticResources"><link rel="prefetch" href="./files/vendor.1d05cfba0bc398f5e08b.css" as="style"><link rel="stylesheet" type="text/css" href="./files/vendor.1d05cfba0bc398f5e08b.css" class="webStaticResources"><link rel="prefetch" href="./files/index.51c3e7513af912a1ae8d.css" as="style"><link rel="stylesheet" type="text/css" href="./files/index.51c3e7513af912a1ae8d.css" class="webStaticResources"><link rel="stylesheet" type="text/css" href="./files/headerStyle.1cf115370316de474846.css"><link rel="stylesheet" type="text/css" href="./files/mdStyle.fd499cd829955dcdb5ba.css"><link rel="stylesheet" type="text/css" href="./files/md.64c88f54c8ee21ef8c96.css"><link rel="stylesheet" type="text/css" href="./files/vendor.1d05cfba0bc398f5e08b.css"><link rel="stylesheet" type="text/css" href="./files/index.51c3e7513af912a1ae8d.css"></div><style type="text/css"></style><style type="text/css"></style></head><body class="mdContainer newWave"><div id="svg-element" style="display: none"> <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" style="position: absolute; width: 0; height: 0" id="__SVG_SPRITE_NODE__">

<symbol xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" id="info.m_263c7"> <path d="M10 0a10 10 0 1 0 10 10A10 10 0 0 0 10 0zm0 18a8 8 0 1 1 8-8 8 8 0 0 1-8 8z"></path> <path d="M9 9h2v6H9zM9 5h2v2H9z"></path></symbol>

<symbol xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" id="contracts.m_68dca"> <path d="M0 0h12v3H0zM0 16v3h6.31a9 9 0 0 1-1.78-3zM4 13a9.07 9.07 0 0 1 .06-1H0v3h4.23A9 9 0 0 1 4 13zM5.52 8H0v3h4.23a9 9 0 0 1 1.29-3zM12 4.06V4H0v3h6.31A9 9 0 0 1 12 4.06zM14.94 10h-3v3h3a1 1 0 0 0 1-1v-1a1 1 0 0 0-1-1z"></path> <path d="M13 6a7 7 0 1 0 7 7 7 7 0 0 0-7-7zm3.94 6a2 2 0 0 1-2 2h-3v1H15v1h-3.06v2h-1v-2h-1v-1h1v-1h-1v-1h1V9h4a2 2 0 0 1 2 2z"></path></symbol>

<symbol xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" id="desktop.m_881aa"> <path d="M20 10L10 0 0 10h2v8a2 2 0 0 0 2 2h4v-8h4v8h4a2 2 0 0 0 2-2v-8z"></path></symbol>

<symbol xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" id="money.m_b69e1"> <path d="M13 0H3a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6zM4 7h4v2H4zm0 4h2v2H4zm6 6H4v-2h6zm6 0h-4v-2h4zm0-4H8v-2h8zm-4-6V2l5 5z"></path></symbol>

<symbol xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" id="edo.m_9f902">
    <path d="M20 12V6a2 2 0 0 0-2-2h-8L7 1H0v7h5V5l4 4-4 4v-3H0v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-3h-6v3l-4-4 4-4v3z"></path>
</symbol>

</div><div id="root"><div><div id="headContent"><header style="background-color:#ffa500;" class="style-m__header___QNsxJ"><div class="style-m__header__panel___19TPZ"><div class="style-m__header__menuControl___3XCuv style-m__header__control___3eYgv"><div class="style-m__wrapper___u2o80"><div><button type="button" class="style-m__button___3b4Wt button--undefined button--undefinedColor"><svg class="style-m__button__icon___1FnW-"><use xlink:href="#hamburger.m_40365"></use></svg></button></div></div></div><!--div class="style-m__header__logo___3W-KO"><!--div class="style-m__wrapper___u2o80 style-m__button___3PNeV"><!--div><button type="button" class="style-m__button___3b4Wt button--undefined button--undefinedColor style-m__button--noIcon___3qP3b"><span class="style-m__button__inner___-7N6j">

<div class="style-m__menu___1cp7S style-m__menu--minimize___34NQ4"><span class="style-m__ihm1___10x8E"></span>

<!--span class="style-m__ihm2___2UPxN"></span>

<span class="style-m__ihm3___1m3N_"></span></div>

</span></button></div></div><a href="https://www.moedelo.org/Main?_companyId=8778399" class="style-m__header__logoLink___2Q8Zg"><span></span></a></div-->
<img src="./files/logo.png" width="40">
<img style="margin-left:10px;" src="./files/Pivlyandia.png" width="160">
<div class="style-m__header__control___3eYgv"><div class="style-m__dropdown___2foKV"><div class="style-m__wrapper___u2o80"><div><button type="button" class="style-m__button___3b4Wt style-m__button--square___15sEv button--undefinedColor">
<!-- Первая буква фамилии -->
<div class="style-m__avatarWrap___Q8_PU style-m__avatar___2HC34" style="margin-left:35px;background-color:hsl(216, 100%, 72%)"><?=substr($_SESSION[user][lastName],0,2)?></div>

<span class="style-m__button__inner___-7N6j" style="font-weight:600;"><?=$_SESSION[user][lastName]?> <?=$_SESSION[user][firstName]?></span>

</button></div></div></div><div></div></div>

</div></header></div><div class="mdPage__body" id="page_content"><div id="navContent" class="mdPage__nav"><nav class="style-m__nav___Eercd" style="z-index:2"><div style="position:relative;overflow:hidden;width:100%;height:100%"><div style="position: absolute; top: 0px; left: 0px; right: 0px; bottom: 0px; overflow: scroll; margin-right: -17px; margin-bottom: -17px;"><div class="style-m__nav__wrapp___VN5lJ"><div class="style-m__nav__heading___1uZN-"><div class="style-m__nav__logo___34uOb"></div></div><div><div><div class="style-m__mainMenuWrapper___20zus" style="height:auto">
    <ul class="style-m__nav__list___3KIgs mainMenu">
        <?
        if($_SESSION[user][rights] == 777 OR $_SESSION[user][rights] == 771){
            $ssilka = "home.php?shop=3&year=2025";
        }elseif($_SESSION[user][rights] == 111){
            $ssilka = "detal.php";
        }else{
            $ssilka = "detal.php";
        }
        ?>
	<li class="style-m__navListItem___2vvxf js-menuStockAnalytics"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink" href="<?=$ssilka?>"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#desktop.m_881aa"></use></svg>Главная</a></li>
	<?
	  //  if($_SESSION[user][rights] != 771){
	?>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="otchet.php"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Отчет</a></li>
	<?
	  //  }
        if($_SESSION[user][shop] == 7777){
            ?>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="cen.php"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Цены Экран</a></li>
	<!--li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="zayavki.php?v=sig" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Заявки Сиг</a></li>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="zayavki.php?v=crimea" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Заявки Крым</a></li-->
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="ekva.php?shop=3" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Эквайринг</a></li>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="virychka.php?shop=3" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Выручка</a></li>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="shop.php" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Заявки</a></li>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="new_user.php" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Новый пользователь</a></li>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="oshibki.php?shop=3" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Ошибки</a></li>
        <?
        }elseif($_SESSION[user][shop] == 777){
        ?>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="shop.php" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Заявки</a></li>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="new_user.php" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Новый пользователь</a></li>
	<li class="style-m__navListItem___2vvxf js-menuPaymentDocuments"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink <?=$activ?>" href="oshibki.php?shop=3" target="_blanck"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#money.m_b69e1"></use></svg>Ошибки</a></li>
          <?  
        }
    ?>
	<!--li class="style-m__navListItem___2vvxf js-menuProjects style-m__navListItem--open___fa_d7"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink" href="cena.php"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#contracts.m_68dca"></use></svg>Наличие / Цены</a></li>
	<li class="style-m__navListItem___2vvxf js-menuProjects style-m__navListItem--open___fa_d7"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink" href="zamenakeg.php"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#edo.m_9f902"></use></svg>Замена кег</a></li-->
	</ul>
	</div>
	<ul class="style-m__nav__list___3KIgs style-m__nav__additionalList___1N1zP"><li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink" href="?sess=end"><svg class="style-m__navListItemIcon___3yI8S"><use xlink:href="#info.m_263c7"></use></svg>Выйти</a></li></ul>
	
	<?
	if($_SESSION[user][shop] == 7777 OR $_SESSION[user][rights] == 771){
	foreach ($_FILES["pictures"]["error"] as $key => $error) {
            if ($error == UPLOAD_ERR_OK) {
                $tmp_name = $_FILES["pictures"]["tmp_name"][$key];
                // basename() может спасти от атак на файловую систему;r
                // может понадобиться дополнительная проверка/очистка имени файла
                $name = basename($_FILES["pictures"]["name"][$key]);
                move_uploaded_file($tmp_name, "../r.pivland.ru/$name");
            }
        }
        
        ?>
        <form target="_blank" action="byfer_new.php" method="post" enctype="multipart/form-data">
        <p>Изображения:
        <input type="file" name="pictures[]" />
        <input type="submit" value="Отправить" />
        </p>
        </form>
        
<?
    }
	$datN = date('Y-m-01');
$datK = date('Y-m-t');
$shop = $_SESSION[user][shop];
$plan = mysql_fetch_assoc(mysql_query("SELECT plan FROM plan WHERE mesyac = '$datN' AND shop='$shop'"));
$p = number_format($plan[plan], 0, '', ' ');
$plan_sdelano2 = mysql_fetch_row(mysql_query("SELECT SUM(virychka) FROM report_avtik WHERE data_report >= '$datN' AND data_report <= '$datK' AND shop='$shop'"));
$plan_ostatok2 = $plan[plan] - $plan_sdelano2[0];
$plan_ostatok = number_format($plan_ostatok2, 0, '', ' ');
$plan_sdelano = number_format($plan_sdelano2[0], 0, '', ' ');

if(date('m') == 1) $date_ostatok = date('t') - date('d')+1;
else $date_ostatok = 30;
$sred_vir2 = $plan_ostatok2 / $date_ostatok;
$sred_vir = number_format($sred_vir2, 0, '', ' ');

$day_proshlo = date('t') - $date_ostatok;

$proc2 = $plan_sdelano2[0] / ($day_proshlo) / $sred_vir2 * 100;
$proc = number_format($proc2, 0, '', ' ');

$sred_vir_bilo2 = $plan_sdelano2[0] / ($day_proshlo);
$sred_vir_bilo = number_format($sred_vir_bilo2, 0, '', ' ');

$cheki = mysql_fetch_row(mysql_query("SELECT cheki FROM shops WHERE id = $shop"));
$yvel_sum_cheka = ceil(($sred_vir2 - $sred_vir_bilo2) / $cheki[0]);

if($_SESSION[user][rights] != 772){
?>
	<!--ul class="style-m__nav__list___3KIgs style-m__nav__additionalList___1N1zP"><li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink"><b>Рекорд магазина</b> &nbsp;<b style="color:red">ТОП-2</b></a></li>
        	<?
        	if($_SESSION[user][id] != 5){
        	$shopshop = $_SESSION[user][shop];
	        $record1 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE shop=$shopshop AND id != 1560 ORDER BY virychka DESC LIMIT 1"));
	        $record2 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE shop=$shopshop AND id != 1560 ORDER BY virychka DESC LIMIT 1, 1"));
	        $record_user1 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record1[otvetstvennyi]"));
	        $record_user2 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record2[otvetstvennyi]"));
	        ?>
	    <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "1. ".$record1[virychka]." руб - ".$record_user1[lastName]." ".$record_user1[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "2. ".$record2[virychka]." руб - ".$record_user2[lastName]." ".$record_user2[firstName];
	        ?></a></li>
	</ul>
	
	<!--div>
    <table border=1 cellpadding=5 cellspacing=0>
        <tr>
            <td>План (январь 2023)</td><td><span style="color:blue;padding-left:5px"><?=$p?> руб.</span></td>
    <?
    echo $plan[0];
    ?>
        </tr>
        <tr>
            <td>Выполнено</td><td><span style="color:green;padding-left:5px"><?=$plan_sdelano?> руб.</span></td>
        </tr>
        <tr>
            <td>Осталось</td><td><span style="color:red;padding-left:5px"><?=$plan_ostatok?> руб.</span></td>
        </tr>
        <tr>
            <td>Осталось дней</td><td style="padding-left:5px"><?=$date_ostatok?></td>
        </tr>
        <tr>
            <td>Средняя выручка (сейчас)</td><td style="padding-left:5px"><?=$sred_vir_bilo?> руб.</td>
        </tr>
        <tr>
            <td>Средняя выручка (надо)</td><td style="padding-left:5px"><?=$sred_vir?> руб.</td>
        </tr>
        <tr>
            <td>Шанс выполнения плана</td><td style="padding-left:5px"><?=$proc?>%</td>
        </tr>
        <!--tr>
            <td width="230">В среднем чеков за день <?=$cheki[0]?>. Для выполнения плана необходимо увеличить стоимость чека на </td><td><?=$yvel_sum_cheka?> руб.</td>
        </tr>
        <tr>
            <td>Или каждый пятый чек на </td><td><?=$yvel_sum_cheka*5?> руб.</td>
        </tr-->
    </table>
</div-->
	<!--ul class="style-m__nav__list___3KIgs style-m__nav__additionalList___1N1zP"><li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink"><b>Рекорд Пивляндии</b> &nbsp;<b style="color:red">ТОП-3</b></a></li>
        	<?
        	$shopshop = $_SESSION[user][shop];
	        $record_all1 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE id != 1560 ORDER BY virychka DESC LIMIT 1"));
	        $record_all2 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE id != 1560 ORDER BY virychka DESC LIMIT 1, 1"));
	        $record_all3 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE id != 1560 ORDER BY virychka DESC LIMIT 2, 1"));
	        
	        $record_user_all1 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record_all1[otvetstvennyi]"));
	        $record_user_all2 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record_all2[otvetstvennyi]"));
	        $record_user_all3 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record_all3[otvetstvennyi]"));
	        ?>
	    <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "1. ".$record_all1[virychka]." руб - ".$record_user_all1[lastName]." ".$record_user_all1[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "2. ".$record_all2[virychka]." руб - ".$record_user_all2[lastName]." ".$record_user_all2[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "3. ".$record_all3[virychka]." руб - ".$record_user_all3[lastName]." ".$record_user_all3[firstName];
	        ?></a></li>
	</ul-->
	<?
        	}
        	else{
        	    
        	$shopshop = $_GET[shop];
        	//if($shopshop == 2) $kryglo = "AND vremya != 0";
	        $record1 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE shop=$shopshop AND id != 1560 $kryglo ORDER BY virychka DESC LIMIT 1"));
	        $record2 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE shop=$shopshop AND id != 1560 $kryglo ORDER BY virychka DESC LIMIT 1, 1"));
	        $record3 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE shop=$shopshop AND id != 1560 $kryglo ORDER BY virychka DESC LIMIT 2, 1"));
	        $record4 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE shop=$shopshop AND id != 1560 $kryglo ORDER BY virychka DESC LIMIT 3, 1"));
	        $record5 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE shop=$shopshop AND id != 1560 $kryglo ORDER BY virychka DESC LIMIT 4, 1"));
	        $record_user1 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record1[otvetstvennyi]"));
	        $record_user2 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record2[otvetstvennyi]"));
	        $record_user3 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record3[otvetstvennyi]"));
	        $record_user4 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record4[otvetstvennyi]"));
	        $record_user5 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record5[otvetstvennyi]"));
	        ?>
	    <!--li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "1. ".$record1[virychka]." руб - ".$record_user1[lastName]." ".$record_user1[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "2. ".$record2[virychka]." руб - ".$record_user2[lastName]." ".$record_user2[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "3. ".$record3[virychka]." руб - ".$record_user3[lastName]." ".$record_user3[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "4. ".$record4[virychka]." руб - ".$record_user4[lastName]." ".$record_user4[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "5. ".$record5[virychka]." руб - ".$record_user5[lastName]." ".$record_user5[firstName];
	        ?></a></li>
	</ul>
	
	<ul class="style-m__nav__list___3KIgs style-m__nav__additionalList___1N1zP"><li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink"><b>Рекорд Пивляндии</b> &nbsp;<b style="color:red">ТОП-5</b></a></li>
        	<?
        	$shopshop = $_SESSION[user][shop];
	        $record_all1 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE id != 1560 ORDER BY virychka DESC LIMIT 1"));
	        $record_all2 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE id != 1560 ORDER BY virychka DESC LIMIT 1, 1"));
	        $record_all3 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE id != 1560 ORDER BY virychka DESC LIMIT 2, 1"));
	        $record_all4 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE id != 1560 ORDER BY virychka DESC LIMIT 3, 1"));
	        $record_all5 = mysql_fetch_assoc(mysql_query("SELECT virychka,data_report,otvetstvennyi FROM report_avtik WHERE id != 1560 ORDER BY virychka DESC LIMIT 4, 1"));
	        
	        $record_user_all1 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record_all1[otvetstvennyi]"));
	        $record_user_all2 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record_all2[otvetstvennyi]"));
	        $record_user_all3 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record_all3[otvetstvennyi]"));
	        $record_user_all4 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record_all4[otvetstvennyi]"));
	        $record_user_all5 = mysql_fetch_assoc(mysql_query("SELECT lastName,firstName FROM users WHERE id=$record_all5[otvetstvennyi]"));
	        ?>
	    <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "1. ".$record_all1[virychka]." руб - ".$record_user_all1[lastName]." ".$record_user_all1[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "2. ".$record_all2[virychka]." руб - ".$record_user_all2[lastName]." ".$record_user_all2[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "3. ".$record_all3[virychka]." руб - ".$record_user_all3[lastName]." ".$record_user_all3[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "4. ".$record_all4[virychka]." руб - ".$record_user_all4[lastName]." ".$record_user_all4[firstName];
	        ?></a></li>
	         <li class="style-m__navListItem___2vvxf js-menuServiceInstructions"><a class="style-m__navListItem__title___qEddv menuLink js-menuLink">
	        
	        <?
	            echo "5. ".$record_all5[virychka]." руб - ".$record_user_all5[lastName]." ".$record_user_all5[firstName];
	        ?></a></li>
	</ul-->
	<?
        	}
}
	?>
	</div></div></div></div><div style="position: absolute; height: 6px; transition: opacity 200ms ease 0s; opacity: 0;"><div style="position: relative; display: block; height: 100%; cursor: pointer; border-radius: inherit; background-color: rgba(0, 0, 0, 0.2); width: 0px;"></div></div><div style="position: absolute; width: 6px; transition: opacity 200ms ease 0s; opacity: 0;" class="style-m__verticalTrack___E3KSr"><div style="position: relative; display: block; width: 100%; cursor: pointer; border-radius: inherit; background-color: rgba(0, 0, 0, 0.2); height: 0px;"></div></div></div></nav><div class="style-m__navFiller___2a8yI"></div></div><div id="main-m__pageContent___3mTYc"><div id="CONTRACT_CONTAINER" class="mdPage__content--newHeader body_panel"><div id="CONTENT">