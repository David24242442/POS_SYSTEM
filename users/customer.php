<?php
    session_start();

    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);


    if(!isset($_SESSION['ID'])){
        header('location:../index.php');
        exit;
    }
        
    include('../postfolder/connexion.php');

    logActivity($bdd,$_SESSION['ID'], 'Open customer info', 'User', 'customer', htmlspecialchars($_GET['id']));

    $reqCustomer = $bdd->prepare('SELECT 
            * 
        FROM customers co 
        WHERE co_id = ? ');
    $reqCustomer->execute(array(htmlspecialchars($_GET['id'])));
    $reqCustomerResult = $reqCustomer->fetch();

?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Customer <?= $reqCustomerResult['co_id'] ?></title>
<style>
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

    <ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link "  href="customer_edit.php?id=<?= $reqCustomerResult['co_id'] ?>">Edit</a>
		</li>
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href='#'>Info</a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='customer_orders.php?id=<?= $reqCustomerResult['co_id'] ?>'>Orders</a>
		</li>
		
	</ul>

	<h3>Customer #<?= $reqCustomerResult['co_id'] ?></h3>
	<div>
        <div class="bg-white p-3 mb-3">
            <div class="row">
                <div class="col-6">
                    <p><b>Created At:</b> <?= $reqCustomerResult['co_creation_date'] ? aDate($reqCustomerResult['co_creation_date']) :"" ?> </p>
                    <p><b>Name:</b> <?= $reqCustomerResult['co_name'] ?></p>
                    <p><b>Contact:</b> <?= $reqCustomerResult['co_contact'] ?></p>
                    <p><b>Location:</b> <?= $reqCustomerResult['co_location'] ?></p>
                    <p><b>Gender:</b> <?= $reqCustomerResult['co_gender'] == 'M' ? 'Male' : 'Female' ?></p>
                </div>
                <div class="col-6">
                    <p><b>DOB:</b> <?= !$reqCustomerResult['co_dob'] || $reqCustomerResult['co_dob'] == '0000-00-00' || $reqCustomerResult['co_dob'] != null  ? 'N/A' : aDateU($reqCustomerResult['co_dob']) ?></p>
                    <p><b>Broadcast Stopped:</b> <?= $reqCustomerResult['co_stopsms'] == '0' ? 'No' : 'Yes' ?></p>
                    <p><b>Status :</b> <?= $reqCustomerResult['co_status'] == '1' ? 'Active' : 'Inactive' ?> </p>
                    <p><b>Note :</b> <?= $reqCustomerResult['co_note'] ?></p>
                </div>
            </div>
        </div>


    </div>
	
	
	
    
</section>	
<?php include('../admin/footer.php');?>

<script src="../js/jqD.js"></script>
	<script type="text/javascript">
		$(document).ready(function(){

        })
		
	</script>
</body>
</html>