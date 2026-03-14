<?php
session_start();	
include('../../postfolder/connexion.php');


if(isset($_POST['recordPettyCash'])){
	
	$rq = $bdd->prepare('INSERT INTO pettycash(pc_staff_id, pc_amount, pc_reason, pc_recording_staffs, pc_date) VALUES(?,?,?,?,NOW())');
	$rq->execute(array(htmlspecialchars($_POST['cashier']),  htmlspecialchars($_POST['amount']),  htmlspecialchars($_POST['reason']),$_SESSION['username']));

	header('location:../pettycashreport.php?success='._Successfullyrecorded);
}

?>