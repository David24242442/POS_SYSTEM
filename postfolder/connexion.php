<?php 
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

		try{
			$bdd = new PDO('mysql:host=localhost;dbname=rain;charset=utf8', 'root', '',array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
		}
		catch(Exception $e)
		{
			die('erreur : '.$e->getMessage());
		}
	

	$langdata = $bdd->query('SELECT store_lang FROM options WHERE id = 1');
	$langgdata = $langdata->fetch();
	$ldata = $langgdata['store_lang'];

	$_SERVER['DOCUMENT_ROOT'] = 'C:\xampp\htdocs\old\rain';

	include($_SERVER['DOCUMENT_ROOT'].'/lang/'.$ldata.'.inc');

	include('functions.php');

	
	
?>
