<script>
	import ChildCategory from "./ChildCategory.svelte";

	export let category = undefined
	export let options = {}

	const show_link = options['remove_link'] === 'no';
	const show_count = options['show_count'] === 'all';

	$: item_count = +category['item_count']
	$: children = category['children']
</script>

<div class="ctech-card category-nested-group" class:ctech-d-none={category.match === false}>
	{#if show_link || !children.length}
		<a class="category-heading" href={category.url}>
			<b>{category.title.toUpperCase()}</b>
			{#if show_count && item_count > 0}
				<span class="ctech-text-light">({item_count})</span>
			{/if}
		</a>
	{:else}
		<b>{category.title.toUpperCase()}</b>
		{#if show_count && item_count > 0}
			<span class="ctech-text-light">({item_count})</span>
		{/if}
	{/if}

	{#each children as child (child.id)}
		<ChildCategory category={child} {options}/>
	{/each}
</div>
