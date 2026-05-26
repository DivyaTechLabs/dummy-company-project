<script>
	import Manufacturer from "./Manufacturer.svelte";

	export let char = '#';
	export let manufacturers = [];
	export let options = {};

	$: hide = manufacturers.every(mfr => mfr.match === false)
</script>



<h2 id="section-{char}" class="mfr-char" class:ctech-d-none={hide}>{char}</h2>

<div class="ctech-row">

	{#each manufacturers as manufacturer}
		<Manufacturer {manufacturer} {options}/>
	{/each}

</div>

<div class="ctech-clearfix"></div>
