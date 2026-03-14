<footer>



<div id='notifPanel' class='normal'>
	<div>
		<span id='notifMes'>Bonjour</span> 
		<span id='notifClose'>&times;</span>
	</div>
	<span id='closeMes'>This will close in <span id='s'>2</span>s <i class='fa fa-spinner fa-spin'></i></span>
</div>
</footer>
	<script type="text/javascript" src='../js/jq.js'></script>
	<script type="text/javascript" src='../js/cookie.js'></script>
	<script type="text/javascript" src='../lang/<?= $ldata ?>.js'></script>
	<script>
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
		
		var notify = function(type, mess,func){
			$(s).text(2)
			$(notifMes).text(mess)
			$(notifPanel).attr('class',type)
			fadeIn($(notifPanel))
			var fOTimeout = setTimeout(function(){
				fadeOut($(notifPanel))
				clearInterval(cMInterval);
			},2010)
			var cMInterval = setInterval(function(){
				$(s).text(parseInt($(s).text()) -1)
			},1000)
			$(notifClose).click(function(){ 
				clearTimeout(fOTimeout)
				fadeOut($(notifPanel))
				clearInterval(cMInterval);
			})
			
		}
		var afDate = function(a){
			var rH = function(a){
	        	if(a < 10) return '0'+a;
	        	else return a;
        	}
       
			var monthLetter = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
			var b = new Date(a.replace(/-/g, "/"))
			var nSec = (Date.now()/1000) - (b.getTime()/1000)
			if(nSec < 59) return ' Few seconds';
			else if(nSec > 59 && nSec < 3600) return Math.floor(nSec/60)+' mins';
			else if(nSec > 3600 && nSec < 86400) return Math.floor(nSec/3600)+' h';
			else return rH(b.getDate())+' '+ monthLetter[b.getMonth()]+', '+rH(b.getHours())+':'+rH(b.getMinutes());
		}


		$('#sugFormDivBut,#sugFormDiv h3 i, #sAMSuh').click(function(){
			if($(sugFormDiv).css('right') != '0px') $(sugFormDiv).css('left','calc(100% - 400px)')
			else $(sugFormDiv).css('left','100%')
		})

		
        $('.fHeader span').click(function(e){
			var i = $(this).index();
			var parent = $(this).parent('.fHeader').parent('.fEncl');
			var fContent = parent.children('.fContent');
			var fHeader = parent.children('.fHeader');
			fHeader.children('span').attr('class','')
			$(this).attr('class','fHeaderActive')
			
			fContent.children('.fContentChild').hide()
			fContent.children('.fContentChild:eq('+i+')').show()
		})

		$('nav a').each(function(){
        if($(this).attr('href')==$('#file').text()) $(this).attr('id','actif');
        else if($(this).attr('href')==$('#file').text() && $('#loog').css('display')=='none') $(this).attr('id','actif');
		});

		
	</script>