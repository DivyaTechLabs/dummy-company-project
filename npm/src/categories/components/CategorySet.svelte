<script>
	import TopCategory from "./category/TopCategory.svelte";

	export let char = '#';
	export let categories = [];
	export let options = {};

	$: hide = categories.every(category => category.match === false)
</script>

<div id="section-{char}" class="category-char" class:ctech-d-none={hide}>{char}</div>

<div class="ctech-card-columns" class:ctech-d-none={hide}>

	{#each categories as category}
		<TopCategory {category} {options}/>
	{/each}

</div>

<div class="ctech-clearfix"></div>

<style>
	.category-char {
		margin-top: 30px;
	}
</style>
