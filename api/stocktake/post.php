<?php
include('../../postfolder/connexion.php');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$dataReceived = json_decode(file_get_contents("php://input"), true);

if(isset($dataReceived['saveentry'])){

	$reqActivity = $bdd->query('SELECT id, round FROM stock_activity WHERE status = 1 LIMIT 1');
	$reqA = $reqActivity->fetch();

	$reqSave = $bdd->prepare("INSERT INTO 
		stock_activity_items(activity_id, zone, user, item_id, qty, round, created_at, user_ip)
		VALUES(?, ?, ?, ?, ?, ?, NOW(), ?)
	");
	$reqSave->execute(array(
		htmlspecialchars($reqA['id']),
		htmlspecialchars($dataReceived['zone']),
		htmlspecialchars($dataReceived['user']),
		htmlspecialchars($dataReceived['itemId']),
		htmlspecialchars($dataReceived['qty']),
		htmlspecialchars($reqA['round']),
		$_SERVER['REMOTE_ADDR']
	));

	echo json_encode([
		"result" => true,
		"message" => "entry done"
	]);
}