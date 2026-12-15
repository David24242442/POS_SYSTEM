
<header>
<div id='head'>
	<a id='hIndex' href='dashboard.php'>
		<!--<img src="../images/logo.png" style="width: 50px; height: 50px;" > -->
	<span>POS </span></a>
	<i id='shrinkToggle' class='bi bi-list fs-4 ms-3'></i>
</div>
<nav>
	<a href='dashboard.php'><i class='bi bi-speedometer2'></i> <span><?= _Adhd ?></span></a>
	<a href='sales.php'><i class='bi bi-cash-stack'></i> <span><?= _Adhr ?></span></a>
	<a href='customers.php'><i class='bi bi-people'></i> <span>Customers</span></a>
	<a href='stock.php'><i class='bi bi-box'></i> <span>Stock</span></a>
	<a href='workers.php'><i class='bi bi-person-bounding-box'></i> <span><?= _personnels ?></span></a>
	<a href='salaryInfo.php'><i class='bi bi-credit-card'></i> <span><?= _Adhsi ?></span></a>
	<a href='pettycashreport.php'><i class="bi bi-cash-coin"></i> <span>Expenses</span></a>
	<a href='smsbroadcast.php'><i class="bi bi-broadcast"></i> <span>SMS broadcast</span></a>
	<a href='complain.php'><i class="bi bi-ticket-detailed"></i> <span><?= _Adhcrq ?></span></a>
	<a href='options.php'><i class="bi bi-gear"></i> <span><?= _Adhos ?></span></a>
	<a href='action_logs.php'><i class="bi bi-clock-history"></i> <span>Activity logs</span></a>
	<a href='profile.php'><i class="bi bi-person-circle"></i> <span>Profile</span></a>
	<!-- <a href='../sync/index.php'><i class="bi bi-arrow-repeat"></i> <span>Sync</span></a> -->
	<a href='postfolder/logout.php'><i class='bi bi-box-arrow-left'></i> <span><?= _Adhlo ?></span></a>
</nav>
</header>
<span id='file' style='display:none'><?php echo str_replace('/','',strrchr($_SERVER['SCRIPT_NAME'],'/'));?></span> 