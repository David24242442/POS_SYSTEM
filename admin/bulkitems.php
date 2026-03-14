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
	<title></title>
<style>
	#form{
		display: none;
		
	}

</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>


	<ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link "  href="stock.php"><?= _AdstViewstli ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='stockCat.php'>View categories</a>
		</li>
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href='bulkitems.php'><?= _AdstEditbit ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link "  href='sqa.php'><?= _AdstStockhist ?></a>
		</li>
	</ul>

	<div class="my-3">
		<button class='btn btn-primary text-white' id='addButton'><?= _Adbitsabv ?></button>
	</div>


	<div id='form' class='bg-white p-3'>

		<form method="post" action='store.php' class='row '>
			<input type='hidden' name='bulkVariationAdd' >
			
			<div class='col-6'>
				<div>
					<label class="form-label"><?= _Adbitsbvn ?></label>
					<input class="form-control" type='text' name='bv_name' id='bv_name' required>
				</div>
				<div>
					<label class="form-label">Variation Quantity</label>
					<input class="form-control" type='number' name='bv_quantity' id='bv_quantity' step='0.1' required>
				</div>
			</div>

			<div class='col-6'>
				<div>
					<label class="form-label"><?= _Adbitsvp ?></label>
					<input class="form-control" type='number' name='bv_price' id='bv_price' step='0.1' required>
				</div>
				
			
				<div>
					<label class="form-label"><?= _Adbitsmid ?></label>
					<input class="form-control" type='number' name='bv_item_id' step='0.1' required>
				</div>
			</div>

			<div class="mt-3">
				<button 
					id='addbulksubmit' class="btn btn-primary text-white px-5 "
					>
						<span class="spinner-border spinner-border-sm d-none text-capitalize" id="addbulkSpinner"  aria-hidden="true"></span>
						Submit
				</button>
			</div>

		</form>
	</div>

	<div>
		<table id='table'>
			<thead>
				<tr>
					<th><?= _Adbitsvi ?></th>
					<th><?= _Adbitsvn ?></th>
					<th><?= _Adbitsvap ?></th>
					<th><?= _Adbitsvaqty1 ?></th>
					<th><?= _Adbitsmaid ?></th>
					<th><?= _Adbitsst ?></th>
					<th><?= _Adbitsact ?></th>
				</tr>
			</thead>
			<tbody>
		<?php 
			$req = $bdd->query('SELECT * FROM item where isbv = 1 ORDER BY item_id DESC');
			while($reqq = $req->fetch()){

				?>				
					<tr>
						<td class='id'><strong><?php echo $reqq["item_id"];?></strong></td>
						<td class='name'><?php echo $reqq["item_name"];?> </td>
						<td class='bv_price'><?php echo $reqq["item_price"];?></td>
						<td class='bv_qty'><?php echo $reqq["bv_qty"];?></td>
						<td class='bv_item_id'><?php echo $reqq["bv_item_id"];?></td>
						<td class='status'><?= $reqq["item_disabled"] ? _Adbitsdsb : _Adbitsenbd ;?></td>
						<td >
							<button class='edit btn btn-outline-primary px-3'><?= _edit ?></button>
						</td>
					</tr>						
				<?php
			}
		?>
			</tbody>
		</table>
	</div>

</section>
<?php include('footer.php'); ?>

<div id="updateModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3>Add Petty Cash</h3>
        </div>

        <div>
        	<form id="updateForm">
				<input type="hidden" name="variationUpdate" id="variationUpdateHidden">
				<div class="row">
					<div class="col-6">
						<div class="mb-3">
							<label class="form-label"><?= _Adbitsbvan ?></label>
							<input class="form-control" type='text' name='bv_name' id='ebv_name' required>
						</div>
						<div class="mb-3">
							<label class="form-label"><?= _Adbitsvaqty ?></label>
							<input class="form-control" type='number' name='bv_quantity' id='ebv_quantity' step='0.1' required>
						</div>

						<div class="mb-3">
							<label class="form-label"><?= _Adbitssts ?></label>
							<select class="form-select" name='bv_status' id='ebv_status'>
								<option value="Enabled"><?= _Adbitsenbd ?></option>
								<option value="Disabled"><?= _Adbitsdsb ?></option>
							</select>
						</div>
						
					</div>
					<div class="col-6">

						<div class="mb-3">
							<label class="form-label"><?= _Adbitsmaitd ?></label>
							<input class="form-control" type='number' name='ebv_item_id' id='ebv_item_id' step='0.1' required>
						</div>

						<div class="mb-3">
							<label class="form-label"><?= _Adbitsvapr ?></label>
							<input class="form-control" type='number' name='bv_price' id='ebv_price' step='0.1' required>
						</div>
					</div>
				</div>

				<div class="cmodal-footer">
					<button 
						type="button"
						class="btn btn-secondary  cmodal-cancel px-3"  >
							Close
					</button>
					<button 
						id="updateVariationSubmit"
						class="btn btn-primary text-white px-3">
							<span class="spinner-border spinner-border-sm d-none" id="updateVariationSpinner"  aria-hidden="true"></span>
							<?= _Adbitsupd ?>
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
	$('#addButton').click(function(){
		$('#form').slideToggle();

		if($(this).text() == "Add Bulk Variation"){
			$(this).text('Cancel')
		}else{
			$(this).text('Add Bulk Variation')
		}
	})

	$('.closeRound').click(function(){
		$(this).parent().hide()
		affectedTr = null;
	})

	$('#form form').submit(function(e){
		e.preventDefault()

		var data = $(this).serialize();

		var button = $('#addbulksubmit')
		var spinner = $(this).find('#addbulkSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

        $.ajax({
			url:'postfolder/itemOperations.php',
			type:'post',
			data:data,
			dataType:'text',
			success: function(donnee,statut){
				console.log(donnee)

				if(donnee.trim() == 'ok'){
	        		notify('success',_Itemaddedsuccessfull, function(){
	        			location.reload()
	        		})
	        	}else{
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

	var affectedTr;

	$('.edit').click(function(){
		affectedTr = $(this).parent('td').parent('tr')
		id = affectedTr.children('.id').text()
		name = affectedTr.children('.name').text()
		bv_price = affectedTr.children('.bv_price').text()
		bv_qty = affectedTr.children('.bv_qty').text()
		bv_item_id = affectedTr.children('.bv_item_id').text()
		status = affectedTr.children('.status').text()

		$('#variationUpdateHidden').val(id)
		$('#ebv_name').val(name)
		$('#ebv_price').val(bv_price)
		$('#ebv_quantity').val(bv_qty)
		$('#ebv_item_id').val(bv_item_id)
		$('#ebv_status').val(status).change()
		
		$('#updateModal').slideToggle(100)
	})


	$('#updateForm').submit(function(e){
		e.preventDefault()

			var data = $(this).serialize();
			d = new FormData($(this)[0])

			var button = $('#updateVariationSubmit')
			var spinner = $(this).find('#updateVariationSpinner')

			button.prop('disabled',true)
			spinner.removeClass('d-none')

        	$.ajax({
				url:'postfolder/itemOperations.php',
				type:'post',
				data:data,
				dataType:'text',
				success: function(donnee,statut){
	           		if(donnee.trim() == 'ok'){

						notify('success',_articlemodifer, function(){
							button.prop('disabled',false)
							spinner.addClass('d-none')
							
							$('#updateModal').slideUp(200)
						});

						affectedTr.children('.name').text(d.get('bv_name'))
						affectedTr.children('.bv_qty').text(d.get('bv_quantity'))
						affectedTr.children('.bv_price').text(d.get('bv_price'))
						affectedTr.children('.bv_item_id').text(d.get('ebv_item_id'))

						var newStatus = 'Enabled';
						if(d.get('bv_status') == 'Disabled') newStatus = _disabled
						affectedTr.children('.status').text(newStatus)
						
						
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