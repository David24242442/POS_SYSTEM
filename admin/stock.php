<?php
session_start();
	if(!isset($_SESSION['username'])){
		header('location:../index.php');
		exit;
	}

include('../postfolder/connexion.php');
include('../includes/sort_component.php');


	$reqcategories = $bdd->query('SELECT * FROM itemcategory ORDER BY icId DESC');
	$categories = $reqcategories->fetchAll();


	if(isset($_GET['nb'])){
		$paginate = $_GET['nb'];
		setcookie('stock_nb', htmlspecialchars($_GET['nb']), time() + 60*60*24,'/');
	}else{
		$paginate = $_COOKIE['stock_nb'] ?? 20;
	}

	$sort = isset($_GET['sort']) ? $_GET['sort'] : 'i.item_name';
	$sortDirection = isset($_GET['sdirection']) ? $_GET['sdirection'] : 'asc';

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

	.dClose{
		display: none;
	}
	.dCloseShow{
		display: inline-block;
	}

</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

	<?php

		$date=date_create(date('Y-m-d'));
        

		$startDate = '';
		$endDate = '';

		$startDateTime = $startDate.' 00:00:00';
        $endDateTime = $endDate.' 23:59:59';

        $startDateQuery = '';
        $endDateQuery = '';

        $item = '';
        $itemQuery = '';

        $cat = '';
        $catQuery = '';

        if(isset($_GET['filter'])){
			
    		$startDate = htmlspecialchars($_GET['startDate']);
        	$endDate = htmlspecialchars($_GET['endDate']);
        	$startDateTime = $startDate.' 00:00:00';
        	$endDateTime = $endDate.' 23:59:59';

        	if($_GET['item']){
        		$item = htmlspecialchars($_GET['item']);
        		$itemQuery = "AND (item_name LIKE '%$item%' OR item_id = '$item') ";
        	}

        	if($_GET['category']){
        		$cat = htmlspecialchars($_GET['category']);
        		$catQuery = "AND item_icId = '$cat' ";
        	}

        	if($startDate){
				$startDateQuery = "AND (created_at >= '$startDateTime' OR created_at >= '$startDateTime')";
        	}
        	if($endDate){
				$endDateQuery = "AND (created_at <= '$endDateTime' OR created_at <= '$endDateTime')";
        	}	
    	}
	?>

	<ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href="#"><?= _AdstViewstli ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='stockCat.php'>View categories</a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='bulkitems.php'><?= _AdstEditbit ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='sqa.php'><?= _AdstStockhist ?></a>
		</li>
	</ul>

	<div class="mb-4">
		<button class='btn btn-primary text-white cmodaltrigger' id='addButton' data-element='addNewModal' ><?= _Adstoreap ?></button>
		<button class='btn btn-primary text-white cmodaltrigger' id='maxImportButton' data-element='maxImportModal' ><?= _AdstoreMi ?></button>
		<button class='btn btn-primary text-white cmodaltrigger' id='maxUpdateButton' data-element='maxUpdateModal' ><?= _AdstoreMu ?></button>
	</div>


	<div id='filter' class="my-3">
		<form id='filterForm' method='get' action='stock.php' class="d-flex align-items-center flex-wrap gap-2">
			
			<input type="hidden" name="filter">
			<div class=''>
				<label class='form-label'>Product </label>
				<input type="search" name="item" class="form-control " value="<?= $item ?>">
			</div>

			<div class="" style="width:200px">
					<label class="form-label" > Categories</label>
					<select class="form-select chosen" name='category'>
                        <option value=''>All categories</option>
                        <?php
                            foreach($categories as $value){ 
                                $selected = '';
                                if($cat == $value['icId']) $selected = 'selected';
                                ?>
                                
                                <option value="<?= $value['icId'] ?>" <?= $selected; ?>><?= $value['iCName'] ?></option>

                        <?php } ?>
                    </select>
				</div>

			<div class='text-center' >
				<label class='form-label'>Creation date</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type="date" class='form-control icontoggler' name="startDate" value="<?= $startDate ?>">
					<i class='bi bi-x-lg dClose <?= $startDate ? "dCloseShow" : '' ?>'></i>

					<input type="date" class='form-control icontoggler' name="endDate" value="<?= $endDate ?>">
					<i class='bi bi-x-lg dClose <?= $endDate ? "dCloseShow" : '' ?>'></i>
				</div>
			</div>

			<div class='align-self-end pb-1'>
				<input class='btn btn-primary text-white' style='padding:5px 25px' type="submit" value='<?= _Adpcft ?>'>
			</div>
			
		</form>
	</div>

	<!-- <div >
		<a id='storeReportLink' href='storeReport.php?sortVal=item_id ASC&category=&name='>
			<button class='generateReport btn btn-secondary'> <?= _AdstGenrpt ?></button>
		</a>
		<a  href='postfolder/stockExport.php'>
			<button id='export' class='btn btn-secondary '> <?= _AdstExport ?></button>
		</a>
	</div> -->

	<div class='my-3' style="display: flex;justify-content: space-between;">
		<div>
			<select id='nb' class='form-select ' style="width:80px; min-width: 80px;">
				<?php 
					foreach($paginators as $paginator){ 
						$selected = '';
						if($paginate == $paginator) $selected = 'selected';
						?>
						<option <?= $selected ?>><?= $paginator ?></option>
				<?php }?>
				
			</select>
		</div>


		<!-- <div>
			<button class='btn btn-secondary' id='exportbut'>Export</button>
		</div> -->
	</div>
	
	<div>
		<table id='table' class="bg-white">
			<thead>
				<tr>
					<th><?= sort_render(_AdstItemid,'i.item_id',$sort,$sortDirection); ?></th>
					<th><?= sort_render(_AdstItemname,'i.item_name',$sort,$sortDirection); ?></th>
					<th><?= sort_render(_AdstItemqty,'i.item_quantity',$sort,$sortDirection); ?></th>
					<th><?= sort_render(_Adstbp,'i.item_buy_price',$sort,$sortDirection); ?></th>
					<th><?= sort_render(_AdstSp,'i.item_price',$sort,$sortDirection); ?></th>
					<th><?= _AdstIt ?></th>
					<th>Expiry</th>
					<th><?= _AdstIb ?></th>
					<th><?= _AdstStatus ?></th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
			<?php 

				$result_total = $bdd->prepare("
					SELECT 
						COUNT(item_id) AS total, 
						SUM(item_quantity) as totalqty,
						SUM(item_buy_price * item_quantity) AS totalbuyprice,
						SUM(item_price * item_quantity) as totalprice
					FROM item 
					WHERE 
						1
						AND deleted_at is NULL
						AND isbv = 0
						$itemQuery
						$catQuery
						$startDateQuery
						$endDateQuery
				");
				$result_total->execute();
				$row_total = $result_total->fetch();

				$page = (isset($_GET['page'])) ? $_GET['page'] : 1;
				$start = ($page - 1) * $paginate;
				$total_pages = ceil($row_total["total"] / $paginate);

				$i = 1;


				$query = "SELECT 
							* 
						FROM item i
						LEFT JOIN itemcategory ic ON ic.icID = i.item_icId 
						WHERE
							1 
							AND deleted_at is NULL
							AND isbv = 0 
							$itemQuery
							$catQuery
							$startDateQuery
							$endDateQuery
						ORDER BY $sort $sortDirection
						LIMIT $start, $paginate
					";
				$req = $bdd->prepare($query);
				$req->execute();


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

								<a href="stockhistory.php?item_id=<?= $reqq['item_id'] ?>">
									<i class='fa bi-clock-history text-info fs-5'></i>
								</a>
							</td>
						</tr>						
					<?php
				}

				echo (!$row_total["total"]) ? "<td class='text-center' colspan='10'>No result found</td>" : '';
			?>
			</tbody>
		</table>

		<?php include('../includes/pagination_footer_component.php') ?>	

		<hr>
		<div style="display:flex; flex-direction:column; gap: 5px;padding-bottom: 20px;">
			<span> <strong>Total Items:</strong> <?= $row_total["total"] ?></span>
			<span> <strong>Total Qty:</strong> <?= $row_total["totalqty"] ?></span>
			<span> <strong>Total Selling price:</strong> <?= _IRc₵_1 ?> <?= number_format($row_total["totalprice"], 2) ?></span>
			<span> <strong>Total Buying price:</strong> <?= _IRc₵_1 ?> <?= number_format($row_total["totalbuyprice"], 2) ?></span>
		</div>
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


						<div class="mb-3">
							<label class="form-label" for='item_threshold'> Threshold</label>
							<input class="form-control" type='number' name='item_threshold' id='item_threshold'  >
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

		// var table = $('#table').dataTable({
		// 	"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]],
		// 	order: [[1, 'asc']]
		// })
	})

	$('.dClose').click(function(){
		$(this).prev().val('')
		$(this).removeClass('dCloseShow')
	})

	$('#nb').change(function(){
		var urll = new URL(window.location.href)
		urll.searchParams.set('nb',$(this).val())
		location.href = urll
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