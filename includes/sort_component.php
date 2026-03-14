<?php

function sort_render($headername,$attribute,$currentsort, $currentdirection) {
	$newdirection = 'asc';
	$sorticon = 'arrow-down-up';
	if($currentsort == $attribute){
		if($currentdirection == 'asc') {
			$newdirection = 'desc';
			$sorticon = 'sort-down';
		}else{
			$sorticon = 'sort-down-alt';
		}
	}
	$newsort = $attribute;
	
	
	$newGet = $_GET;
	unset($newGet['sort']);
	unset($newGet['sdirection']);
	$href = http_build_query($newGet); 
 	$href = $href."&sort=$newsort&sdirection=$newdirection";
 	$link = basename($_SERVER['PHP_SELF'])."?".$href;

 	return " <a class='sort-comp-a' href='$link'><span>$headername</span> <i class='bi bi-$sorticon' ?></i></a>";
}

