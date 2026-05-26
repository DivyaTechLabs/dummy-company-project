<div v-if="!(params.login_to_see_price == 1 && user.guest == 1) && params.disable_checkout == 0">
	<template v-if="product.stock_capacity >= Math.max(1, product.quantity_min) || product.disable_stock == 1">
		<button type="button" v-if="params.buynow_pages.indexOf('products') >= 0 && mod_params.displaybuynowbtn === '1'" class="ctech-btn btn-add-cart gtag-buynow buy hasTooltip" :class="variant != undefined ? `ctech-btn-${variant}` : `ctech-btn-primary`" data-placement="top"
				:title="t('COM_SELLACIOUS_PRODUCTS_BUY_NOW')" @click="addToCart(true)">
			<i class="fa fa-bolt" aria-hidden="true" v-if="show_icon !== false"></i> <span class="product-button-text ctech-text-secondary" v-if="label !== false">{{ 'COM_SELLACIOUS_PRODUCTS_BUY_NOW' | t }}</span>
		</button>
	</template>
	<template v-else-if="product.stock_capacity > 0">
		<button v-if="show_nostock !== false && (!params.context.includes('wishlist'))" class="ctech-btn lbl-no-stock ctech-btn-default hasTooltip" disabled :title="t('COM_SELLACIOUS_PRODUCTS_NOT_ENOUGH_STOCK')">
			<i class="fa fa-exclamation-circle"></i><span>{{ 'COM_SELLACIOUS_PRODUCTS_NOT_ENOUGH_STOCK' | t }}</span>
		</button>
	</template>
	<template v-else>
		<button v-if="show_nostock !== false && (!params.context.includes('wishlist'))" class="ctech-btn lbl-no-stock ctech-btn-default hasTooltip" disabled :title="t('COM_SELLACIOUS_PRODUCTS_OUT_OF_STOCK')">
			<i class="fa fa-times"></i> <span>{{ 'COM_SELLACIOUS_PRODUCTS_OUT_OF_STOCK' | t }}</span>
		</button>
	</template>
</div>
