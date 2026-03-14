<div id='receipt'>
	<?php 
		$amount = 0;

		$branch = htmlspecialchars($reqq['sa_branch']);
		$reqBranch = $bdd->prepare('SELECT * FROM branch WHERE branch_code = ?');
		$reqBranch->execute(array($branch));
		$reqBranch->execute();
		$reqqBranch = $reqBranch->fetch();

	?>
	<h1 style="text-align: center;margin: 20px 0px 0px 0px;font-size: 20px;">ROYALE THAI MASSAGE</h1>
	<h3 style="text-align: center;margin: 0px 0px 10px 0px;font-size: 20px;"><?= $reqqBranch['branch_name'] ?> <?= _PORcbranch ?></h3>
	<p style="text-align: center;margin: 0;"><strong>Tel: </strong> <?= $reqqBranch['branch_contact'] ?></p>
	<p style="text-align: center;margin: 5px 0px 20px 0px;"><?= $reqqBranch['branch_address'] ?></p>
	<div class='details'>
		<span><strong>Date :</strong><?php echo aDateU($reqq['sa_date']) ?></span>
		<span><strong> <?= _PORcCashier ?> </strong><?php echo $reqq['u_name'] ?></span>
	</div>
	<div style="border-bottom: 1px dashed black;" class='details'>
		<span><strong><?= _PORcBillNo ?></strong> <?php echo $reqq['sa_id'] ?></span>
		
	</div>
	
		<table>
			<tr>
				<th style="text-align: left;">Description</th>
				<!-- <th>Unit price</th> -->
				<th><?= _PORcQTY ?></th>
				<th>Total</th>
			</tr>

	<?php
	while($rqq = $rq->fetch()){
		$amount = $amount + ($rqq['saI_quantity']*$rqq['item_price']);
		?>
		<tr>
			<td><?php echo $rqq['item_name'];?> <u><b>@<?php echo $rqq['item_price'];?></b></u></td>
			<!-- <td><?php echo $rqq['item_price'];?></td> -->
			<td><?php echo $rqq['saI_quantity'];?></td>				
			<td><?php echo ($rqq['saI_quantity']*$rqq['item_price']);?></td>
		</tr>
		<?php
	}
	?>
	
		<tr style="border-top: 1px dashed black;">
			<td style="padding-top: 10px">
				<strong><?= _PORcDiscount ?></strong><br>
				<!-- <strong>Basic Amount</strong><br>
				<strong>VAT+COV( 4% )</strong><br> -->
				<strong>Total</strong>

			</td>

		
			<td style="padding-top: 10px"><br><?php echo $reqq['sa_itemQuantity'];?></td>
			<td style="padding-top: 10px">
				<?php echo $reqq['discountPercentage'];?>%<br>
				<!-- <?=  $reqq['sa_totalPrice'] - (($reqq['sa_totalPrice']/100)*4) ?><br> -->
				<!-- <?=  (($reqq['sa_totalPrice']/100)*4) ?><br> -->
				<?php echo $reqq['sa_totalPrice'];?>
					
			</td>
		</tr>
		</table>

		<span style='display: block; margin-top:20px;text-align: center;font-weight: bold;'>

			<?= _PORcTHANKYOU ?>
		</span>
</div>