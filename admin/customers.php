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
	<title>Customers</title>

</head>
<body class="<?= $shrinkClass ?>">
<?php include('header.php'); ?>
<section>
<div>

	<?php

		$date=date_create(date('Y-m-d'));

		$startDate = '';
		$endDate = '';

		$startDateQ = '';
		$endDateQ= '';
		$customer = '';
		$customerQuery = '';

		if(isset($_POST['customer'])){

			$customer = $_POST['customer'];
			if($customer){
				$customerQuery = "AND co_name LIKE '%".$customer."%'";
			}
			

			if($_POST['startDate']) {
				$startDate = htmlspecialchars($_POST['startDate']);
				$startDateQ = "AND sa_date >= '".$startDate."'";
			}

			if($_POST['endDate']) {
				$endDate = htmlspecialchars($_POST['endDate']);
				$endDateQ = "AND sa_date <= '".$endDate."'";
			}

		}

	?>

	<div id='filter' class="mt-3">
		<form id='filterForm' method='post' action='customers.php' class="d-flex align-items-center flex-wrap gap-2">
			
			<div>
				<label class='form-label'>Customer</label>
				<input class='form-control' type='search' name='customer' id='customer' value="<?= $customer ?>">
			</div>
			<div class='text-center'>
				<label class='form-label'>Creation date</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type="date" class='form-control ' name="startDate" value="<?= $startDate ?>">
					<input type="date" class='form-control ' name="endDate" value="<?= $endDate ?>">
				</div>
			</div>
			
			<div class='mt-4 pt-2'>
				<input class='btn btn-primary text-white px-4' type="submit" value='Filter'>
			</div>
			
		</form>
	</div>


	<table id='table'>
		<thead>
			<tr>
				<th>N•</th>
				<th>Customer name</th>
				<th>Order count</th>
				<th>Total amount</th>
				<th>Customer phone</th>
				<th>Customer location</th>
				<th>Actions</th>
				
			</tr>
		</thead>
		<tbody>
		<?php 
			$i = 1;

			
			$req = $bdd->prepare('
					SELECT 
						count(sa_id) as order_count, 
						COALESCE(SUM( sa_totalPrice),0) as totalPrice,  
						co_id, 
						co_name, co_contact, co_location 
					FROM customers LEFT JOIN sales ON sa_customer = co_id
					WHERE 1
					'.$customerQuery.'
					'.$startDateQ.'
					'.$endDateQ.'
					GROUP BY co_id, co_name, co_contact, co_location
				
			');
			$req->execute(array());
			
			while ($reqq = $req->fetch()) {
			?>
				<tr>
					<td><?php echo $i;?></td>
					<td><?php echo $reqq['co_name'];?></td>
					<td><?php echo $reqq['order_count'];?></td>
					<td><?php echo $reqq['totalPrice'];?></td>
					<td><?php echo $reqq['co_contact'];?></td>
					<td><?php echo $reqq['co_location'];?></td>
					<td class="text-center">
						<a href="customer_orders.php?id=<?= $reqq['co_id'] ?>">
							<i class='bi bi-eye text-primary fs-5'></i></a>
						</a>
					</td>
				</tr>
				<?php
				$i++;
			}
		?>
			</div>
		
		
		
		</div>
		</div>
		
	</div>
</div>
</section>
<?php include('footer.php'); ?>
<script src="../js/jqD.js"></script>
<script type="text/javascript">

	$(document).ready(function(){
		var table = $('#table').dataTable({
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]]
		})

		$('.chosen').chosen()
	})

	$('#addMessage').click(function(){
		$('#complain').toggle(200)
	})

	
</script>
	

</body>
</html>