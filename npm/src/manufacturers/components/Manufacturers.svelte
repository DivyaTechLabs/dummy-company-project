<script>
	import store from "../stores/store.js";
	import organise from "../utilities/organise.js";
	import filter from "../utilities/filter.js";
	import ManufacturerSet from "./ManufacturerSet.svelte";
	import Nav from "./Nav.svelte";

	let items = [], chars = [], options = {}
	let keyword = ''
	let filtered

	store.subscribe(s => {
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

<div class="manufacturers-search">
	<input type="text" id="manufacturers-search-input" placeholder="Search…" bind:value={keyword}>
</div>

<div class="ctech-clearfix"></div>

{#each chars as char (char)}
	<ManufacturerSet {char} manufacturers={filtered[char]} {options}/>
{/each}

<style lang="less">
	.manufacturers-search {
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
