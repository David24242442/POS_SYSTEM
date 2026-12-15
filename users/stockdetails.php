<?php
session_start();
	if(!isset($_SESSION['ID'])){
		header('location:../index.php');
		exit;
	}
	include('../postfolder/connexion.php');

	logActivity($bdd,$_SESSION['ID'], 'View product details', 'User', 'Stock', htmlspecialchars($_GET['item_id']));

    $req = $bdd->prepare("SELECT * FROM item WHERE item_id =?");
    $req->execute(array(htmlspecialchars($_GET['item_id'])));
    $reqq = $req->fetch();

    $req = $bdd->query('SELECT * FROM itemcategory ORDER BY icId DESC');
    $categories = $req->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title>Product</title>
<style type="text/css">
	
</style>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
<section>

	<div id='content'>
		<?php 
			
		?>
		<h1 ><?= $reqq['item_name'];?></h1>

		<form id="updateproductForm" class="row bg-white p-3" >

			<input type='hidden' name='itemUpdate'>
			<input type='hidden' name='item_id' value='<?= $reqq["item_id"] ;?>'>

			<div class="col-6">
		
				<div class="mb-3">
					<label class="form-label" for='item_id'> ID</label>
					<input class="form-control" type='text' name='item_id' disabled value='<?= $reqq["item_id"] ;?>' id='item_id'>
				</div>
				<div class="mb-3">
					<label class="form-label" for='item_name'> Name</label>
					<input class="form-control" type='text' name='name' id='item_name' value='<?= $reqq["item_name"] ;?>' required >
				</div>
				
				<div class="mb-3">
					<label class="form-label" > Categories</label>
					<select class="form-select" name='category' required>
                        <option value=''><?= _Adstorectgory ?></option>
                        <?php
                            foreach($categories as $value){ 
                                $selected = '';
                                if($reqq["item_icId"] == $value['icId']) $selected = 'selected';
                                ?>
                                
                                <option value="<?= $value['icId'] ?>" <?= $selected; ?>><?= $value['iCName'] ?></option>

                        <?php } ?>
                    </select>
				</div>

				<div class="mb-3">
					<label class="form-label" for='item_expiry'>Item Expiry </label>
					<input class="form-control" type='date' name='item_expiry' value='<?= $reqq["item_expiry"] ;?>' id='item_expiry'>
				</div>

				
			</div>

			<div class="col-6">

				<div class="mb-3">
					<label class="form-label" for='item_barcode'> Barcode</label>
					<input class="form-control" type='text' name='barcode' id='item_barcode' value='<?= $reqq["item_barcode"] ;?>' >
				</div>

                <div class="mb-3">
					<label class="form-label" for='item_threshold'> Threshold</label>
					<input class="form-control" type='number' name='item_threshold' id='item_threshold' value='<?= $reqq["item_threshold"] ;?>' >
				</div>

				<div class="mb-3">
					<label class="form-label" for='item_quantity'>Item Quantity </label>
					<input class="form-control" type='number' name='qty' min='<?= $reqq["item_quantity"] ;?>' value='<?= $reqq["item_quantity"] ;?>' id='item_quantity' step='0.1'>
				</div>

				

			</div>

			<div class="mt-3">
				<button 
					id='updateproductsubmit' class="btn btn-primary text-white px-3 "
					>
						<span class="spinner-border spinner-border-sm d-none" id="updateproductSpinner"  aria-hidden="true"></span>
						Update Product
				</button>
				
			</div>
			

		</form>


	
</div>
</section>

<?php include('footer.php');?>
<script type="text/javascript">
	
	var minquantity = parseFloat(<?= json_encode($reqq["item_quantity"]) ?>)
	
	$('#updateproductForm').submit(function(e){
		e.preventDefault()

		if($('#item_quantity').val() < minquantity){
			notify('error', "Quantity can't be reduced")
			return;
		}


		var data = $(this).serialize()
		
		var button = $('#updateproductsubmit')
		var spinner = $('#updateproductSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/itemOperations.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Product updated successfully ",function(){
                        location.reload()
                    })

	        		setTimeout(function(){
	        			location.reload()
	        		}, 2000)
                    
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
	        }
		})	
	})
		
</script>
</body>
</html>