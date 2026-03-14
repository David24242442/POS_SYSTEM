<?php
session_start();
if(!isset($_SESSION['ID'])){
	header('location:../index.php');
	exit;
}
	
include('../postfolder/connexion.php');
?>
<!DOCTYPE html>
<html>
<head>
	<link rel="stylesheet" href="../css/style.css?v=<?php time() ?>">
    <link rel="stylesheet" href="../css/font-awesome/css/font-awesome.min.css">
	<title></title>
<style>
	#iSearchResult{
		display:block;
	}
	table{
		width:90%;
	}
	td,th{
		text-align: center;
		padding:10px;
	}
	#gen{
		font-size: 90%;
	}
	#aa{
		text-decoration: none;
		border:2px solid black;
		padding:8px 3px;
		color:black;
		font-weight: bold;
		margin-top:20px;
		display:inline-block;
	}
	#confDiv{
		display: none;
	    position: fixed;
	    top: calc( 50% - 65px);
	    left: calc( 50% - 150px);
	    width: 300px;
	    background-color: white;
	    z-index: 1000;
	    height: 130px;
	    padding: 20px;
	    text-align: center;
	    -webkit-box-shadow: 0px 7px 24px 4px rgb(0 0 0 / 61%);
	    -moz-box-shadow: 0px 7px 24px 4px rgba(0,0,0,0.61);
	    box-shadow: 0px 7px 24px 4px rgb(0 0 0 / 61%);
	}
	#confYes{
		font-weight: bold;
    	background-color: green;
    	color: white;
    	padding: 3px 20px;
    	margin-right: 5px;
    	cursor: pointer;
	}
	#confNo{
		font-weight: bold;
    	background-color: red;
    	color: white;
    	padding: 3px 20px;
    	cursor: pointer;
	}
	.refundBut{
		display: inline-block;
		margin-left: 5px;
	}
    
</style>
</head>
<body>
	<?php include('header.php'); ?>
<section>
	
	<div>
		<?php 

		$paymentMode = [
			'cash' => _SCash,
			'mobile' => _SMobileMoney,
			'credit' => _SCreditCard
		];

		$i = 1;

			$req = $bdd->prepare('SELECT * FROM sales WHERE sa_s_ID = ? AND sa_date = CURDATE() ORDER BY sa_id DESC');
            $req->execute(array($_SESSION['ID']));
			?>
		<table>
			<tr>
				<th>N•</th>
				<th><?= _TdsOrderNo ?></th>
				<th><?= _TdsTotalqty ?></th>
				<th><?= _TdsTotalprice ?></th>
				<th><?= _TdsPaymentMode ?></th>
				<th><?= _TdsSalesDate ?></th>
				<th><?= _TdsSalestime ?></th>
				<th><?= _TdsCancelled ?></th>
				<th>Actions</th>

			</tr>
			<?php
			while($reqq = $req->fetch()){
					
				?>
				<tr>

					<td><?php echo $i;?></td>
					<td><?php echo $reqq['sa_id'];?></td>
					<td><?php echo $reqq['sa_itemQuantity'];?></td>
					<td><?php echo $reqq['sa_totalPrice'];?></td>
					<td><?php echo $paymentMode[$reqq['payment_method']];?></td>
					<td><?php echo aDateU($reqq['sa_date']);?></td>
					<td><?php echo aTimeU($reqq['sa_time']);?></td>
					<td><?= $reqq['sa_cancelled']; ?></td>
					<td style="text-align: left;">
						<a href="salesDetails.php?sa_id=<?php echo $reqq['sa_id'];?>"><i class='fa fa-plus'></i></a>
						<?php if(!$reqq['sa_cancelled']){?> <button class='refundBut' data-order='<?= $reqq["sa_id"] ?>'><?= _dsRefund ?></button> <?php } ?>
					</td>
				</tr>
				<?php
				$i++;
			}
			?>
		</table>
		
	</div>
		<a id='aa' href='reportGeneration.php'><?= _dsGeneratereport ?></a>
    
    <div id='confDiv'>
    	<p><?= _dsOrdercancellation ?> <span id='orderN'></span> ?</p>
    	<div>
    		<button id='confYes'><?= _dsYes ?></button>
    		<button id='confNo'><?= _dsNo ?></button>
    	</div>
    </div>
</section>	
	<?php include('footer.php');?>
	<script type="text/javascript">
		$('.refundBut').click(function(){
			$('#orderN').text($(this).attr('data-order'))
			$('#confDiv').show()
		})
		$('#confYes').click(function(){
			orderID = $('#orderN').text()
			var data = {
	    		refund: 'ok',
	    		orderID:orderID
	    	}
	    	$.ajax({
                url:'postfolder/salesOperations.php',
                type:'post',
                data:data,
                dataType:'text',
                success: function(donne,statut){
                	console.log(donne)
                	$('#orderN').text('')
                	$('.refundBut[data-order='+orderID+']').hide()
                	$('#confDiv').hide()
                    notify('success','Order cancelled');
                }

        	})
		})
		$('#confNo').click(function(){
			$('#orderN').text('')
			$('#confDiv').hide()
		})

	</script>
</body>
</html>