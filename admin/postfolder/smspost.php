<?php
session_start();
include('../../postfolder/connexion.php');
include_once('../../includes/smssenderconfig.php');


	// $gender = '';
	// $genderQuery = '';

	// if(isset($_POST['cl_gender']) AND $_POST['cl_gender']){
	// 	$gender = htmlspecialchars($_POST['cl_gender']);
	// 	$genderQuery = "AND cl_gender = '".$gender."'";
	// }


	// $dojStartQuery = '';
	// $dojStart = '';
	// if(isset($_POST['dojStart']) AND htmlspecialchars($_POST['dojStart'])){
	// 	$dojStart = htmlspecialchars($_POST['dojStart']);
	// 	$dojStartQuery = "AND cl_doj >= '".htmlspecialchars($_POST['dojStart'])." 00:00:00'";
	// }

	// $dojEndQuery = '';
	// $dojEnd = '';
	// if(isset($_POST['dojEnd']) AND htmlspecialchars($_POST['dojEnd'])){
	// 	$dojEnd = htmlspecialchars($_POST['dojEnd']);
	// 	$dojEndQuery = "AND cl_doj <= '".htmlspecialchars($_POST['dojEnd'])." 23:59:59'";
	// }

	$req = $bdd->prepare("SELECT co_contact, co_name  
		FROM customers
		WHERE co_stopsms = 0 
		
		");
		// ".$genderQuery."
		// ".$dojStartQuery." 
		// ".$dojEndQuery."

	$req->execute();
	
	

	while($reqq = $req->fetch()){

		$data = [
	        'message' => str_replace('[name]', $reqq['co_name'] ,htmlspecialchars($_POST['texttosend'])),
	        'tel' => $reqq['co_contact'],
	    ];

    	SMS::sendSMS($data);

		
	}

echo 'ok';

	