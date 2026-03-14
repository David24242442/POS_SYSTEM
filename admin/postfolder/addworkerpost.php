<?php
	
include('../../postfolder/connexion.php');

	if($_POST['s_gender'] == 'Choose'){
		header('location:../workers.php?error='._Vousdevezchoisirunsexe);
		exit;
	}
	

	$rq = $bdd->prepare('INSERT INTO workers(ID,s_name, s_gender, s_address, s_phone, s_dob, s_category, s_password,s_dateRecorded) VALUES(?,?,?,?,?,?,?,?,NOW())');
	$rq->execute(array(htmlspecialchars($_POST['ID']),htmlspecialchars($_POST['s_name']),  htmlspecialchars($_POST['s_gender']), htmlspecialchars($_POST['s_address']), htmlspecialchars($_POST['s_phone']), htmlspecialchars($_POST['s_dob']),htmlspecialchars($_POST['s_category']),md5($_POST['s_password'])));

	$req = $bdd->prepare('INSERT INTO workersIncome(wi_userID,wi_income) VALUES(?,?)');
	$req->execute(array(htmlspecialchars($_POST['ID']),htmlspecialchars($_POST['salaryAmount'])));
	
	header('location:../workers.php?success='._accountsuccessfullycreated);
?>