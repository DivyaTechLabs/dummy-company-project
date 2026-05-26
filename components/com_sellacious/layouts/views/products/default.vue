<template>
	<div id="products-page" class="w100p" ref="productsPage">

		<!--<component is="category-banner"></component>-->

		<!--<component is="active-filters"></component>-->

		<!--<component is="layout-switcher"></component>-->

		<div v-if="typeof opts.category_description === 'object'">
			<div class="clearfix"></div>
			<p v-html="opts.category_description.header"></p>
		</div>

		<div class="ctech-container-fluid">

			<div v-if="showOrderBy == 1" class="sortingbar ctech-float-right">
				<label for="custom_ordering">{{ 'COM_SELLACIOUS_SORT_BY' | t }}</label>
				<select id="custom_ordering" :value="ordering" @input="reorder" style="width: 130px;">
					<option value="order_max">{{ 'COM_SELLACIOUS_PRODUCTS_ORDERING_ORDER_COUNT' | t }}</option>
					<option value="rating_max">{{ 'COM_SELLACIOUS_PRODUCTS_ORDERING_RATING' | t }}</option>
					<option value="newest">{{ 'COM_SELLACIOUS_PRODUCTS_ORDERING_NEWEST_FIRST' | t }}</option>
					<option value="price_min">{{ 'COM_SELLACIOUS_PRODUCTS_ORDERING_PRICE_ASC' | t }}</option>
					<option value="price_max">{{ 'COM_SELLACIOUS_PRODUCTS_ORDERING_PRICE_DESC' | t }}</option>
				</select>
			</div>

			<div class="clearfix"></div>

			<div class="product-blocks-container ctech-row" :class="`product-${pageLayout}`" data-page="products-list">

				<template v-if="loading && this.items.length === 0">

					<div v-for="i in 20" :key="i" :class="`product-list-block product-block-${params.block_style} ${params.width_class}`">

						<div class="product-loading-block">
							<div class="lds-ripple">
								<div></div>
								<div></div>
							</div>
						</div>

					</div>

				</template>
				<template v-else>

					<div v-if="items.length === 0">
						<h4>{{ 'COM_SELLACIOUS_PRODUCT_NO_MATCH_FILTER' | t }}</h4>
					</div>

					<template v-else v-for="(product, i) in items">
						<component
								:is="`product-block-${params.block_style}`"
								:key="i"
								:product="product"
								:params="params"
								:user="user"
								:context="params.context"
								@open-modal="openModal">
						</component>
					</template>

					<product-quick-view
							:url="modal.url"
							:attributes="modal.attributes"
							:content="modal.content"
							:product="product"
							:user="user"
							:params="params"
							:context="params.context">
					</product-quick-view>

					<ctech-modal id="checkout-questions-form" classes="checkout-questions-form" :footer="false">
						<template v-slot:header>
							{{ 'COM_SELLACIOUS_PRODUCT_CHECKOUT_QUESTIONS_FORM_TITLE' | t }}
						</template>
					</ctech-modal>

				</template>

			</div>

		</div>

		<ctech-modal id="checkout-questions-form" classes="checkout-questions-form" :footer="false">
			<template v-slot:header>
				{{ 'COM_SELLACIOUS_PRODUCT_CHECKOUT_QUESTIONS_FORM_TITLE' | t }}
			</template>
		</ctech-modal>

		<Paginator :loading="loading" :page="page" :limit="limit" :total="total" :visible="items.length" @change="n => navPage(n)" @more="n => navPage(n, true)"></Paginator>

		<div v-if="typeof opts.category_description === 'object'">
			<p v-html="opts.category_description.footer"></p>
		</div>
	</div>
</template>
