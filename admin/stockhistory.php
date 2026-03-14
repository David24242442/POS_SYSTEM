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

	if(!isset($_GET['item_id'])){
		header('location:stock.php');
		exit;
	}

	$item_id = htmlspecialchars($_GET['item_id']);


	if(isset($_GET['nb'])){
		$paginate = $_GET['nb'];
		setcookie('stockhistory_nb', htmlspecialchars($_GET['nb']), time() + 60*60*24,'/');
	}else{
		$paginate = $_COOKIE['stockhistory_nb'] ?? 20;
	}

	$sort = isset($_GET['sort']) ? $_GET['sort'] : 'event_time';
	$sortDirection = isset($_GET['sdirection']) ? $_GET['sdirection'] : 'desc';

	$sources = ['SALE','STOCK'];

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

        $source = '';
        $sourceQuery = '';

        $user = '';
        $userQuery = '';
		
        if(isset($_GET['filter'])){
			
    		$startDate = htmlspecialchars($_GET['startDate']);
        	$endDate = htmlspecialchars($_GET['endDate']);
        	$startDateTime = $startDate.' 00:00:00';
        	$endDateTime = $endDate.' 23:59:59';

        	if($_GET['staffs']){
        		$user = htmlspecialchars($_GET['staffs']);
        		$userQuery = "AND performed_by = '$user' ";
        	}

        	if($_GET['source']){
        		$source = htmlspecialchars($_GET['source']);
        		$sourceQuery = "AND source = '$source' ";
        	}

        	if($startDate){
				$startDateQuery = "AND (event_time >= '$startDateTime' OR event_time >= '$startDateTime')";
        	}
        	if($endDate){
				$endDateQuery = "AND (event_time <= '$endDateTime' OR event_time <= '$endDateTime')";
        	}	
    	}

	?>

	
	<div id='filter' class="mt-3">
		<form id='filterForm' method='get' action='stockhistory.php' class="d-flex align-items-center flex-wrap gap-2">
			
			<input type="hidden" name="filter">

			<input type="hidden" name="item_id" value="<?= $item_id ?>">
			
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
				<label class='form-label'>Source </label>
				<select name='source' id='source' class='form-select'>
					<option value=''>All sources</option>
					<?php
						foreach ($sources as $value) { 
							$selected = '';
							if($value == $source) $selected = 'selected';
							?>
							<option value="<?= $value ?>" <?= $selected ?>> <?= $value ?> </option> 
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
					<th><?= sort_render('Customer' ,'co_name',$sort,$sortDirection); ?></th>
					<th><?= sort_render('Source' ,'source',$sort,$sortDirection); ?></th>
					<th><?= sort_render(_Adsqaitn,'item_name',$sort,$sortDirection); ?></th>
					<th><?= sort_render('Quantity','quantity_change',$sort,$sortDirection); ?></th>
					<th><?= sort_render('User','s_name',$sort,$sortDirection); ?></th>
					<th>Is returned?</th>
					<th><?= sort_render(_AdsqaTime,'event_time',$sort,$sortDirection); ?></th>
					
				</tr>
			</thead>
			<tbody>
		<?php 

			$result_total = $bdd->prepare("
				SELECT COUNT(item_id) AS total 
				FROM item_history ih
				WHERE 
					1
					AND item_id = :item_id
					$sourceQuery
					$userQuery
					$startDateQuery
					$endDateQuery
			");
			$result_total->bindParam(':item_id', $item_id, PDO::PARAM_STR, 12);
			$result_total->execute();
			$row_total = $result_total->fetch();

			$page = (isset($_GET['page'])) ? $_GET['page'] : 1;
			$start = ($page - 1) * $paginate;
			$total_pages = ceil($row_total["total"] / $paginate);

			$i = 1;

			$query = "
				SELECT 
					source,
					item_name,
					quantity_change,
					performed_by,
					event_time,
					ih.item_id,
					co_name,
					s_name,
					is_returned
				FROM item_history ih
				LEFT JOIN item i ON ih.item_id = i.item_id
				LEFT JOIN customers co ON ih.customer = co.co_id
				LEFT JOIN workers w ON ih.performed_by = w.ID
				WHERE
					1 
					AND ih.item_id = :item_id
					$sourceQuery
					$userQuery
					$startDateQuery
					$endDateQuery
				
				ORDER BY $sort $sortDirection
				LIMIT $start, $paginate
			";
			$req = $bdd->prepare($query);
			$req->bindParam(':item_id', $item_id, PDO::PARAM_STR, 12);
			$req->execute();

			
			while($reqq = $req->fetch()){	
				?>				
					<tr >
						<td><?= $reqq["co_name"];?></td>
						<td><?= $reqq["source"];?></td>
						<td><?= $reqq["item_name"];?></td>
						<td><?= $reqq["quantity_change"];?></td>
						<td><?= $reqq["s_name"];?></td>
						<td><?= $reqq["is_returned"] ? 'Yes' : '';?></td>
						<td><?= $reqq["event_time"];?></td>
					</tr>						
				<?php
			}
			echo (!$row_total["total"]) ? "<td class='text-center' colspan='9'>No result found</td>" : '';
		?>
			</tbody>
		</table>

		<?php include('../includes/pagination_footer_component.php') ?>	
	</div>

</section>
<?php include('footer.php'); ?>
<script src="../js/jqD.js"></script>
<script type="text/javascript">

	$(document).ready(function(){

		// var table = $('#table').dataTable({
		// 	"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]],
		// 	"order": [[ 0, "desc" ]],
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

	

	
</script>
</body>
</html>