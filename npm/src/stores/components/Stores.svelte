<script>
	import dataset from "../datasets/dataset.js";
	import organise from "../utilities/organise.js";
	import filter from "../utilities/filter.js";
	import StoreSet from "./StoreSet.svelte";
	import Nav from "./Nav.svelte";

	let items = [], chars = [], options = {}
	let keyword = ''
	let filtered

	dataset.subscribe(s => {
		if (s === null) {
			items = [];
			chars = [];
			options = {};
		} else {
			items = organise(s.items);
			chars = Object.keys(items);
			options = s.options || {};
			window.Joomla.Text.load(s.strings);
		}
	})

	$: filtered = filter(items, keyword)
</script>

<Nav {chars}></Nav>

<div class="stores-search">
	<input type="text" id="stores-search-input" placeholder="Search…" bind:value={keyword}>
</div>

<div class="ctech-clearfix"></div>

{#each chars as char (char)}
	<StoreSet {char} stores={filtered[char]} {options}/>
{/each}

<style lang="less">
	.stores-search {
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
