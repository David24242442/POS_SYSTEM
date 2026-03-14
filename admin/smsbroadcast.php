<?php
session_start();
if(!isset($_SESSION['username'])){
	header('location:../index.php');
}
include('../postfolder/connexion.php');
?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<meta charset='utf-8'>
	<title>Staffs</title>
<style>
	#addActivity{
		margin-top: 20px;
		cursor: pointer;
	}
	div#addActivityDiv{
		display: none;
	}
	
	
	.toshow{
		display: none;
	}
	.dClose{
		display: none;
	}

	.dCloseShow{
		display: inline-block !important;
	}
</style>
<?php if(isset($_COOKIE['shrink'])){ ?>
	<style type="text/css">
		nav a span{
			display:none;
		}
		nav{
			width:50px;
			text-align: center;
		}
		section{
			margin-left: 50px;
		}
	</style>	
<?php } ?>
</head>
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
	
	<section>
		<?php 
			
			$date=date_create(date('Y-m-d'));

			$startDate = '';
			$endDate = '';

	    	// $gender = '';
			// $genderQuery = '';

			// if(isset($_POST['cl_gender']) AND $_POST['cl_gender']){
			// 	$gender = htmlspecialchars($_POST['cl_gender']);
			// 	$genderQuery = "AND cl_gender = '".$gender."'";
			// }


    		$dojStartQuery = '';
    		$dojStart = '';
    		// if(isset($_POST['dojStart']) AND htmlspecialchars($_POST['dojStart'])){
    		// 	$dojStart = htmlspecialchars($_POST['dojStart']);
    		// 	$dojStartQuery = "AND cl_doj >= '".htmlspecialchars($_POST['dojStart'])." 00:00:00'";
    		// }

    		// $dojEndQuery = '';
    		// $dojEnd = '';
    		// if(isset($_POST['dojEnd']) AND htmlspecialchars($_POST['dojEnd'])){
    		// 	$dojEnd = htmlspecialchars($_POST['dojEnd']);
    		// 	$dojEndQuery = "AND cl_doj <= '".htmlspecialchars($_POST['dojEnd'])." 23:59:59'";
    		// }


		?>

	<div id='filter' class="mt-3">
		<form id='filterForm' method='post' action='smsbroadcast.php' class="d-flex align-items-center flex-wrap gap-2">	
		
			<input type="hidden" name="filter" >

			<div>
				<div class='text-center'>
					<label class='form-label'>Creation date</label>
					<div style="display:flex;align-items: center; gap: 5px;">
						<input type="date" class='form-control ' name="startDate" value="<?= $startDate ?>">
						<input type="date" class='form-control ' name="endDate" value="<?= $endDate ?>">
					</div>
				</div>
			</div>
			
			<div class='mt-4 pt-2'>
				<input class='btn btn-primary text-white px-4' type="submit" value='Filter'>
			</div>
		</form>
	</div>
	
	<div>
		<?php 
			
			$req = $bdd->prepare("
				SELECT 
					count(co_id) As clientCount 
				FROM customers
				WHERE 
					co_stopsms = 0
					
				");
				// ".$genderQuery."
				// 	".$dojStartQuery." 
				// 	".$dojEndQuery."

			$req->execute();
			$reqq = $req->fetch();
		?>

		
	</div>
	
	<div class='mt-3 bg-white p-3'>

		<div>
			<strong>Client count</strong>: 
			<span id='commentCount'><?= (isset($_POST['filter'])) ? $reqq['clientCount'] : '0'  ?></span>
		</div>
		
		<form action='' method='post' id='smsForm' class='mt-3 w-70'>
			<input type='hidden' name='dojStart' value="<?= $dojStart ?>">
			<input type='hidden' name='dojEnd'  value="<?= $dojEnd ?>">
			<input type='hidden' name='cl_gender'  value="<?= $gender ?>">

			<div >
				<label for='texttosend' class='form-label'>Text to send</label>

				<textarea class='form-control' name='texttosend' id='texttosend' rows='5' ></textarea>
				<div class="my-2">
					<strong style="text-decoration: underline;">Note:</strong>
					<span class="text-muted">use [name] to inject the client name</span>
				</div>
			</div>

			
		</form>
		
		<div class='mt-3'>
			<button class='btn btn-primary text-white px-5' id='sendSMS'>Send</button>
		</div>
			
	</div>
	
</div>
</section>
<?php include('footer.php'); ?>

<script src="../js/jqD.js"></script>
<script>


	$(document).ready(function(){

		var table = $('#table').dataTable({
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]],
			"order": [[ 0, "desc" ]]
		})
	})

	$('#dojStart').change(function(){
		$('#dojStartClose').show()
		
	})
	$('#dojStartClose').click(function(){
		$(this)
		.removeClass('dCloseShow')
		.hide()
		$('#dojStart').val('')
	})

	$('#dojEnd').change(function(){
		$('#dojEndClose').show()
		
	})
	$('#dojEndClose').click(function(){
		$(this)
		.removeClass('dCloseShow')
		.hide()
		$('#dojEnd').val('')
	})


	$('#sendSMS').click(function(){
		

		if($('#commentCount').text() == '0'){
			notify('error', "You can't send a message to 0 people. Kindly check your filters", function(){})
			return false;
		}

		if(!$('#texttosend').val().trim()){
			notify('error', "You can't send an empty message", function(){})
			return false;
		}

		if(confirm('Are you sure want to send the message')){
			$('#sendSMS').prop('disabled',true)

			var data = $('#smsForm').serialize();

			$.ajax({
		        url:'postfolder/smspost.php',
		        type:'post',
		        data:data,
		        dataType:'text',
		        success: function(donnee,statut){
		        	ss(donnee)
		        	if(donnee.trim() == 'ok'){
		        		notify('success','SMSs sent', function(){
		        			location.href = 'smsbroadcast.php'
		        		});
		        		
		        	}else{
		        		notify('error',donnee, function(){

		        		});
		        	}
		        },
		        error:function(){
		        	
		        }
			})
		}else{
			$('#sendSMS').prop('disabled',false)
		}

	})


</script>	
</body>
</html>