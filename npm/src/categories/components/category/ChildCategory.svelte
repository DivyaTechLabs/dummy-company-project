<script>
	export let category = undefined
	export let options = {}

	const link_flag = options['remove_link'];
	const count_flag = options['show_count'];

	let show_link, show_count;

	$: item_count = +category['item_count']
	$: children = category['children']

	if (+category['children'].length > 0) {
		show_link = link_flag !== 'all_parents'
		show_count = count_flag === 'all' || count_flag === 'all_children'
	} else {
		show_link = true
		show_count = count_flag !== 'no'
	}
</script>

<div class="child-category" class:ctech-d-none={category.match === false}>
	<div class="child-level" style="--level: {category.level - 1}">
		{#if show_link}
			<a class="category-title" href={category.url}>
				<span class="gi">|—</span>
				{category.title}
				{#if show_count && item_count > 0}
					<span class="ctech-text-light">({item_count})</span>
				{/if}
			</a>
		{:else}
			<span class="gi">|—</span>
			{category.title}
			{#if show_count && item_count > 0}
				<span class="ctech-text-light">({item_count})</span>
			{/if}
		{/if}
	</div>

	{#each children as child (child.id)}
		<svelte:self category={child} {options}/>
	{/each}
</div>

<style>
	.child-level {
		padding-left: calc(14px * var(--level));
		margin-left: calc(5px * var(--level));
	}
</style>
