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
	<title><?= _personnels ?></title>

<style type="text/css">
	
	
	#s_passwordDiv{
		display:none;
	}
	
	#form{
		display: none;
		background-color: white;
		padding: 20px;
		width: 60%;
		border: 1px solid grey;
	}
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

<div id='content'>

	<div>
		<button class='btn btn-primary text-white cmodaltrigger' id='addButton' data-element='addNewModal'> <?= _Adwadw ?></button>
		<a href="postfolder/workerExport.php"  >
			<button id='export' class='btn btn-secondary '> 
				<i class="bi bi-file-earmark-excel" aria-hidden="true"></i> 
				<?= _AdwExpt ?>
			</button>
		</a>
	</div>
	
		
	

	<div>
		<table id='table'>
			<thead>
			<tr>
				<th><?= _Adwnm ?></th>
				<th><?= _AdwUN ?></th>
				<th><?= _AdwGd ?></th>
				<th><?= _AdwDp ?></th>
				<th>Actions</th>
			</tr>
			</thead>
			<tbody>
		<?php
			$reqIncome = $bdd->query('SELECT * FROM workers ORDER BY ID');
			while($reqqIncome = $reqIncome->fetch()){
			?>
			<tr>
				<td><?php echo $reqqIncome['s_name'];?></td>
				<td><?php echo $reqqIncome['ID'];?></td>
				<td><?php echo $reqqIncome['s_gender'];?></td>
				<td><?php echo $reqqIncome['s_category'];?></td>
				
				<td><a href="workerDetails.php?ID=<?php echo $reqqIncome['ID']; ?>"> 
					<i class='bi bi-eye text-primary fs-5'></i></a>
				</td>
				
			</tr>
			<?php
			}
		?>
		</tbody>
		</table>
	</div>
		
</div>
</section>

<?php include('footer.php');?>

<div id="addNewModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3>Add worker</h3>
        </div>

        <div>
        	<form id="addNewToStore" class="row">

				<input type='hidden' name='addworker'>

				<div class="col-6">
			
					<div class="mb-3">
						<label for='ID'> ID</label>
						<input class="form-control" type='text' name='ID' required id='ID'>
					</div>
					<div class="mb-3">
						<label for='s_name'> <?= _Adwn ?></label>
						<input class="form-control" type='text' name='s_name' id='s_name' required >
					</div>
					<div class="mb-3">
						<label for='s_address'> Address</label>
						<input class="form-control" type='text' name='s_address' required id='s_address'>
					</div>
					<div class="mb-3">
						<label for='s_gender'> <?= _AdwG ?></label>
						<select class="form-select" name='s_gender' id='s_gender' required>
							<option value=""><?= _Adwchse ?></option>
							<option>M</option>
							<option>F</option>
						</select>
					</div>

					<div class="form-check mb-3">
						<input
						    class='form-check-input
						    check-custom-width'
						    type="checkbox"
						    name="isadmin"
						    id='isadmin'
						>
						<label style='display: inline-block;' for='isadmin' class='form-check-label'>Admin</label>
					</div>

					
					
				</div>
				<div class="col-6">
					<div class="mb-3">
						<label for='s_phone'><?= _AdwPn ?> </label>
						<input class="form-control" type='tel' name='s_phone' required id='s_phone' placeholder="Ex: +233567098756" maxlength="13">
					</div>
					<div class="mb-3">
						<label for='s_dob'> <?= _AdwDoB ?></label>
						<input class="form-control" type='date' name='s_dob' required id='s_dob'>
					</div>
					<div class="mb-3">
						<label for='s_category'> Position</label>
						<select class="form-select" name='s_category' id='s_category' required>
							<option value=""><?= _AdwChose ?></option>
							<option><?= _AdwCsh ?></option>
							<option><?= _AdwDelvry ?></option>
							<option><?= _Adwscty ?></option>
							<option><?= _AdwSA ?></option>
						</select>
					</div>

					<div class="mb-3">
						<label for='salaryAmount'> <?= _AdwS ?></label>
						<input class="form-control" type='number' name='salaryAmount' value='0' required id='salaryAmount'>
					</div>

					<div class="mb-3" id='s_passwordDiv'>
						<label for='s_password'> <?= _AdwPASS ?></label>
						<input class="form-control" type='password' name='s_password' id='s_password'>
					</div>

				</div>

            </form>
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

	    
    </div>
</div>

<script src="../js/jqD.js"></script>
<script type="text/javascript">
	$(document).ready(function(){
		var table = $('#table').dataTable({
			// "order": [[ 3, "desc" ], [ 4, "desc" ],],
			// "columnDefs" : [{targets:[6,3], type:"date"}],
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]]

		})
	})
	// $('#addButton').click(function(){
	// 	$('#form').slideToggle();
	// })

	$(s_category).change(function(){
		if($(this).val() == 'Cashier') $(s_passwordDiv).show()
		else $(s_passwordDiv).hide()
	})
	// $(s_name).change(function(){
	// 	if(/[0-9]+/.test($(this).val())){
	// 			alert('The name can not contain a number')
	// 	}
	// })
	// $(s_phone).change(function(){
	// 	if(/[a-zA-Z]+/.test($(this).val())){			
	// 		alert('the phone number can not contain a letter')
	// 	}
	// })

	$('#addNewToStoreSubmit').click(function(e){

		var data = $('#addNewToStore').serialize()
		
		var button = $(this)
		var spinner = $('#addNewToStoreSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/ajaxpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){


	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Worker added successfully ",function(){
                        location.reload()
                    })
	        	}else if(donnee.trim() == 'novalid'){
	        		notify('error', "Error yet to be fixed")
	        		button.prop('disabled',false)
					spinner.addClass('d-none')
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