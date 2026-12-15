<?php
include('../../postfolder/connexion.php');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if(isset($_GET['itemfetch'])){

	$item = htmlspecialchars($_GET['itemCode']);

	$itemreq = $bdd->prepare("
		SELECT 
			item_id as itemId,
			item_name as itemName,
			item_price itemPrice,
			item_barcode as itemBarcode
		FROM item
		WHERE 
			item_id = ?
			OR item_barcode = ?
		LIMIT 1
	");
	$itemreq->execute(array($item,$item));

	if($itemreq->rowCount()){
		$record = $itemreq->fetch();
		echo json_encode([
			'result' => true,
			'item' => $record
		]);
	}else{
		echo json_encode([
			'result' => false,
			'item' => null
		]);
	}
	
}