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
	body{
		margin-left:0px;
		width:80%;
		margin:auto;
	}
	section{
		padding:20px;
	}
	h1{
		font-size: 50px;
		text-align: center;
		position: relative;
	}
	h1 span{
		position: absolute;
		right:0;
		font-size: 20px;
	}
	table{
		width:100%;
	}
	td,th{
		text-align: center;
		padding:10px;
	}
	#gen{
		font-size: 90%;
	}
@media print { 
 	#but{
 		display: none;
 	}
} 
</style>
</head>
<body>
<section>
	<h1> <?=_dsreportof ?> <?php echo aDateU(date("Y-m-d"));?> <span><!-- <button id="but">Print</button>  --><!-- <a href='postfolder/reportGenerationExport.php'><button><?= _RbExport ?></button></a> --></span></h1>
	<?php
		$rqTotal = $bdd->prepare('SELECT SUM(sa_itemQuantity) As dailyTotalQuantity, SUM(sa_totalPrice) As dailyTotalPrice FROM sales WHERE sa_s_ID = ? AND sa_date = CURDATE() AND sa_cancelled != "Y" ORDER BY sa_id DESC');
        $rqTotal->execute(array($_SESSION['ID']));
        $rqqTotal = $rqTotal->fetch();
    ?>
        <p style='display:flex;flex-direction:column;font-size: 20px'>
        <span><strong><?= _dsdailyTotalQuantity ?> </strong> <?php echo $rqqTotal['dailyTotalQuantity']; ?></span>
        <span><strong><?= _dsdailyTotalPrice ?> </strong> <?php echo $rqqTotal['dailyTotalPrice']; ?></span>
        </p>

        <?php

        $paymentMode = [
			'cash' => 'Cash',
			'mobile' => 'Mobile Money',
			'credit' => 'Credit Card'
		];
		
		$rq = $bdd->prepare('SELECT s_name FROM workers WHERE ID = ?');
            $rq->execute(array($_SESSION['ID']));
            $rqq = $rq->fetch();
         ?>

		<p style='font-size: 140%'><strong><?= _dsSalesperson ?></strong> <?php echo $rqq['s_name'];?></p>


	<div style='border:1px solid black'>
		<?php 

		$i = 1;

			$req = $bdd->prepare('SELECT * FROM sales WHERE sa_s_ID = ? AND sa_date = CURDATE() AND sa_cancelled != "Y" ORDER BY sa_id DESC');
            $req->execute(array($_SESSION['ID']));
			?>
		<table>
			<tr>
				<th>N•</th>
				<th><?= _TrTotalqty ?></th>
				<th><?= _TrSumTotal ?></th>
				<th><?= _TrPaymentMode ?></th>
				<th><?= _TrSalesDate ?></th>
				<th><?= _TrSalestime ?></th>

			</tr>
			<?php
			while($reqq = $req->fetch()){
				?>
				<tr>

					<td><?php echo $i;?></td>
					<td><?php echo $reqq['sa_itemQuantity'];?></td>
					<td><?php echo $reqq['sa_totalPrice'];?></td>
					<td><?php echo $paymentMode[$reqq['payment_method']];?></td>
					<td><?php echo aDateU($reqq['sa_date']);?></td>
					<td><?php echo aTimeU($reqq['sa_time']);?></td>
					
				</tr>
				<?php
				$i++;
			}
			?>
		</table>
		
	</div>

	
</section>	
	<?php include('footer.php');?>
	<script type="text/javascript">
		

		$('#but').click(function(){
			window.print()
		})


	</script>
</body>
</html>