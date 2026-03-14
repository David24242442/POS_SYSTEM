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
	<title><?= _Adhctg ?></title>
<style>
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>
<div id='content'>

	<ul class="nav nav-tabs mb-3">
		<li class="nav-item">
			<a class="nav-link "  href="stock.php"><?= _AdstViewstli ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link active" aria-current="page" href='stockCat.php'>View categories</a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='bulkitems.php'><?= _AdstEditbit ?></a>
		</li>
		<li class="nav-item">
			<a class="nav-link" href='sqa.php'><?= _AdstStockhist ?></a>
		</li>
	</ul>

	<div class="my-3">
		<button class='btn btn-primary text-white cmodaltrigger' id='addButton' data-element='addNewModal'> <?= _Adscaddctg ?></button>
	</div>
	

	<div class="mt-3">
		<table id='table' >
			<thead>
				<tr>
					<th><?= _Adscctgc ?></th>
					<th><?= _Adscctgn ?></th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<?php 
					$req = $bdd->query('SELECT * FROM itemcategory ORDER BY icId DESC');
					while($reqq = $req->fetch()){
						?>
							<tr>
								<!-- <form class="categoryupdate"> -->
									
									<td><strong><?php echo $reqq["icId"];?></strong></td>

									<td class="iccname">
										<input class='form-control iCName' type='text' name='iCName' value='<?= $reqq["iCName"];?>'   >
									</td>

									<td class="actions">
										<button 
											class="btn btn-outline-primary updatebutton "
											data-id="<?= $reqq["icId"]; ?>"
											>
												<span class="spinner-border spinnerspan spinner-border-sm d-none"  aria-hidden="true"></span>
												Update
										</button>
									</td>	
								<!-- </form> -->
							</tr>
								
						<?php
					}
				?>
			</tbody>
		</table>
	</div>

</div>
</section>
<?php include('footer.php'); ?>

<div id="addNewModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3><?= _Addcategory ?></h3>
        </div>

        <div>
        	<form id="addcategory">
				<input type='hidden' name='addcategory'>
			
				<div>
					<label class="form-label"><?= _Categoryname ?></label>
					<input class="form-control" type='text' name='category_name' id='category_Name' required>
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
							Add
					</button>
				</div>
	    

			</form>
			
        </div>

    </div>
</div>

<script src="../js/jqD.js"></script>
<script>
	$(document).ready(function(){

		var table = $('#table').dataTable({
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]]
		})
	})

	$('#addcategory').submit(function(e){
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
					notify('success', "Category added successfully ",function(){
						location.reload()
					})
				}else if(donnee.trim() == 'exist'){
					notify('error', "This category already exist")
					button.prop('disabled',false)
					spinner.addClass('d-none')
				}
				else{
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
	$('.updatebutton').click(function(){
		
		var id = $(this).attr('data-id')
		var newname = $(this).parent().siblings('.iccname').find('.iCName').val()
		
		var data = {
			updatecategory:1,
			id:id,
			name:newname
		}

		var button = $(this)
		var spinner = $(this).find('.spinnerspan')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/ajaxpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
			success: function(donnee,statut){

				if(donnee.trim() == 'ok'){
					notify('success', "Category updated successfully ",function(){
						button.prop('disabled',false)
						spinner.addClass('d-none')
					})
				}
				else{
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

	
	
</script>
</body>
</html>