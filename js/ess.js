	$('.dropup').click(function(){
		var dropup = $(this)
		var submenu = dropup.parent().children('.navdopdown')
		
		if(submenu.css('display') == 'block'){
			submenu.slideUp(100)
		}else{
			submenu.slideDown(100)
		}
	})

	var ss = function(text){
		console.log(text)
	}
	var aa = function(text){
		alert(text)
	}
	var fadeIn = function(elem){
		elem.animate({
			top:'70px',
			opacity:'1'
		},300,'linear')
	}
	var fadeOut = function(elem){
		elem.animate({
			top:'-56px',
			opacity:'0'
		},300,'linear')
	}
	
	var notify = function(type, mess,func = function(){}){
		$(s).text(2)
		$(notifMes).text(mess)
		$(notifPanel).attr('class',type)
		fadeIn($(notifPanel))
		var fOTimeout = setTimeout(function(){
			fadeOut($(notifPanel))
			func()
			// clearInterval(cMInterval);
		},2010)
		// var cMInterval = setInterval(function(){
		// 	$(s).text(parseInt($(s).text()) -1)
		// },1000)
		$(notifClose).click(function(){ 
			clearTimeout(fOTimeout)
			fadeOut($(notifPanel))
			// clearInterval(cMInterval);
		})
		
	}

	var cleanForm = function(form){
		form.children('input[type=text]').val('')
		form.children('textarea').val('')
		form.children('input[type=password]').val('')
		form.children('input[type=tel]').val('')
		form.children('input[type=email]').val('')
		form.children('select').val('0')
		form.children('#fileBox').children('input[type=file]').val('')
	}

	var lShow = function(){
		$(loaderDiv).css('display','flex')
	}
	var lHide = function(){
		$(loaderDiv).hide()
	}

	var starAp = function(n,elem){
		for(var i = 0; i<n; i++){
			elem.append("<i class='fa fa-star'></i>")
		}
		return elem;
	}
	
	var rH = function(a){
			if(a < 10) return '0'+a;
			else return a;
		}

	var afDate = function(a){
		
		var monthLetter = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
		if(a !== null){
			var b = new Date(a.replace(/-/g, "/"))
			var nSec = (Date.now()/1000) - (b.getTime()/1000)
			if(nSec < 59) return ' Few seconds ago';
			else if(nSec > 59 && nSec < 3600) return Math.floor(nSec/60)+' mins ago';
			else if(nSec > 3600 && nSec < 86400) return Math.floor(nSec/3600)+' h '+Math.floor((nSec%3600)/60)+'mins ago';
			else return rH(b.getDate())+' '+ monthLetter[b.getMonth()]+', '+rH(b.getHours())+':'+rH(b.getMinutes());
		}else{
			return '';
		}
		
	}
	var aDate = function(a){
		if(a !== null){
			var monthLetter = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
			var b =   new Date(a.replace(/-/g, "/"))
			return rH(b.getDate())+' '+ monthLetter[b.getMonth()]+' '+b.getFullYear()+', '+rH(b.getHours())+':'+rH(b.getMinutes());
		}else{
			return '';
		}
	}
	var aDateU = function(a){
		var rH = function(a){
			if(a < 10) return '0'+a;
			else return a;
		}
	
		var monthLetter = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
		var b = new Date(a.replace(/-/g, "/"))
		return rH(b.getDate())+' '+ monthLetter[b.getMonth()]+', '+b.getFullYear();
	}
	var aDateUu = function(a){
	
		var monthLetter = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
		var b = new Date(a.replace(/-/g, "/"))
		return rH(b.getDate())+'/'+ rH(b.getMonth())+'/'+b.getFullYear();
	}
	
	var aTimeU = function(a){
		var rH = function(a){
			if(a < 10) return '0'+a;
			else return a;
		}
		a = 'January 31 1980 '+a
		var b = new Date(a.replace(/-/g, "/"))
		return rH(b.getHours())+':'+rH(b.getMinutes());
	}
	var aTimeUu = function(a){
		
		var b = new Date(a.replace(/-/g, "/"))
		return rH(b.getHours())+':'+rH(b.getMinutes())+':'+rH(b.getSeconds());
	}

	var aToday = function(a){	
		if(a !== null){
			var b = new Date(a)
			return b.getFullYear()+'-'+rH(b.getMonth()+1)+'-'+rH(b.getDate());
		}else{
			return '';
		}
		
	}


	$('nav a').each(function(){
	if($(this).attr('href')==$('#file').text()) $(this).attr('id','actif');
	else if($(this).attr('href')==$('#file').text() && $('#loog').css('display')=='none') $(this).attr('id','actif');
	});


	
	var shrinkVar = readCookie('shrinkToggle')

	$('#shrinkToggle').click(function(){
		
		if($('nav').css('width') == '50px'){
			eraseCookie('shrinkToggle')
			$('nav a span').css('display','inline');
			$('nav').css({
				width:'200px',
				'text-align': 'unset'
			})
			$('#hIndex span').css('width','unset');
			$('section').css('margin-left',"200px")
			
			shrinkVar = null
		}else{
			createCookie('shrinkToggle','yes',365)
			
			$('nav a  span').css('display','none');
			$('nav').css({
				width:'50px',
				'text-align': 'center'
			})
			$('#hIndex span').css('width','0px');
			$('section').css('margin-left',"50px")
			shrinkVar = 'yes'
		}
		ss(shrinkVar)
	})

	// var nav  = $('nav');
    // $('nav')
    // .mouseenter(function(){
    // 	if(shrinkVar){
    // 		$('nav a span span').css('display','inline');
	// 		$('nav').css({
	// 			width:'180px',
	// 			'text-align': 'unset'
	// 		})
	// 		$('section').css('margin-left',"190px")
    // 	}
    	
    // })
    // .mouseleave(function(){
    // 	if(shrinkVar){
    // 		$('nav a span span').css('display','none');
	// 		$('nav').css({
	// 			width:'50px',
	// 			'text-align': 'center'
	// 		})
	// 		$('section').css('margin-left',"60px")
    // 	}
    // })

    