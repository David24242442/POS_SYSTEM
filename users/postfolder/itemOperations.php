<?php
session_start();
include('../../postfolder/connexion.php');
require '../../vendor/vendor/autoload.php';
	
// error_reporting(E_ERROR | E_PARSE);
// error_reporting(E_ALL & ~E_NOTICE);
// Hide errors from being displayed to the user
ini_set('display_errors', 'Off');
// Log errors to the server's error log
ini_set('log_errors', 'On');
// Report all errors (so they get logged)
error_reporting(E_ALL);


if(isset($_POST['itemUpdate'])){

	$reqSelect = $bdd->prepare('SELECT item_quantity FROM item WHERE item_id = ?');
	$reqSelect->execute(array(htmlspecialchars($_POST['item_id'])));
	$reqqSelect = $reqSelect->fetch();
	
	$isstockable = isset($_POST['item_isstockable']) ? 1 : 0;
	$status = isset($_POST['item_status']) ? '' : 'disabled';

	if(htmlspecialchars($_POST['qty']) != htmlspecialchars($reqqSelect['item_quantity'])){
		
		$reqSqa = $bdd->prepare('INSERT INTO stockquantityadjust(sqa_item_id,sqa_squantity,sqa_equantity,sqa_quantity,sqa_channel,user_id,sqa_time) VALUES(?,?,?,?,"supdate",?,NOW())');

		$reqSqa->execute(array(htmlspecialchars($_POST['item_id']), htmlspecialchars($reqqSelect['item_quantity']), htmlspecialchars($_POST['qty']), (htmlspecialchars($_POST['qty']) - htmlspecialchars($reqqSelect['item_quantity'])), $_SESSION['ID']));
	}
	
	$reqUp = $bdd->prepare('UPDATE 
				item 
			SET 
				item_name=?, 
				item_quantity = ?, 
				item_icId=?,  
				item_barcode =?, 
				
				
				item_threshold = ?,
				item_expiry = ?,
				updated_at = NOW()
			WHERE item_id = ?');

	$reqUp->execute(array(
		htmlspecialchars($_POST['name']),
		htmlspecialchars($_POST['qty']),
		htmlspecialchars($_POST['category']),
		htmlspecialchars($_POST['barcode']), 
		
		htmlspecialchars($_POST['item_threshold']),
		htmlspecialchars($_POST['item_expiry']) ? htmlspecialchars($_POST['item_expiry']) : null,
		htmlspecialchars($_POST['item_id'])
	));

	logActivity($bdd,$_SESSION['ID'], 'Updated product', 'User', 'Stock', htmlspecialchars($_POST['item_id']));
	
	echo 'ok';
}

if(isset($_POST['maxStockLoad'])){
	
	$extensions = strtolower(strrchr($_FILES['file']['name'], '.'));
	if($extensions == '.xlsx') $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
	else if($extensions == '.xls') $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xls();

	$file = $_FILES['file']['tmp_name'];
	$spreadsheet = $reader->load($file);

	$content = $spreadsheet->getSheet(0)->toArray();
	$headers = $content[0];

	$idPosition = 1000;
	$qtyPosition =1000;

	if(in_array('item_id',$content[0])) $idPosition = array_search('item_id',$content[0]);
	if(in_array('item_quantity',$content[0])) $qtyPosition = array_search('item_quantity',$content[0]);
	
	
	for($i=1;$i< count($content);$i++){
		if($idPosition != 1000 && $content[$i][$idPosition]){
			if($qtyPosition != 1000 && $content[$i][$qtyPosition]){
				
				$reqSelect = $bdd->prepare('SELECT item_quantity FROM item WHERE item_id = ?');
				$reqSelect->execute(array(htmlspecialchars($content[$i][$idPosition])));
				$reqqSelect = $reqSelect->fetch();

				if($reqSelect->rowCount()){

				
					$endQty = htmlspecialchars($content[$i][$qtyPosition]) + htmlspecialchars($reqqSelect['item_quantity']);

					if(htmlspecialchars($content[$i][$qtyPosition]) != 0){

						$reqSqa = $bdd->prepare('INSERT INTO stockquantityadjust(sqa_item_id,sqa_squantity,sqa_equantity,sqa_quantity,sqa_channel, user_id, sqa_time) VALUES(?,?,?,?,"stockloading", ?, NOW())');
						$reqSqa->execute(array(htmlspecialchars($content[$i][$idPosition]), htmlspecialchars($reqqSelect['item_quantity']), $endQty, htmlspecialchars($content[$i][$qtyPosition]) , $_SESSION['ID']));

						
						$reqUpdate = $bdd->prepare('UPDATE item SET item_quantity = :endQty, updated_at = NOW() WHERE item_id = :item_id');

						$reqUpdate->bindParam(':item_id', $content[$i][$idPosition], PDO::PARAM_STR, 12);
						$reqUpdate->bindParam(':endQty', $endQty, PDO::PARAM_STR, 12);
						
						$reqUpdate->execute();
					}
				}

			}
		}
	}

	echo 'ok';	
}

if(isset($_GET['sqainit'])){
	$req = $bdd->prepare ('
		SELECT 
			item_id,
			item_name,
			item_quantity,
			item_barcode
		FROM item i   
			
	');
	$req->execute();
	$reqq = $req->fetchAll();

	$tc = json_encode([
		'products' => $reqq, 
		
	]);
	echo $tc;
}

if(isset($_POST['stockaddition'])){
	

	foreach ($_POST['cart'] as $product) {

		$reqSelect = $bdd->prepare('SELECT item_quantity FROM item WHERE item_id = ?');
		$reqSelect->execute(array(htmlspecialchars($product['product']['item_id'])));
		$reqqSelect = $reqSelect->fetch();

		
		$endQty = (int) htmlspecialchars($product['qty']) + (int) htmlspecialchars($reqqSelect['item_quantity']);


		$reqSqa = $bdd->prepare('INSERT INTO stockquantityadjust(sqa_item_id,sqa_squantity,sqa_equantity,sqa_quantity,sqa_channel, user_id, sqa_time) VALUES(?,?,?,?,"stockloading", ?, NOW())');
		$reqSqa->execute(array(htmlspecialchars($product['product']['item_id']), htmlspecialchars($reqqSelect['item_quantity']), $endQty, htmlspecialchars($product['qty']) , $_SESSION['ID']));

		
		$reqUpdate = $bdd->prepare('UPDATE item SET item_quantity = :endQty, updated_at = NOW() WHERE item_id = :item_id');

		$reqUpdate->bindParam(':item_id', $product['product']['item_id'], PDO::PARAM_STR, 12);
		$reqUpdate->bindParam(':endQty', $endQty, PDO::PARAM_STR, 12);
		
		$reqUpdate->execute();
	}

	logActivity($bdd,$_SESSION['ID'], 'Added stock manually', 'User', 'Stock');

	echo 'ok';
}
