<script>
	export let width = '90%';
	export let height = '18px';
</script>

<div style="width: {width}; height: {height}" class="skeleton-placeholder"></div>

<style>
	.skeleton-placeholder {
		background-color: #f0f0f0;
		margin-bottom: 10px;
		display: block;
		background: rgba(130, 130, 130, 0.2);
		background: linear-gradient(to right, rgba(130, 130, 130, 0.2) 8%, rgba(130, 130, 130, 0.3) 18%, rgba(130, 130, 130, 0.2) 33%);
		background-size: 800px 100px;
		animation: wave-lines 2s infinite ease-out;
	}

	@keyframes wave-lines {
		0% {
			background-position: -468px 0;
		}
		100% {
			background-position: 468px 0;
		}
	}
	@keyframes wave-squares {
		0% {
			background-position: -468px 0;
		}
		100% {
			background-position: 468px 0;
		}
	}
</style>
