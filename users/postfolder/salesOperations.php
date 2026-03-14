<?php 
session_start();
include("../../postfolder/connexion.php");


if(isset($_GET['init'])){
	$req = $bdd->prepare ('
		SELECT i.item_id
				, i.item_name
				, if(i.isbv =0,i.item_buy_price, it.item_price* i.bv_qty) as item_buy_price
				-- , i.item_buy_price
				, i.item_price
				, i.item_quantity as item_quantity
				, it.item_quantity as main_item_qty
				, i.bv_item_id
				, i.bv_qty
				, floor(it.item_quantity/i.bv_qty) As existing_qty
				, i.item_isstockable
				, i.item_barcode
		FROM item i left join item it 
			ON i.bv_item_id = it.item_id  
		WHERE i.item_disabled != "disabled" AND i.deleted_at is NULL
	');
	$req->execute(array());
	$reqq = $req->fetchAll();


	$reqCustomers = $bdd->query('SELECT co_id, co_name, co_contact FROM customers WHERE co_status = 1 ');
	$reqqCustomers = $reqCustomers->fetchAll();

	$reqPayments = $bdd->query('SELECT name, id, referencerequired FROM payment_methods WHERE status = 1 ');
	$reqqPayment = $reqPayments->fetchAll();

	$reqChannels = $bdd->query('SELECT name, id FROM order_channels WHERE status = 1 ');
	$reqqChannels = $reqChannels->fetchAll();

	$reqConfig = $bdd->query('SELECT store_is_disc_active FROM options  ');
	$reqConfig = $reqConfig->fetch();

	$tc = json_encode(['products' => $reqq, 
		'customers' => $reqqCustomers, 
		'payment_methods' => $reqqPayment,
		'config' => $reqConfig,
		'channels' => $reqqChannels
	]);
	echo $tc;
}

if(isset($_POST['itemInput'])){
	$req = $bdd->prepare ('
		SELECT i.item_id
				, i.item_name
				, if(i.isbv =0,i.item_buy_price, it.item_price* i.bv_qty) as item_buy_price
				-- , i.item_buy_price
				, i.item_price
				, i.item_quantity as item_quantity
				, it.item_quantity as main_item_qty
				, i.bv_item_id
				, i.bv_qty
				, floor(it.item_quantity/i.bv_qty) As existing_qty
				, i.item_isstockable
				, i.item_barcode
		FROM item i left join item it 
			ON i.bv_item_id = it.item_id  
		WHERE 
			(i.item_name LIKE ? OR i.item_barcode = ?) 
			AND i.item_disabled != "disabled" AND i.deleted_at is NULL
		');
	$req->execute(array('%'.$_POST['value'].'%', $_POST['value']));
		$reqq = $req->fetchAll();
		$tc = json_encode($reqq);
		echo $tc;
}

if(isset($_POST['sale'])){

	$lastArray = [];
	$totalStockAffected = 0;
	$totalSalesBuyingCost = 0;

	foreach ($_POST['cart'] as $ci) {
		
		$price = $ci['product']['item_price'];
		$qty = $ci['qty'];
		$bv_item_id = $ci['product']['bv_item_id'];
		$bv_qty = $ci['product']['bv_qty'];
		$item_isstockable = $ci['product']['item_isstockable'];

		$buy_price = $ci['product']['item_buy_price']*$qty;

		$affectedItemId = $ci['product']['item_id'];
		$stockAffected = $qty;

		if($bv_qty > 0) $stockAffected = $qty * $bv_qty ;
		if($bv_item_id > 0) $affectedItemId = $bv_item_id;

		$lastArray[$ci['product']['item_id']] = [$price, $qty, $affectedItemId, $stockAffected, $item_isstockable, $buy_price, $ci['total']];

		$totalStockAffected += $stockAffected;
		$totalSalesBuyingCost += $buy_price;

	}
	
	$discountpercent = isset($_POST['discountpercent']) ? 1 : 0;
	$req = $bdd->prepare('INSERT INTO 
			sales(
				sa_customer,
				sa_itemQuantity,
				sa_totalQtyAffected, 
				sa_totalSalesBuyingCost,
				grandtotal, 
				sa_totalPrice,
				discountPercentage,
				discountvalue, 
				discount,
				sa_date, 
				sa_time,
				sa_delivery,
				note,
				sa_s_ID,
				sa_type,
				sa_online_id
			) 
			VALUES(?,?,?,?,?,?,?,?,?,NOW(),NOW(),?,?,?,?,?)');
	$req->execute(array(
			htmlspecialchars($_POST['customer_id']),
			$totalStockAffected,
		  	$totalStockAffected,
		  	$totalSalesBuyingCost, 
			htmlspecialchars($_POST['grandtotal']),
			htmlspecialchars($_POST['netAmount']),
			$discountpercent,
			$_POST['discountvalue'] ? htmlspecialchars($_POST['discountvalue']) : 0,
			htmlspecialchars($_POST['discounttotal']),
			$_POST['deliveryfee'] ? htmlspecialchars($_POST['deliveryfee']) : 0,
			htmlspecialchars($_POST['note']),
			$_SESSION['ID'],
			htmlspecialchars($_POST['channel']),
			0
		));
	$salesId = $bdd->lastInsertId();

	foreach($lastArray as $key => $element){

		$req = $bdd->prepare('INSERT INTO salesitem(sa_id,sa_item_id,unit_price, saI_quantity,saI_affectedstock, unit_buy_price, total_price) VALUES(?,?,?,?,?,?,?)');
		$req->execute(array($salesId,$key,$element[0],$element[1],$element[3],$element[5],$element[6]));
		
		if($element[4] > 0){
			$rq = $bdd->prepare('UPDATE item SET item_quantity = item_quantity - ?, updated_at = NOW() WHERE item_id = ?');
			$rq->execute(array($element[3],$element[2]));
		}
	}

	foreach ($_POST['addedpayments'] as  $paymentdata) {
		$req = $bdd->prepare('INSERT INTO 
			sale_payment_method(sale_id,amount,payment_method_id, reference) VALUES(?,?,?,?)');
		$req->execute(array(
			$salesId,
			$paymentdata['amount'],
			$paymentdata['pay']['id'],
			$paymentdata['reference']
		));
	}


	echo json_encode(['status' => true,'salesId' => $salesId]);
}

if(isset($_POST['onlinesalesprocessing'])){

	$order_id = htmlspecialchars($_POST['order_id']);

	$reqOrder = $bdd->prepare("
			SELECT sa_id FROM sales 
			WHERE sa_id = ? 
				AND sa_status = 0
				AND sa_online_id > 0
		");
	$reqOrder->execute(array(htmlspecialchars($order_id)));
	$reqqOrder = $reqOrder->fetch();


	if($reqOrder->rowCount() == 0){
		echo json_encode(['status' => false,'message' => "No order found"]);
		exit();
	}

	$req = $bdd->prepare("UPDATE sales SET sa_status = 1, sa_s_ID = ? WHERE sa_id = ?");
	$req->execute(array($_SESSION['ID'], $order_id));

	// $reqOrderItems = $bdd->prepare("SELECT * FROM salesitem WHERE sa_id =? ");
	// $reqOrderItems->execute(array(htmlspecialchars($order_id)));
	// $reqqOrderItems = $reqOrderItems->fetchAll();

	// foreach($reqqOrderItems as $item){
		
	// 	$rq = $bdd->prepare('UPDATE item SET item_quantity = item_quantity - ?,  updated_at = NOW() WHERE item_id = ?');
	// 	$rq->execute(array($item['saI_quantity'],$item['sa_item_id']));
	
	// }


	if(isset($_POST['addedpayments'])){
		foreach ($_POST['addedpayments'] as  $paymentdata) {
			$req = $bdd->prepare('INSERT INTO 
				sale_payment_method(sale_id,amount,payment_method_id, reference) VALUES(?,?,?,?)');
			$req->execute(array(
				$order_id,
				$paymentdata['amount'],
				$paymentdata['pay']['id'],
				$paymentdata['reference']
			));
		}
	}

	echo json_encode(['status' => true,'salesId' => $order_id]);
}

if(isset($_POST['ordercancelling'])){

	
	$reqOrder = $bdd->prepare("SELECT sa_id, sa_cancelled, sa_online_id, sa_type, sa_status FROM sales WHERE sa_id =? AND sa_cancelled <> 'Y' ");
	$reqOrder->execute(array(htmlspecialchars(htmlspecialchars($_POST['order_id']))));
	$order = $reqOrder->fetch();

	if (!$reqOrder->rowCount()) {
		echo json_encode(['result' => false , 'message' => "notvalid"]);
		exit();
	}


	$req = $bdd->prepare("UPDATE sales SET sa_cancelled ='Y' WHERE sa_id = ? ");
	$req->execute(array($order['sa_id']));

	if($order['sa_type'] == 4 && $order['sa_status'] == 0 ){
		echo json_encode(['result' => true , 'message' => "cancelled"]);
		exit();
	}
	
	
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