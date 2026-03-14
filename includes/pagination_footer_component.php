<div style="display: flex; justify-content: space-between;align-items: center;" class="<?= (!$row_total["total"]) ? 'd-none' :'' ?>">
			
	<div>
		Showing <?= (($page - 1) * $paginate) + 1 ?> 
		to <?= ($row_total["total"] > ($page * $paginate)) ?  ($page * $paginate) : $row_total["total"] ?> 
		of <?= $row_total["total"] ?> entr<?= ($row_total["total"] > 1 ) ? 'ies':'y' ?>
	</div>
	
	
	<div id='paginatetionDiv' class="my-3">
		<?php 

			$params = $_GET;
			$basename = basename($_SERVER['PHP_SELF'])."?";

			if($page > 1 ) {
				$params['page'] = $page-1;
				$query_string = http_build_query($params);
				echo "<a href='$basename".$query_string."'>Prev</a>";
			}

			?>	

			<input 
				class="paginationpageinput" 
				required 
				type="number" 
				value="<?= $page ?>" 
				min="1"
				style="width: 50px;padding: 4px;text-align: center;">
			<?php
			
			if($page < $total_pages) {
				$params['page'] = $page+1;
				$query_string = http_build_query($params);

				echo "<a href='$basename".$query_string."'>Next</a>";
			}
		?>
	</div>

	<script>
		var thisinput = document.querySelector('.paginationpageinput')

		thisinput.addEventListener('keypress',function(e){
			if(e.key === 'Enter'){
				var page = e.target.value

				if(page > 0){
					var url = new URL(window.location.href)
					url.searchParams.set('page',page)
					window.location.href = url
				}
			}
		})
	</script>
</div>