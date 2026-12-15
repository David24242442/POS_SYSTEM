<?php
session_start();
if(!isset($_SESSION['username'])){
	header('location:../index.php');
	exit;
}
include('../postfolder/connexion.php');

	logActivity($bdd,$_SESSION['username'], 'Open dashboard', 'User', 'Dashboard');
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Dashboard</title>
<style>
	.dashDiv{
		width: max-content;
		padding: 10px;
		text-align: center;
		margin: 10px;
	}
	.dashDiv span{
		font-size: 22px;
	}
	/*section{
		display: flex;
		flex-wrap: wrap;
	}*/

	#graphscontainer{
		display: flex;
		flex-wrap: wrap;
		margin-bottom: 50px;
	}

	.graph{
		padding: 14px;
		background-color: #8080802b;
		margin: 20px;
		min-width: 230px;
	}
	.graph h3{
		margin: 0px;
		font-size: 22px;
	}
	.graph span{
		font-size: 45px;
		display: block;
		text-align: right;
	}
	.graph a{
		font-size: 14px;
		text-decoration: underline;
	}
	.graph a button{
		background: white;
	    border: 1px solid white;
	    padding: 3px 10px;
	    font-weight: bold;
	    opacity:0.7;
	}
	.graph a button:hover{
		opacity:1;
	}
</style>

</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
	<section>
		<?php


			$reqDailySales = $bdd->query('SELECT count(sa_id) As c_nombre FROM sales WHERE sa_date = CURDATE()');
			$reqqDailySales = $reqDailySales->fetch();

			$reqTotalSales = $bdd->query('SELECT count(sa_id) As c_nombre FROM sales ');
			$reqqTotalSales = $reqTotalSales->fetch();


			$pendingonlineSales = $bdd->query("SELECT count(sa_id) As c_nombre FROM sales 
				WHERE sa_type = 4 AND sa_status = 0 AND sa_cancelled != 'Y'");
			$pendingonlineSales = $pendingonlineSales->fetch();


		?>

		<div id="graphscontainer">

			<div style='background-color: #b91b0f; color: white;' class='graph'> 
				
				<h3>Pending online orders</h3>
				<span><?= $pendingonlineSales['c_nombre'];?></span>
				<a href='sales.php?channel=4&onlinepending=on'><button class='button' >View</button></a>
				<!-- <a href="sales.php?channel=4&onlinepending=on">View</a> -->
			</div>


			<div style='background-color: #1e77e5; color: white;' class='graph'> 
				
				<h3>Day Sales</h3>
				<span><?= $reqqDailySales['c_nombre'];?></span>
			</div>

			<div style='background-color: #c97c0a; color: white;' class='graph'> 
				
				<h3>Total sales</h3>
				<span><?= $reqqTotalSales['c_nombre'];?></span>
			</div>


		</div>

			

		<!-- <div style='background-color: #009688' class='dashDiv'> 
			<span><?php echo $reqqUnreadComplains['c_nombre'];?></span>
			<h3><?= _AdNounreadcpls ?></h3>
		</div>

		
		<div style='background-color: #009688' class='dashDiv'> 
			<?php
				$reqMinusTen = $bdd->query('SELECT item_id, item_name FROM item WHERE item_quantity < 10');
				
			?>
			<span><?php echo $reqMinusTen->rowCount() ;?></span>
			<h3><?= _AdNoitemswlquantity ?></h3>
		</div> -->
			
		<!-- <strong>Number of items with quantity less than 10:</strong> <?php echo $reqMinusTen->rowCount() ;?> -->

	</section>
	<?php include('footer.php'); ?>
</body>
</html>