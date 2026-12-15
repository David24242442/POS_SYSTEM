<?php
	include('connexion.php');

	$req = $bdd->prepare("SELECT * 
		FROM workers 
		WHERE 
			ID = ? 
			AND s_password = ? 
			AND s_status = 1
			AND ( s_category = 'Cashier' OR isadmin = 1 )
	");
	$req->execute(array(htmlspecialchars($_POST['username']), md5($_POST['password'])));
	$reqResult = $req->fetch();


	if($req->rowCount() == 0 ) {
		if(((int)$_COOKIE['error'] +1) < 3){
			setcookie('inactive', 'ok', time() -1,'/');
			setcookie('error', (int)$_COOKIE['error'] +1, time() + 3*60,'/');
			header('location:../index.php?error='._wrongcred);
			exit;
		}else{
			setcookie('inactive', 'ok', time() -1,'/');
			setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');
			setcookie('lock', time()+3*60, time() + 3*60,'/');
			header('location:../index.php?error='._wrongcred);
			exit;
		}
	}
	else{

		session_start();
		setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');

		if($reqResult['s_category'] == 'Cashier'){
			$_SESSION['ID'] = $reqResult['ID'];
			$_SESSION['s_password'] = $reqResult['s_password'];

			logActivity($bdd,$_SESSION['ID'], 'Login', 'User', 'Login');

			header('location:../users/dashboard.php');
			exit;
		}else{
			$_SESSION['username'] = $reqResult['ID'];

			logActivity($bdd,$_SESSION['username'], 'Login', 'Admin', 'Login');
			
			header('location:../admin/dashboard.php');
			exit;
		}



	}

	// if($_POST['username'] == "admin"){
	// 	$req = $bdd->prepare("SELECT * FROM workers WHERE ID = 'admin' AND s_password = ?");
	// 	$req->execute(array(htmlspecialchars(md5($_POST['password']))));
	// 	$reqResult = $req->fetch();

	// 	if($req->rowCount() == 0 ){
	// 		if(((int)$_COOKIE['error'] +1) < 3){
	// 			setcookie('inactive', 'ok', time() -1,'/');
	// 			setcookie('error', (int)$_COOKIE['error'] +1, time() + 3*60,'/');
	// 			header('location:../index.php?error='._wrongcred);
	// 			exit;
	// 		}else{
	// 			setcookie('inactive', 'ok', time() -1,'/');
	// 			setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');
	// 			setcookie('lock', time()+3*60, time() + 3*60,'/');
	// 			header('location:../index.php?error='._wrongcred);
	// 			exit;
	// 		}
	// 	}else{
	// 		session_start();
	// 		setcookie('error', (int)$_COOKIE['error'] +1, time() -1,'/');

	// 		$_SESSION['username'] = 'admin';
			
	// 		header('location:../admin/dashboard.php');
	// 	}
	// }
	// else{

		

	// }




	
	

