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
	<link rel="stylesheet" href="../css/staffStyle.css?v=<?php time() ?>">
	<link rel="stylesheet" href="../css/font-awesome/css/font-awesome.min.css">
	<title></title>
<style>
	img{
		width:200px;
		height:200px;
	}
	#form form input, #form div textarea{
		width:70%;
		padding:7px;
		margin-bottom: 10px;
	}
	#form form label{
		font-weight: bold;
		display:block;
	}
	#form input[type=submit] {
	    width: unset;
	    padding: 10px 50px;
	    font-weight: bold;
	    background-color: black;
	    cursor: pointer;
	    color: white;
	    display:block;
	}
	.critical{
		color:red;
	}
	#aa{
		text-decoration: none;
		border: 2px solid black;
		padding: 8px 3px;
		color: black;
		font-weight: bold;
		margin-top: 20px;
		display: inline-block;
	}
	table{
		width:80%;
	}
	td,th{
		text-align: center;
		padding:10px;
	}
@media print { 
 	#but{
 		display: none;
 	}
} 
</style>
</head>
<body>
<section>
	<button style='padding:3px 20px;' id="but"><?= _Adstrprt ?></button>
	<div>
		<table>
			<tr>
				<th><?= _AdstrItemid ?></th>
				<th><?= _AdstrIn ?></th>
				<th><?= _AdstrIqty ?></th>
				<th><?= _Adstrbprc ?></th>
				<th><?= _Adstrsp ?></th>

			</tr>
		<?php 
			$req = $bdd->prepare('SELECT * FROM item WHERE item_icId LIKE ? AND item_name LIKE ? ORDER BY '.$_GET['sortVal'].' ');
			$req->execute(array('%'.$_GET['category'].'%', '%'.$_GET['name'].'%'));
			while($reqq = $req->fetch()){
				?>				
						<tr <?php if($reqq["item_quantity"] <10) echo 'class="critical"'; ?> >
							<td><strong><?php echo $reqq["item_id"];?></strong>
							<td><?php echo $reqq["item_name"];?> </td>
							<td><?php echo $reqq["item_quantity"];?></td>
							<td><?php echo $reqq["item_buy_price"];?></td>
							<td><?php echo $reqq["item_price"];?></td>
							<td><?php echo $reqq["item_disabled"];?></td>
						</tr>						
				<?php
			}
		?>
		</table>
	</div>
</section>
	<?php include('footer.php');?>
	<script type="text/javascript">
		

		$(but).click(function(){		
			window.print()
		})


	</script>
</body>
</html>