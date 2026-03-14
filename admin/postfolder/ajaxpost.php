<?php
session_start();
include('../../postfolder/connexion.php');

if(isset($_POST['addworker'])){
    
    $isadmin = isset($_POST['isadmin']) ? 1 : 0;

    $rq = $bdd->prepare('INSERT INTO workers
        (ID, s_name, s_gender, s_address, s_phone, s_dob, s_category, s_password, isadmin, s_dateRecorded) 
        VALUES(?,?,?,?,?,?,?,?,?,NOW())');
	$rq->execute(array(
        htmlspecialchars($_POST['ID']),
        htmlspecialchars($_POST['s_name']),  
        htmlspecialchars($_POST['s_gender']), 
        htmlspecialchars($_POST['s_address']), 
        htmlspecialchars($_POST['s_phone']), htmlspecialchars($_POST['s_dob']),
        htmlspecialchars($_POST['s_category']),
        md5($_POST['s_password']),
        $isadmin
    ));

	$req = $bdd->prepare('INSERT INTO workersincome(wi_userID,wi_income) VALUES(?,?)');
	$req->execute(array(htmlspecialchars($_POST['ID']),htmlspecialchars($_POST['salaryAmount'])));
	
	echo 'ok';

}

if(isset($_POST['updateworker'])){

    $isadmin = isset($_POST['isadmin']) ? 1 : 0;
    
    $req = $bdd->prepare('UPDATE 
        workers 
        SET 
            s_name=?, 
            s_gender=?, 
            s_address= ?, 
            s_phone = ?, 
            s_category =?, 
            s_dob=?,
            isadmin=?,
            s_updated_time = NOW()
        WHERE 
            ID =?');
	$req->execute(array(
        htmlspecialchars($_POST['s_name']),
        htmlspecialchars($_POST['s_gender']), 
        htmlspecialchars($_POST['s_address']),
        htmlspecialchars($_POST['s_phone']),
        htmlspecialchars($_POST['s_category']), 
        htmlspecialchars($_POST['s_dob']),  
        $isadmin,
        htmlspecialchars($_POST['ID'])
    ));


	$reqS = $bdd->prepare('UPDATE workersincome SET wi_income=? WHERE wi_userID =?');
	$reqS->execute(array( htmlspecialchars($_POST['salaryAmount']), htmlspecialchars($_POST['ID'])));

	echo 'ok';

}

if(isset($_POST['updatepassword'])){

    $req = $bdd->prepare('UPDATE workers SET s_password=?, s_updated_time = NOW() WHERE ID =?');
	$req->execute(array(md5($_POST['s_password']),htmlspecialchars($_POST['ID'])));

    echo 'ok';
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
        $_SESSION['username'],
        htmlspecialchars($_POST['expensecategory'])
    ));

    echo 'ok';
}

if(isset($_POST['updateownpassword'])){

    $rePass = $bdd->prepare('SELECT s_password FROM workers WHERE ID = ?');
	$rePass->execute(array(htmlspecialchars($_SESSION['username'])));
	$rrePass = $rePass->fetch();

	if(md5($_POST['oPassword']) != $rrePass['s_password'] ){
		echo 'wrong';
		exit;
	}

	$req = $bdd->prepare('UPDATE workers SET s_password = ? WHERE ID = ?');
	$req->execute(array(md5($_POST['nPassword']), htmlspecialchars($_SESSION['username'])));
	echo 'ok';
	exit;
}

if(isset($_POST['addcategory'])){

    $req = $bdd->prepare('SELECT * FROM itemcategory WHERE iCName = ?');
    $req->execute(array(htmlspecialchars($_POST['category_name'])));
    $reqq = $req->fetch();

    if($reqq){
        echo 'exist';
        exit;
    }

    $reqAdd = $bdd->prepare('INSERT INTO itemcategory(icId, iCName) VALUES(?,?)');
    $reqAdd->execute(array(slugify(htmlspecialchars($_POST['category_name'])),htmlspecialchars($_POST['category_name'])));

    echo 'ok';
	
}

if(isset($_POST['updatecategory'])){

    $reqUp = $bdd->prepare('UPDATE itemcategory SET iCName=? WHERE icId = ?');
    $reqUp->execute(array(htmlspecialchars($_POST['name']), htmlspecialchars($_POST['id'])));

    echo 'ok';
}

if(isset($_POST['addpayment'])){

    $req = $bdd->prepare('SELECT * FROM payment_methods WHERE name = ?');
    $req->execute(array(htmlspecialchars($_POST['name'])));
    $reqq = $req->fetch();

    if($reqq){
        echo 'exist';
        exit;
    }

    $referencerequired = isset($_POST['referencerequired']) ? 1 : 0;

    $reqAdd = $bdd->prepare('INSERT INTO payment_methods(name, referencerequired, created_at) VALUES(?,?,NOW() )');
    $reqAdd->execute(array(htmlspecialchars($_POST['name']),$referencerequired));

    echo 'ok';
	
}

if(isset($_POST['updatepayment'])){

    $referencerequired = isset($_POST['edit_referencerequired']) ? 1 : 0;

    $reqAdd = $bdd->prepare('UPDATE payment_methods
        SET name = ?, 
            referencerequired = ? ,
            status = ?,
            updated_at = NOW()
        WHERE id = ?');
    $reqAdd->execute(array(
        htmlspecialchars($_POST['name']),
        htmlspecialchars($_POST['status']),
        $referencerequired,
        htmlspecialchars($_POST['updatepayment'])
    ));

    echo 'ok';
	
}

if(isset($_POST['addexpensecategory'])){

    $req = $bdd->prepare('SELECT * FROM expense_categories WHERE name = ?');
    $req->execute(array(htmlspecialchars($_POST['name'])));
    $reqq = $req->fetch();

    if($reqq){
        echo 'exist';
        exit;
    }

    $reqAdd = $bdd->prepare('INSERT INTO expense_categories(name, created_at) VALUES(?,NOW() )');
    $reqAdd->execute(array(htmlspecialchars($_POST['name'])));

    echo 'ok';
	
}

if(isset($_POST['updateexpensecategory'])){

    
    $reqAdd = $bdd->prepare('UPDATE expense_categories
        SET name = ?, 
            status = ?,
            updated_at = NOW()
        WHERE id = ?');
    $reqAdd->execute(array(
        htmlspecialchars($_POST['name']),
        htmlspecialchars($_POST['status']),
        htmlspecialchars($_POST['updateexpensecategory'])
    ));

    echo 'ok';
	
}

if(isset($_POST['addorderchannel'])){

    $req = $bdd->prepare('SELECT * FROM order_channels WHERE name = ?');
    $req->execute(array(htmlspecialchars($_POST['name'])));
    $reqq = $req->fetch();

    if($reqq){
        echo 'exist';
        exit;
    }

    $reqAdd = $bdd->prepare('INSERT INTO order_channels(name, created_at) VALUES(?,NOW() )');
    $reqAdd->execute(array(htmlspecialchars($_POST['name'])));

    echo 'ok';
    
}

if(isset($_POST['editorderchannel'])){

    
    $reqAdd = $bdd->prepare('UPDATE order_channels
        SET name = ?, 
            status = ?,
            updated_at = NOW()
        WHERE id = ?');
    $reqAdd->execute(array(
        htmlspecialchars($_POST['name']),
        htmlspecialchars($_POST['status']),
        htmlspecialchars($_POST['editorderchannel'])
    ));

    echo 'ok';
    
}