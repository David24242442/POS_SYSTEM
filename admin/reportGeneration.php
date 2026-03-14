<?php
session_start();
if(!isset($_SESSION['username'])){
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
	h1 button{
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
	#totalDiv{
		width:600px;
		font-size: 18px
	}
	#totalDiv div{
		display:flex;
		justify-content: space-between;
		padding:7px 0px;
	}
	#totalDiv div span{
		width: 150px;
	}
    .totalDivFirstSpan{
    	text-transform: capitalize;
    	font-weight: bold;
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

	<h1> <?= _Adrgsrf ?> <?php echo aDateU($_GET['startDate']);?> to <?php echo aDateU($_GET['endDate']);?> <button id="but"><?= _Adrgprt ?></button></h1>

	<h3><?= _Adrgtbw ?></h3>
	<div id='totalDiv'>

        	<div style='font-weight: bold;'>
        		<span><?= _Adrgun ?></span>
        		<span><?= _Adrgna ?></span>
        		<span><?= _Adrgtpq ?></span>
        		<span> <?= _Adrgst ?> </span>
        	</div>
     <?php

     		$sartDate = $_GET['startDate'];
			$endDate = $_GET['endDate'];


		$rqTotalByS = $bdd->prepare('SELECT SUM(sa_itemQuantity) As dailyTotalQuantity, SUM(sa_totalPrice) As dailyTotalPrice, sa_s_ID FROM sales WHERE sa_date > ? AND sa_date <= ? AND sa_s_ID LIKE ? GROUP BY sa_s_ID ORDER BY dailyTotalPrice DESC');
        $rqTotalByS->execute(array($sartDate, $endDate, '%'.$_GET['cashier'].'%'));
        while($rqqTotalByS = $rqTotalByS->fetch()){
        	$reqUser = $bdd->prepare('SELECT s_name FROM workers WHERE ID = ?');
        	$reqUser->execute(array($rqqTotalByS['sa_s_ID']));
        	$reqqUser = $reqUser->fetch();
        ?>
        
        	<div>
        		<span class='totalDivFirstSpan'><?php echo $rqqTotalByS['sa_s_ID'];?></span>
        		<span><?php echo $reqqUser['s_name'];?></span>
        		<span><?php echo $rqqTotalByS['dailyTotalQuantity'];?></span>
        		<span><?php echo $rqqTotalByS['dailyTotalPrice'];?></span>
        	</div>
        	<?php
        }
    ?>
	</div>

	<br>
	<div style='border:1px solid black'>
		<?php 
			
		$i = 1;

			$req = $bdd->prepare('SELECT * FROM sales sa, workers s WHERE s.ID = sa.sa_s_ID AND sa_date > ? AND sa_date <= ? AND sa_s_ID LIKE ? ORDER BY sa_id');
            $req->execute(array($sartDate, $endDate, '%'.$_GET['cashier'].'%'));
			?>
		<table>
			<tr>
				<th>N•</th>
				<th><?= _Adrgon ?></th>
				<th><?= _Adrgtqy ?></th>
				<th><?= _Adrgtpr ?></th>
				<th><?= _Adrgsp ?></th>
				<th><?= _Adrgsd ?></th>
				<th><?= _Adrgsti ?></th>

			</tr>
			<?php
			while($reqq = $req->fetch()){
				?>
				<tr>

					<td><?php echo $i;?></td>
					<td><?php echo $reqq['sa_id'];?></td>
					<td><?php echo $reqq['sa_itemQuantity'];?></td>
					<td><?php echo $reqq['sa_totalPrice'];?></td>
					<td><?php echo $reqq['s_name'];?></td>
					<td><?php echo aDateU($reqq['sa_date']);?></td>
					<td><?php echo aTimeU($reqq['sa_time']);?></td>
					
				</tr>
				<?php
				$i++;
			}
			?>
		</table>
		
	</div>

	
	<!-- <?php
		$rqTotal = $bdd->prepare('SELECT SUM(sa_itemQuantity) As dailyTotalQuantity, SUM(sa_totalPrice) As dailyTotalPrice FROM sales WHERE sa_date = ? ORDER BY sa_id DESC');
        $rqTotal->execute(array($_GET['dat']));
        $rqqTotal = $rqTotal->fetch();
    ?> -->
       

</section>	
	<?php include('footer.php');?>
	<script type="text/javascript">
		

		$(but).click(function(){		
			window.print()
		})


	</script>
</body>
</html>