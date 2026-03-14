<?php
	
include('../../postfolder/connexion.php');

if(isset($_POST['s_password'])){
	$req = $bdd->prepare('UPDATE workers SET s_password=? WHERE ID =?');
	$req->execute(array(md5($_POST['s_password']),htmlspecialchars($_POST['ID'])));
	header('location:../workerDetails.php?ID='.htmlspecialchars($_POST['ID']).'&success='._Modificationsuccess);
}
if(isset($_POST['s_name'])){
	
	
	$req = $bdd->prepare('UPDATE workers SET s_name=?, s_gender=?, s_address= ?, s_phone = ?, s_category =?, s_dob=? WHERE ID =?');
	$req->execute(array(htmlspecialchars($_POST['s_name']),htmlspecialchars($_POST['s_gender']), htmlspecialchars($_POST['s_address']),htmlspecialchars($_POST['s_phone']),htmlspecialchars($_POST['s_category']), htmlspecialchars($_POST['s_dob']),  htmlspecialchars($_POST['ID'])));


	$reqS = $bdd->prepare('UPDATE workersincome SET wi_income=? WHERE wi_userID =?');
	$reqS->execute(array( htmlspecialchars($_POST['salary']), htmlspecialchars($_POST['ID'])));

	header('location:../workerDetails.php?ID='.htmlspecialchars($_POST['ID']).'&success='._Modificationsuccess);
}