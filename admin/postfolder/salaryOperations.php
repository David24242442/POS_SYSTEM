<?php
	include('../../postfolder/connexion.php');
if(isset($_POST['workerNameInput'])){
	$req = $bdd->prepare ('SELECT s_name, ID FROM workers where (s_name LIKE ? OR ID LIKE ?) ORDER BY s_name ');
	$req->execute(array('%'.$_POST['value'].'%','%'.$_POST['value'].'%'));
		$reqq = $req->fetchAll();
		$tc = json_encode($reqq);
		echo $tc;
}

if(isset($_POST['addFormID'])){
	$req = $bdd->prepare('INSERT INTO workersIncome(wi_userID,wi_income) VALUES(?,?)');
	$req->execute(array(htmlspecialchars($_POST['addFormID']),htmlspecialchars($_POST['addFormPrice'])));
	header('location:../salaryInfo.php?success=Added successfully');
	exit;
}
if(isset($_POST['uWorkerNameInput'])){
	$req = $bdd->prepare ('SELECT wi_userID,wi_income, s_name FROM workersIncome wi, workers s WHERE wi_userID = ID AND (wi_userID LIKE ? OR s_name LIKE ?) ORDER BY wi_userID ');
	$req->execute(array('%'.$_POST['value'].'%','%'.$_POST['value'].'%'));
		$reqq = $req->fetchAll();
		$tc = json_encode($reqq);
		echo $tc;
}
if(isset($_POST['updateFormID'])){
		$rq = $bdd->prepare('UPDATE workersIncome SET wi_income = ? WHERE wi_userID = ?');
		$rq->execute(array(htmlspecialchars($_POST['updateFormPrice']),htmlspecialchars($_POST['updateFormID'])));
		header('location:../salaryInfo.php?success=Edited successfully');
}
if(isset($_POST['overtime'])){
	$req = $bdd->prepare('INSERT INTO overtimeRecord(o_s_userID, o_numberOfTimes, o_recordTime) VALUES(?,?,NOW())');
	$req->execute(array(htmlspecialchars($_POST['ID']),htmlspecialchars($_POST['numberOfTime'])));
	header('location:../salaryDetails.php?ID='.htmlspecialchars($_POST['ID']).'&success=Added successfully');
	exit;
}
if(isset($_POST['bonus'])){
	$req = $bdd->prepare('INSERT INTO bonus(b_s_userID, b_amount, b_recordTime) VALUES(?,?,NOW())');
	$req->execute(array(htmlspecialchars($_POST['ID']),htmlspecialchars($_POST['bonusAmount'])));
	header('location:../salaryDetails.php?ID='.htmlspecialchars($_POST['ID']).'&success=Added successfully');
	exit;
}
if(isset($_POST['loan'])){
	$req = $bdd->prepare('INSERT INTO deduction(d_s_userID, d_amount, d_type, d_recordTime) VALUES(?,?,?,NOW())');
	$req->execute(array(htmlspecialchars($_POST['ID']),htmlspecialchars($_POST['loanAmount']),"loan"));
	header('location:../salaryDetails.php?ID='.htmlspecialchars($_POST['ID']).'&success=Added successfully');
	exit;
}
if(isset($_POST['pay'])){
	$req = $bdd->prepare('INSERT INTO salary(salary_userID, salary_amount, basicPay, bonusAmount, overtimeMoney, taxes, paybackAmount, currentLoan, salary_time) VALUES(?,?,?,?,?,?,?,?,NOW())');
	$req->execute(array(htmlspecialchars($_POST['ID']),htmlspecialchars($_POST['payAmount']),htmlspecialchars($_POST['basicPay']),htmlspecialchars($_POST['bonusAmount']),htmlspecialchars($_POST['overtimeMoney']),htmlspecialchars($_POST['taxes']),htmlspecialchars($_POST['paybackAmount']),htmlspecialchars($_POST['cLoan'])));

	$reqUB = $bdd->prepare('UPDATE bonus SET b_check = "Check" WHERE b_s_userID =?');
	$reqUB->execute(array(htmlspecialchars($_POST['ID'])));

	$reqUO = $bdd->prepare('UPDATE overtimeRecord SET o_check = "Check" WHERE o_s_userID =?');
	$reqUO->execute(array(htmlspecialchars($_POST['ID'])));
	if($_POST['paybackAmount'] != -0){
		$reqD = $bdd->prepare('INSERT INTO deduction(d_s_userID, d_amount, d_type, d_recordTime) VALUES(?,?,?,NOW())');
		$reqD->execute(array(htmlspecialchars($_POST['ID']),htmlspecialchars($_POST['paybackAmount']),"payback"));
	}
	echo 'ok';
}
