<script>
	export let chars = [];
</script>

<div class="ctech-btn-toolbar ctech-float-left">
	<div class="ctech-btn-group ctech-btn-group-sm">

		{#each chars as char (char)}
			<a href="#section-{char}" class="ctech-btn ctech-btn-primary mfr-alphabet-link">{char}</a>
		{/each}

	</div>
</div>

<style>
	.mfr-alphabet-link, .mfr-alphabet-link:hover {
		background-color: transparent !important;
		border: none !important;
		color: #0e1e36 !important;
		padding: 8px;
		font-weight: bold;
	}

	.mfr-alphabet-link:hover {
		color: #ef0348 !important;
	}
	.mfr-alphabet-link:first-child {
		padding-left: 0;
	}
</style>
