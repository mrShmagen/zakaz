<?
session_start();
if($_SESSION[user][shop] == 7777 || $_SESSION[user][shop] == 777){
mysql_connect('localhost', 'u1677858_zayavki', 'qwertyasd100');
mysql_select_db('u1677858_kod');
mysql_query("SET NAMES utf8");

//print_r($_POST);

if($_POST[byfer_red]){
	$byfer_checkbox = isset($_POST['drop']) ? 1 : 0;

mysql_query("UPDATE byfer SET 
    kratnost='".mysql_real_escape_string($_POST['krat'])."',
    shop_1='".mysql_real_escape_string($_POST['shop_byf_1'])."',
    shop_2='".mysql_real_escape_string($_POST['shop_byf_2'])."',
    shop_3='".mysql_real_escape_string($_POST['shop_byf_3'])."',
    shop_4='".mysql_real_escape_string($_POST['shop_byf_4'])."',
    shop_5='".mysql_real_escape_string($_POST['shop_byf_5'])."',
    shop_6='".mysql_real_escape_string($_POST['shop_byf_6'])."',
    shop_7='".mysql_real_escape_string($_POST['shop_byf_7'])."',
    byfer='$byfer_checkbox'
WHERE id=".(int)$_POST['id']) or die(mysql_error());

    echo '<script type="text/javascript">
            window.close();
          </script>';

}

}
?>