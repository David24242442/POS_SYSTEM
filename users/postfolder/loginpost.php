<?php
	include('connexion.php');


	$req = $bdd->prepare("SELECT ID, s_password FROM workers WHERE ID = ? AND s_password = ? AND s_category = 'Cashier' ");
	$req->execute(array($_POST['ID'], md5($_POST['s_password'])));
	$reqResult = $req->fetch();
	if($req->rowCount() == 0){
		if(((int)$_COOKIE['error'] +1) < 3){
			setcookie('error', (int)$_COOKIE['error'] +1, time() + 3*60,'/');
			header('location:../login.php?error=Wrong credentials');
			exit;
		}else{
			setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');
			setcookie('lock', time()+3*60, time() + 3*60,'/');
			header('location:../login.php?error=Wrong credentials');
			exit;
		}
	}else{
		session_start();
		setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');

		$_SESSION['ID'] = $reqResult['ID'];
		$_SESSION['s_password'] = $reqResult['s_password'];
		header('location:../index.php');
		exit;
	}
