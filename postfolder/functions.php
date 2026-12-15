<?php 
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

		

	$shrinkClass = '';
	if (isset($_COOKIE['shrinkToggle'])) {
		$shrinkClass = 'shrink-active';
	}

	function afDate($b){
	$c = '';$a = date_create($b); $y = date_format($a, 'Y');$m = date_format($a, 'm');$mo = date_format($a, 'M');$j = date_format($a, 'd');$h = date_format($a, 'H');$i = date_format($a, 'i');			
	$s = date_format($a,'s');$at =  time() - 0;$ht =  mktime($h,$i,$s,$m,$j,$y);$d = $at - $ht;
	if($d > 0 AND $d < 59) $c = ' '._Fewsecondsago;
	else if($d >59 AND $d < 3600){
		$c = ''.floor($d/60).' mins '._ago;
	}else if($d > 3600 AND $d < 86400){
		$c = floor($d/3600).' h';
	}else { 
		$c = $j.' '.$mo.', '.$h.':'.$i; 
	}
		return $c;		
	}
	function nMin($b){
		$c = '';$a = date_create($b); $y = date_format($a, 'Y');$m = date_format($a, 'm');$mo = date_format($a, 'M');$j = date_format($a, 'd');$h = date_format($a, 'H');$i = date_format($a, 'i');			
		$s = date_format($a,'s');$at =  time() - 0;$ht =  mktime($h,$i,$s,$m,$j,$y);$d = $at - $ht;
		$c = ''.floor($d/60);
		return $c;
	}
	function aaDate($b){
		$c = '';$a = date_create($b); $y = date_format($a, 'Y');$m = date_format($a, 'm');$mo = date_format($a, 'M');$j = date_format($a, 'd');$h = date_format($a, 'H');$i = date_format($a, 'i');			
		$c = $j.'-'.$m.'-'.$y.' '.$h.':'.$i; 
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
	function after ($target, $inthat)
    {
        if (!is_bool(strpos($inthat, $target)))
        return substr($inthat, strpos($inthat,$target)+strlen($target));
    };

    function after_last ($target, $inthat)
    {
        if (!is_bool(strrevpos($inthat, $target)))
        return substr($inthat, strrevpos($inthat, $target)+strlen($target));
    };

    function before ($target, $inthat)
    {
        return substr($inthat, 0, strpos($inthat, $target));
    };

    function before_last ($target, $inthat)
    {
        return substr($inthat, 0, strrevpos($inthat, $target));
    };

    function between ($target, $that, $inthat)
    {
        return before ($that, after($target, $inthat));
    };

    function between_last ($target, $that, $inthat)
    {
     return after_last($target, before_last($that, $inthat));
    };

	// use strrevpos function in case your php version does not include it
	function strrevpos($instr, $needle)
	{
	    $rev_pos = strpos (strrev($instr), strrev($needle));
	    if ($rev_pos===false) return false;
	    else return strlen($instr) - $rev_pos - strlen($needle);
	};
	function slugify ($string) {
	    $string = mb_convert_encoding($string, 'UTF-8', 'ISO-8859-1');;
	    $string = iconv('UTF-8', 'ASCII//TRANSLIT', $string);   
	    $string = preg_replace('/[^a-z0-9- ]/i', '', $string);
	    $string = str_replace(' ', '', $string);
	    $string = trim($string, '-');
	    $string = strtolower($string);

	    if (empty($string)) {
	        return 'n-a';
	    }

	    return $string;
	}

	$paginators = [20, 50, 100, 200];

	$channels = [
		'supdate' => 'Single update',
		'stockloading' => 'Stock loading',
		'mimport' => 'Max import',
		'mupdate' => 'Max update',
		'saddition' => 'Single addition',
		'sdelete' => 'Product deletion'
	];

	function logActivity($pdo, $user, $details, $section = "General", $module = 'General', $itemId = null)
	{
	    if (!isset($user)){
	    	exit();
	    }

	    $sql = "INSERT INTO action_logs 
	            (user_id, details, section, module, ip, item_id, created_at)
	            VALUES 
	            (:user_id, :details, :section, :module, :ip, :item_id, NOW())";

	    $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':user_id'    => $user,
            ':details'    => $details,
            ':section'    => $section,
            ':module'     => $module,
            ':ip'         => $_SERVER['REMOTE_ADDR'],
            ':item_id'    => $itemId
        ]);

	    
	}
	

	
	
?>
