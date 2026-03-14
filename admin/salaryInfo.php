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
	<title>SalaryInfo</title>
<style>
	
	
</style>
</head>
<body class="<?= $shrinkClass ?>">

	<?php include('header.php'); ?>
<section>
	<h3><?= _AdwSiWi ?></h3>
		<table id='table' class="bg-white">
			<thead>
				<tr>
					<th><?= _AdwSin ?></th>
					<th><?= _AdwSiun ?></th>
					<th><?= _AdwSibp ?></th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
	<?php
		$reqIncome = $bdd->query('SELECT * FROM workersincome wi, workers s WHERE wi_userID = ID ORDER BY s_name');
		while($reqqIncome = $reqIncome->fetch()){
		?>
		<tr>
			<td><?php echo $reqqIncome['s_name'];?></td>
			<td><?php echo $reqqIncome['ID'];?></td>
			<td><?php echo $reqqIncome['wi_income'];?></td>
			<td><a href="salaryDetails.php?ID=<?php echo $reqqIncome['ID']; ?>"> <i class='bi bi-eye text-primary fs-5'></i></a></td>
			
		</tr>
		<?php
		}
	?>
		</tbody>
	</table>

</section>
	<?php include('footer.php'); ?>
<script src="../js/jqD.js"></script>
<script type="text/javascript">

	$(document).ready(function(){

		var table = $('#table').dataTable({
			// "order": [[ 3, "desc" ], [ 4, "desc" ],],
			// "columnDefs" : [{targets:[6,3], type:"date"}],
			"lengthMenu": [[50,100,200, -1], [50,100,200, "All"]]

		})
		

	})

	/*$(workerNameInput).on('keyup',function(e){
                    $.ajax({
                    url:'postfolder/salaryOperations.php',
                    type:'post',
                    data:'workerNameInput=ok&value='+$(workerNameInput).val(),
                    dataType:'json',
                    success: function(donne,statut){
                        $(nameInputResult).empty()

                        if(donne.length < 1){
                        	$(nameInputResult).text("No worker for that name")
                        }

                        donne.forEach(function(dt){
                        	
                        	$('<div>')
                            .attr('id',dt['ID'])
                            .addClass('workerList')
                            .append($('<span>').text(dt['s_name']).addClass('name'))
                            .append(' ')
                            .append($('<span>').text(dt['ID']) )                           
                            .appendTo($(nameInputResult));
 						
                        })                       
                    }
                })
        })*/
        
        $(document).on('click','.workerList',function(e){
			$(addFormUsername).val($(this).attr('id'))
			$(nameInputResult).empty()
			$(addForm).show(100)
		})

		/*$(uWorkerNameInput).on('keyup',function(e){
                $.ajax({
                    url:'postfolder/salaryOperations.php',
                    type:'post',
                    data:'uWorkerNameInput=ok&value='+$(uWorkerNameInput).val(),
                    dataType:'json',
                    success: function(donne,statut){
                    	
                        $(uNameInputResult).empty()

                        if(donne.length < 1){
                        	$(uNameInputResult).text("No worker for that name")
                        }

                        donne.forEach(function(dt){
                        	
                        	$('<div>')
                            .attr('id',dt['wi_userID'])
                            .addClass('uWorkerList')                            
                            .append($('<span>').text(dt['s_name']))
                            .append(" ")
                            .append($('<span>').text(dt['wi_userID']))
                            .append(' ') 
                            .append($('<span>').text(dt['wi_income']).addClass('income'))  
                            .appendTo($(uNameInputResult));
 						
                        })                       
                    }
                })
        })*/

        $(document).on('click','.uWorkerList',function(e){
			$(updateFormUsername).val($(this).attr('id'))
			$(updateFormPrice).val($(this).children('.income').text())
			$(uNameInputResult).empty()
			$(UForm).show(100)
		})
</script>
</body>
</html>