<?php
session_start();
	if(!isset($_SESSION['ID'])){
		header('location:../index.php');
		exit;
	}

	include('../postfolder/connexion.php');

	logActivity($bdd,$_SESSION['ID'], 'View stock list', 'User', 'Stock');

	$reqcategories = $bdd->query('SELECT * FROM itemcategory ORDER BY icId DESC');
	$categories = $reqcategories->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title></title>
<style>
	
	#maxImportErrorDiv, #maxUpdateErrorDiv{
		background-color: #ea9191;
		padding: 2px;
		width: 100%;
		margin-bottom: 20px;
		display: none;
	}

</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

	<ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href="#"><?= _AdstViewstli ?></a>
		</li>
		
		<li class="nav-item">
			<a class="nav-link" href='sqa.php'><?= _AdstStockhist ?></a>
		</li>
	</ul>

	
	<div>
		<table id='table' class="bg-white">
			<thead>
				<tr>
					<th><?= _AdstItemid ?></th>
					<th><?= _AdstItemname ?></th>
					<th><?= _AdstItemqty ?></th>
					<th><?= _Adstbp ?></th>
					<th><?= _AdstSp ?></th>
					<th><?= _AdstIt ?></th>
					<th>Expiry</th>
					<th><?= _AdstIb ?></th>
					<th><?= _AdstStatus ?></th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
		<?php 
			$req = $bdd->query("SELECT 
						* 
					FROM item
					LEFT JOIN itemcategory ON itemcategory.icID = item.item_icId 
					WHERE 
						isbv = 0 
						AND deleted_at is NULL
					ORDER BY item_id DESC 
				");
			while($reqq = $req->fetch()){

				?>				
					<tr <?= ($reqq["item_threshold"] && $reqq["item_quantity"] <= $reqq["item_threshold"]) ? 'class="text-danger"' : '' ; ?> >
						<td><strong><?php echo $reqq["item_id"];?></strong></td>
						<td><?= $reqq["item_name"];?> </td>
						<td><?= $reqq["item_quantity"];?></td>
						<td><?= $reqq["item_buy_price"];?></td>
						<td><?= $reqq["item_price"];?></td>
						<td><?= $reqq["iCName"];?></td>
						<td><?= $reqq["item_expiry"] ? aDateU($reqq["item_expiry"]) : '';?> </td>
						<td><?= $reqq["item_barcode"];?></td>
						<td><?= $reqq["item_disabled"] ? 'Disabled' : 'Enabled';?></td>
						<td>
							<a href="stockdetails.php?item_id=<?= $reqq['item_id'] ?>">
								<i class='fa bi-eye text-primary fs-5'></i>
							</a>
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

<div id="addNewModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3>Add Product</h3>
        </div>

        <div>
        	<form id="additemForm">
				<input type="hidden" name="add" >
				<div class="row">
					<div class="col-6">
						<div class="mb-3">
							<label class="form-label"><?= _AdstoreIn ?></label>
							<input class="form-control" type='text' name='item_name' id='itemName' required>
						</div>

						<div class="mb-3">
							<label class="form-label"><?= _Adstoreic ?></label>
							<select class="form-select" name='item_category' required>
								<option value=''><?= _Adstorectc ?></option>
								<?php
									foreach ($categories as $reqq) {?>
										<option value="<?= $reqq['icId'] ?>"><?= $reqq['iCName'] ?></option>
								<?php } ?>
							</select>
						</div>

						<div class="mb-3">
							<label class="form-label"><?= _Adstoreiq ?></label>
							<input class="form-control" type='number' name='item_quantity'  step='0.1' required>
						</div>

						<div class="form-check mb-3 pt-1" >
							<input
								class='form-check-input
								check-custom-width'
								type="checkbox"
								name="item_isstockable"
								id='item_isstockable'
							>
							<label style='display: inline-block;' for='item_isstockable' class='form-check-label'>Stockable item?</label>
						</div>

					</div>
					<div class="col-6">

						<div class="mb-3">
							<label class="form-label"><?= _Adstoreibp ?></label>
							<input class="form-control" type='number' name='item_buy_price' step='0.1' required>
						</div>

						<div class="mb-3">
							<label class="form-label"><?= _Adstoreisp ?></label>
							<input class="form-control" type='number' name='item_price' step='0.1' required>
						</div>

						<div class="mb-3">
							<label class="form-label"><?= _Adstoreib ?></label>
							<input class="form-control" type='text' name='item_barcode' id='item_barcode' autocomplete="off">
						</div>

						<div class="mb-3">
							<label class="form-label" for='item_expiry'>Item Expiry </label>
							<input class="form-control" type='date' name='item_expiry' id='item_expiry'>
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
						id="additemSubmit"
						class="btn btn-primary text-white px-3">
							<span class="spinner-border spinner-border-sm d-none" id="additemSpinner"  aria-hidden="true"></span>
							Add
					</button>
				</div>
	    

			</form>
			
        </div>

    </div>
</div>

<div id="maxImportModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3><?= _AdstoreMipt ?></h3>
        </div>

        <div id="maxImportFormDiv">
			<div id='maxImportErrorDiv'>
				<ul id='maxImportErrorDivUl'>
				</ul>
			</div>

        	<form id="additemForm">
				
				<input id='maxImportHidden' type="hidden" name='maxImportCheck'>

				<div class="d-flex gap-2">
					<input class="form-control" type="file" name='file' required>

					<button 
						id="checkFileBut"
						class="btn btn-warning w-40">
							<span class="spinner-border spinner-border-sm d-none" id="checkFileSpinner"  aria-hidden="true"></span>
							<span id='checkFileSpan'>Check File</span>
					</button>
				</div>

				<div>
					<span class="d-block mt-3">
						<?= _Adstoreycds ?>
						<a
							class="link-primary link-underline-opacity-25 link-underline-opacity-100-hover"
							href='../sample/max_import_sample.xlsx' 
							download='max_import_sample.xlsx'
						>
							<?= _Adsqah ?>
						</a>
					</span>
				</div>
				<div class="cmodal-footer">
					<button 
						type="button"
						class="btn btn-secondary  cmodal-cancel px-3"  >
							Close
					</button>
				</div>
				<div>
					<span class="d-block mt-3">
				</div>
			</form>
			
        </div>

    </div>
</div>

<div id="maxUpdateModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3><?= _AdstoreMupd ?></h3>
        </div>

        <div id="maxUpdateFormDiv">
			<div id='maxUpdateErrorDiv'>
				<ul id='maxUpdateErrorDivUl'>
				</ul>
			</div>

        	<form >
				
				<input id='maxUpdateHidden' type="hidden" name='maxUpdateCheck'>

				<div class="d-flex gap-2">
					<input class="form-control" type="file" name='file' required>

					<button 
						id="checkUpdateFileBut"
						class="btn btn-warning w-40">
							<span class="spinner-border spinner-border-sm d-none" id="checkUpdateFileSpinner"  aria-hidden="true"></span>
							<span id='checkUpdateFileSpan'><?= _Adstorecfl ?></span>
					</button>
				</div>

				<div>
					<span class="d-block mt-3">
						<?= _Adstoreycds ?>
						<a
							class="link-primary link-underline-opacity-25 link-underline-opacity-100-hover"
							href='../sample/max_update_sample.xlsx' 
							download='max_update_sample.xlsx'
						>
							<?= _Adstorehere ?>
						</a>
					</span>
				</div>
				<div class="cmodal-footer">
					<button 
						type="button"
						class="btn btn-secondary  cmodal-cancel px-3"  >
							Close
					</button>
				</div>
				<div>
					<span class="d-block mt-3">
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

	$('#additemForm').submit(function(e){
		e.preventDefault()
		
		var data = $(this).serialize();

		var button = $('#additemSubmit')
		var spinner = $(this).find('#additemSpinner')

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
           			$('#additemForm')[0].reset()
					notify('success',_Itemaddedsuccessfull, function(){
						button.prop('disabled',false)
						spinner.addClass('d-none')
					});
					
					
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

	$('#maxImportFormDiv form').submit(function(e){
		e.preventDefault()

		var formData = new FormData($(this)[0]);
		$('#maxImportErrorDiv').hide()

		var button = $('#checkFileBut')
		var spinner = $(this).find('#checkFileSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')
		
		$.ajax({
			url:'postfolder/itemOperations.php',
			type: 'POST',
			data: formData,
			async: true,
			cache: false,
			contentType: false,
			enctype: 'multipart/form-data',
			processData: false,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'pass'){
					button
					.prop('disabled',false)
					.attr('class','btn btn-primary text-white w-40')
					.children('#checkFileSpan').text('Upload')

					spinner.addClass('d-none')

	        		$('#maxImportHidden').attr('name','maxImportUpload')

	        		notify('success',_FileOK, function(){
	        			
	        		})
	        		
	        	}
	        	else if(donnee.trim() == 'ok'){
	        		notify('success',_Fileimported, function(){
	        			location.reload()
	        		})
	        	}
	        	else{
	        		$('#maxImportErrorDivUl').html(donnee)
	        		$('#maxImportErrorDiv').slideToggle(200)

	        		notify('error', 'Error')
					button.prop('disabled',false)
					spinner.addClass('d-none')
	        	}
	        },
	        
		})	
	})

	$('#maxUpdateFormDiv form').submit(function(e){
		e.preventDefault()
		var formData = new FormData($(this)[0]);
		$('#maxUpdateErrorDiv').hide()

		var button = $('#checkUpdateFileBut')
		var spinner = $(this).find('#checkUpdateFileSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')
		
		$.ajax({
	       url:'postfolder/itemOperations.php',
	       type: 'POST',
	       data: formData,
	       async: true,
	       cache: false,
	       contentType: false,
	       enctype: 'multipart/form-data',
	       processData: false,
	       dataType:'text',
	        success: function(donnee,statut){

	        	
	        	if(donnee.trim() == 'pass'){

					button
					.prop('disabled',false)
					.attr('class','btn btn-primary text-white w-40')
					.children('#checkUpdateFileSpan').text('Upload')

					spinner.addClass('d-none')

	        		$('#maxUpdateHidden').attr('name','maxUpdateUpload')


	        		notify('success',_FileOK, function(){
	        			
	        		})
	        		
	        	}
	        	else if(donnee.trim() == 'ok'){
	        		notify('success',_Fileimported, function(){
	        			location.reload()
	        		})
	        	}
	        	else{
	        		$('#maxUpdateErrorDivUl').html(donnee)
	        		$('#maxUpdateErrorDiv').slideToggle(200)

					notify('error', 'Error')
					button.prop('disabled',false)
					spinner.addClass('d-none')
	        	}
	        },
	        
		})	
	})

</script>
</body>
</html>