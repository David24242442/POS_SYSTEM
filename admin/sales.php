<?php
session_start();
if(!isset($_SESSION['username'])){
	header('location:../index.php');
	exit;
}
	
include('../postfolder/connexion.php');
include('../includes/sort_component.php');

$reqWorker = $bdd->query('SELECT * FROM workers where s_category = "cashier" ORDER BY ID ');
$reqWorkerResult = $reqWorker->fetchAll();

$reqPayments = $bdd->query('SELECT name, id, referencerequired FROM payment_methods WHERE status = 1 ');
$reqqPayments = $reqPayments->fetchAll();

$reqChannels = $bdd->query('SELECT name, id FROM order_channels ');
$reqqChannels = $reqChannels->fetchAll();

if(isset($_GET['nb'])){
	$paginate = $_GET['nb'];
	setcookie('sales_nb', htmlspecialchars($_GET['nb']), time() + 60*60*24,'/');
}else{
	$paginate = $_COOKIE['sales_nb'] ?? 20;
}

$sort = isset($_GET['sort']) ? $_GET['sort'] : 'sa.sa_id';
$sortDirection = isset($_GET['sdirection']) ? $_GET['sdirection'] : 'desc';
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title></title>
<style>
	
	#iSearchResult{
		display:block;
	}
	
	#gen{
		font-size: 90%;
	}
	.dClose{
		display: none;
	}
	.dCloseShow{
		display: inline-block;
	}
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

	<ul class="nav nav-tabs">
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href="#"><?= _AdSalesrpt ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='itemreport.php'><?= _AdSalesirpt ?></a>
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
          	

		
        $startDate = date_format($date,"Y-m-d");
        $endDate = date("Y-m-d");
        $payMode = '';

        $startDate =  '';
		$endDate =  '';

		// $startDateTime = $startDate.' 00:00:00';
        // $endDateTime = $endDate.' 23:59:59';

        $startDateQuery = '';
        $endDateQuery = '';

        $payMode = '';
        $payQuery = "";

        $channel = '';
        $channelQuery = "";

        $cashier = '';
        $cashierQuery = '';

        $cancelledOrdersQuery = "AND sa_cancelled != 'Y' ";
		if(isset($_GET['refund'])) $cancelledOrdersQuery = '';

		$onlinependingQuery = '';


        // if(isset($_GET['cashier'])){
		// 	$cashier = $_GET['cashier'];
		// 	$startDate= htmlspecialchars($_GET['startDate']);
    	// 	$endDate = htmlspecialchars($_GET['endDate']);
    	// 	$payMode = htmlspecialchars($_GET['paymentMode']);
    	// }

    	if(isset($_GET['channel'])){
    		$channel = htmlspecialchars($_GET['channel']);

    		if($channel){
    			$channelQuery = "AND sa_type = ".$channel;
    		}

    		if($channel == 4 AND isset($_GET['onlinepending'])){
    			$onlinependingQuery = "AND (sa_type = 4 AND sa_status = 0 AND sa_cancelled != 'Y')";
    		}
    	}

    	if(isset($_GET['filter'])){

    		$startDate = htmlspecialchars($_GET['startDate']);
        	$endDate = htmlspecialchars($_GET['endDate']);

        	
        	// $startDateTime = $startDate.' 00:00:00';
        	// $endDateTime = $endDate.' 23:59:59';
        	$payMode = htmlspecialchars($_GET['paymentMode']);
        	
        	$cashier = htmlspecialchars($_GET['cashier']);

        	if(isset($_GET['refund'])){
        		$cancelledOrdersQuery = "";
        	}

    		if($payMode){
    			$payQuery = "AND payment_method_id = ".$payMode;
    		}

    		
    		if($cashier){
    			$cashierQuery = "AND sa_s_ID = '$cashier'";
    		}

    		if($startDate){
				$startDateQuery = "AND sa_date >= '$startDate'";
        	}
        	if($endDate){
				$endDateQuery = "AND sa_date <= '$endDate'";
        	}
    	}


	?>
	<form  style='display: none' id='exportForm' method='post' action='postfolder/salessExport.php'>
		<input type="text" id="cashierA" name="cashier" >
		<input type="text" id="paymentModeA" name="paymentMode" >
		<input type="date" id='startDateA' name="startDate">
		<input type="date" id='endDateA' name="endDate">
		<input type="checkbox" name="refund" id='refundA' <?php if(isset($_POST['refund'])){ echo 'checked';} ?>>
		<input type='submit' value='<?= _AdSalessub ?>'>
	</form>
	
	<div id='filter' class="mt-3">
		<form id='filterForm' method='get' action='sales.php' class="d-flex align-items-center flex-wrap gap-2">
			<input type="hidden" name="filter">

			
			<div class=''>
				<label class='form-label'>Cashier </label>
				<select name='cashier' id='cashier' class='form-select'>
					<option value=''><?= _AdSalesalc ?></option>
					<?php
						
						foreach($reqWorkerResult as $reqWorkers){
							$selected = '';

							if($reqWorkers['ID'] == $cashier) $selected = 'selected';
							?>
							<option value="<?php echo $reqWorkers['ID'];?>" <?= $selected ?>><?php echo $reqWorkers['s_name'];?></option>
						<?php }
					?>
				</select>
			</div>
			<div>
				<label class='form-label'>Payment method </label>
				<select name='paymentMode' id='paymentMode' class='form-select'>
					<option value=''>All methods</option>
					<?php
						foreach($reqqPayments as $payment){
							$selected = '';

							if($payment['id'] == $payMode)  $selected = 'selected';
							?>
							<option value="<?= $payment['id'] ?>" <?= $selected ?>><?= $payment['name'] ?></option>
						<?php }
					?>
					
				</select>
			</div>
			<div>
				<label class='form-label'>Channel </label>
				<select name='channel' id='channel' class='form-select'>
					<option value=''>All channels</option>
					<?php
						foreach($reqqChannels as $ch){
							$selected = '';

							if($ch['id'] == $channel)  $selected = 'selected';
							?>
							<option value="<?= $ch['id'] ?>" <?= $selected ?>><?= $ch['name'] ?></option>
						<?php }
					?>
					
				</select>
			</div>

			<?php if($channel == 4): ?>
				<div class='align-self-end pb-2'>
					<div class="form-check">
						<input 
							class='form-check-input check-custom-width' 
							type="checkbox" 
							name="onlinepending" 
							id='onlinepending' 
							<?= isset($_GET['onlinepending']) ? 'checked' : '' ?> 
						>
						<label style='display: inline-block;' for='onlinepending' class='form-check-label'>Only pending</label>
					</div>
				</div>
			<?php endif ?>

			<div class='text-center'>
				<label class='form-label'>Order dates</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type="date" class='form-control icontoggler' name="startDate" value="<?= $startDate ?>">
					<i class='bi bi-x-lg dClose <?= $startDate ? "dCloseShow" : '' ?>'></i>

					<input type="date" class='form-control icontoggler' name="endDate" value="<?= $endDate ?>">
					<i class='bi bi-x-lg dClose <?= $endDate ? "dCloseShow" : '' ?>'></i>
				</div>
			</div>
			
			<div class='align-self-end pb-2'>
				<div class="form-check">
					<input 
						class='form-check-input check-custom-width' 
						type="checkbox" 
						name="refund" 
						id='refund' 
						<?= isset($_GET['refund']) ? 'checked' : '' ?> 
					>
					<label style='display: inline-block;' for='refund' class='form-check-label'><?= _AdSalesIco ?></label>
				</div>
			</div>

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

	<div class='my-3' style="display: flex;justify-content: space-between;">
		<div>
			<select id='nb' class='form-select ' style="width:80px; min-width: 80px;">
				<?php 
					foreach($paginators as $paginator){ 
						$selected = '';
						if($paginate == $paginator) $selected = 'selected';
						?>
						<option <?= $selected ?>><?= $paginator ?></option>
				<?php }?>
				
			</select>
		</div>


		<!-- <div>
			<button class='btn btn-secondary' id='exportbut'>Export</button>
		</div> -->
	</div>
	
	<div >
		<?php 

			$result_total = $bdd->prepare("
					SELECT 
					    COUNT(*) AS total,
					    SUM(sa_itemQuantity) AS totalqty,
					    SUM(sa_totalPrice) AS totalprice,
					    SUM(CASE WHEN sa_type = 4 AND sa_online_payment_method = 'paystack' THEN sa_totalPrice ELSE 0 END) as onlinepaid
					FROM (
						SELECT DISTINCT sa.sa_id, sa.sa_itemQuantity, sa.sa_totalPrice, sa_type, sa_online_payment_method
						FROM sales sa LEFT JOIN workers s ON sa_s_ID = s.ID	
						LEFT JOIN customers c ON c.co_id = sa.sa_customer
						LEFT JOIN order_channels oc ON oc.id = sa.sa_type 
						LEFT JOIN sale_payment_method ON sale_id = sa_id
						WHERE 
							1
							$payQuery
							$cashierQuery
							$channelQuery
							$startDateQuery
							$endDateQuery
							$cancelledOrdersQuery
							$onlinependingQuery
					) AS unique_sales
				");
				
				$result_total->execute();
				$row_total = $result_total->fetch();

				$page = (isset($_GET['page'])) ? $_GET['page'] : 1;
				$start = ($page - 1) * $paginate;
				$total_pages = ceil($row_total["total"] / $paginate);
			$i = 1;

			$req = $bdd->prepare("SELECT 
						*
					FROM sales sa LEFT JOIN workers s ON sa_s_ID = s.ID 
					LEFT JOIN customers c ON c.co_id = sa.sa_customer
					LEFT JOIN order_channels oc ON oc.id = sa.sa_type
					LEFT JOIN sale_payment_method ON sale_id = sa_id
					WHERE 
						1
						$payQuery
						$cashierQuery
						$channelQuery
						$startDateQuery
						$endDateQuery
						$cancelledOrdersQuery
						$onlinependingQuery
					
					GROUP BY sa_id
					ORDER BY $sort $sortDirection
					LIMIT $start, $paginate 

				");
			$req->execute();


			$orderpayments = $bdd->prepare("SELECT 

						sa.sa_id,
						SUM(spm.amount) As amount,
						spm.payment_method_id,
						pm.name
					FROM sale_payment_method spm	 
					LEFT JOIN sales sa ON sa.sa_id = spm.sale_id
					LEFT JOIN workers s ON sa_s_ID = s.ID 
					LEFT JOIN payment_methods pm ON spm.payment_method_id = pm.id
					WHERE 
						1
						$payQuery
						$cashierQuery
						$channelQuery
						$startDateQuery
						$endDateQuery
						$cancelledOrdersQuery
						$onlinependingQuery
					
					GROUP BY  spm.payment_method_id
				");

			$orderpayments->execute();
			$orderpaymentss = $orderpayments->fetchAll();


			?>
		<div class="table-responsive">
			<table id='table' class="bg-white table table-hover">
				<thead>
					<tr>
						<!-- <th>N•</th> -->
						<th><?= sort_render(_AdSaleson,'sa.sa_id',$sort,$sortDirection); ?></th>
						<th>Customer</th>
						
						<th><?= sort_render(_AdSalestqty,'sa.sa_itemQuantity',$sort,$sortDirection); ?></th>
						<th><?= sort_render(_AdSalestp,'sa.sa_totalPrice',$sort,$sortDirection); ?></th>
						<th><?= sort_render('Discount','sa.discount',$sort,$sortDirection); ?></th>
						<th>Channel</th>
						<th>Online Status</th>
						<th><?= _AdSalesspsr ?></th>
						<th><?= sort_render(_AdSalessd,'sa.sa_date',$sort,$sortDirection); ?></th>
						<th><?= sort_render(_AdSalesst,'sa.sa_time',$sort,$sortDirection); ?></th>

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

							$onlineStatus = "N/A";
							if($reqq['sa_cancelled'] == "Y"){
								$onlineStatus = "Cancelled";
							}
							if($reqq['sa_online_id'] && $reqq['sa_status']){
								$onlineStatus = "Complete";
							}else if($reqq['sa_online_id'] && !$reqq['sa_status']){
								$onlineStatus = "Pending";
							}
						?>
						<tr>
							<!-- <td><?php echo $i;?></td> -->
							<td><?php echo $reqq['sa_id'];?></td>
							<td><?= $reqq['co_name'] ;?></td>
							<td><?php echo $reqq['sa_itemQuantity'];?></td>
							<td><?php echo $reqq['sa_totalPrice'];?></td>
							<td><?= $reqq['discount'] ?></td>
							<td><?= $reqq['name'];?></td>
							<td><?= $onlineStatus ?></td>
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

					echo (!$row_total["total"]) ? "<td class='text-center' colspan='12'>No result found</td>" : '';
					?>
				</tbody>
			</table>

			<?php include('../includes/pagination_footer_component.php') ?>	

		</div>
		<div id='summaryDiv' class="d-flex flex-column gap-2 mt-5" >
			<span><strong><?= _AdSalestsa ?></strong>: <?= _AdSalesGHC1 ?> <?= number_format($row_total['totalprice'], 2) ?></span>
			<span><strong><?= _AdSalestqtys ?></strong>: <?= $row_total['totalqty'] ?></span>
			<!-- <span><strong><?= _AdSalestqa ?></strong>: <?= $totalStockAffectedSold ?></span> -->
			<!-- <span><strong><?= _AdSalestbc ?></strong>: <?= _AdSalesGHC2 ?> <?= $totalSalesBuyingCost ?></span>
			<span><strong><?= _AdSalestpro ?></strong>: <?= _AdSalesGHC3 ?> <?= $totalPRice - $totalSalesBuyingCost ?></span> -->
		</div>

		<hr>
		<div class="mb-3">
			<h5>Payment Summary</h5>

			<div>
				<strong>Online Paid</strong>: 
				<?= _AdSalesGHC3 ?>  <?= number_format($row_total['onlinepaid'], 2) ?>
			</div>

			<?php
			
			foreach($orderpaymentss as $payment): ?>
				<div>
					<strong><?= $payment['name'] ?></strong>: 
					<?= _AdSalesGHC3 ?>  <?= number_format($payment['amount'], 2) ?>
				</div>
			<?php endforeach; ?>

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

		// var table = $('#table').dataTable({
		// 	"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]]
			
		// })
		// table.fnSort( [0,'desc'])
		

	})

	$('.dClose').click(function(){
		$(this).prev().val('')
		$(this).removeClass('dCloseShow')
	})

	$('#nb').change(function(){
		var urll = new URL(window.location.href)
		urll.searchParams.set('nb',$(this).val())
		location.href = urll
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