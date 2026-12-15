<?php
session_start();	
include('../../postfolder/connexion.php');

if(isset($_POST['c_customerName'])){
	
	$rq = $bdd->prepare('INSERT INTO complain(c_title, c_complain, c_salesrecorder, c_customerName, phoneNumber, c_date) VALUES(?,?,?,?,?,NOW())');
	$rq->execute(array(htmlspecialchars($_POST['c_title']),  htmlspecialchars($_POST['c_complain']), $_SESSION['ID'], htmlspecialchars($_POST['c_customerName']), htmlspecialchars($_POST['phoneNumber'])));

	echo 'ok';

}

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
if(isset($_POST['recordPettyCash'])){
	$rq = $bdd->prepare('
        INSERT INTO 
        pettycash(
            pc_receiver, 
            pc_amount, 
            pc_reason, 
            pc_recording_staffs, 
            pc_category_id,
            pc_date) 
        VALUES(?,?,?,?,?,NOW())');
	$rq->execute(array(
        htmlspecialchars($_POST['receiver']),  
        htmlspecialchars($_POST['amount']),  
        htmlspecialchars($_POST['reason']),
        $_SESSION['ID'],
        htmlspecialchars($_POST['expensecategory'])
    ));

    $expense = $bdd->lastInsertId();

    logActivity($bdd, $_SESSION['ID'], 'Created expense', 'User', 'Expense', $expense);

    echo 'ok';
}

if(isset($_POST['addcustomer'])){
	
	$rq = $bdd->prepare('INSERT INTO 
			customers(co_name, co_contact, co_gender, co_dob, co_creation_date) 
			VALUES(?,?,?,?,NOW())
		');
	$rq->execute(array(
		htmlspecialchars($_POST['name']),  
		htmlspecialchars($_POST['phone']), 
		htmlspecialchars($_POST['gender']),
		htmlspecialchars($_POST['dob']) ? htmlspecialchars($_POST['dob']) : NULL
	));

	$customer = $bdd->lastInsertId();

	logActivity($bdd,$_SESSION['ID'], 'Created customer', 'User', 'customer', $customer);

	echo 'ok';
}

if(isset($_POST['customerUpdate'])){
	
	$rq = $bdd->prepare('UPDATE customers SET co_name =?, co_contact =?, co_gender =?, co_dob =?, co_location = ?, co_updated_at = NOW() WHERE co_id = ?
		');
	$rq->execute(array(
		htmlspecialchars($_POST['name']),  
		htmlspecialchars($_POST['phone']), 
		htmlspecialchars($_POST['gender']),
		htmlspecialchars($_POST['dob']) ? htmlspecialchars($_POST['dob']) : NULL,
		htmlspecialchars($_POST['co_location']),
		htmlspecialchars($_POST['co_id'])
	));

	logActivity($bdd,$_SESSION['ID'], 'Updated customer', 'User', 'customer', htmlspecialchars($_POST['co_id']));

	echo 'ok';
}
?>