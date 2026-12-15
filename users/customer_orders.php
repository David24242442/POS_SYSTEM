<?php
session_start();
if(!isset($_SESSION['ID'])){
	header('location:../index.php');
	exit;
}
	
include('../postfolder/connexion.php');

$reqWorker = $bdd->query('SELECT * FROM workers where s_category = "cashier" ORDER BY ID ');
$reqWorkerResult = $reqWorker->fetchAll();

$customer = htmlspecialchars($_GET['id']);

logActivity($bdd,$_SESSION['ID'], 'View customer orders', 'User', 'customer', $customer);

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

    <ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link "  href="customer_edit.php?id=<?= $customer ?>">Edit</a>
		</li>
		<li class="nav-item">
			<a class="nav-link"  href='customer.php?id=<?= $customer ?>'>Info</a>
		</li>
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href='#'>Orders</a>
		</li>
	</ul>
	
	<?php

        

		$paymentMode = [
			'cash' => _SCash,
			'mobile' => _SMobileMoney,
			'credit' => _SCreditCard
		];
		// print($paymentMode['credit']);

		$date=date_create(date('Y-m-d'));
          	

		$cashier = '';
        $startDate = date_format($date,"Y-m-d");
        $endDate = date("Y-m-d");
        $payMode = '';


         if(isset($_GET['filter'])){
			$startDate= htmlspecialchars($_GET['startDate']);
    		$endDate = htmlspecialchars($_GET['endDate']);
    		
    	}


	?>
	
	<div id='filter' class="mt-3">
		<form id='filterForm' method='get' action='customer_orders.php' class="d-flex align-items-center flex-wrap gap-2">
			
            <input type="hidden" name="filter" >
            <input type="hidden" name="id" value="<?= $customer ?>">
			
			
			<div class='text-center'>
				<label class='form-label'>Order time</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type="date" class='form-control ' name="startDate" value="<?= $startDate ?>">
					<input type="date" class='form-control ' name="endDate" value="<?= $endDate ?>">
				</div>
			</div>
			
			
			<!-- <div class='align-self-end pb-2'>
				<div class="form-check">
					<input class='form-check-input check-custom-width' type="checkbox" name="refund" id='refund' <?php if(isset($_POST['refund'])){ echo 'checked';} ?> >
					<label style='display: inline-block;' for='refund' class='form-check-label'><?= _AdSalesIco ?></label>
				</div>
			</div> -->

			<div class='align-self-end pb-1'>
				<input class='btn btn-primary text-white' style='padding:5px 25px' type="submit" value='<?= _AdSalesflt ?>'>
			</div>
		</form>
	</div>
	<div class="mt-3">
		<!-- <button id='export' class='btn btn-secondary '>
			<i class="bi bi-file-earmark-excel" aria-hidden="true"></i> <?= _AdSaleseie ?>
		</button> -->
	</div>
	
	<div style='margin-top:30px'>
		<?php 

			$cancelledOrdersQuery = 'AND sa_cancelled != "Y" ';
			if(isset($_GET['refund'])) $cancelledOrdersQuery = '';

			$cashier = '%'.$cashier.'%';
			$payMode = '%'.$payMode.'%';
            

			$i = 1;

			$req = $bdd->prepare('SELECT 
                    * 
                FROM sales sa LEFT JOIN workers s ON sa_s_ID = s.ID 
                WHERE
                	1
                    -- AND sa_s_ID LIKE :ID 
                    AND sa_date >= :startdate AND sa_date <= :endDate 
                    -- AND payment_method LIKE :payMode 
                    -- '.$cancelledOrdersQuery.' 
                	AND sa_customer = :customer '); /*ORDER BY sa_id DESC*/

			// $req->bindParam(':ID', $cashier, PDO::PARAM_STR, 12);
			$req->bindParam(':startdate', $startDate, PDO::PARAM_STR, 12);
			$req->bindParam(':endDate', $endDate, PDO::PARAM_STR, 12);
			// $req->bindParam(':payMode', $payMode, PDO::PARAM_STR, 12);
            $req->bindParam(':customer', $customer, PDO::PARAM_STR, 12);
			$req->execute();


			?>
		<div class="table-responsive">
		<table id='table'>
			<thead>
				<tr>
					<th>N•</th>
					<th><?= _AdSaleson ?></th>
					<th><?= _AdSalestqty ?></th>
					<th><?= _AdSalestp ?></th>
					<th><?= _AdSalesspsr ?></th>
					<th><?= _AdSalessd ?></th>
					<th><?= _AdSalesst ?></th>
					<?php if(isset($_POST['refund'])){ ?> <th><?= _AdSalescll ?></th> <?php } ?>
					<td>Actions</td>
				</tr>
			</thead>
			<tbody>
				<?php
				$totalPRice = 0;
				$totalQty = 0;
				$totalStockAffectedSold = 0;
				$totalSalesBuyingCost = 0;
				while($reqq = $req->fetch()){
						$totalPRice = $totalPRice + $reqq['sa_totalPrice'];
						$totalQty = $totalQty + $reqq['sa_itemQuantity'];
						$totalStockAffectedSold += $reqq['sa_totalQtyAffected'];
						$totalSalesBuyingCost += $reqq['sa_totalSalesBuyingCost'];
					?>
					<tr>
						<td><?php echo $i;?></td>
						<td><?php echo $reqq['sa_id'];?></td>
						<td><?php echo $reqq['sa_itemQuantity'];?></td>
						<td><?php echo $reqq['sa_totalPrice'];?></td>
						<td><?php echo $reqq['s_name'];?></td>
						<td><?php echo aDateU($reqq['sa_date']);?></td>
						<td><?php echo aTimeU($reqq['sa_time']);?></td>
						<?php if(isset($_POST['refund'])){ echo '<td>'.$reqq['sa_cancelled'].'</td>'; } ?>
						<td class='text-center'>
							<a href="saleDetails.php?sa_id=<?php echo $reqq['sa_id'];?>">
							<i class='fa bi-eye text-primary fs-5'></i></a>
						</td>
					</tr>
					<?php
					$i++;
				}


				?>
			</tbody>
		</table>
		</div>
		<div id='summaryDiv' class="d-flex flex-column gap-2 mt-5" >
			<span><strong><?= _AdSalestsa ?></strong>: <?= _AdSalesGHC1 ?> <?= $totalPRice ?></span>
			<span><strong><?= _AdSalestqtys ?></strong>: <?= $totalQty ?></span>
			<span><strong><?= _AdSalestqa ?></strong>: <?= $totalStockAffectedSold ?></span>
			<span><strong><?= _AdSalestbc ?></strong>: <?= _AdSalesGHC2 ?> <?= $totalSalesBuyingCost ?></span>
			<span><strong><?= _AdSalestpro ?></strong>: <?= _AdSalesGHC3 ?> <?= $totalPRice - $totalSalesBuyingCost ?></span>
		</div>
	</div>

	<form  style='display: none' id='reportForm' method='get' action='reportGeneration.php'>
		<input type="text" id="cashierO" name="cashier" >
		<input type="date" id='startDateO' name="startDate">
		<input type="date" id='endDateO' name="endDate">
		<input type='submit' value='<?= _AdSalessubt ?>'>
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
		table.fnSort( [0,'desc'])
		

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