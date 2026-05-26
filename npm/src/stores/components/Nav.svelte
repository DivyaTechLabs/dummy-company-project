<script>
	export let chars = [];
</script>

<div class="ctech-btn-toolbar ctech-float-left">
	<div class="ctech-btn-group ctech-btn-group-sm">

		{#each chars as char (char)}
			<a href="#section-{char}" class="ctech-btn ctech-btn-primary store-alphabet-link">{char}</a>
		{/each}

	</div>
</div>

<style>
	.store-alphabet-link, .store-alphabet-link:hover {
		background-color: transparent !important;
		border: none !important;
		color: #0e1e36 !important;
		font-weight: bold;
	}

	.store-alphabet-link:hover {
		color: #ef0348 !important;
	}
	.store-alphabet-link:first-child {
		padding-left: 0;
	}
</style>
