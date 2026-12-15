<?php
session_start();
if(!isset($_SESSION['ID'])){
	header('location:../index.php');
	exit;
}
	include('../postfolder/connexion.php');

	logActivity($bdd,$_SESSION['ID'], 'View customers', 'User', 'Customer');
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Customers</title>

<style>

</style>
</head>
<body class="<?= $shrinkClass ?>">
<?php include('header.php'); ?>
<section>
<div >
	

	<div class='my-3'>
		

		<button class='btn btn-primary text-white cmodaltrigger' id='addButton' data-element='addNewModal'>Add Customer</button>

		<!-- <button id='export' class='btn btn-secondary '>
			<?= _Adpceie ?>
		</button> -->
	</div>

	
	<table id='table'>
		<thead>
			<tr>
				<th>N•</th>
				<th>Name</th>
				<th>Phone</th>
				<th>Gender</th>
				<th>DOB</th>
				<th>Created At</th>
				<th>Actions</th>
			</tr>
		</thead>
		<tbody>
			<?php 
				$i = 1;


				$req = $bdd->prepare('SELECT * 
					from customers
				');
				$req->execute(array());
				
				while ($reqq = $req->fetch()) {
				?>
					<tr>
						<td><?= $i;?></td>
						<td><?= $reqq['co_name'];?></td>
						<td><?= $reqq['co_contact'];?></td>
						<td><?= $reqq['co_gender'];?></td>
						<td><?= $reqq['co_dob'] ? aDateU($reqq['co_dob']) : '';?></td>
						<td><?= afDate($reqq['co_creation_date']);?></td>
						<td class="text-center">
							<a href="customer.php?id=<?= $reqq['co_id'] ?>">
								<i class='bi bi-eye text-primary fs-5'></i></a>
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
</section>
<?php include('../admin/footer.php'); ?>

<div id="addNewModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3>Add customer</h3>
        </div>

        <div>
        	<form id="addNewToStore" class="row">

				<input type='hidden' name='addcustomer'>

				<div class="col-6">
			
					<div class="mb-3">
						<label class="form-label" for='name'>Customer name </label>
						<input class="form-control" type='text' name='name' required id='name' >
					</div>
					
					<div class="mb-3">
						<label class="form-label" for='phone'>Customer phone </label>
						<input class="form-control" type='tel' name='phone'  id='phone'  >
					</div>

				</div>
				<div class="col-6">

					<div class="mb-3">
						<label class="form-label" for='dob'> <?= _AdwDoB ?></label>
						<input class="form-control" type='date' name='dob'  id='dob'>
					</div>

					<div class="mb-3">
						<label class="form-label" for='gender'> <?= _AdwG ?></label>
						<select class="form-select" name='gender' id='gender' required>
							<option value=""><?= _Adwchse ?></option>
							<option>M</option>
							<option>F</option>
						</select>
					</div>
					
				</div>

				<div class="cmodal-footer">
					<button 
						class="btn btn-secondary  cmodal-cancel px-3" >
							Close
					</button>
					<button 
						id="addNewToStoreSubmit"
						class="btn btn-primary text-white  px-3">
							<span class="spinner-border spinner-border-sm d-none" id="addNewToStoreSpinner"  aria-hidden="true"></span>
							<?= _AdwAdd ?>
					</button>
				</div>

            </form>
        </div>

		

	    
    </div>
</div>


<script src="../js/jqD.js"></script>
<script type="text/javascript">

	$(document).ready(function(){
		var table = $('#table').dataTable({
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]]
		})
	})

	$('#addNewToStore').submit(function(e){
		e.preventDefault()
		var data = $(this).serialize()
		
		var button = $('#addNewToStoreSubmit')
		var spinner = $('#addNewToStoreSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/complainpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Customer added successfully ",function(){
                        location.reload()
                    })
	        	}
	        	else{
	        		notify('error', donnee)
	        		button.prop('disabled',false)
					spinner.addClass('d-none')
	        	}
	        },
	        error:function(donnee,statut){
	        	notify('error', donnee)
	        	button.prop('disabled',false)
				spinner.addClass('d-none')
	        }
		})	
	})

	
</script>
	

</body>
</html>