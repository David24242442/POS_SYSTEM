<?php
session_start();
if(!isset($_SESSION['ID'])){
	header('location:../index.php');
	exit;
}
	include('../postfolder/connexion.php');
	logActivity($bdd,$_SESSION['ID'], 'View messages', 'User', 'Message');

?>
<!DOCTYPE html>
<html>
<head>
	<?php include('head_includes.php'); ?>
	<title><?= _h_Complain_Requests ?></title>
<style>
	#complain{
		display: none;
	}
	#sAMSuh{
		background-color: #02ccba;
	    background: linear-gradient(#02CCC6,#02ccba);
	    font-weight: bold;
	    color: white;
	    font-size: 80%;
	    padding: 5px 15px 5px 15px;
	    border-radius: 5px;
	    display: inline-block;
	    cursor: pointer;
	}
	/* messages */
		#messageList div{
				display:flex;
				background-color:#e3e6de;
				border-bottom:3px solid #eeeeee;
				padding:7px;
				cursor:pointer;
			}	

			#messageList div:hover{
				color:green;
				text-decoration:underline;
			}
			.nonlu{
				background-color:white !important;
				font-weight:bold;
			}
			.tdmsgheur{
				border-left:5px solid white;
				padding-left:10px;
				width:130px;
			}
			.nonlu .tdmsgheur{
				border-color:grey;
			}
			.tdmsgaut{
				color:#118dac;
				width:14%;
				border-right:3px solid white;
				overflow: hidden;
				    white-space: nowrap;
				    text-overflow: ellipsis;
			}
			.tdmsgsujet{
				font-weight:bold;
				    margin-left: 15px;
				    flex: 1;
				    position: relative;
				    overflow: hidden;
				    white-space: nowrap;
				    text-overflow: ellipsis;
				    
			}
			.tdmsgsujet a{
				text-decoration: none;
				color:black;
			}

	#switchDiv{
		position: absolute;
		display:flex;
		right:5%;
		align-items: center;
	}
	#switchDiv span{
		font-weight: bold;
		display:inline-block;
		margin-left: 3px;
	}
	#secEncloser{
		display:flex;
		margin: auto;
		justify-content: center;

	}	
	#messageListEncloser{
		position: relative;
		min-width: 30%;
		flex:1;
		margin-top: 40px;
		overflow: scroll;
		
	}
	#messageShowDiv{
		width: 70%;
		min-height: 300px;
		display: none;
		background-color: white;
		margin-top: 40px;
		padding:10px;
		position: relative;
	}
	#messageShowDiv h3{
		position: relative;
		border-bottom: 1px solid #80808066;
		padding-bottom: 10px;
	}
	#messageShowDiv h3 em{
		position: absolute;
		right:10px;
	}
	.messageShowDivClose{
		position: absolute;
		top:-10px;
		font-size: 26px;
		right:-10px;
		cursor: pointer;
		color:#02ccba;
	}	


	.fHeaderActive{
		border-bottom: 2px solid black;
		transition: .3s;
	}
	.fHeader{
		
	}
	.fContent > div{
		display:none;
	}
	.fContent > div:first-of-type{
		display:unset;
	}

	
</style>
</head>
<body class="<?= $shrinkClass ?>" >
<?php include('header.php'); ?>
<section>
<div >
	
	
	
	<h3>Messages</h3>

	<div class="my-3">
		<button class='btn btn-primary text-white cmodaltrigger' id='addMessage' data-element='addNewModal'><?= _Addamessage ?> </button>
	</div>


	<div id='secEncloser'>
		<div id='switchDiv'>
			<label class="switch">
			<input type="checkbox" name='oNotRead' id="oNotRead">
			<span class="slider round"></span>
			</label> 
			<span> <?= _Onlynonread ?></span>
		</div> 
		<div id='messageListEncloser' >
		<div class='fEncl'>
		
			<div id='messageList'>
				<?php 
					$req = $bdd->query('SELECT * FROM complain ORDER BY c_id DESC');
					
					while ($reqq =$req->fetch()) {
						?>
							<div class="messageDiv <?php if(!$reqq['seen']) echo 'nonlu' ;?> ">
								<span class='tdmsgsujet'><a href='complainDetails.php?c_id=<?php echo $reqq["c_id"];?>'><?php echo $reqq['c_title'] ;?></a></span>
								<span class='tdmsgheur'><?php echo afDate($reqq['c_date']) ;?></span>
							</div>
						<?php
					}
				?>
			</div>
		
		
		
		</div>
		</div>
		
	</div>
</div>
</section>
<?php include('../admin/footer.php'); ?>

<div id="addNewModal" class="cmodal">
	<div class="cmodal-content cmodal-lg">
        <span class="cclose">&times;</span>

        <div class="cmodal-header">
            <h3>Add Message</h3>
        </div>

        <div>
        	<form id="addForm" >

				<input type='hidden' name='addmessage'>

				<div class="mb-2">
					<label class="form-label" for='c_customerName'> <?= _c_customerName ?></label>
					<input  class="form-control" type='name' name='c_customerName' required id='c_customerName'>
				</div>
				<div class="mb-2">
					<label class="form-label" for='phoneNumber'> <?= _phoneNumber ?> </label>
					<input  class="form-control" type='tel' name='phoneNumber' required id='phoneNumber' maxlength="13" >
				</div>

				<div class="mb-2">
					<label class="form-label" for='c_title'> <?= _c_title ?></label>
					<input class="form-control" type='text' name='c_title' required id='c_title'>
				</div>
				<div class="mb-2">
					<label class="form-label" for='c_complain'> <?= _c_complain ?></label>
					<textarea class="form-control" type='text' name='c_complain' rows='3' required id='c_complain'></textarea>
				</div>

				<div class="cmodal-footer">
					<button 
						class="btn btn-secondary  cmodal-cancel px-3" >
							Close
					</button>
					<button 
						id="addSubmit"
						class="btn btn-primary text-white  px-3">
							<span class="spinner-border spinner-border-sm d-none" id="addSpinner"  aria-hidden="true"></span>
							<?= _AdwAdd ?>
					</button>
				</div>

            </form>
        </div>

    </div>
</div>

<script type="text/javascript">
	
	$(oNotRead).change(function(){
		if($(this).is(':checked')) {
			
			$.ajax({
			url:'postfolder/complainPost.php',
			type:'post',
			data:'messageNotRead=ok',
			dataType:'json',
			success: function(donne,statut){
				$(messageList).empty();
				donne.forEach(function(dt){

					var nonlu = '';
					if(!dt['seen']) nonlu = 'nonlu';
					$('<div>')
					.addClass('messageDiv '+nonlu)                    	
					.append("<span class='tdmsgsujet'><a href='complainDetails.php?c_id="+dt['c_id']+"'>"+dt['c_title']+"</a></span>")
					.append($('<span>').text(afDate(dt['c_date'])).attr('class','tdmsgheur'))
					.appendTo($(messageList))
				})
			}

			})	
		}else{
			$.ajax({
			url:'postfolder/complainPost.php',
			type:'post',
			data:'messageAll=ok',
			dataType:'json',
			success: function(donne,statut){
				$(messageList).empty();
				donne.forEach(function(dt){
					var nonlu = '';
					if(!dt['seen']) nonlu = 'nonlu';
					$('<div>')
					.addClass('messageDiv '+nonlu)                    	
					.append("<span class='tdmsgsujet'><a href='complainDetails.php?c_id="+dt['c_id']+"'>"+dt['c_title']+"</a></span>")
					.append($('<span>').text(afDate(dt['c_date'])).attr('class','tdmsgheur'))
					.appendTo($(messageList))
				})
			}

			})
		}
	})

	$('#addForm').submit(function(e){
		e.preventDefault()
		var data = $('#addForm').serialize()
		
		var button = $('#addSubmit')
		var spinner = $('#addSpinner')

		button.prop('disabled',true)
		spinner.removeClass('d-none')

		$.ajax({
			url:'postfolder/complainpost.php',
			type: 'POST',
			data: data,
			dataType:'text',
	        success: function(donnee,statut){

	        	if(donnee.trim() == 'ok'){
	        		notify('success', "Message added successfully ",function(){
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
				spinner.addClass('d-none')
	        }
		})	
	})

</script>
</body>
</html>