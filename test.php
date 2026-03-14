<?php 
include('postfolder/connexion.php');
?>
<!-- <script type="text/javascript" src='js/jq.js'></script>
<script type="text/javascript" src='js/cookie.min.js'></script>
<script type="text/javascript" src='js/ess.js'></script>
<script type="text/javascript">
	Cookies.set('name', 'value')
	ss(Cookies.get('name'))
</script>
 -->


	

<?php 	

$tac  = $bdd->query('DELETE FROM booking WHERE b_id >= 1 AND b_id <= 298');
// $tic = $bdd->query('SELECT b_id, b_name, b_telephone, b_service, b_hour FROM booking ');

// $i= 1;
// while($ticc = $tic->fetch()){

// 	$tac = $bdd->prepare('UPDATE booking SET b_id = ? WHERE b_name= ? AND  b_telephone = ? AND b_service = ? AND b_hour = ?');
// 	$tac->execute(array($i,$ticc['b_name'], $ticc['b_telephone'], $ticc['b_service'], $ticc['b_hour']));

// 	$i++;
// }