<?php
session_start();
if(!isset($_SESSION['ID'])){
	header('location:../index.php');
	exit;
}
	include('../postfolder/connexion.php');

	logActivity($bdd,$_SESSION['ID'], 'View expenses', 'User', 'Expense');

	$expensecategories = $bdd->query('SELECT * FROM expense_categories WHERE status = 1 ORDER BY name')->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Expenses</title>
<style>
	
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
<?php include('header.php'); ?>
<section>
	<?php
		$date=date_create(date('Y-m-d'));  	

		$recorder = '';
        $startDate = date_format($date,"Y-m-d");
        $endDate = date("Y-m-d");
        $receiver = '';

		$category = '';
		$categoryQuery="";
        


        if(isset($_GET['filter'])){
			$recorder = htmlspecialchars($_GET['staffs']);
			$receiver = htmlspecialchars($_GET['receiver']);
			$startDate= htmlspecialchars($_GET['startDate']);
    		$endDate = htmlspecialchars($_GET['endDate']);	

			if($_GET['category']){
				$category = htmlspecialchars($_GET['category']);
				$categoryQuery = "AND pc_category_id = $category ";
			}
    	}
	?>

	<h3>Expenses</h3>

	<div id='filter' class="mt-3">
		<form id='filterForm' method='get' action='pettycash.php' class="d-flex align-items-center flex-wrap gap-2">
			
			<input type="hidden" name="filter">
			<div class=''>
				<div>
					<label class="form-label" for='receiver'>Receiver </label>
					<input class="form-control" type='search' name='receiver' id='receiver' value="<?= $receiver ?>"  >
				</div>
			</div>

			
			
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

			
			
			<div class='text-center'>
				<label class='form-label'>Payment time</label>
				<div style="display:flex;align-items: center; gap: 5px;">
					<input type='date' class='form-control '  name='startDate' id='startDate' value="<?= $startDate ?>">
					<input type='date' class='form-control '  name='endDate' id='endDate' value="<?= $endDate ?>">
				</div>
			</div>

			<div>
				<label class='form-label'>Expense Category </label>
				<select name='category' id='category' class='form-select'>
					<option value=''>Choose category</option>
					<?php
						foreach ($expensecategories as $ccategory) { 
							$selected = '';
							if($ccategory['id'] == $category) $selected = 'selected';
							?>
							<option value="<?= $ccategory['id'] ?>" <?= $selected ?>> <?= $ccategory['name'] ?> </option> 
						<?php } 
					?>
				</select>
			</div>

			<div class='align-self-end pb-1'>
				<input class='btn btn-primary text-white' style='padding:5px 25px' type="submit" value='<?= _Adpcft ?>'>
			</div>
			
		</form>
	</div>

	<!-- <form  style='display: none' id='exportForm' method='post' action='postfolder/pettycashExport.php'>
		<input type="text" id="cashierA" name="cashier" >
		<input type="text" id="staffsA" name="staffs" >
		<input type="date" id='startDateA' name="startDate">
		<input type="date" id='endDateA' name="endDate">
		<input type='submit' value='<?= _Adpcsub ?>'>
	</form> -->


	<div class='my-3'>
		<button id='addMessage' class='btn btn-primary text-white cmodaltrigger' data-element='addNewModal' >Add expense</button>

		<!-- <button id='export' class='btn btn-secondary '>
			<?= _Adpceie ?>
		</button> -->
	</div>

	<table id='table'>
		<thead>
			<tr>
				<th>N•</th>
				<th>Receiver</th>
				<th>Category</th>
				<th><?= _Adpcat ?></th>
				<th><?= _Adpcrsn ?></th>
				<th><?= _Adpcdnt ?></th>
				<th><?= _Adpcrst ?></th>
			</tr>
		</thead>
		<tbody>
		<?php 
			$i = 1;

			$recorder = '%'.$recorder.'%';
			$receiver = '%'.$receiver.'%';

			$startTime = $startDate.' 00:00:00';
    		$endTime = $endDate.' 23:59:59';

			$req = $bdd->prepare("
				SELECT 
					pc_receiver, 
					pc_amount, 
					pc_reason, 
					pc_date, 
					s_name,
					ec.name as category
				FROM pettycash 
				LEFT JOIN workers w ON w.ID = pc_recording_staffs 
				LEFT JOIN expense_categories ec ON ec.id = pc_category_id
				WHERE 
					pc_recording_staffs LIKE :ID 
					AND pc_receiver LIKE :receiver 
					AND pc_date >= :startdate 
					AND pc_date <= :endDate 
					$categoryQuery
				ORDER BY pc_date DESC 
			");
			$req->bindParam(':ID', $recorder, PDO::PARAM_STR, 12);
			$req->bindParam(':receiver', $receiver, PDO::PARAM_STR, 12);
			$req->bindParam(':startdate', $startTime, PDO::PARAM_STR, 12);
			$req->bindParam(':endDate', $endTime, PDO::PARAM_STR, 12);
			$req->execute();
			
			while ($reqq = $req->fetch()) {
			?>
				<tr>

					<td><?php echo $i;?></td>
					<td><?php echo $reqq['pc_receiver'];?></td>
					<td><?= $reqq['category'];?></td>
					<td><?php echo $reqq['pc_amount'];?></td>
					<td><?php echo $reqq['pc_reason'];?></td>
					<td><?php echo aDate($reqq['pc_date']);?></td>
					<td><?php echo $reqq['s_name'];?></td>
					
				</tr>
				<?php
				$i++;
			
			}
		?>
		</tbody>
	</table>

</section>
<?php include('../admin/footer.php'); ?>

<div id="addNewModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3>Add Expense</h3>
        </div>

        <div>
        	<form id="addpettycash">
				<input type="hidden" name="recordPettyCash">
				<div class="mb-3">
					<label class="form-label" for='receiver'>Receiver </label>
					<input class="form-control" type='text' name='receiver' required id='receiver'  >
				</div>
				<div class='mb-3'>
					<label class='form-label'>Expense Category </label>
					<select name='expensecategory' id='expensecategory' class='form-select'>
						<option value=''>Choose category</option>
						<?php
							foreach ($expensecategories as $category) { ?>
								<option value="<?= $category['id'] ?>" > <?= $category['name'] ?> </option> 
							<?php } 
						?>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label" for='amount'><?= _Adpcamt ?> </label>
					<input class="form-control" type='number' step='0.1' name='amount' required id='amount'  >
				</div>
				
				<div class="mb-3">
					<label class="form-label" for='reason'> <?= _Adpcrs ?></label>
					<textarea class="form-control" type='text' name='reason' rows='1' required id='reason'></textarea>
				</div>

				<div class="cmodal-footer">
					<button 
						type="button"
						class="btn btn-secondary  cmodal-cancel px-3"  >
							Close
					</button>
					<button 
						id="addPettyCashSubmit"
						class="btn btn-primary text-white px-3">
							<span class="spinner-border spinner-border-sm d-none" id="addPettyCashSpinner"  aria-hidden="true"></span>
							<?= _Adpcrcd ?>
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

	$('#addpettycash').submit(function(e){
		e.preventDefault()

		var data = $(this).serialize()
		
		var button = $('#addPettyCashSubmit')
		var spinner = $('#addPettyCashSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/complainpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){


	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Expense added successfully ",function(){
                        location.reload()
                    })
	        	}else if(donnee.trim() == 'novalid'){
	        		notify('error', "Error yet to be fixed")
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
	        }
		})	
	})

	// $('#addMessage').click(function(){
	// 	$('#complain').toggle(200)
	// })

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