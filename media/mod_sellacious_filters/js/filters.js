/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready($ => {

	const collection = document.getElementsByClassName('mod-filters-wrapper');

	if (collection.length) {

		const paths = Joomla.getOptions('system.paths', {});
		const baseUrl = (paths.base || paths.root || '');

		const loadOptions = (name, filter, module, limited = 0, params = null) => {
			return $.ajax({
				url: `${baseUrl}/index.php?option=com_ajax&module=sellacious_filters&method=getOptions&format=json`,
				type: 'POST',
				data: {name, filter, module_id: +module.id, limited: +limited, params},
				dataType: 'json',
				cache: false
			}).fail(() => Joomla.renderMessages({error: ['There was an error while processing your request. Please try later.']}));
		}

		const matchKeyword = (keyword, items, prop = 'title') => {
			const matches = [];
			const regex = new RegExp(keyword, 'iu');
			for (const i in items) {
				if (items.hasOwnProperty(i)) {
					const item = items[i];
					if (keyword === '' || item[prop].match(regex)) {
						matches.push(item);
					}
				}
			}
			return matches;
		}

		const vueSliderWrapper = {
			props: ['field_id', 'range_interval', 'options', 'params'],
			template: `<div class="vue-slider-ext">
				<div class="slider-texts">
					<input
						class="slider-filter-text slider-filter-min ctech-float-left"
						type="number"
						:min="rangeMin"
						:max="rangeMax"
						:step="rangeInterval"
						:value="valueMin"
						:readonly="isRangeInvalid"
						@change="updateBoundary($event, 'min')"
					/>
					<input
						class="slider-filter-text slider-filter-max ctech-float-right"
						type="number"
						:min="rangeMin"
						:max="rangeMax"
						:step="rangeInterval"
						:value="valueMax"
						:readonly="isRangeInvalid"
						@change="updateBoundary($event, 'max')"
					/>
					<div class="ctech-clearfix"></div>
				</div>
				<vue-slider
					:min="rangeMin"
					:max="rangeMax"
					:step="rangeInterval"
					:silent="true"
					:adsorb="true"
					:lazy="true"
					:disabled="isRangeInvalid"
					:value="selectedValues"
					:tooltip-formatter="v => formatValue(v)"
					@error="handleError"
					@change="updateRangeValues">
				</vue-slider>
			</div>`,
			data() {
				return {
					selected_values: [],
				}
			},
			components: {
				VueSlider: window['vue-slider-component']
			},
			computed: {
				rangeMin() {
					let range = this.range;
					return range[0];
				},
				rangeMax() {
					let range = this.range;
					return range[1];
				},
				range() {
					return this.calcRange(this.options);
				},
				isRangeInvalid() {
					let values = this.selectedValues;

					return !values.length || (+this.rangeMin === +this.rangeMax && +values[0] === +values[1]);
				},
				rangeInterval() {
					let range_interval = this.range_interval || 100;

					// If the difference in range is not divisible by interval, reset it
					let max = this.rangeMax;
					let min = this.rangeMin;
					let diff = max - min;

					if (diff === 0 || (diff > 0 && (diff % range_interval !== 0))) {
						range_interval = 1;
					}

					return range_interval || 1;
				},
				selectedValues() {
					if (this.selected_values.length) {
						let values = Object.values(this.selected_values);

						if (values[0] <= this.rangeMin) {
							values[0] = this.rangeMin;
						}

						if (values[1] >= this.rangeMax) {
							values[1] = this.rangeMax;
						}

						return values;
					}

					return [this.rangeMin, this.rangeMax];
				},
				valueMin() {
					let values = this.selectedValues;
					return values[0];
				},
				valueMax() {
					let values = this.selectedValues;
					return values[1];
				},
			},
			methods: {
				handleError(type, msg) {
					// Make sure value is in the right format
					this.selected_values = Object.values(this.selected_values);
				},
				updateBoundary(event, boundaryType) {
					if (boundaryType == 'min') {
						this.selected_values[0] = event.target.value;

						if (this.selected_values[1] === undefined) {
							this.selected_values[1] = this.rangeMax;
						}
					} else if (boundaryType == 'max') {
						this.selected_values[1] = event.target.value;

						if (this.selected_values[0] === undefined) {
							this.selected_values[0] = this.rangeMin;
						}
					}

					// This works for unknown reason so far
					setTimeout(() => this.$emit('updateRangeValues', this.field_id, this.selected_values), 0)
				},
				updateRangeValues(values, index) {
					this.selected_values = values;

					// This works for unknown reason so far
					setTimeout(() => this.$emit('updateRangeValues', this.field_id, values), 0)
				},
				calcRange(opts) {
					let range_min = 0;
					let range_max = 1000;

					if (opts.length && !opts.some(isNaN)) {
						range_min = Math.min.apply(Math, opts);
						range_max = Math.max.apply(Math, opts);
					}

					return [range_min, range_max];
				},
				formatValue(value) {
					let params = JSON.parse(this.params);
					let prefix = params['value_prefix'] !== undefined ? params['value_prefix'] : '';
					let suffix = params['value_suffix'] !== undefined ? params['value_suffix'] : '';

					if (!isNaN(value)) {
						let deSep   = params['decimal_separator'] !== undefined && params['decimal_separator'] ? params['decimal_separator'] : '.';
						let decDecimal = params['decimal_display'] !== undefined && params['decimal_display'] ? params['decimal_display'] : 'default';
						let decimals = params['decimal_places'] !== undefined ? params['decimal_places'] : 0;
						let parts = value.toString().split('.');

						decimals = decDecimal === 'as_set' ? parseInt(decimals) : null;

						if (params['thousand_separator']) {
							parts[0] = parts[0].toString().replace(/\B(?=(\d{3})+(?!\d))/g, params['thousand_separator']);
						}

						if (!isNaN(decimals) && decimals !== null) {
							// Trim the decimal part to the set param, add trailing zeros if there are decimals left
							let dec = parts[1] !== undefined ? parts[1].toString().substring(0, decimals) : '';
							parts[1] = dec.length < decimals ? dec + ('0'.repeat(decimals - dec.length)) : dec;
						}

						return prefix + (parts[1] !== undefined && parts[1] ? parts.join(deSep) : parts[0]) + suffix;
					}

					return prefix + value + suffix;
				}
			}
		}

		const SearchFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-search',
			data() {
				return {
					lookup: '',
					value: this.state.search || ''
				}
			},
			methods: {
				clear() {
					this.value = '';
					setTimeout(() => document.getElementById(`mod-filter-${this.module.id}`).submit(), 0);
				}
			}
		};

		const CategorySingle = {
			name: 'CategorySingle',
			props: ['item', 'limited'],
			template: '#mod-filter-section-category-single',
			data() {
				return {
					open: true
				}
			},
			computed: {
				active() {
					return typeof this.item.active !== 'undefined' && +this.item.active === 1;
				}
			},
			methods: {
				toggle(e) {
					e.preventDefault()
					this.open = !this.open;
				}
			}
		};

		const CategoryFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-category',
			components: {CategorySingle},
			data() {
				return {
					items: {},
					limited: false,
					category_id: this.state.category_id || 1,
					open,
				}
			},
			methods: {
				showAll() {
					this.loadOptions(this.state, true)
				},
				loadOptions(state = null, showAll = false) {
					loadOptions('category', state ||this.state, this.module, !showAll).done(r => {
						if (r.success) {
							this.items = r.data.items || {};
							this.limited = r.data.limited || false;
						}
					})
				}
			},
			mounted() {
				this.loadOptions();
			}
		};

		const ManufacturerFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-manufacturer',
			data() {
				return {
					lookup: '',
					items: {},
					limited: false,
					manufacturers: this.state.manufacturers || [],
					open,
				}
			},
			computed: {
				filteredItems() {
					return matchKeyword(this.lookup, this.items);
				}
			},
			methods: {
				update() {
					// This setTimeout works for unknown reason so far
					setTimeout(() => this.$emit('filter_change', 'manufacturers', this.manufacturers), 0)
				},
				showAll() {
					this.loadOptions(this.state, true)
				},
				loadOptions(state = null, showAll = false) {
					loadOptions('manufacturer', state || this.state, this.module, !showAll).done(r => {
						if (r.success) {
							this.items = r.data.items || {};
							this.limited = r.data.limited || false;
						}
					})
				}
			},
			mounted() {
				this.loadOptions();
				window.addEventListener('sellacious:filter:change', e => this.loadOptions(e.detail));
			}
		};

		const SellerFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-seller',
			data() {
				return {
					lookup: '',
					items: {},
					limited: false,
					sellers: this.state.sellers || [],
					open,
				}
			},
			computed: {
				filteredItems() {
					return matchKeyword(this.lookup, this.items);
				}
			},
			methods: {
				update() {
					// This setTimeout works for unknown reason so far
					setTimeout(() => this.$emit('filter_change', 'sellers', this.sellers), 0)
				},
				showAll() {
					this.loadOptions(this.state, true)
				},
				loadOptions(state = null, showAll = false) {
					loadOptions('seller', state || this.state, this.module, !showAll).done(r => {
						if (r.success) {
							this.items = r.data.items || {};
							this.limited = r.data.limited || false;
						}
					})
				}
			},
			mounted() {
				this.loadOptions();
				window.addEventListener('sellacious:filter:change', e => this.loadOptions(e.detail));
			}
		};

		const AttributeSingle = {
			props: ['filter', 'state', 'module', 'field', 'attribute'],
			template: '#mod-filter-section-attributes-single',
			data() {
				return {
					lookup: '',
					open: !this.filter.collapse,
					values: this.attribute || []
				}
			},
			computed: {
				items() {
					return this.field.options || [];
				},
				filteredItems() {
					return matchKeyword(this.lookup, this.items, 'value');
				},
				filteredValues() {
					return this.filteredItems.map(row => row['value']);
				},
				limited() {
					return this.field.limited || false;
				}
			},
			components: {vueSliderWrapper},
			methods: {
				updateRangeValues(index, values) {
					// This works for unknown reason so far
					setTimeout(() => this.$emit('update', index, values), 0)
				},
				update() {
					// This works for unknown reason so far
					setTimeout(() => this.$emit('update', this.field.id, this.values), 0)
				},
				showAll() {
					this.$emit('showAll', this.field.id)
				}
			},
			filters: {
				formatItemValue(value, field) {
					let params = JSON.parse(field.params);
					let prefix = params['value_prefix'] !== undefined ? params['value_prefix'] : '';
					let suffix = params['value_suffix'] !== undefined ? params['value_suffix'] : '';

					if (!isNaN(value)) {
						let deSep   = params['decimal_separator'] !== undefined && params['decimal_separator'] ? params['decimal_separator'] : '.';
						let decDecimal = params['decimal_display'] !== undefined && params['decimal_display'] ? params['decimal_display'] : 'default';
						let decimals = params['decimal_places'] !== undefined ? params['decimal_places'] : 0;
						let parts = value.toString().split('.');

						decimals = decDecimal === 'as_set' ? parseInt(decimals) : null;

						if (params['thousand_separator']) {
							parts[0] = parts[0].toString().replace(/\B(?=(\d{3})+(?!\d))/g, params['thousand_separator']);
						}

						if (!isNaN(decimals) && decimals !== null) {
							// Trim the decimal part to the set param, add trailing zeros if there are decimals left
							let dec = parts[1] !== undefined ? parts[1].toString().substring(0, decimals) : '';
							parts[1] = dec.length < decimals ? dec + ('0'.repeat(decimals - dec.length)) : dec;
						}

						return prefix + (parts[1] !== undefined && parts[1] ? parts.join(deSep) : parts[0]) + suffix;
					}

					return prefix + value + suffix;
				}
			}
		};

		const AttributesFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-attributes',
			components: {AttributeSingle},
			data() {
				let fields = {};
				let attributes = {};
				const values = this.state.attributes || {};
				for (const i in this.filter.fields) {
					if (this.filter.fields.hasOwnProperty(i)) {
						const field = this.filter.fields[i];
						field.component = 'span';
						fields[i] = field;
						attributes[field.id] = values[field.id] || [];
					}
				}
				return {
					fields,
					attributes
				}
			},
			computed: {
				sectionName: () => 'attributes'
			},
			methods: {
				update(index, values) {
					this.attributes[index] = values;
					// This works for unknown reason so far
					setTimeout(() => this.$emit('filter_change', 'attributes', this.attributes), 0)
				},
				showAll(id) {
					this.loadOptions(this.state, true, id);
				},
				loadOptions(state = null, showAll = false, id = null) {
					loadOptions(this.sectionName, state || this.state, this.module, !showAll, {field_id: id}).done(r => {
						if (r.success) {
							// In case of SHOW ALL, only concerned field will be updated
							for (const key in r.data.fields) {
								if (r.data.fields.hasOwnProperty(key) && this.fields.hasOwnProperty(key)) {
									this.fields[key].options = r.data.fields[key].options || [];
									this.fields[key].limited = r.data.fields[key].limited || false;
								}
							}
						}
					})
				}
			},
			mounted() {
				this.loadOptions();
				window.addEventListener('sellacious:filter:change', e => this.loadOptions(e.detail));
			}
		};

		const AttributesCoreFilter = {
			mixins: [AttributesFilter],
			computed: {
				sectionName: () => 'core_attributes'
			},
		}

		const AttributesVariantFilter = {
			mixins: [AttributesFilter],
			computed: {
				sectionName: () => 'variant_attributes'
			},
		}

		const AttributesGlobalFilter = {
			mixins: [AttributesFilter],
			computed: {
				sectionName: () => 'global_attributes'
			},
		}

		const FreeShippingFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-free_shipping',
			data() {
				return {
					items: [],
					value: 0,
					open,
				}
			},
			methods: {
				update() {
					// This setTimeout works for unknown reason so far
					setTimeout(() => this.$emit('filter_change', 'free_shipping', this.value), 0)
				},
				loadOptions(state = null) {
					loadOptions('free_shipping', state || this.state, this.module).done(r => {
						if (r.success) {
							this.items = r.data.items || [];
						}
					})
				}
			},
			mounted() {
				this.loadOptions();
				window.addEventListener('sellacious:filter:change', e => this.loadOptions(e.detail));
			}
		};

		const PriceFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-price',
			data() {
				return {
					min: '',
					max: '',
					open,
				}
			},
			methods: {
				update() {
					// This setTimeout works for unknown reason so far
					setTimeout(() => this.$emit('filter_change', 'price', {min: this.min, max: this.max}), 0)
				},
				loadOptions(state = null) {
					loadOptions('price', state || this.state, this.module).done(r => {
						if (r.success) {
							this.items = r.data.items || [];
						}
					})
				}
			}
		};

		const ItemConditionFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-item_condition',
			data() {
				return {
					items: [],
					values: this.state['item_conditions'] || [],
					open,
				}
			},
			methods: {
				update() {
					// This setTimeout works for unknown reason so far
					setTimeout(() => this.$emit('filter_change', 'item_conditions', this.values), 0)
				},
				loadOptions(state = null) {
					loadOptions('item_condition', state || this.state, this.module).done(r => {
						if (r.success) {
							this.items = r.data.items || [];
						}
					})
				}
			},
			mounted() {
				this.loadOptions();
				window.addEventListener('sellacious:filter:change', e => this.loadOptions(e.detail));
			}
		};

		const StockFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-stock',
			data() {
				return {
					items: [],
					value: 0,
					open,
				}
			},
			methods: {
				update() {
					// This setTimeout works for unknown reason so far
					setTimeout(() => this.$emit('filter_change', 'in_stock', this.value), 0)
				},
				loadOptions(state = null) {
					loadOptions('stock', state || this.state, this.module).done(r => {
						if (r.success) {
							this.items = r.data.items || [];
						}
					})
				}
			},
			mounted() {
				this.loadOptions();
				window.addEventListener('sellacious:filter:change', e => this.loadOptions(e.detail));
			}
		};

		const SpecialCategoryFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-special_category',
			data() {
				return {
					lookup: '',
					items: {},
					limited: false,
					values: this.state['special_category'] || [],
					open,
				}
			},
			computed: {
				filteredItems() {
					return matchKeyword(this.lookup, this.items);
				}
			},
			methods: {
				update() {
					// This setTimeout works for unknown reason so far
					setTimeout(() => this.$emit('filter_change', 'special_category', this.values), 0)
				},
				showAll() {
					this.loadOptions(this.state, true)
				},
				loadOptions(state = null, showAll = false) {
					loadOptions('special_category', state || this.state, this.module, !showAll).done(r => {
						if (r.success) {
							this.items = r.data.items || {};
							this.limited = r.data.limited || false;
						}
					})
				}
			},
			mounted() {
				this.loadOptions();
				window.addEventListener('sellacious:filter:change', e => this.loadOptions(e.detail));
			}
		};

		const ShippableLocationFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-shippable_location',
			data() {
				return {
					open,
					option: null,
					keyword: '',
					options: [],
					active: 0
				}
			},
			computed: {
				sectionName: () => 'shippable_location'
			},
			methods: {
				up() {
					if (this.active > 0) {
						this.active--;
						this.scrollToOption();
					}
				},
				down() {
					if (this.active < this.options.length - 1) {
						this.active++;
						this.scrollToOption();
					}
				},
				scrollToOption() {
					const el = this.$refs.choice[this.active];
					if (el) el.scrollIntoView({behavior: 'smooth', block: 'nearest', inline: 'start'});
				},
				change() {
					if (this.keyword.length >= 3) {
						this.suggest();
					} else {
						this.option = null;
						this.options = [];
						this.active = 0;
					}
				},
				reset() {
					this.keyword = this.option ? this.option.value : '';
				},
				suggest() {
					loadOptions(this.sectionName, this.state, this.module, 0, {term: this.keyword}).done(r => {
						if (r.success) {
							this.options = r.data.items || [];
							this.active = 0;
						}
					})
				},
				select(option = null) {
					if (option === null && this.active >= 0 && this.active <= this.options.length - 1) {
						option = this.options[this.active];
					}
					if (option) {
						this.option = option;
						this.keyword = option.value;
						this.options = [];
						this.active = 0;
					} else {
						this.reset()
					}
					this.update()
				},
				update() {
					// This setTimeout works for unknown reason so far
					setTimeout(() => this.$emit('filter_change', this.sectionName, this.option ? this.option.id : null), 0);
				}
			}
		};

		const StoreLocationFilter = {
			mixins: [ShippableLocationFilter],
			template: '#mod-filter-section-store_location',
			computed: {
				sectionName: () => 'store_location'
			}
		};

		const DeliveryPickupAvailabilityFilter = {
			props: ['filter', 'state', 'module'],
			template: '#mod-filter-section-delivery_pickup_availability',
			data() {
				return {
					lookup: '',
					items: {},
					limited: false,
					values: this.state['delivery_pickup_availability'] || [],
					open,
				}
			},
			computed: {
				filteredItems() {
					return matchKeyword(this.lookup, this.items);
				}
			},
			methods: {
				update() {
					setTimeout(() => this.$emit('filter_change', 'delivery_pickup_availability', this.values), 0)
				},
				showAll() {
					this.loadOptions(this.state, true)
				},
				loadOptions(state = null, showAll = false) {
					loadOptions('delivery_pickup_availability', state || this.state, this.module, !showAll).done(r => {
						if (r.success) {
							this.items = r.data.items || {};
							this.limited = r.data.limited || false;
						}
					})
				}
			},
			mounted() {
				this.loadOptions();
				window.addEventListener('sellacious:filter:change', e => this.loadOptions(e.detail));
			}
		};

		Vue.component('mod-filter-section-search', SearchFilter);
		Vue.component('mod-filter-section-category', CategoryFilter);
		Vue.component('mod-filter-section-manufacturer', ManufacturerFilter);
		Vue.component('mod-filter-section-seller', SellerFilter);
		Vue.component('mod-filter-section-attributes', AttributesFilter);
		Vue.component('mod-filter-section-core_attributes', AttributesCoreFilter);
		Vue.component('mod-filter-section-variant_attributes', AttributesVariantFilter);
		Vue.component('mod-filter-section-global_attributes', AttributesGlobalFilter);
		Vue.component('mod-filter-section-free_shipping', FreeShippingFilter);
		Vue.component('mod-filter-section-price', PriceFilter);
		Vue.component('mod-filter-section-item_condition', ItemConditionFilter);
		Vue.component('mod-filter-section-stock', StockFilter);
		Vue.component('mod-filter-section-special_category', SpecialCategoryFilter);
		Vue.component('mod-filter-section-shippable_location', ShippableLocationFilter);
		Vue.component('mod-filter-section-store_location', StoreLocationFilter);
		Vue.component('mod-filter-section-delivery_pickup_availability', DeliveryPickupAvailabilityFilter);

		for (let i = 0; i < collection.length; i++) {
			const {id} = collection[i];
			const content = document.getElementById(`${id}-params`).textContent;
			const args = JSON.parse(content) || {};

			new Vue({
				el: `#${id}`,
				data() {
					return {
						option: args.option,
						view: args.view,
						module: args.module,
						filters: args.filters,
						state: args.state,
					}
				},
				methods: {
					setFilter(key, value) {
						this.$set(this.state, key, value)
						const detail = JSON.parse(JSON.stringify(this.state));
						window.dispatchEvent(new CustomEvent('sellacious:filter:change', {detail}));
					}
				}
			});
		}

	}

});
