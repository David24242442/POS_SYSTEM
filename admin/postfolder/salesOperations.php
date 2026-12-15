<?php
	include('../../postfolder/connexion.php');
	
if(isset($_POST['datePicker'])){
	
	$sartDate;
	$endDate = $_POST['value'];
	if($_POST['period'] == 'daily'){
		$sartDate = date('Y-m-d', strtotime('-1 day', strtotime($_POST['value'])));
		
	}
	else if($_POST['period'] == 'weekly'){
		$sartDate = date('Y-m-d', strtotime('-1 week', strtotime($_POST['value'])));
		
	}
	else if($_POST['period'] == 'monthly'){
		$sartDate = date('Y-m-d', strtotime('-1 month', strtotime($_POST['value'])));
		
	}
	else if($_POST['period'] == 'semiAnnual'){
		$sartDate = date('Y-m-d', strtotime('-6 month', strtotime($_POST['value'])));
		
	}
	else if($_POST['period'] == 'annual'){
		$sartDate = date('Y-m-d', strtotime('-1 year', strtotime($_POST['value'])));
		
	}

	$req = $bdd->prepare('SELECT * FROM sales WHERE sa_date > ? AND sa_date <= ? ');
	$req->execute(array($sartDate, $endDate));
	$reqq = $req->fetchAll();
	$tc = json_encode($reqq);
	echo $tc;
}
if(isset($_POST['sort'])){
	$req = $bdd->prepare('SELECT * FROM item WHERE item_icId LIKE ? AND item_name LIKE ? ORDER BY '.$_POST['sortVal'].' ');
	$req->execute(array('%'.$_POST['category'].'%', '%'.$_POST['name'].'%'));
	$reqq = $req->fetchAll();
	$tc = json_encode($reqq);
	echo $tc;
}

if(isset($_POST['ordercancelling'])){

	
	$reqOrder = $bdd->prepare("SELECT sa_id, sa_cancelled, sa_online_id, sa_type, sa_status FROM sales WHERE sa_id =? AND sa_cancelled <> 'Y' ");
	$reqOrder->execute(array(htmlspecialchars($_POST['order_id'])));
	$order = $reqOrder->fetch();

	if (!$reqOrder->rowCount()) {
		echo json_encode(['result' => false , 'message' => "notvalid"]);
		exit();
	}


	$req = $bdd->prepare("UPDATE sales SET sa_cancelled ='Y', sa_cancellationreason = ? WHERE sa_id = ? ");
	$req->execute(array(htmlspecialchars($_POST['cancellationreason']),$order['sa_id']));

	// if($order['sa_type'] == 4 && $order['sa_status'] == 0 ){
	// 	echo json_encode(['result' => true , 'message' => "cancelled"]);
	// 	exit();
	// }
	
	
	$rq = $bdd->prepare("SELECT * FROM item i, salesitem saI WHERE saI.sa_item_id = i.item_id AND sa_id = ?");
	$rq->execute(array($order['sa_id']));


	while($rqq = $rq->fetch()){
		$itemID = $rqq['sa_item_id'];
		if($rqq['isbv']) $itemID = $rqq['bv_item_id'];

		$roq = $bdd->prepare("UPDATE salesitem SET saI_returned = 'Y' WHERE saI_id = ?");
		$roq->execute(array($rqq['saI_id']));

		$roq = $bdd->prepare('UPDATE item SET item_quantity = item_quantity + ?, updated_at = NOW() WHERE item_id = ?');
		$roq->execute(array($rqq['saI_affectedstock'],$itemID));
	}

	

	echo json_encode(['result' => true , 'message' => "cancelled"]);
}

if(isset($_POST['completeLP'])){

	$req = $bdd->prepare('UPDATE sale_payment_method SET completed = 1 WHERE id = ?');
	$req->execute(array(htmlspecialchars($_POST['spm_id'])));
	

	echo 'ok';
}