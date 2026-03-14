<?php
session_start();
if(!isset($_SESSION['username'])){
	header('location:../index.php');
	exit;
}
include('../postfolder/connexion.php');

$storedata = $bdd->query('SELECT * FROM options WHERE id = 1');
$data = $storedata->fetch();

	
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Options</title>
<style type="text/css">
	
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

<div id='content'>

	<ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href="options.php">System</a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='paymentsconfigs.php'>Payments</a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='expensecategoryconfigs.php'>Expense Category</a>
		</li>
	</ul>

	<form id='form' method='post' class="bg-white p-3" >
		<h3>Edit store info & configuration</h3>
		<div class="row mt-3">
			
			<div class="col-6">
				<div class="mb-3">
					<label class="form-label" for='st_name'> <?= _StoreName ?></label>
					<input class="form-control" type='text' name='st_name' id='st_name' value="<?= $data['store_name'] ?>" required >
				</div>
				<div class="mb-3">
					<label class="form-label" for='st_address'> <?= _StoreAddress ?></label>
					<input class="form-control" type='text' name='st_address' id='st_address' value="<?= $data['store_address'] ?>">
				</div>

				<div class="mb-3">
					<label class="form-label" for='st_phone'> <?= _StorePhoneNumber ?></label>
					<input class="form-control" type='tel' name='st_phone' id='st_phone' value="<?= $data['store_phone'] ?>">
				</div>
			</div>

			<div class="col-6">
				<div class="mb-3">
					<label class="form-label" for='st_email'> <?= _StoreEmail ?></label>
					<input class="form-control" type='email' name='st_email' id='st_email' value="<?= $data['store_email'] ?>">
				</div>

				<div class="mb-3" style='display: none;'>
					<label class="form-label" for='st_tax'> Tax</label>
					<input class="form-control" type='number' name='st_tax' id='st_tax' step="0.1" value="<?= $data['st_tax'] ?>">
				</div>

				<div class="mb-3">
					<label class="form-label" for='st_lang'> <?= _StoreLang ?></label>
					<select class="form-select" name='st_lang'>
						<option value="en" <?= $data['store_lang'] == 'en' ? 'selected' : ''; ?> >English</option>
						<option value="fr" <?= $data['store_lang'] == 'fr' ? 'selected' : ''; ?> >Français</option>
					</select>
				</div>

				<div class="form-check mt-5" >
					<input
						class='form-check-input
						check-custom-width'
						type="checkbox"
						name="store_is_disc_active"
						id='item_status'
						<?= ($data["store_is_disc_active"]) ? 'checked' : '' ?>
					>
					<label style='display: inline-block;' for='item_status' class='form-check-label'>Enabled?</label>
				</div>
			</div>



			<div class="mt-3">
				<button 
					id="updateStoreInfoSubmit"
					class="btn btn-primary text-white px-5">
						<span class="spinner-border spinner-border-sm d-none" id="updateStoreInfoSpinner"  aria-hidden="true"></span>
						<?= _Confirm ?>
				</button>
			</div>
		</div>
	</form>
	
</div>
</section>

<?php include('footer.php');?>
<script src="../js/jqD.js"></script>
<script type="text/javascript">
	

	$('#form').submit(function(e){
		e.preventDefault()
		
		var data = $(this).serialize();

		var button = $('#updateStoreInfoSubmit')
		var spinner = $('#updateStoreInfoSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

	    $.ajax({
           url:'postfolder/optionspost.php',
           type:'post',
           data:data,
           dataType:'text',
           success: function(donnee,statut){

           		if(donnee.trim() == 'ok'){
	           		notify('success',_Storeinfoupdated,function(){
                        location.reload()
                    })		
				}else{
	        		notify('error', donnee)
	        		button.prop('disabled',false)
					spinner.addClass('d-none')
	        	}
           },
           error:function(){
				notify('error', donnee)
	        	button.prop('disabled',false)
				spinner.addClass('d-none')
           }
	    })
	})

	
</script>
</body>
</html>