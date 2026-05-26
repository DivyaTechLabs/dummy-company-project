<script>
	export let store = undefined
	export let options = {}

	const show_count = options['show_count'];

	$: item_count = +store['product_count']
</script>

<div class="ctech-col-6" class:ctech-d-none={store.match === false}>
	<a class="store-name" href={store.url}>
		{store.title}

		{#if show_count && item_count > 0}
			<span class="ctech-text-light">({item_count})</span>
		{/if}
	</a>
</div>
