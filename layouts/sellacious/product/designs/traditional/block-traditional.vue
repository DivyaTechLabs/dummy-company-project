<div :class="[params.width_class]" class="product-list-block product-block-traditional">
	<div class="product-block-wrap" :data-code="product.code">
		<div class="product-images-container">
			<div class="image-box">
				<a :href="product.url" v-bind:rel="product.nofollow" :class="params.product_detail_page === '0' ? 'not-clickable' : ''">
					<span class="bgrollover" :style="productImageCss" :data-rollover="JSON.stringify(product.images)"></span>
				</a>
			</div>
			<img v-if="product.spl_badge" class="spl-cat-badge" :src="product.spl_badge" alt=""/>
			<div class="spl-badge-text hasTooltip" :title="product.spl_badge_text" v-if="product.spl_badge_text" :style="product.spl_badge_text_style">{{product.spl_badge_text}}</div>
		</div>
		<div class="product-information">
			<div class="product-info">
				<p class="product-manufacturer-name">{{product.manufacturer_name}}</p>
				<h3 class="product-sku">{{product.local_sku}}</h3>
				<p class="product-title">
					<strong>
						{{ product.product_title }}<span class="product-variant-title" v-if="product.variant_title"> - {{ product.variant_title }}</span>
					</strong>
				</p>
				<p class="product-introtext">{{product.product_introtext}}</p>

				<template v-if="mod_params.displayproductprice == '1' && params.show_price" >
					<template v-if="params.login_to_see_price == '1' && user.guest">
						<a :href="params.login_url">{{ 'COM_SELLACIOUS_PRODUCT_PRICING_LOGIN_TO_VIEW' | t }}</a>
					</template>
					<div v-else class="product-price-container ctech-text-center">
						<component :is="`product-price-${product.pricing_type}`" :product="product" :params="params" :show_range_price="true"></component>
					</div>
				</template>

				<template v-if="params.cart_pages.includes('products') || params.buynow_pages.includes('products') || (product.compare_allow && params.compare_pages.includes('products')) || params.show_modal.includes('products')">
					<div class="product-action-buttons">
						<component v-if="params.login_to_see_price == '0' || (params.login_to_see_price == '1' && !user.guest)" :is="`product-buynow-${product.pricing_type}`" :product="product" :params="params" :mod_params="mod_params" :user="user" :show_nostock="false" variant="default" :label="true" :show_icon="false"></component>
					</div>
				</template>

				<template v-if="params.block_enable_detail_btn == '1'" >
					<a :href="product.url" v-bind:rel="product.nofollow" :class="product.url === '#' ? 'not-clickable' : ''">
						<button class="ctech-btn ctech-btn-primary product-details-btn">{{ 'COM_SELLACIOUS_PRODUCT_DETAILS' | t }}</button>
					</a>
				</template>
			</div>
		</div>
		<div class="wishlist-remove-product" v-if="params.context.includes('wishlist')">
			<a @click="removeFromWishlist" href="#"><i class="fas fa-trash-alt ctech-text-danger"></i></a>
		</div>
	</div>
</div>
