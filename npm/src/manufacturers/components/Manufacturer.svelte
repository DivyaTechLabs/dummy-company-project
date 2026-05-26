<script>
	export let manufacturer = undefined
	export let options = {}

	const show_count = options['show_count'];

	$: item_count = +manufacturer['product_count_total']
</script>

<div class="ctech-col-6" class:ctech-d-none={manufacturer.match === false}>
	<a class:featured="{+manufacturer.is_featured}" class="mfr-name" href={manufacturer.url}>
		{manufacturer.title}

		{#if show_count && item_count > 0}
			<span class="ctech-text-light">({item_count})</span>
		{/if}
	</a>
</div>

<style>
	.mfr-name.featured {
		font-weight: 700;
	}
</style>
