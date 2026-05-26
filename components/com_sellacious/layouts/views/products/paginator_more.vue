<div v-if="total > visible" class="ctech-text-center text-center">

	<div class="pagination-footer ctech-row">
		<div class="ctech-col-12 ctech-col-sm-12 center-xs">
			<button type="button" v-if="loading" class="ctech-btn ctech-btn-primary ctech-btn-md">
				<i class="fa fa-spin fa-spinner"></i> {{ 'COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON_LOADING' | t }}</button>
			<button type="button" v-else class="ctech-btn ctech-btn-primary ctech-btn-md" @click="load">
				<i class="fa fa-arrow-down"></i> {{ 'COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON' | t }}</button>
		</div>
	</div>

	Showing {{ visible }} of {{ total }}

</div>
