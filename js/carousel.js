	var i = 0;
	var carousel = function(b,c){
		var c = c || 'normal';
		
		if($('#carousel p:eq('+i+')').html() == $('#carousel p:last').html()){
			$('#carousel p:last .p11').fadeOut(c, function(){
				$('#carousel p:last').animate({
					right:'+=100%',
				},b)

			$('#carousel p:first').animate({
					right:'+=100%',
				},b, function(){ $('#carousel p:first .p11').fadeIn(c, function(){$('#carousel p:not(#carousel p:first)').css('right','-100%'); } )})

			i=0;
			})
		}else if($('#carousel p:eq('+i+')').html() == $('#carousel p:first').html()){
			
			$('#carousel p:first .p11').fadeOut(c, function(){
			$('#carousel p:first').animate({
					right:'+=100%',
				},b, function(){ $('#carousel p:first').css('right','-100%') })

			$('#carousel p:eq(1)').animate({
					right:'+=100%',
				},b, function(){ $('#carousel p:eq(1) .p11').fadeIn(c)})
				i++;
			})
		}else{
			
			$('#carousel .p11:eq('+i+')').fadeOut(c, function(){
				$('#carousel p:eq('+i+')').animate({
					right:'+=100%',
				},b)

				$('#carousel p:eq('+(i+1)+')').animate({
					right:'+=100%',
				},b,function(){ 
						$('#carousel .p11:eq('+(i)+')').fadeIn(c);
					})
				i++;
			})
							
			
		}
	}
	
	var carouselAuto = function(speed, interval, p11Speed){
		var set = setInterval(function(){
			carousel(speed,p11Speed)
		},interval)
		var stopBut = $('#stopBut');
		var playBut = $('#playBut')
		var p11Speed = p11Speed || 'normal';

		stopBut.click(function(e){
			$('#carousel p:animated').stop(true,true)
			clearInterval(set);
				playBut.css('display','block')	
				stopBut.css('display','none')	
		})
		playBut.click(function(e){
			$('#carousel p:animated').stop(true)
			stopBut.css('display','block')		
			playBut.css('display','none')
			set = setInterval(function(){carousel(speed,p11Speed)},interval)		
		})

		$(next).click(function(){
			$('#carousel p:animated').stop(true)
			clearInterval(set)
			if($('#carousel p:eq('+i+')').html() == $('#carousel p:last').html()){

			$('#carousel p:last .p11').fadeOut(p11Speed, function(){
				$('#carousel p:last').animate({
					right:'+=100%',
				},speed)

			$('#carousel p:first').animate({
					right:'+=100%',
				},speed, function(){ $('#carousel p:first .p11').fadeIn(p11Speed, function(){$('#carousel p:not(#carousel p:first)').css('right','-100%'); set = setInterval(function(){carousel(speed,p11Speed)},interval)} )})

			i=0;
			})
			
		}else{

			$('#carousel .p11:eq('+i+')').fadeOut(p11Speed, function(){
				$('#carousel p:eq('+i+')').animate({
					right:'+=100%',
				},speed)

				$('#carousel p:eq('+(i+1)+')').animate({
					right:'+=100%',
				},speed,function(){ 
						$('#carousel .p11:eq('+(i)+')').fadeIn(p11Speed,function(){set = setInterval(function(){carousel(speed,p11Speed)},interval)	});
					})
				i++;
			})
			
			
		}
				
		})

		$(prev).click(function(){
			$('#carousel p:animated').stop(true)
			clearInterval(set)
		if(i==1){
			$('#carousel p:first').css('right','100%')

			$('#carousel .p11:eq(1)').fadeOut(p11Speed, function(){
				$('#carousel p:eq(1)').animate({
					right:'-=100%',
				},speed)

				$('#carousel p:first').animate({
					right:'-=100%',
				},speed,function(){ 
						$('#carousel .p11:first').fadeIn(p11Speed,function(){set = setInterval(function(){carousel(speed,p11Speed)},interval)});
					})
				i = 0;
			})

			
		}else if(i == 0){
			$('#carousel p:last').css('right','100%');
			$('#carousel .p11:first').fadeOut(p11Speed, function(){
				$('#carousel p:first').animate({
					right:'-=100%',
				},speed)

				$('#carousel p:last').animate({
					right:'-=100%',
				},speed,function(){ 
						$('#carousel .p11:last').fadeIn(p11Speed,function(){set = setInterval(function(){carousel(speed,p11Speed)},interval)});
					})
				i = ($('#carousel p').length - 1);
			})

		}else{
			$('#carousel .p11:eq('+i+')').fadeOut(p11Speed, function(){
				$('#carousel p:eq('+i+')').animate({
					right:'-=100%',
				},speed)

				$('#carousel p:eq('+(i-1)+')').animate({
					right:'-=100%',
				},speed,function(){ 
						$('#carousel .p11:eq('+(i)+')').fadeIn(p11Speed,function(){set = setInterval(function(){carousel(speed,p11Speed)},interval)	});
					})
				i--;
			})

		}
	})
	}
	carouselAuto('slow',5000,200);

	


