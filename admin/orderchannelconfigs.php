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
	<title>Expense Category Config</title>
<style>
	
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
<?php include('header.php'); ?>
<section>
	
    <ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link" href="options.php">System</a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='paymentsconfigs.php'>Payments</a>
		</li>
		<li class="nav-item">
			<a class="nav-link" aria-current="page" href='expensecategoryconfigs.php'>Expense Category</a>
		</li>
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href='orderchannelconfigs.php'>Order Channels</a>
		</li>
	</ul>

	<h3>Expense Categories</h3>

	<div class='my-3'>
		<button id='addMessage' class='btn btn-primary text-white cmodaltrigger' data-element='addNewModal' >Add channel</button>

		<!-- <button id='export' class='btn btn-secondary '>
			<?= _Adpceie ?>
		</button> -->
	</div>

	<table id='table'>
		<thead>
			<tr>
				<th>N•</th>
				<th>Name</th>
				<th>Status</th>
				<th>Created At</th>
				<th>Updated At</th>
                <th>Actions</th>
			</tr>
		</thead>
		<tbody>
		<?php 
			$i = 1;
			$req = $bdd->prepare("
                SELECT * FROM order_channels 
			");
			
			$req->execute();
			
			while ($reqq = $req->fetch()) {
			?>
				<tr>

					<td class="id" data-id="<?= $reqq['id'];?>"><?= $i;?></td>
					<td class="name"><?= $reqq['name'];?></td>
					<td class="status" data-status="<?= $reqq['status'];?>">
                        <?= $reqq['status'] ? "Enabled" : "Disabled";?>
                    </td>
					<td><?= aDate($reqq['created_at']);?></td>
					<td><?= $reqq['updated_at'] ? aDate($reqq['updated_at']) : '';?></td>
					<td>
                        <button class='edit btn btn-outline-primary px-3'><?= _edit ?></button>
                    </td>
				</tr>
				<?php
				$i++;
			
			}
		?>
		</tbody>
	</table>
</section>
<?php include('footer.php'); ?>

<div id="addNewModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3>Add channel</h3>
        </div>

        <div>
        	<form id="addexpensecategoryform">
				<input type="hidden" name="addorderchannel">

				<div class="mb-3">
					<label class="form-label" for='name'>Name </label>
					<input class="form-control" type='text' name='name' required id='name' autocomplete="off">
				</div>

				<div class="cmodal-footer">
					<button 
						type="button"
						class="btn btn-secondary  cmodal-cancel px-3"  >
							Close
					</button>
					<button 
						id="addcategorySubmit"
						class="btn btn-primary text-white px-3">
							<span class="spinner-border spinner-border-sm d-none" id="addcategorySpinner"  aria-hidden="true"></span>
							<?= _Adpcrcd ?>
					</button>
				</div>
	    

			</form>
			
        </div>

    </div>
</div>

<div id="updateModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3>Update Category</h3>
        </div>

        <div>
        	<form id="updateexpensecategoryform">
				<input type="hidden" name="editorderchannel" id="updateexpensecategoryid">

				<div class="mb-3">
					<label class="form-label" for='edit_name'>Name </label>
					<input class="form-control" type='text' name='name' required id='edit_name' autocomplete="off">
				</div>

                <div class="mb-3">
                    <label class="form-label"><?= _Adbitssts ?></label>
                    <select class="form-select" name='status' id='edit_status'>
                        <option value="1"><?= _Adbitsenbd ?></option>
                        <option value="0"><?= _Adbitsdsb ?></option>
                    </select>
                </div>

				<div class="cmodal-footer">
					<button 
						type="button"
						class="btn btn-secondary  cmodal-cancel px-3"  >
							Close
					</button>
					<button 
						id="updatecategorySubmit"
						class="btn btn-primary text-white px-3">
							<span class="spinner-border spinner-border-sm d-none" id="updatecategorySpinner"  aria-hidden="true"></span>
							Update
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

	$('#addexpensecategoryform').submit(function(e){
		e.preventDefault()

		var data = $(this).serialize()
		
		var button = $('#addcategorySubmit')
		var spinner = $('#addcategorySpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/ajaxpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Order channel added successfully ",function(){
                        location.reload()
                    })
	        	}else if(donnee.trim() == 'exist'){
	        		notify('error', "A channel with this name already exists")
	        		button.prop('disabled',false)
					spinner.addClass('d-none')
	        	}
	        	else{
	        		notify('error', donnee)
	        		button.prop('disabled',false)
					spinner.addClass('d-none')
	        	}
	        	
	        },
	        error:function(donnee){
	        	notify('error', donnee)
	        	button.prop('disabled',false)
                spinner.addClass('d-none')
	        }
		})	
	})

    $('#updateexpensecategoryform').submit(function(e){
		e.preventDefault()

		var data = $(this).serialize()
		
		var button = $('#updatecategorySubmit')
		var spinner = $('#updatecategorySpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/ajaxpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Expense category updated successfully ",function(){
                        location.reload()
                    })
	        	}
	        	else{
	        		notify('error', donnee)
	        		button.prop('disabled',false)
					spinner.addClass('d-none')
	        	}
	        	
	        },
	        error:function(donnee){
	        	notify('error', donnee)
	        	button.prop('disabled',false)
                spinner.addClass('d-none')
	        }
		})	
	})

	$('.edit').click(function(){
		affectedTr = $(this).parent('td').parent('tr')
		id = affectedTr.children('.id').attr('data-id')
		name = affectedTr.children('.name').text()
		status = affectedTr.children('.status').attr('data-status')
        
		$('#updateexpensecategoryid').val(id)
		$('#edit_name').val(name)
        $('#edit_status').val(status).change()
		
		$('#updateModal').slideToggle(100)
	})

</script>
</body>
</html>