<div class="category-banner" v-if="typeof opts.banner === 'object'" data-rollover="container">
	<div class="cat-banner bgrollover" :data-rollover="JSON.stringify(opts.banner.banners)" :style="{'background-image': `url('${opts.banner.primary}')`, ...opts.banner.style}">
		<div class="title-wrap">
			<h1>{{ opts.banner.category_title }}</h1>
		</div>
	</div>
</div>
