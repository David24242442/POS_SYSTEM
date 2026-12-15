<header>
<div id='head'>
	<a id='hIndex' href='dashboard.php'>
		<!--<img src="../images/logo.png" style="width: 50px; height: 50px;" >-->
	<span>POS </span></a>
	<i id='shrinkToggle' class='bi bi-list fs-4 ms-3'></i>
	
</div>
<nav>
	<a href='dashboard.php'><i class='bi bi-speedometer2'></i> <span> <?= _h_Dashboard ?> </span></a>
	<a href='sale.php'><i class='bi bi-cash-stack'></i> <span>POS</span></a>
	<a href='customers.php'><i class='bi bi-people'></i> <span>Customers</span></a>


	<a href='sales.php'><i class='bi bi-book'></i> <span><?= _h_Sales ?></span></a>
	<!-- <a href='daySales.php'><i class='fa fa-book'></i> <?= _h_Day_Sales ?></a> -->

	<a href='pettycash.php'><i class="bi bi-cash-coin"></i> <span> Expenses </span></a>
	<a href='stock.php'><i class='bi bi-box'></i> <span>Stock</span></a>
	
	<a href='complain.php'><i class="bi bi-ticket-detailed"></i> <span><?= _Adhcrq ?></span></a>
	<a href='../sync/index.php'><i class="bi bi-arrow-repeat"></i> <span>Sync</span></a>
	<a href='postfolder/logout.php'><i class='bi bi-box-arrow-left'></i> <span><?= _Adhlo ?></span></a>
</nav>
</header>
<span id='file' style='display:none'><?php echo str_replace('/','',strrchr($_SERVER['SCRIPT_NAME'],'/'));?></span>