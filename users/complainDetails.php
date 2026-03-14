<?php
session_start();
	if(!isset($_SESSION['ID'])){
		header('location:../index.php');
		exit;
	}

	if(!isset($_GET['c_id'])){
		header('location:complain.php');
		exit;
	}
	include('../postfolder/connexion.php');
	$req = $bdd->prepare('SELECT * FROM complain c, workers s WHERE c.c_salesrecorder = s.ID AND c_id =?');
	$req->execute(array($_GET['c_id']));
	$reqq=$req->fetch();

	$rq = $bdd->prepare('UPDATE complain SET seen = "ok" WHERE c_id = ?');
	$rq->execute(array(htmlspecialchars($_GET['c_id'])));
			
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Messages</title>
<style>
	
	h3{
		position: relative;
	}
	h3 em{
		position: absolute;
		right: 0;
	}
	#print{
		position: absolute;
		right: 0px;
		top: 45%;
	}
	#content {
	    padding: 20px;
	    background-color: white;
	    border-radius: 30px;
	    margin-left: 20px;
	    padding-bottom: 36px;
	}
@media print { 
 	#print{
 		display: none;
 	}
 	header{
 		display: none;
 	}
 	section{
 		width: 90%;
 		margin: auto;
 		margin-left: 0px;
 		padding: 0px;
 	}

} 
</style>
</head>
<body>
<?php include('header.php'); ?>
<section >
<div id='content'>
	<div>
		<h3><?= $reqq['c_title'];?> <em><?= afDate($reqq['c_date']);?></em></h3>
		<hr>
		<div style='line-height: 1.7; position: relative;'>
			<strong><?= _CdcustomerName ?></strong>: <span><?php echo $reqq['c_customerName'];?></span> <br>
			<strong><?= _CdCustomerNumber ?> </strong>: <span><?php echo $reqq['phoneNumber'];?></span> <br>
			<strong><?= _CdSalesPerson ?></strong>: <span><?php echo $reqq['s_name'];?></span>

			<button class='btn btn-secondary px-4' id='print'><?= _CdPrint ?></button>
		</div>
		<hr style="margin-bottom:20px">
		<div>
			<span><?php echo $reqq['c_complain'];?></span>
		</div>
	</div>	
</div>
</section>
	<?php include('footer.php'); ?>
<script>
	$('#print').click(function(){
		window.print()
	})
</script>	
</body>
</html>