<?php
session_start();
if(!isset($_SESSION['ID'])){
	header('location:../index.php');
	exit;
}
include('../postfolder/connexion.php');
	$req = $bdd->prepare('SELECT * FROM workers WHERE ID = ?');
	$req->execute(array(htmlspecialchars($_SESSION['ID'])));
	$reqq = $req->fetch();
?>
<!DOCTYPE html>
<html>
<head>
	<link rel="stylesheet" href="../css/style.css?v=<?php time() ?>">
    <link rel="stylesheet" href="../css/font-awesome/css/font-awesome.min.css">
	<title>LMS | Staffs - Record a student</title>
<style type="text/css">
	img{
		width:50px;
		height: 50px;
	}
	#content{
		padding:20px;
	}
	section form input, section div textarea{
		width:70%;
		border:1px solid #02ccba;
		padding:7px;
		margin-bottom: 10px;
	}
	section form label{
		color:#02ccba;
	}
	input[type=submit] {
	    width: unset;
	    padding: 10px 50px;
	    font-weight: bold;
	    background: linear-gradient(88deg, #02b3e4, #02ccba);
	    cursor: pointer;
	    color: white;
	    display:block;
	}
	
</style>
</head>
<body>
	<?php include('header.php'); ?>
<section >
<div id='content'>
	<div style='width:95%;margin:auto;margin-top:20px;background-color: white;padding:20px'>

	<div>
		<h2><?= _ProUEdityourinfo ?></h2>
		<?php

			if(isset($_GET['rError'])){
				?>
				<p style='width:500px; border-width: 1px; padding:5px' class="error">
					<?php echo $_GET['rError'];?>
				</p>
				<?php
			}
			else if(isset($_GET['rSuccess'])){
				?>
				<p style='width:500px; border-width: 1px; padding:5px' class="success">
					<?php echo $_GET['rSuccess'];?>
				</p>
				<?php
			}
			?>


		<form method='post' action='postfolder/profilepost.php' style="margin-bottom: 50px">
			<input type='hidden' name='s_id' value="<?php echo htmlspecialchars($reqq['s_id']) ?>">
			<label><?= _ProUName ?> </label><input type='text' name='s_name' value="<?php echo htmlspecialchars($reqq['s_name']) ?>" required> 
			<label>Address: </label><input type='text' name='s_address' value="<?php echo htmlspecialchars($reqq['s_address']) ?>" required> 
			<label><?= _ProUPhoneNumber ?> </label><input type='text' name='s_phone' value="<?php echo htmlspecialchars($reqq['s_phone']) ?>" required>
			<label><?= _ProUUsername ?> </label><input type='text' name='ID' value="<?php echo htmlspecialchars($reqq['ID']) ?>" required>

			<label><?= _ProUPassword ?> </label><input type='password' name='password' required> 
			<input type='submit' value='Save the changes'>
		</form>

		<h2><?= _ProUEditpass ?></h2>
			<?php

			if(isset($_GET['error'])){
				?>
				<p style='width:500px; border-width: 1px; padding:5px' class="error">
					<?php echo $_GET['error'];?>
				</p>
				<?php
			}
			else if(isset($_GET['success'])){
				?>
				<p style='width:500px; border-width: 1px; padding:5px' class="success">
					<?php echo $_GET['success'];?>
				</p>
				<?php
			}
			?>

			<form method='post' action='postfolder/profilepost.php'>
				<input type='hidden' name='s_id' value="<?php echo htmlspecialchars($reqq['s_id']) ?>">
				<label class='required'><?= _ProUOldpass ?> </label> <input type="password" name="oPassword" required> 
				<label><?= _ProUNewpass ?> </label> <input type="password" name="nPassword" required> 
				<label><?= _ProUConfnpass ?> </label> <input type="password" name="cNPassword" required> 
				<input type='submit' value='<?= _ProUChangepass ?>'>
			</form>
		</div>
</div>
</section>

	<?php include('footer.php');?>
	<script type="text/javascript">

	</script>
</body>
</html>