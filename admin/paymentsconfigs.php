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
	<title><?= _PettyCash ?></title>
<style>
	
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
<?php include('header.php'); ?>
<section>
	
    <ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link "  href="options.php">System</a>
		</li>
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href='paymentsconfigs.php'>Payments</a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='expensecategoryconfigs.php'>Expense Category</a>
		</li>
	</ul>

	<h3>Payment Methods</h3>

	<div class='my-3'>
		<button id='addMessage' class='btn btn-primary text-white cmodaltrigger' data-element='addNewModal' >Add payment method</button>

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
                <th>Reference Required?</th>
				<th>Created At</th>
				<th>Updated At</th>
                <th>Actions</th>
			</tr>
		</thead>
		<tbody>
		<?php 
			$i = 1;
			$req = $bdd->prepare("
                SELECT * FROM payment_methods 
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
                    <td class="text-center referencerequired"  data-referencerequired="<?= $reqq['referencerequired'];?>">
                        <?= $reqq['referencerequired'] ? "Yes" : "No";?>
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
            <h3>Add Payment Method</h3>
        </div>

        <div>
        	<form id="addpayment">
				<input type="hidden" name="addpayment">

				<div class="mb-3">
					<label class="form-label" for='name'>Name </label>
					<input class="form-control" type='text' name='name' required id='name' autocomplete="off">
				</div>
				
				<div class="form-check mb-3 pt-1" >
                    <input
                        class='form-check-input
                        check-custom-width'
                        type="checkbox"
                        name="referencerequired"
                        id='referencerequired'
                    >
                    <label style='display: inline-block;' for='referencerequired' class='form-check-label'>Require Reference?</label>
                </div>

				<div class="cmodal-footer">
					<button 
						type="button"
						class="btn btn-secondary  cmodal-cancel px-3"  >
							Close
					</button>
					<button 
						id="addpaymentSubmit"
						class="btn btn-primary text-white px-3">
							<span class="spinner-border spinner-border-sm d-none" id="addpaymentSpinner"  aria-hidden="true"></span>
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
            <h3>Add Payment Method</h3>
        </div>

        <div>
        	<form id="updatepayment">
				<input type="hidden" name="updatepayment" id="updatepaymentid">

				<div class="mb-3">
					<label class="form-label" for='edit_name'>Name </label>
					<input class="form-control" type='text' name='name' required id='edit_name' autocomplete="off">
				</div>
				
				<div class="form-check mb-3 pt-1" >
                    <input
                        class='form-check-input
                        check-custom-width'
                        type="checkbox"
                        name="edit_referencerequired"
                        id='edit_referencerequired'
                    >
                    <label style='display: inline-block;' for='edit_referencerequired' class='form-check-label'>Require Reference?</label>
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
						id="updatepaymentSubmit"
						class="btn btn-primary text-white px-3">
							<span class="spinner-border spinner-border-sm d-none" id="updatepaymentSpinner"  aria-hidden="true"></span>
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

	$('#addpayment').submit(function(e){
		e.preventDefault()

		var data = $(this).serialize()
		
		var button = $('#addpaymentSubmit')
		var spinner = $('#addpaymentSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/ajaxpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Payment method added successfully ",function(){
                        location.reload()
                    })
	        	}else if(donnee.trim() == 'exist'){
	        		notify('error', "A payment method with this name already exists")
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

    $('#updatepayment').submit(function(e){
		e.preventDefault()

		var data = $(this).serialize()
		
		var button = $('#updatepaymentSubmit')
		var spinner = $('#updatepaymentSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/ajaxpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Payment method updated successfully ",function(){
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
        referencerequired = affectedTr.children('.referencerequired').attr('data-referencerequired')

        console.log(id, name, referencerequired, status)

		$('#updatepaymentid').val(id)
		$('#edit_name').val(name)
        $('#edit_referencerequired').prop('checked', referencerequired == 1 ? true : false)
		$('#edit_status').val(status).change()
		
		$('#updateModal').slideToggle(100)
	})

	$('#export').click(function(){
		$('#cashierA').val($('#cashier').val())
		$('#staffsA').val($('#staffs').val())
		$('#startDateA').val($('#startDate').val())
		$('#endDateA').val($('#endDate').val())
		
		$('#exportForm').submit()
		
	})
</script>
	

</body>
</html>