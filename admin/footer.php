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
<script type="text/javascript" src='../js/ess.<?= filemtime('../js/ess.js');?>.js'></script>
<script type="text/javascript" src='../lang/<?= $ldata ?>.js'></script>
<script src="../js/chosen.jquery.min.js" type="text/javascript"></script>
<script type="text/javascript">
	
	$(document).ready(function(){
		$('.chosen').chosen()

		$('.cmodaltrigger').click(function () {
			var elementid = $(this).attr('data-element')
			$('#'+elementid+'').slideDown(150)
		})

		$('.cclose').click(function () {
			
			$(this).parent().parent().slideUp(150)
		})

		$('.cmodal').click(function () {
			if (event.target.className == 'cmodal') {
				$(this).slideUp(150)
			}
		})

		$('.cmodal-cancel').click(function () {
			$(this).closest('.cmodal').slideUp(150)
		})
	})
		
</script>