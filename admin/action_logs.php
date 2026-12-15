<?php
session_start();

if(!isset($_SESSION['username'])){
	header('location:../index.php');
}
include('../postfolder/connexion.php');
include('../includes/sort_component.php');

	if(isset($_GET['nb'])){
		$paginate = $_GET['nb'];
		setcookie('action_logs_nb', htmlspecialchars($_GET['nb']), time() + 60*60*24,'/ecommerce/');
	}else{
		$paginate = $_COOKIE['action_logs_nb'] ?? 20;
	}

	$sort = isset($_GET['sort']) ? $_GET['sort'] : 'al.id';
	$sortDirection = isset($_GET['sdirection']) ? $_GET['sdirection'] : 'desc';

	

?>
<!DOCTYPE html>
<html>
<head>
	<link href="../css/select2.min.css" rel="stylesheet" />

	<?php include('head_includes.php'); ?>
	<title>Activity logs</title>
<style>
	
	#content{
		padding:20px;
	}
	#dropsettings{
        display: block;
    }
    #logs{
        border-left: 6px solid white;
    }
	table button{
		min-width: 70px;
	}
	table th {
		font-weight: bold;
	}
	#filterSubmit{
		width:unset;
		background-color: #0d6efd;
		color:white;
		font-weight: bold;
		border:0;
		text-align: center;
		width: 100px;
		/*	padding:10px;*/
		margin-top: 10px;
		height: 34px;
		margin-left: 5px;
	}

	
	.dClose{
		display: none;
	}
	.dCloseShow{
		display: inline-block;
	}
	
</style>
<?php if(isset($_COOKIE['shrinkToggle'])){ ?>
	<style type="text/css">
		nav a span span{
			display:none;
		}
		nav{
			width:0px;
			text-align: center;
		}
		section{
			margin-left: 10px;
		}
	</style>	
<?php } ?>
</head>
<body>
	<?php include('header.php'); ?>
	<section>
<div id='content'>

	
	<?php 

		$date=date_create(date('Y-m-d'));
		// date_sub($date,date_interval_create_from_date_string("1 day"));

		$startDate = '';
		$endDate = '';

		$startDateTime = $startDate.' 00:00:00';
        $endDateTime = $endDate.' 23:59:59';

        $startDateQuery = '';
        $endDateQuery = '';

        $user = '';
		$userquery = '';

		$detail = '';
		$detailquery = '';

		$item = '';
		$itemquery = '';

        

        if(isset($_GET['filter'])){

        	if($_GET['user']){
        		$user = htmlspecialchars($_GET['user']);
        		$userquery = "AND w.s_name LIKE '%".$user."%'";
        	}

        	if($_GET['detail']){
        		$detail = htmlspecialchars($_GET['detail']);
        		$detailquery = "AND details LIKE '%".$detail."%'";
        	}

        	if($_GET['item']){
        		$item = htmlspecialchars($_GET['item']);
        		$itemquery = "AND item_id LIKE '%".$item."%'";
        	}

        	$startDate = htmlspecialchars($_GET['startDate']);
        	$endDate = htmlspecialchars($_GET['endDate']);
        	$startDateTime = $startDate.' 00:00:00';
        	$endDateTime = $endDate.' 23:59:59';

        	if($startDate){
				$startDateQuery = "AND al.created_at >= '$startDateTime'";
        	}
        	if($endDate){
				$endDateQuery = "AND al.created_at <= '$endDateTime'";
        	}

        }

    ?>


    <div id='filter'>
		<form  id='filterForm'  method='get' action='action_logs.php' style="display:flex;align-items: center;flex-wrap: wrap;gap:15px 5px">

			<input type="hidden" name="filter">

			<div class=''>
				<label class='form-label'>User </label>
				<input type="search" name="user" class="form-control form-control" value="<?= $user ?>" style="width: 180px;" placeholder="User name">
			</div>

			<div class=''>
				<label class='form-label'>Detail </label>
				<input type="search" name="detail" class="form-control form-control" value="<?= $detail ?>" style="width: 180px;" placeholder="Ex: Open order">
			</div> 

			<div class=''>
				<label class='form-label'>Item ID </label>
				<input type="search" name="item" class="form-control form-control" value="<?= $item ?>" style="width: 180px;" placeholder="Ex: M04-100000357">
			</div>

			<div class='text-center' >
				<label class='form-label'>Creation</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type="date" class='form-control icontoggler' name="startDate" value="<?= $startDate ?>">
					<i class='bi bi-x-lg dClose <?= $startDate ? "dCloseShow" : '' ?>'></i>

					<input type="date" class='form-control icontoggler' name="endDate" value="<?= $endDate ?>">
					<i class='bi bi-x-lg dClose <?= $endDate ? "dCloseShow" : '' ?>'></i>
				</div>
			</div>


			<div class='pt-3'>
				<input class="mt-3 btn btn-primary text-white" type="submit" value='Filter'>
			</div>
		</form>
	</div>

	

	<div style='margin-top:30px'>
		<?php 

			$result_total = $bdd->prepare("
				SELECT COUNT(al.id) AS total 
				FROM action_logs al
				LEFT JOIN workers w ON w.ID = al.user_id
				WHERE 
					1 
					$userquery
					$detailquery
					$itemquery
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
					al.*,
				    s_name
				FROM 
					action_logs al 
				LEFT JOIN workers w ON w.ID = al.user_id
				
				WHERE 
					1 
					$userquery
					$detailquery
					$itemquery
					$startDateQuery
					$endDateQuery
				ORDER BY $sort $sortDirection
				LIMIT $start, $paginate
			";


			$req = $bdd->prepare($query);
			$req->execute();
			
			// $reqqorders = $req->fetchAll(PDO::FETCH_ASSOC);

		?>

		<div class='my-3' style="display: flex;justify-content: space-between;">
			<div>
				<select id='nb' class='form-select ' style="width:80px; min-width: 74px;">
					<?php 
						foreach($paginators as $paginator){ 
							$selected = '';
							if($paginate == $paginator) $selected = 'selected';
							?>
							<option <?= $selected ?>><?= $paginator ?></option>
					<?php }?>
					
				</select>
			</div>

		</div>
		<table id='table' class='table table-hover'>
			<thead>
				<tr>
					<th> <?= sort_render('Log ID','al.id',$sort,$sortDirection); ?></th>
					<th> Details </th>
					<th> Module </th>
					<th> Section </th>
					<th> Item ID </th>
					
					<th> <?= sort_render('Username','u.s_name',$sort,$sortDirection); ?></th>
					<th> IP </th>
					<th> <?= sort_render('Created At','created_at',$sort,$sortDirection); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				while ($data =  $req->fetch()) {
					?>
					<tr>
						<td><?= $data['id'];?></td>
						<td><?= $data['details'];?></td>
						<td><?= $data['section'];?></td>
						<td><?= $data['module'];?></td>
						<td><?= $data['item_id'];?></td>

						<td><?= $data['s_name'];?></td>
						<td> <?= $data['ip'];?> </td>
						<td><?= aDate($data['created_at']);?></td>
					</tr>
					<?php
				}

				echo (!$row_total["total"]) ? "<td class='text-center' colspan='11'>No result for your search</td>" : '';
				
				?>
			</tbody>
		</table>

		<?php include('../includes/pagination_footer_component.php') ?>	

	</div>

</div>
	</section>
	<?php include('footer.php'); ?>

<script src="../js/bootstrap.bundle.min.js" ></script>
<script src="../js/jqD.js"></script>
<script src="../js/select2.min.js"></script>
<script>


	$('.dClose').click(function(){
		$(this).prev().val('')
		$(this).removeClass('dCloseShow')
	})

	$('#nb').change(function(){
		var urll = new URL(window.location.href)
		urll.searchParams.set('nb',$(this).val())
		location.href = urll
	})

	$('#exportbutcsv').click(function(){
		$('#exportformcsv').submit()
	})
	
	
</script>
</body>
</html>