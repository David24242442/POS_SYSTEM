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
	<title><?php echo $_GET['salary_id'];?></title>
<style>
	#receiptBody{
		width:400px;
		margin:auto;
	}
	h4{
		position:relative;
	}
	h4 button{
		position: absolute;
		right:0;
		font-size: 100%
	}
	h4 span{
		position: absolute;
		right:0;
	}
	table{
		width:100%;
		border-collapse: collapse;
		border-top:1px solid black;
		border-bottom:1px solid black;
	}
	th{
		text-align: left;
		border-right: 1px solid black;
		padding: 20px 10px 20px 5px;
	}
	td{
		padding: 20px 10px 20px 0px;
		text-align: right;
		border-right: 1px solid black;
	}
	td:first-of-type{
		text-align: left;
		border-left:1px solid black;
		padding-left:5px;
	}	
	th:first-of-type{
		border-left:1px solid black;
	}
	tr:first-of-type{
		border-bottom:1px solid black;
	}
	tr:last-of-type{
		border-top:1px solid black;
	}


</style>
</head>
<body id='receiptBody'>

	<?php
		$req = $bdd->prepare('SELECT * FROM salary sa, workers s WHERE sa.salary_userID = s.ID AND salary_id = ?');
		$req->execute(array($_GET['salary_id']));
		$reqq = $req->fetch();
		$deduction = 0;
		if($reqq['paybackAmount'] < 0) $deduction = -($reqq['paybackAmount']);
		?>
		<h1 style="text-align: center;"><?= _Adwpydsl ?></h1>
			<h4>Allure Beneath <button id="but"><?= _Adwpydpt ?></button></h4>

			<p ><span><strong><?= _Adwpydwn ?> </strong><?php echo $reqq['s_name'] ?></span></p>
			<h4><?= _Adwpyddt ?><?php echo aDate($reqq['salary_time']) ?></h4>

			<table>
				<tr>
					<th><?= _Adwpyddsc ?></th>
					<th><?= _Adwpydamt ?></th>
				</tr>

			<tr>
				<td><?= _Adwpydbsl ?></td>
				<td><?php echo $reqq['basicPay'];?></td>
			</tr>
			<tr>
				<td>Taxes</td>
				<td><?php echo $reqq['taxes'];?></td>
			</tr>
			<tr>
				<td>Bonus</td>
				<td><?php echo $reqq['bonusAmount'];?></td>
			</tr>
			<tr>
				<td><?= _Adwpydcl ?></td>
				<td><?php echo $reqq['currentLoan'] ;?></td>
			</tr>
			<tr>
				<td><?= _Adwpyddct ?></td>
				<td><?php echo $deduction;?></td>
			</tr>
			<tr>
				<td><?= _Adwpydotm ?></td>
				<td><?php echo $reqq['overtimeMoney'];?></td>
			</tr>
			<tr>
				<td><?= _Adwpydnp ?></td>
				<td><?php echo $reqq['salary_amount'];?></td>
			</tr>
		
			</table>
			
	<script type="text/javascript" src='../js/jq.js'></script>
	<script type="text/javascript" src='../js/cookie.js'></script>	
	<script type="text/javascript">
		
		$(but).click(function(){
			window.print()
		})
	
	</script>	
</body>
</html>