<script>
	import {onMount} from 'svelte';
	import Manufacturers from "./components/Manufacturers.svelte";
	import store from './stores/store.js';
	import Skeleton from "../commons/component/Skeleton.svelte";

	let isLoading = true;

	onMount(() => store.subscribe(data => isLoading = data === null));
</script>

<div class="categories">
	{#if isLoading}
		<div>
			<Skeleton height="10px" width="40px"/>
			<br>
			<br>
			<Skeleton height="30px" width="40px"/>
			<br>
			<Skeleton height="20px" width="60%"/>
			<Skeleton height="50px" width="100%"/>
			<Skeleton height="40px" width="80%"/>
			<br>
			<Skeleton height="30px" width="60%"/>
			<Skeleton height="50px" width="100%"/>
			<Skeleton height="40px" width="80%"/>
			<br>
			<Skeleton height="30px" width="60%"/>
			<Skeleton height="50px" width="100%"/>
			<Skeleton height="40px" width="80%"/>
			<br>
			<Skeleton height="30px" width="60%"/>
			<Skeleton height="40px" width="100%"/>
			<Skeleton height="50px" width="80%"/>
		</div>
	{:else}
		{#if $store === undefined}
			<div>
				<p class="ctech-alert ctech-alert-danger">
					Unable to fetch manufacturers, please try again.</p>
			</div>
		{:else}
			<Manufacturers/>
		{/if}
	{/if}
</div>
