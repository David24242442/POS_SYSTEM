<?php
	include('../../postfolder/connexion.php');
if(isset($_POST['messageNotRead'])){
	$req = $bdd->query('SELECT * FROM complain WHERE seen = "" ORDER BY c_date DESC');
	$reqq = $req->fetchAll();
	$tc = json_encode($reqq);
	echo $tc;
}
if(isset($_POST['messageAll'])){
	$req = $bdd->query('SELECT * FROM complain ORDER BY c_date DESC');
	$reqq = $req->fetchAll();
	$tc = json_encode($reqq);
	echo $tc;
}