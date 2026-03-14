<?php
	include('connexion.php');

if($_POST['ID'] == 'admin' && $_POST['s_password'] == 'pass'){
		session_start();
		setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');

		$_SESSION['username'] = 'admin';
		header('location:../index.php');
		exit;
	}else{
		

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
	}
