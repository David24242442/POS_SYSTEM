<?php	
include('../../postfolder/connexion.php');

	$discstatus = isset($_POST['store_is_disc_active']) ? 1 : 0;

	$rq = $bdd->prepare('UPDATE options 
			SET 
				store_name = ?,
				store_address = ?,
				store_phone = ?,
				store_email = ?,
				st_tax = ?,
				store_lang = ?,
				store_is_disc_active = ?
			WHERE id = 1');
	$rq->execute(array(htmlspecialchars($_POST['st_name']),htmlspecialchars($_POST['st_address']),  htmlspecialchars($_POST['st_phone']), htmlspecialchars($_POST['st_email']), htmlspecialchars($_POST['st_tax']), htmlspecialchars($_POST['st_lang']), $discstatus));

	echo 'ok';
	
?>