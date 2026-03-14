<?php
session_start();
if(!isset($_SESSION['username'])){
	header('location:../index.php');
	exit;
}

include('../postfolder/connexion.php');
include('../includes/sort_component.php');

	
	// $reqcategories = $bdd->query('SELECT * FROM itemcategory ORDER BY icId DESC');
	// $categories = $reqcategories->fetchAll();


	if(isset($_GET['nb'])){
		$paginate = $_GET['nb'];
		setcookie('stock_nb', htmlspecialchars($_GET['nb']), time() + 60*60*24,'/');
	}else{
		$paginate = $_COOKIE['stock_nb'] ?? 20;
	}

	$sort = isset($_GET['sort']) ? $_GET['sort'] : 'sqa.sqa_id';
	$sortDirection = isset($_GET['sdirection']) ? $_GET['sdirection'] : 'desc';

?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title></title>
<style>
	
	img{
		width:200px;
		height:200px;
	}
	
	.critical{
		color:red;
	}
	
	#item_name{
        left:300px;
        padding:5px;
        border-radius: 30px;
        margin-bottom: 20px;
    }

    .dClose{
		display: none;
	}
	.dCloseShow{
		display: inline-block;
	}
	
	#maxImportErrorDiv, #maxUpdateErrorDiv{
		background-color: #ea9191;
		padding: 2px;
		width: 100%;
		margin-bottom: 20px;
		display: none;
	}

	#maxImportFormDiv, #maxUpdateFormDiv{
		display: none;
	}
	.view{
		cursor: pointer;
		transition: .3s;
	}
	.view::active{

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

        $channel = '';
        $channelQuery = '';

        $user = '';
        $userQuery = '';

        $item = '';
        $itemQuery = '';
		
        if(isset($_GET['filter'])){
			
    		$startDate = htmlspecialchars($_GET['startDate']);
        	$endDate = htmlspecialchars($_GET['endDate']);
        	$startDateTime = $startDate.' 00:00:00';
        	$endDateTime = $endDate.' 23:59:59';

        	if($_GET['staffs']){
        		$user = htmlspecialchars($_GET['staffs']);
        		$userQuery = "AND sqa.user_id = '$user' ";
        	}

        	if($_GET['channel']){
        		$channel = htmlspecialchars($_GET['channel']);
        		$channelQuery = "AND sqa_channel = '$channel' ";
        	}

        	if($_GET['item']){
        		$item = htmlspecialchars($_GET['item']);
        		$itemQuery = "AND (item_name LIKE '%$item%' OR item_id = '$item') ";
        	}

        	if($startDate){
				$startDateQuery = "AND (sqa_time >= '$startDateTime' OR sqa_time >= '$startDateTime')";
        	}
        	if($endDate){
				$endDateQuery = "AND (sqa_time <= '$endDateTime' OR sqa_time <= '$endDateTime')";
        	}	
    	}

	?>

	<ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link "  href="stock.php"><?= _AdstViewstli ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='stockCat.php'>View categories</a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='bulkitems.php'><?= _AdstEditbit ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href='#'><?= _AdstStockhist ?></a>
		</li>
	</ul>

	<div id='filter' class="mt-3">
		<form id='filterForm' method='get' action='sqa.php' class="d-flex align-items-center flex-wrap gap-2">
			
			<input type="hidden" name="filter">
			<div class=''>
				<label class='form-label'>Product </label>
				<input type="search" name="item" class="form-control " value="<?= $item ?>">
			</div>
			
			<div class=''>
				<label class='form-label'>Staff </label>
				<select name='staffs' id='staffs' class='form-select'>
					<option value=''><?= _Adpcals ?></option>
					<?php
						$reqstaff = $bdd->query('SELECT * FROM workers where s_category = "Cashier" or s_category = "Admin" ORDER BY ID ');

						while($reqsatffs = $reqstaff->fetch()){ 
							$selected = '';

							if($reqsatffs['ID'] == $user) $selected = 'selected';
							?>
							<option value="<?php echo $reqsatffs['ID'];?>" <?= $selected ?>><?php echo $reqsatffs['s_name'];?></option>
						<?php }
					?>
				</select>
			</div>

			<div>
				<label class='form-label'>Channels </label>
				<select name='channel' id='channel' class='form-select'>
					<option value=''>All channels</option>
					<?php
						foreach ($channels as $key => $value) { 
							$selected = '';
							if($key == $channel) $selected = 'selected';
							?>
							<option value="<?= $key ?>" <?= $selected ?>> <?= $value ?> </option> 
						<?php } 
					?>
				</select>
			</div>

			<div class='text-center' >
				<label class='form-label'>Entry time</label>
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


	<div class="my-3">
		<button class='btn btn-primary text-white' id='maxImportButton'>Load stocks</button>
		<a href="sqam.php"><button class='btn btn-info text-white' >Add stock manually</button></a>
	</div>

	<div id='maxImportFormDiv' class="my-3 py-3 px-3 border bg-white rounded w-80">
		
		<h3><?= _Adsqami ?></h3>

		<div id='maxImportErrorDiv'>
			<ul id='maxImportErrorDivUl'>
			</ul>
		</div>

		<form >
			<input id='maxImportHidden' type="hidden" name='maxStockLoad'>

			<div class="d-flex gap-2">
				<input class="form-control " type="file" name='file' required>

				<button 
					id="uploadsubmit"
					class="btn btn-primary text-white  w-40">
						<span class="spinner-border spinner-border-sm d-none" id="uploadSpinner"  aria-hidden="true"></span>
						<?= _Adsqalst ?>
				</button>
				
			</div>

			<div>
				<span class="d-block mt-3">
					<?= _Adsqaycd ?> 
					<a
					    class="link-primary link-underline-opacity-25 link-underline-opacity-100-hover"
					    href='../sample/max_stock_load.xlsx'
					    download='max_stock_load.xlsx'
					>
						<?= _Adsqah ?>
					</a>
				</span>
			</div>
		</form>
	</div>

	<div>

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
		<table id='table' class="table table-hover ">
			<thead>
				<tr>
					<th><?= _Adsqadjid ?></th>
					<th><?= _Adsqaiid ?></th>
					<th><?= _Adsqaitn ?></th>
					<th><?= _Adsqaoqty ?></th>
					<th><?= _Adsqanqty ?></th>
					<th><?= _Adsqasimp ?></th>
					<th><?= _Adsqacnl ?></th>
					<th>User</th>
					<th><?= _AdsqaTime ?></th>
					<!-- <th></th> -->
				</tr>
			</thead>
			<tbody>
		<?php 

			$result_total = $bdd->prepare("
				SELECT 
					COUNT(sqa_id) AS total,
					SUM(sqa_quantity) as totalqty,
					SUM(item_buy_price * sqa_quantity) AS totalbuyprice,
					SUM(item_price * sqa_quantity) as totalprice 
				FROM stockquantityadjust sqa
				LEFT JOIN item ON sqa_item_id = item_id
				WHERE 
					1 
					$itemQuery
					$channelQuery
					$userQuery
					$startDateQuery
					$endDateQuery
			");
			$result_total->execute();
			$row_total = $result_total->fetch();

			$page = (isset($_GET['page'])) ? $_GET['page'] : 1;
			$start = ($page - 1) * $paginate;
			$total_pages = ceil($row_total["total"] / $paginate);

			$i = 1;

			$query = "
				SELECT 
					sqa_id, 
					sqa_item_id,sqa_squantity,sqa_equantity,sqa_quantity,sqa_time, item_name, sqa_channel, s_name, sqa_reason
				FROM stockquantityadjust sqa
				LEFT JOIN item ON sqa_item_id = item_id
				LEFT JOIN workers w ON sqa.user_id = ID
				WHERE
					1 
					$itemQuery
					$channelQuery
					$userQuery
					$startDateQuery
					$endDateQuery
				ORDER BY $sort $sortDirection
				LIMIT $start, $paginate
			";
			$req = $bdd->prepare($query);
			$req->execute();

			
			while($reqq = $req->fetch()){	
				?>				
					<tr >
						<td><?= $reqq["sqa_id"];?></td>
						<td><strong><?= $reqq["sqa_item_id"];?></strong></td>
						<td><strong><?= $reqq["item_name"];?></strong> </td>
						<td><?= $reqq["sqa_squantity"];?></td>
						<td><?= $reqq["sqa_equantity"];?></td>
						<td><?= $reqq["sqa_quantity"];?></td>
						<td><?= ($reqq["sqa_channel"]) ? $channels[$reqq["sqa_channel"]] : '';?></td>
						<td><?= $reqq["s_name"];?></td>
						<td><?= $reqq["sqa_time"];?></td>
						<?php if($reqq["sqa_reason"]): ?>
						<td class="text-center">
							<i 
								class="bi bi-eye fs-5 view"
								data-response="<?= $reqq['sqa_reason'] ?>"
							></i>
						</td>
					<?php endif; ?>
					</tr>						
				<?php
			}
			echo (!$row_total["total"]) ? "<td class='text-center' colspan='9'>No result found</td>" : '';
		?>
			</tbody>
		</table>

		<?php include('../includes/pagination_footer_component.php') ?>	

		<hr>
		<div style="display:flex; flex-direction:column; gap: 5px;padding-bottom: 20px;">
			<span> <strong>Total Rows:</strong> <?= $row_total["total"] ?></span>
			<span> <strong>Total Qty:</strong> <?= $row_total["totalqty"] ?></span>
			<span> <strong>Total Selling price:</strong> <?= _IRc₵_1 ?> <?= number_format($row_total["totalprice"], 2) ?></span>
			<span> <strong>Total Buying price:</strong> <?= _IRc₵_1 ?> <?= number_format($row_total["totalbuyprice"], 2) ?></span>
		</div>
	</div>



</section>


<div id="qtyReductionReasonModal" class="cmodal" >
    <div class="cmodal-content cmodal-lg">
        <span class="cclose" @click="cancellorder = false">&times;</span>

        <div class="cmodal-header">
            <h3>Qty Reduction Reason</h3>
        </div>

        <div id="reductionreason">

        </div>

        <div class="cmodal-footer">
            <button 
                class="btn btn-secondary btn-sm cmodal-cancel"
                type="button">
                    Close
            </button>
            
        </div>
    </div>
</div>

<?php include('footer.php'); ?>
<script src="../js/jqD.js"></script>
<script type="text/javascript">

	$(document).ready(function(){

		// var table = $('#table').dataTable({
		// 	"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]],
		// 	"order": [[ 0, "desc" ]],
		// })

	})

	$('.view').click(function(){
		var response = $(this).attr('data-response')
		$('#reductionreason').html(response)
		$('#qtyReductionReasonModal').slideDown(200)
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

	$('#maxImportButton').click(function(){
		$('#form, #maxUpdateFormDiv').hide()
		$('#maxImportFormDiv').slideToggle(200)

		if($(this).text() == "Load stocks"){
			$(this).text('Cancel')
		}else{
			$(this).text('Load stocks')
		}
	})

    $('#maxImportFormDiv form').submit(function(e){
		e.preventDefault()
		var formData = new FormData($(this)[0]);
		$('#maxImportErrorDiv').hide()

		var button = $('#uploadsubmit')
		var spinner = $(this).find('#uploadSpinner')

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

	        	if(donnee.trim() == 'ok'){
	        		notify('success',_Fileimported, function(){
	        			location.reload()
	        		})
	        	}
	        	else{

	        		$('#maxImportErrorDivUl').html(donnee)
	        		$('#maxImportErrorDiv').slideToggle(200)
	        		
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