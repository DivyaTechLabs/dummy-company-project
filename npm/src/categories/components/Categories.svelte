<script>
	import store from "../stores/store.js";
	import organise from "../utilities/organise.js";
	import filter from "../utilities/filter.js";
	import CategorySet from "./CategorySet.svelte";
	import Nav from "./Nav.svelte";

	let sets = [], chars = [], options = {}
	let keyword = ''
	let filtered

	store.subscribe(s => {
		if (s === null) {
			sets = [];
			chars = [];
			options = {};
		} else {
			sets = organise(s.items);
			chars = Object.keys(sets);
			options = s.options || {};
			window.Joomla.Text.load(s.strings);
		}
	})

	$: filtered = filter(sets, keyword)

	let heading = window.Joomla.Text._('COM_SELLACIOUS_CATEGORIES_VIEW_DEFAULT_TITLE');
</script>

{#if heading}
	<h1 style="margin-bottom: 35px">{ heading }</h1>
{/if}

<Nav {chars}></Nav>

<div class="categories-search">
	<input type="text" id="categories-search-input" placeholder="Search…" bind:value={keyword}>
</div>

<div class="ctech-clearfix"></div>

{#each chars as char (char)}
	<CategorySet {char} categories={filtered[char]} {options}/>
{/each}

<style lang="less">
	.categories-search {
		float: right;
		width: 100%;
		max-width: 320px;

		input {
			padding-left: 5px;
			border: 1px solid #0b5ed7;
			border-radius: 4px;
		}
	}
</style>
