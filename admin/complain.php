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
	<title><?= _h_Complain_Requests ?></title>
<style>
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
		max-height: 500px;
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
<body class="<?= $shrinkClass ?>">
	<?php include('header.php'); ?>
	<section>
	<div >
		<h3>Messages</h3>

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
<?php include('footer.php'); ?>
<script type="text/javascript">

	$(oNotRead).change(function(){
		if($(this).is(':checked')) {
			
			$.ajax({
			url:'postfolder/adminOperations.php',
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
			url:'postfolder/adminOperations.php',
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

</script>
</body>
</html>