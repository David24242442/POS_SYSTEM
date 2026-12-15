<?php

include('../postfolder/connexion.php');

$storedata = $bdd->query('SELECT * FROM options WHERE id = 1');
$data = $storedata->fetch();

logActivity($bdd,$_SESSION['ID'], 'Open order receipt', 'User', 'Order', htmlspecialchars($_GET['sa_id']));

?>
<!DOCTYPE html>
<html>
<head>
	<link rel="icon" href="../images/logo.png" type="image/x-icon" />
	<link rel="shortcut icon" href="../images/logo.png" type="image/x-icon" /> 
	<title>Receipt No <?php echo $_GET['sa_id'];?></title>
<style>
	#receiptBody{
		width:300px;
		margin:auto;
		font-size: 14px;
		position: relative;
	}
	#address{
		margin-bottom: 30px;
		margin-top: 10px;
	}
	#address p{
		text-align: center;
		margin: 2px;
	}

	.details{
		margin-bottom: 3px;
	}
	#detailsDiv{
		margin-bottom:20px;
	}

	#items #header{
		font-weight: bold;
		display: flex;
		margin-bottom: 10px;

	}
	#it > div{
		margin-bottom: 3px;
	}

	.sameDiv{
		display: flex;
	}
	.sameDiv > span:nth-child(1){
		flex: 1;
	}
	.sameDiv > span{
		width: 50px;
	}

	#total{
		margin-top:15px;
	}
	#total > div{
		margin-bottom: 3px;
	}

@media print { 
 	#but{
 		display: none;
 	}
 	#receivedChanged{
 		display:none;
 	}
} 
</style>
</head>
<body id='receiptBody'>
	<button style='padding:3px 20px;position: absolute;top: 4px;right: -50px;'  id="but"><?= _Adwpydpt ?></button>
	
	<?php
		$req = $bdd->prepare('SELECT ref, payment_method, sa_id,sa_date, s_name, sa_totalPrice, sa_itemQuantity,discountPercentage, sa_delivery, discount  
			FROM sales sa LEFT JOIN workers s ON s.ID = sa.sa_s_ID
			WHERE sa_id = ?');
		$req->execute(array($_GET['sa_id']));
		$reqq = $req->fetch();



		$rq = $bdd->prepare('SELECT * FROM item i, salesitem saI WHERE saI.sa_item_id = i.item_id AND sa_id = ?');
		$rq->execute(array($reqq['sa_id']));
		
		$amount = 0;
	?>

		<div id='address'>
			<!-- <img src="../images/logo.png" style="display:block;width: 120px;margin:auto"> -->
			<p style="margin-bottom: 10px; text-transform: uppercase; font-weight:bold; font-size:20px"><?= $data['store_name'] ?></p>
			<p ><?= $data['store_address'] ?></p>
			<p ><strong><?= _IRcPhone ?></strong>: <?= $data['store_phone'] ?></p>
			<?php
				if($data['store_email']){ ?>

					<p ><strong>Email</strong>: <?= $data['store_email'] ?></p>

			<?php } ?>
			
		</div>	

		<div id='detailsDiv'>
			<div class='details'>
				<span><strong>Date :</strong><?php echo aDateU($reqq['sa_date']) ?></span>
				<!-- <span><strong>Cashier: </strong><?php echo $reqq['s_name'] ?></span> -->
			</div>
			<div class='details'>
				<span><strong><?= _IRcBillNo ?></strong> <?php echo $reqq['sa_id'] ?></span><span>
				
			</div>
			<div class='details'>
				<span><strong><?= _IRcCashier ?> </strong><?php echo $reqq['s_name'] ?></span>
			</div>
		</div>

		<div id='items'>
			<div id='header' class='sameDiv'>
				<span>Descripton</span>
				<span><?= _QtySmall ?></span>
				<span>Total</span>
			</div>

			<div id='it'>

				<?php
				while($rqq = $rq->fetch()){
					$amount = $amount + ($rqq['saI_quantity']*$rqq['item_price']);
					?>
					<div class='sameDiv'>
						<span><?php echo $rqq['item_name'];?> <u><b>@<?php echo $rqq['item_price'];?></b></u></span>
						<span><?php echo $rqq['saI_quantity'];?></span>				
						<span><?php echo ($rqq['saI_quantity']*$rqq['item_price']);?></span>
					</div>
					<?php
				}
				?>
			</div>
		</div>	

		
		<div id='total'>

			<div class='sameDiv'>
				<span><b><?= _IRcDiscount ?></b></span>
				<span></span>
				<span><?= _IRc₵_1 ?> <?= $reqq['discount'];?></span>
			</div>

			<?php if($reqq['sa_delivery']) { ?>

				<div class='sameDiv'>
					<span><b><?= _IRcDelivery ?></b></span>
					<span></span>
					<span><?= _IRc₵_1 ?><?= $reqq['sa_delivery'] ?></span>
				</div>
			<?php } ?>


			<div class='sameDiv' >
				<span><b>Total</b></span>
				<span><?= $reqq['sa_itemQuantity'] ?></span>
				<span><?= _IRc₵_2 ?><?= $reqq['sa_totalPrice'];?></span>
			</div>
		</div>
		
		
		<span style='display: block; margin-top:20px;text-align: center;'><span style='font-weight: bold;'>
		
		<div id='receivedChanged'>
			<?php
			
				if($reqq['payment_method'] == 'cash'){ ?>

					<?= _IRcReceivedChange ?> </span><?= _IRc₵_3 ?><?php echo $reqq['ref'] - $reqq['sa_totalPrice'] ?></span>
				
			<?php }?>
		</div>

	<div style="margin-top: 40px;text-align: center;font-size: 22px">
		<strong><?= _IRcThank_You ?></strong>
	</div>


	<script type="text/javascript" src='../js/jq.js'></script>
	<script type="text/javascript" src='../js/cookie.js'></script>	
	<script type="text/javascript">
		
		// window.print()
		
		$(but).click(function(){
			window.print()
		})
	
	</script>	
</body>
</html>