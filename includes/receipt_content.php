<div id='receipt'>
	<?php 
		$amount = 0;
		
	?>
	<?php
		
		$branch = htmlspecialchars($reqq['saa_branch']);
		$reqBranch = $bdd->prepare('SELECT * FROM branch WHERE branch_code = ?');
		$reqBranch->execute(array($branch));
		$reqBranch->execute();
		$reqqBranch = $reqBranch->fetch();

		
	?>
	<h1 style="text-align: center;margin: 20px 0px 0px 0px;font-size: 20px;">ROYALE THAI MASSAGE</h1>
	<h3 style="text-align: center;margin: 0px 0px 10px 0px;font-size: 20px;"><?= $reqqBranch['branch_name'] ?> <?= _Rcbranch ?></h3>
	<p style="text-align: center;margin: 0;"><strong>Tel: </strong> <?= $reqqBranch['branch_contact'] ?></p>
	<p style="text-align: center;margin: 5px 0px 20px 0px;"><?= $reqqBranch['branch_address'] ?></p>
	<div class='details'>
		<span><strong>Date :</strong><?php echo aDateU($reqq['saa_date']) ?></span>
		<span><strong><?= _RcCashier ?> </strong><?php echo $reqq['u_name'] ?></span>
	</div>

	<div class='details'>
		<span><strong><?= _RcBillNo ?></strong> <?php echo $reqq['saa_id'] ?></span>
		
	</div>
	<div style="border-bottom: 1px dashed black;" class='details'>
		<span><strong>Client:</strong> <?php echo $reqq['cl_name'] ?></span>
		
	</div>
	
		
		
		<table>
			<tr>
				<th style="text-align: left;">Description</th>
				<!-- <th>Unit price</th> -->
				<th><?= _RcQTY ?></th>
				<th>Total</th>
			</tr>

	<?php
	while($rqq = $rq->fetch()){
		$amount = $amount + ($rqq['saaI_quantity']*$rqq['saa_unit_price']);
		?>
		<tr>
			<td><?php echo $rqq['s_name'];?> <u><b>@<?php echo $rqq['s_price'];?></b></u></td>
			<!-- <td><?php echo $rqq['item_price'];?></td> -->
			<td><?php echo $rqq['saaI_quantity'];?></td>				
			<td><?php echo ($rqq['saaI_quantity']*$rqq['s_price']);?></td>
		</tr>
		<?php
	}
	?>
	
		<tr style="border-top: 1px dashed black;">
			<td style="padding-top: 10px">
				<strong><?= _RcDiscount ?></strong><br>
				<!-- <strong>Basic Amount</strong><br> -->
				<!-- <strong>VAT+COV( 4% )</strong><br> -->
				<strong>Total</strong>

			</td>

		
			<td style="padding-top: 10px"><br><?php echo $reqq['saa_totalQty'];?></td>
			<td style="padding-top: 10px">
				<?php echo $reqq['saa_discountPercentage'];?>%<br>
				<!-- <?=  $reqq['saa_totalPrice'] - (($reqq['saa_totalPrice']/100)*4) ?><br> -->
				<!-- <?=  (($reqq['saa_totalPrice']/100)*4) ?><br> -->
				<?php echo $reqq['saa_totalPrice'];?>
					
			</td>
		</tr>
		<?php 
		if($reqq['saa_owned']){ ?>
			<tr>
				<td>
					<strong><?= _RcAmoutpaid ?></strong><br>
					<strong><?= _RcOutstandingbal ?></strong>
				</td>
				<td></td>
				<td>
					<?= $reqq['saa_totalPrice'] - $reqq['saa_owned'] ?><br>
					<?= $reqq['saa_owned'] ?>	
				</td>
			</tr>
			
			<!-- <tr>
				<td>Outstanding balance</td>
				<td><?= $reqq['saa_owned'] ?></td>
			</tr> -->

		<?php } ?>
		
		</table>
		<div>
			
		</div>
		<span style='display: block; margin-top:20px;text-align: center;font-weight: bold;'>

			<?= _RcTHANKYOU ?>
		</span>
</div>