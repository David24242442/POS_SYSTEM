<?php
session_start();
	if(!isset($_SESSION['username'])){
		header('location:../index.php');
		exit;
	}
	include('../postfolder/connexion.php');

    $req = $bdd->prepare("SELECT * FROM item WHERE item_id =?");
    $req->execute(array($_GET['item_id']));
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
			<input type='hidden' name='reductionreason' id='reductionreasonid'>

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
					<label class="form-label" for='item_barcode'> Barcode</label>
					<input class="form-control" type='text' name='barcode' id='item_barcode' value='<?= $reqq["item_barcode"] ;?>' >
				</div>

                <div class="mb-3">
					<label class="form-label" for='item_threshold'> Threshold</label>
					<input class="form-control" type='number' name='item_threshold' id='item_threshold' value='<?= $reqq["item_threshold"] ;?>' >
				</div>
			</div>

			<div class="col-6">

                <div class="mb-3">
					<label class="form-label" for='item_buy_price'>Item Buying Price </label>
					<input class="form-control" type='number' name='buyprice' value='<?= $reqq["item_buy_price"] ;?>' id='item_buy_price' step='0.01'>
				</div>

                <div class="mb-3">
					<label class="form-label" for='item_price'>Item Selling Price </label>
					<input class="form-control" type='number' name='price' value='<?= $reqq["item_price"] ;?>' id='item_price' step='0.01'>
				</div>

				<div class="mb-3">
					<label class="form-label" for='item_quantity'>Item Quantity </label>
					<input class="form-control" type='number' name='qty' value='<?= $reqq["item_quantity"] ;?>' id='item_quantity' step='0.1'>
				</div>
				
                <div class="form-check mb-3 pt-1" >
					<input
						class='form-check-input
						check-custom-width'
						type="checkbox"
						name="item_isstockable"
						id='item_isstockable'
						<?= ($reqq["item_isstockable"]) ? 'checked' : '' ?>
					>
					<label style='display: inline-block;' for='item_isstockable' class='form-check-label'>Stockable item?</label>
				</div>

                 <div class="form-check mb-3" >
					<input
						class='form-check-input
						check-custom-width'
						type="checkbox"
						name="item_status"
						id='item_status'
						<?= ($reqq["item_disabled"]) != 'disabled' ? 'checked' : '' ?>
					>
					<label style='display: inline-block;' for='item_status' class='form-check-label'>Enabled?</label>
				</div>

				<div class="mb-3">
					<label class="form-label" for='item_expiry'>Item Expiry </label>
					<input class="form-control" type='date' name='item_expiry' value='<?= $reqq["item_expiry"] ;?>' id='item_expiry'>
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



		<div class="mt-5 p-3">
			<button class="btn btn-danger px-5 cmodaltrigger" data-element='deleteModal'>Delete product</button>
		</div>


	
</div>
</section>

<div id="orderQtyReductionReasonModal" class="cmodal" >
    <div class="cmodal-content cmodal-lg">
        <span class="cclose" @click="cancellorder = false">&times;</span>

        <div class="cmodal-header">
            <h3>Qty reduction Reason</h3>
        </div>

        <div>

            kindly state the reason why quantity is being reduced:

            <textarea type="text" id="reductionreason" class="form-control mt-2" placeholder="Enter reason" rows="2"></textarea>

        </div>

        <div class="cmodal-footer">
            <button 
                class="btn btn-secondary btn-sm cmodal-cancel"
                type="button">
                    Close
            </button>
            <button 
                id="qtyreductionconfirm"
                class="btn btn-danger btn-sm" >
                    <span 
                        class="spinner-border spinner-border-sm d-none" 
                        id="qtyreductionspinner"
                        aria-hidden="true"></span>
                    Confirm
            </button>
        </div>
    </div>
</div>


<div id="deleteModal" class="cmodal" >
    <div class="cmodal-content cmodal-lg">
        <span class="cclose" >&times;</span>

        <div class="cmodal-header">
            <h3>Confirmation</h3>
        </div>

        <div>

            Are you sure you want to delete this product?

        </div>

        <div class="cmodal-footer">
            <button 
                class="btn btn-secondary btn-sm cmodal-cancel"
                type="button">
                    Close
            </button>
            <button 
                id="deleteconfirm"
                class="btn btn-danger btn-sm" >
                    <span 
                        class="spinner-border spinner-border-sm d-none" 
                        id="deletespinner"
                        aria-hidden="true"></span>
                    Confirm
            </button>
        </div>
    </div>
</div>

<?php include('footer.php');?>
<script type="text/javascript">

	var minquantity = <?= json_encode($reqq["item_quantity"]) ?>;
	
	
	$('#updateproductForm').submit(function(e){
		e.preventDefault()

		if(parseFloat($('#item_quantity').val()) < parseFloat(minquantity)){
			$('#orderQtyReductionReasonModal').slideDown(200)
			return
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

	$('#qtyreductionconfirm').click(function(){
		var reductionreason = $('#reductionreason').val()

		if(!reductionreason.trim()){
			notify('error','Kindly specify the reason')
			return
		}

		$('#reductionreasonid').val(reductionreason)

		var button = $('#qtyreductionconfirm')
		var spinner = $('#qtyreductionspinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		var data = $('#updateproductForm').serialize()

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

	$('#deleteconfirm').click(function(){

		
		var button = $('#deleteconfirm')
		var spinner = $('#deletespinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		var data = {
			deleteproduct: 'ok',
			item_id: $('#item_id').val()
		}

		$.ajax({
			url:'postfolder/itemOperations.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Product deleted successfully ",function(){
                        location.href = 'stock.php'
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
	        }
		})

	})
		
</script>
</body>
</html>