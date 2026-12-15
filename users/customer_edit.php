<?php
session_start();
	if(!isset($_SESSION['ID'])){
		header('location:../index.php');
		exit;
	}
	include('../postfolder/connexion.php');

	logActivity($bdd,$_SESSION['ID'], 'Open customer info edit', 'User', 'customer', htmlspecialchars($_GET['id']));

    $reqCustomer = $bdd->prepare('SELECT 
            * 
        FROM customers co
        WHERE co_id = ?');
    $reqCustomer->execute(array(htmlspecialchars($_GET['id'])));
    $reqCustomerResult = $reqCustomer->fetch();

	
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title><?= _personnels ?></title>
<style type="text/css">
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

    <ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href="#">Edit</a>
		</li>
		<li class="nav-item">
			<a class="nav-link"  href='customer.php?id=<?= $reqCustomerResult['co_id'] ?>'>Info</a>
		</li>
		<li class="nav-item">
			<a class="nav-link "  href='customer_orders.php?id=<?= $reqCustomerResult['co_id'] ?>'>Orders</a>
		</li>
	</ul>

	<div id='content'>
		<?php 
			
		?>
		<h1 ><?= $reqCustomerResult['co_name'];?></h1>

		<form id="updateproductForm" class="row bg-white p-3" >

			<input type='hidden' name='customerUpdate'>
			<input type='hidden' name='co_id' value='<?= $reqCustomerResult["co_id"] ;?>'>

			<div class="col-6">
		
				<div class="mb-3">
					<label class="form-label" for='co_id'> Customer ID</label>
					<input class="form-control" type='text' name='co_id' disabled value='<?= $reqCustomerResult["co_id"] ;?>' id='co_id'>
				</div>
				<div class="mb-3">
					<label class="form-label" for='co_name'> Name</label>
					<input class="form-control" type='text' name='name' id='co_name' value='<?= $reqCustomerResult["co_name"] ;?>' required >
				</div>
				
				<div class="mb-3">
					<label class="form-label" for='co_location'> Location</label>
					<input class="form-control" type='text' name='co_location' id='co_location' value='<?= $reqCustomerResult["co_location"] ;?>' >
				</div>

				<!-- <div class="form-check mb-3" >
					<input
						class='form-check-input
						check-custom-width'
						type="checkbox"
						name="co_stopsms"
						id='co_stopsms'
						<?= ($reqCustomerResult["co_stopsms"])  ? 'checked' : '' ?>
					>
					<label style='display: inline-block;' for='co_stopsms' class='form-check-label'>Stop Broadcast </label>
				</div> -->
			</div>

			<div class="col-6">

                <div class="mb-3">
					<label class="form-label" for='co_dob'>DoB </label>
					<input class="form-control" type='date' name='dob' value='<?= $reqCustomerResult["co_dob"] ;?>' id='co_dob'>
				</div>

                <div class="mb-3">
					<label class="form-label" for='co_contact'> Contact</label>
					<input class="form-control" type='text' name='phone' id='co_contact' value='<?= $reqCustomerResult["co_contact"] ;?>' >
				</div>

                

                <div class="mb-3">
                    <label class="form-label" for='gender'> <?= _AdwG ?></label>
                    <select class="form-select" name='gender' id='gender' required>
                        <option value=""><?= _Adwchse ?></option>
                        <option <?= ($reqCustomerResult["co_gender"] == 'M') ? 'selected' : '' ?>>M</option>
                        <option <?= ($reqCustomerResult["co_gender"] == 'F') ? 'selected' : '' ?>>F</option>
                    </select>
                </div>

                

			</div>

			<div class="mt-3">
				<button 
					id='updateproductsubmit' class="btn btn-primary text-white px-3 "
					>
						<span class="spinner-border spinner-border-sm d-none" id="updateproductSpinner"  aria-hidden="true"></span>
						Update Product
				</button>
				
			</div>
			

		</form>


	
</div>
</section>

<?php include('footer.php');?>
<script type="text/javascript">
	
	
	$('#updateproductForm').submit(function(e){
		e.preventDefault()

		var data = $(this).serialize()
		
		var button = $('#updateproductsubmit')
		var spinner = $('#updateproductSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/complainpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Customer updated successfully",function(){
	        			
                    })
                    button.prop('disabled',false)
					spinner.addClass('d-none')
                    // location.reload()
	        	}
	        	else{
	        		notify('error', donnee)
	        		button.prop('disabled',false)
					spinner.addClass('d-none')
	        	}
	        	
	        },
	        error:function(){
	        	notify('error', donnee)
	        	button.prop('disabled',false)
	        }
		})	
	})
		
</script>
</body>
</html>