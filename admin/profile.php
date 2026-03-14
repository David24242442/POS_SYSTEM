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
	<title>Admin</title>
<style type="text/css">
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section >
<div id='content'>

	<div class='bg-white p-3'>

		<h3><?= _AdpEditpass ?></h3>
			
		<form id='editPasswordForm' method='post' action='profile.php' class="w-70 mt-5">
			
			<input type='hidden' name='updateownpassword' >
			<div class="mb-3">
				<label class='form-label'><?= _AdpOldpass ?> </label> 
				<input class="form-control" type="password" name="oPassword" required> 
			</div>
			<div class="mb-3">
				<label  class='form-label'><?= _AdpNewpass ?> </label> 
				<input class="form-control" type="password" name="nPassword" id='password' required> 
			</div>
			<div class="mb-3">
				<label  class='form-label'><?= _AdpConfnpass ?> </label> 
				<input class="form-control" type="password" name="cNPassword" id='repassword' required> 
			</div>
			<div class="mb-3">
				<button 
					id="updatepasswordsubmit"
					class="btn btn-primary text-white px-5">
						<span class="spinner-border spinner-border-sm d-none" id="updatepasswordSpinner"  aria-hidden="true"></span>
						<?= _AdpChangepass ?>
				</button>
			</div>
		</form>
	</div>


</div>
</section>

<?php include('footer.php');?>
<script type="text/javascript">
	$('#editPasswordForm').submit(function(e){
		e.preventDefault();
		
		if($('#password').val() != $('#repassword').val() ){
			e.preventDefault();
			notify('error',_Both_passwords,function(){});
			return false;
		}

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
	        		notify('success', "Password updated successfully ",function(){
                        location.reload()
                    })
	        	}else if(donnee.trim() == 'wrong'){
	        		notify('error', "The old password is wrong")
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