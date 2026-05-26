<script>
	import Store from "./Store.svelte";

	export let char = '#';
	export let stores = [];
	export let options = {};

	$: hide = stores.every(store => store.match === false)
</script>

<h2 id="section-{char}" class="store-char" class:ctech-d-none={hide}>{char}</h2>

<div class="ctech-row">

	{#each stores as store}
		<Store {store} {options}/>
	{/each}

</div>

<div class="ctech-clearfix"></div>
