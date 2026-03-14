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
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

	<div id='content'>
		<?php 
			$req = $bdd->prepare("SELECT * FROM workers WHERE ID =?");
			$req->execute(array($_GET['ID']));
			$reqq = $req->fetch();

			$reqS = $bdd->prepare("SELECT wi_income FROM workersincome WHERE wi_userID = ?");
			$reqS->execute(array($reqq["ID"]));
			$reqqS = $reqS->fetch();

		?>
		<h1 ><?php echo $reqq['s_name'];?></h1>

		<form id="updateworkerForm" class="row bg-white p-3" >

			<input type='hidden' name='updateworker'>
			<input type='hidden' name='ID' value='<?= $reqq["ID"] ;?>'>

			<div class="col-6">
		
				<div class="mb-3">
					<label for='ID'> ID</label>
					<input class="form-control" type='text' name='ID' disabled value='<?= $reqq["ID"] ;?>' id='ID'>
				</div>
				<div class="mb-3">
					<label for='s_name'> <?= _Adwn ?></label>
					<input class="form-control" type='text' name='s_name' id='s_name' value='<?= $reqq["s_name"] ;?>' required >
				</div>
				<div class="mb-3">
					<label for='s_address'> Address</label>
					<input class="form-control" type='text' name='s_address' value='<?= $reqq["s_address"] ;?>' id='s_address'>
				</div>
				<div class="mb-3">
					<label for='s_gender'> <?= _AdwG ?></label>
					<select class="form-select" name='s_gender' id='s_gender' required>
						<option value=""><?= _Adwchse ?></option>
						<option value="M" <?= $reqq["s_gender"] == 'M' ?'selected' : '' ?> >M</option>
						<option value="F"  <?= $reqq["s_gender"] == 'F' ?'selected' : '' ?>>F</option>
					</select>
				</div>

				<div class="form-check mb-3">
					<input
						class='form-check-input
						check-custom-width'
						type="checkbox"
						name="isadmin"
						id='isadmin'
						<?= ($reqq["isadmin"] == 1) ? 'checked' : '' ?>
					>
					<label style='display: inline-block;' for='isadmin' class='form-check-label'>Admin</label>
				</div>

				
				
			</div>

			<div class="col-6">
				<div class="mb-3">
					<label for='s_phone'><?= _AdwPn ?> </label>
					<input class="form-control" type='tel' name='s_phone' value='<?= $reqq["s_phone"] ;?>' id='s_phone' placeholder="Ex: +233567098756" maxlength="13">
				</div>
				<div class="mb-3">
					<label for='s_dob'> <?= _AdwDoB ?></label>
					<input class="form-control" type='date' name='s_dob' value='<?= $reqq["s_dob"] ;?>'  id='s_dob'>
				</div>
				<div class="mb-3">
					<label for='s_category'> Position</label>
					<select class="form-select" name='s_category' id='s_category'>
						<option value=""><?= _AdwChose ?></option>
						<option <?= $reqq["s_category"] == 'Cashier' ?'selected' : '' ?>><?= _AdwCsh ?></option>
						<option <?= $reqq["s_category"] == 'Delivery' ?'selected' : '' ?>><?= _AdwDelvry ?></option>
						<option value="Admin" <?php if($reqq["s_category"] == 'Admin'){ echo 'selected';} ?> >Admin</option>
						<option <?= $reqq["s_category"] == 'Security' ?'selected' : '' ?>><?= _Adwscty ?></option>
						<option <?= $reqq["s_category"] == 'SalesAssistant' ?'selected' : '' ?>><?= _AdwSA ?></option>
					</select>
				</div>

				<div class="mb-3">
					<label for='salaryAmount'> <?= _AdwS ?></label>
					<input class="form-control" type='number' name='salaryAmount' value='<?= $reqqS["wi_income"] ;?>' required id='salaryAmount'>
				</div>

			</div>

			<div class="mt-3">
				<button 
					id='updateworkersubmit' class="btn btn-primary text-white px-3 "
					>
						<span class="spinner-border spinner-border-sm d-none" id="addNewToStoreSpinner"  aria-hidden="true"></span>
						<?= _AdwdCI ?>
				</button>
				<!-- <input type="submit" id='updateworkersubmit' class="btn btn-primary text-white" value="<?= _AdwdCI ?>"> -->
			</div>
			

		</form>


	<?php if($reqq["s_category"] == 'Cashier' || $reqq["s_category"] == 'Admin'){ ?>
		
		<form id='updatepasswordForm' class="row bg-white p-3 mt-3">

			<h3><?= _AdwdCPASS ?></h3>
			<div class="col-6">

				<input type='hidden' name='ID' value='<?php echo $reqq["ID"] ;?>'>
				<input type='hidden' name='updatepassword' >
				<div>
					<label class="form-label" for='s_password'><?= _AdwdNPASS ?></label>
					<input class="form-control" type='password' name='s_password' required id='s_password'>
				</div>

				<div class="mt-3">
					<button 
						id='updatepasswordsubmit' class="btn btn-primary text-white px-3 "
						>
							<span class="spinner-border spinner-border-sm d-none" id="updatepasswordSpinner"  aria-hidden="true"></span>
							<?= _AdwdCP ?>
					</button>
				</div>
			</div>
		</form>
	<?php } ?>
</div>
</section>

<?php include('footer.php');?>
<script type="text/javascript">
	
	$('#updatepasswordForm').submit(function(e){
		e.preventDefault()

		var data = $(this).serialize()
		
		var button = $('#updatepasswordsubmit')
		var spinner = $('#updatepasswordSpinner')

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

	$('#updateworkerForm').submit(function(e){
		e.preventDefault()

		var data = $(this).serialize()
		
		var button = $('#updateworkersubmit')
		var spinner = $('#addNewToStoreSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/ajaxpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

				ss(donnee)

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Worker updated successfully ",function(){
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