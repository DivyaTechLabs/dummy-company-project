<div v-if="total > visible" class="ctech-text-center text-center paginator-autoscroll">

	<div>
		Showing {{ visible }} of {{ total }}
		<br>
		<i v-if="loading" class="fa fa-2x fa-chevron-down"></i>
		<i v-else class="fa fa-2x fa-spinner fa-spin"></i>
	</div>

</div>
