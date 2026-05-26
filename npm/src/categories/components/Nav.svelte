<script>
	export let chars = [];
</script>

<div class="alphabet-bar ctech-float-left">
	<div class="ctech-btn-toolbar">
		<div class="ctech-btn-group ctech-btn-group-sm">

			{#each chars as char (char)}
				<a href="#section-{char}">
					<button class="btn category-alphabet-btn"><span
							class="ctech-text-primary"><b>{char}</b></span>
					</button>
				</a>
			{/each}

		</div>
	</div>
</div>
