<?php
session_start();
	if(!isset($_SESSION['ID'])){
		header('location:../index.php');
		exit;
	}

	include('../postfolder/connexion.php');

	logActivity($bdd,$_SESSION['ID'], 'View stock adjustment list', 'User', 'Stock');

	$channels = [
		'supdate' => 'Single update',
		'stockloading' => 'Stock loading',
		'mimport' => 'Max import',
		'mupdate' => 'Max update',
		'saddition' => 'Single addition',
		'sdelete' => 'Product deletion'
	];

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
          	
		$recorder = '';
        $startdate = date_format($date,"Y-m-d");
        $enddate = date("Y-m-d");
        $receiver = '';
		$channel = '';
		
        if(isset($_GET['filter'])){
			$recorder = htmlspecialchars($_GET['staffs']);
			$channel = htmlspecialchars($_GET['channel']);
			$startdate= htmlspecialchars($_GET['startdate']);
    		$enddate = htmlspecialchars($_GET['enddate']);	
    	}

		

	?>

	<ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link "  href="stock.php"><?= _AdstViewstli ?></a>
		</li>
		
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href='#'><?= _AdstStockhist ?></a>
		</li>
	</ul>

	<div id='filter' class="mt-3">
		<form id='filterForm' method='get' action='sqa.php' class="d-flex align-items-center flex-wrap gap-2">
			
			<input type="hidden" name="filter">
			
			
			
			<div class=''>
				<label class='form-label'>Staff </label>
				<select name='staffs' id='staffs' class='form-select'>
					<option value=''><?= _Adpcals ?></option>
					<?php
						$reqstaff = $bdd->query('SELECT * FROM workers where s_category = "Cashier" or s_category = "Admin" ORDER BY ID ');

						while($reqsatffs = $reqstaff->fetch()){ 
							$selected = '';

							if($reqsatffs['ID'] == $recorder) $selected = 'selected';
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

			<div class='text-center'>
				<label class='form-label'>Entry time</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type='date' class='form-control '  name='startdate' id='startdate' value="<?= $startdate ?>">
					<input type='date' class='form-control '  name='enddate' id='enddate' value="<?= $enddate ?>">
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
		<table id='table'>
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
				</tr>
			</thead>
			<tbody>
		<?php 
			$channel = '%'.$channel.'%';
			$recorder = '%'.$recorder.'%';

			$startTime = $startdate.' 00:00:00';
			$endTime = $enddate.' 23:59:59';

			$req = $bdd->prepare('
					SELECT 
						sqa_id, 
						sqa_item_id,sqa_squantity,sqa_equantity,sqa_quantity,sqa_time, item_name, sqa_channel, s_name 
					FROM stockquantityadjust sqa
					LEFT JOIN item ON sqa_item_id = item_id
					LEFT JOIN workers w ON sqa.user_id = ID
					WHERE 1
						AND sqa.user_id LIKE :ID 
						AND sqa_channel LIKE :channel
						AND sqa_time >= :startdate
						AND sqa_time <= :enddate 
					ORDER BY sqa_time DESC ');
						
					
			$req->bindParam(':ID', $recorder, PDO::PARAM_STR, 12);
			$req->bindParam(':channel', $channel, PDO::PARAM_STR, 12);
			$req->bindParam(':startdate', $startTime, PDO::PARAM_STR, 12);
			$req->bindParam(':enddate', $endTime, PDO::PARAM_STR, 12);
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
					</tr>						
				<?php
			}
		?>
			</tbody>
		</table>
	</div>

</section>
<?php include('footer.php'); ?>
<script src="../js/jqD.js"></script>
<script type="text/javascript">

	$(document).ready(function(){

		var table = $('#table').dataTable({
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]],
			"order": [[ 0, "desc" ]],
		})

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

	        	setTimeout(function(){
	        			location.reload()
	        		}, 2000)

	        	
	        	if(donnee.trim() == 'ok'){
	        		notify('success',_Fileimported, function(){
	        			// location.reload()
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