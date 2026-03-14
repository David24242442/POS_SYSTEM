<?php 
		try{
			$bdd = new PDO('mysql:host=localhost;dbname=enammarket;charset=utf8', 'root', '',array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
			}
			catch(Exception $e)
			{
			die('erreur : '.$e->getMessage());
			}

	function afDate($b){
	$c = '';$a = date_create($b); $y = date_format($a, 'Y');$m = date_format($a, 'm');$mo = date_format($a, 'M');$j = date_format($a, 'd');$h = date_format($a, 'H');$i = date_format($a, 'i');			
	$s = date_format($a,'s');$at =  time() - 7200;$ht =  mktime($h,$i,$s,$m,$j,$y);$d = $at - $ht;
	if($d > 0 AND $d < 59) $c = ' Few seconds';
	else if($d >59 AND $d < 3600){
		$c = ''.floor($d/60).' mins';
	}else if($d > 3600 AND $d < 86400){
		$c = floor($d/3600).' h';
	}else { 
		$c = $j.' '.$mo.', '.$h.':'.$i; 
	}
		return $c;		
	}

	function aDate($b){
		$c = '';$a = date_create($b); $y = date_format($a, 'Y');$m = date_format($a, 'm');$mo = date_format($a, 'M');$j = date_format($a, 'd');$h = date_format($a, 'H');$i = date_format($a, 'i');			
		$c = $j.' '.$mo.' '.$y.', '.$h.':'.$i; 
		return $c;		
	}
	function aDateU($b){
		$c = '';$a = date_create($b); $y = date_format($a, 'Y');$m = date_format($a, 'm');$mo = date_format($a, 'M');$j = date_format($a, 'd');$h = date_format($a, 'H');$i = date_format($a, 'i');			
		$c = $j.' '.$mo.' '.$y; 
		return $c;		
	}
	function aTimeU($b){
		$c = '';$a = date_create($b); $y = date_format($a, 'Y');$m = date_format($a, 'm');$mo = date_format($a, 'M');$j = date_format($a, 'd');$h = date_format($a, 'H');$i = date_format($a, 'i');			
		$c = $h.':'.$i; 
		return $c;		
	}


	
?>