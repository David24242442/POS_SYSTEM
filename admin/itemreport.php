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
	<title>Item Report</title>
<style>
	
	#iSearchResult{
		display:block;
	}
	#gen{
		font-size: 90%;
	}
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

	<ul class="nav nav-tabs">
		<li class="nav-item">
			<a class="nav-link "  href="sales.php"><?= _AdSalesrpt ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href='#'><?= _AdSalesirpt ?></a>
		</li>
		
	</ul>

	<?php

		$date=date_create(date('Y-m-d'));
          	

		$startDate = date_format($date,"Y-m-d");
        $endDate = date("Y-m-d");
        
        if(isset($_GET['startDate'])){
			$startDate= htmlspecialchars($_GET['startDate']);
    		$endDate = htmlspecialchars($_GET['endDate']);
    	}

	    

	?>
	
	<div id='filter' class="mt-3">
		<form id='filterForm'  method='get' action='itemreport.php' class="d-flex align-items-center flex-wrap gap-2">
			
			<div class='text-center'>
				<label class='form-label'>Order time</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type="date" class='form-control ' name="startDate" value="<?= $startDate ?>">
					<input type="date" class='form-control ' name="endDate" value="<?= $endDate ?>">
				</div>
			</div>
			<div class='align-self-end pb-2'>
				<div class="form-check">
					<input class='form-check-input check-custom-width' type="checkbox" name="refund" id='refund' <?php if(isset($_POST['refund'])){ echo 'checked';} ?> >
					<label style='display: inline-block;' for='refund' class='form-check-label'><?= _AdSalesIco ?></label>
				</div>
			</div>
			<div class='align-self-end pb-1'>
				<input class='btn btn-primary text-white' style='padding:5px 25px' type="submit" value='<?= _AdSalesflt ?>'>
			</div>
		</form>
	</div>

	<form  style='display: none' id='exportForm' method='post' action='postfolder/itemreportexport.php'>
		<input type="date" id='startDateA' name="startDate">
		<input type="date" id='endDateA' name="endDate">
		<input type="checkbox" name="refund" id='refundA' <?php if(isset($_POST['refund'])){ echo 'checked';} ?>>
		<input type='submit' value='<?= _Adirsubmit ?>'>
	</form>

	<div class="mt-3">
		
		<button id='export' class='btn btn-secondary '>
			<i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
			<?= _AdirExportinExcel ?>
		</button>
	</div>
	
	
	<div style='margin-top:30px'>
		<?php 

			$cancelledOrdersQuery = 'AND sa_cancelled != "Y" ';
			$refundVar = 'no';
			if(isset($_POST['refund'])) {
				$cancelledOrdersQuery = '';
				$refundVar = 'yes';
			}

			$i = 1;

			$req = $bdd->prepare('SELECT iCName, sa_item_id, unit_price, COUNT(sI.sa_id) as nbOrder, SUM(saI_quantity) As qty, item_name, item_icId FROM salesitem sI LEFT JOIN item i ON i.item_id = sI.sa_item_id LEFT JOIN sales sa ON sa.sa_id = sI.sa_id LEFT JOIN itemcategory ic ON item_icId = icId WHERE sa_date >= :startdate AND sa_date <= :endDate '.$cancelledOrdersQuery.' GROUP BY sa_item_id'); /*ORDER BY sa_id DESC*/

			$req->bindParam(':startdate', $startDate, PDO::PARAM_STR, 12);
			$req->bindParam(':endDate', $endDate, PDO::PARAM_STR, 12);
			$req->execute();


			?>
		<table id='table'>
		<thead>
			<tr>
				<th>N•</th>
				<th><?= _AdirItemID ?></th>
				<th><?= _AdirItemName ?></th>
				<th><?= _AdirCategory ?></th>
				<th><?= _AdirQty ?></th>
				<th><?= _AdirOrderCount ?></th>
				<td>Actions</td>
			</tr>
		</thead>
		<tbody>
			<?php
			
			while($reqq = $req->fetch()){

				?>
				<tr>

					<td><?php echo $i;?></td>
					<td><?php echo $reqq['sa_item_id'];?></td>
					<td><?php echo $reqq['item_name'];?></td>
					<td><?php echo $reqq['iCName'];?></td>
					<td><?php echo $reqq['qty'];?></td>	
					<td><?php echo $reqq['nbOrder'];?></td>				
					<td>
						<a target="_blank" href="itemreportdetails.php?item_id=<?php echo $reqq['sa_item_id'] ?>&startDate=<?= $startDate ?>&endDate=<?= $endDate ?>&refund=<?= $refundVar ?>">
							<i class='fa bi-eye text-primary fs-5'></i>
						</a>
					</td>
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
		<input type='submit' value='<?= _Adirisubmit ?>'>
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