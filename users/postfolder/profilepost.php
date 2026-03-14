<?php
session_start();
include('connexion.php');
	$req = $bdd->prepare('SELECT s_password FROM workers WHERE s_id = ?');
	$req->execute(array(htmlspecialchars($_POST['s_id'])));
	$reqq = $req->fetch();


	if(isset($_POST['s_name'])){
		if(md5($_POST['password']) != $reqq['s_password']){
			header('location:../profile.php?rError=The password is incorrect');
			exit;
		}
		$req = $bdd->prepare('UPDATE workers SET s_name = ?, s_address = ?, s_phone = ?, ID = ? WHERE s_id = ?');
		$req->execute(array(htmlspecialchars($_POST['s_name']),htmlspecialchars($_POST['s_address']), htmlspecialchars($_POST['s_phone']),htmlspecialchars($_POST['ID']), htmlspecialchars($_POST['s_id'])));

		$_SESSION['ID'] = htmlspecialchars($_POST['ID']);
		header('location:../profile.php?rSuccess=Changes made successfully');
		exit;
		
	}else{
		
		if(md5($_POST['oPassword']) != $reqq['s_password']){
			header('location:../profile.php?error=The old password is incorrect');
			exit;
		}
		if($_POST['nPassword'] != $_POST['cNPassword']){
			header('location:../profile.php?error=Both new password don\'t match');
			exit;
		}

		$req = $bdd->prepare('UPDATE workers SET s_password = ? WHERE s_id = ?');
		$req->execute(array(md5($_POST['nPassword']), htmlspecialchars($_POST['s_id'])));
		$_SESSION['password'] = md5($_POST['nPassword']);
		header('location:../profile.php?success=Password changed successfully');
		exit;
	}
