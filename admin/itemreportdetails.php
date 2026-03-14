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
	<?php include('head_includes.php'); ?>
	<title></title>
<style>
	
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>
	
	
	
	<div style='margin-top:30px'>
		<?php 

			$cancelledOrdersQuery = 'AND sa_cancelled != "Y" ';
			if($_GET['refund'] == 'yes') $cancelledOrdersQuery = '';
			$refundVar = htmlspecialchars($_GET['refund']);
			
			
			$startDate= htmlspecialchars($_GET['startDate']);
    		$endDate = htmlspecialchars($_GET['endDate']);
			$item_id = htmlspecialchars($_GET['item_id']);

			?>
				
			<?php
			$i = 1;
			$req = $bdd->prepare('SELECT sI.sa_id, sa_item_id, saI_quantity, sa_date, sa_time, s_name, sa_totalPrice FROM salesitem sI LEFT JOIN sales sa ON sI.sa_id = sa.sa_id LEFT JOIN workers s ON s.ID = sa.sa_s_ID WHERE sa_item_id = :item_id AND sa_date >= :startdate AND sa_date <= :endDate '.$cancelledOrdersQuery.' ');

			$req->bindParam(':item_id', $item_id, PDO::PARAM_STR, 12);
			$req->bindParam(':startdate', $startDate, PDO::PARAM_STR, 12);
			$req->bindParam(':endDate', $endDate, PDO::PARAM_STR, 12);
			$req->execute();


			?>

		<div class="mb-3">

			<a 
				class='btn btn-secondary ' 
				id='export' 
				href='postfolder/itemreportdetailsexport.php?item_id=<?= $item_id ?>&startDate=<?= $startDate ?>&endDate=<?= $endDate ?>&refund=<?= $refundVar ?>'
			> 
				<i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
				<?= _AdirdExportinExcel ?>
			</a>
		
			
		</div>

		<table id='table'>
		<thead>
			<tr>
				<th>N•</th>
				<th><?= _AdirdOrderNo ?></th>
				<th><?= _AdirdOrdertP ?></th>
				<th><?= _AdirdItemID ?></th>
				<th><?= _AdirdQty ?></th>
				<th><?= _AdirdSaleperson ?></th>
				<th><?= _AdirdSalesDate ?></th>
				<th><?= _AdirdSalestime ?></th>
				<td>Actions</td>
			</tr>
		</thead>
		<tbody>
			<?php
			
			while($reqq = $req->fetch()){
					

				?>
				<tr>

					<td><?php echo $i;?></td>
					<td><?php echo $reqq['sa_id'];?></td>
					<td><?php echo $reqq['sa_totalPrice'];?></td>
					<td><?php echo $reqq['sa_item_id'];?></td>
					<td><?php echo $reqq['saI_quantity'];?></td>
					<td><?php echo $reqq['s_name'];?></td>
					<td><?php echo aDateU($reqq['sa_date']);?></td>
					<td><?php echo aTimeU($reqq['sa_time']);?></td>
					<td><a target="_blank" href="salesDetails.php?sa_id=<?php echo $reqq['sa_id'];?>"><i class='fa bi-eye text-primary fs-5'></i></a></td>
				</tr>
				<?php
				$i++;
			}


			?>
		</tbody>
		</table>
		
	</div>

	<form  style='display: none' id='reportForm' method='get' action='reportGeneration.php'>
		<input type="text" id="cashierO" name="cashier" >
		<input type="date" id='startDateO' name="startDate">
		<input type="date" id='endDateO' name="endDate">
		<input type='submit' value='<?= _Adirdsubmit ?>'>
	</form>

	<!-- <button id='reportButton'>Generate report</button> -->
	
	<!-- <a id='aa' href='reportGeneration.php?dat=<?php echo date("Y-m-d") ?>&period=daily'>Generate report</a>  -->
    
</section>	
	<?php include('footer.php');?>
	<script src="../js/jqD.js"></script>
	<script type="text/javascript">
		$(document).ready(function(){

		var table = $('#table').dataTable({
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]]

		})
		

	})
		$('#export').click(function(){
			$('#cashierA').val($('#cashier').val())
			$('#paymentModeA').val($('#paymentMode').val())
			$('#startDateA').val($('#startDate').val())
			$('#endDateA').val($('#endDate').val())
			if($('#refund').is( ":checked" )) $('#refundA').prop('checked',true)
			else $('#refundA').prop('checked',false)

			$('#exportForm').submit()
			
		})

		$('#reportButton').click(function(){
			// console.log($('#cashier').val())
			$('#cashierO').val($('#cashier').val())
			$('#startDateO').val($('#startDate').val())
			$('#endDateO').val($('#endDate').val())

			$('#reportForm').submit()
			
		})
        


	</script>
</body>
</html>