<script>
	import {onMount} from 'svelte';
	import Stores from "./components/Stores.svelte";
	import dataset from './datasets/dataset.js';
	import Skeleton from "../commons/component/Skeleton.svelte";

	let isLoading = true;

	onMount(() => dataset.subscribe(data => isLoading = data === null));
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
		{#if $dataset === undefined}
			<div>
				<p class="ctech-alert ctech-alert-danger">
					Unable to fetch distributors, please try again.</p>
			</div>
		{:else}
			<Stores/>
		{/if}
	{/if}
</div>
