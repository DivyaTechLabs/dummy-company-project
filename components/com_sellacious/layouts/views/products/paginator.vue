<div v-if="total > limit" class="ctech-text-center text-center">

	<div class="pagination-footer ctech-row">
		<div class="ctech-col-12 ctech-col-sm-12 center-xs">
			<div class="ctech-pagination sell-pagination">

				<ul class="pagination mb-4 pagination-list">
					<li v-if="pages.start" class="pagination-start page-item" :class="{active: page === pages.start}">
						<a href="#" rel="nofollow" class="pagenav" @click.prevent="navPage(pages.start)" :class="{disabled: page === pages.start}">Start</a>
					</li>

					<li v-if="pages.prev" class="pagination-prev page-item" :class="{active: page === pages.prev}">
						<a href="#" rel="nofollow" class="pagenav" @click.prevent="navPage(pages.prev)">Prev</a>
					</li>

					<li class="page-item" v-if="pages.pages" v-for="index in pages.pages" :key="index" :class="{active: page === +index}">
						<a href="#" rel="nofollow" class="pagenav" @click.prevent="navPage(+index)" :class="{disabled: page === +index}">{{ index }}</a>
					</li>

					<li v-if="pages.next" class="pagination-next page-item" :class="{active: page === pages.next}">
						<a href="#" rel="nofollow" class="pagenav" @click.prevent="navPage(pages.next)">Next</a>
					</li>

					<li v-if="pages.last" class="pagination-end page-item" :class="{active: page === pages.last}">
						<a href="#" rel="nofollow" class="pagenav" @click.prevent="navPage(pages.last)" :class="{disabled: page === pages.last}">End</a>
					</li>
				</ul>

			</div>
		</div>
	</div>

	Page {{ page }} of {{ pages.N }}

</div>
