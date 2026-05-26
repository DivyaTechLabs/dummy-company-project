/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
Joomla = window.Joomla || {};

Vue.config.devtools = true;
Vue.filter('t', t => Joomla.Text._(t, t));

(function ($) {

	const paths = Joomla.getOptions('system.paths', {});
	const baseUrl = (paths.base || paths.root || '') + '/index.php';
	const viewOpts = Joomla.getOptions('com_sellacious.products.state', {});
	const LIMIT = viewOpts['state']['list']['limit'] !== undefined ? viewOpts['state']['list']['limit'] : 15;
	const params = Joomla.getOptions('sellacious.product.params.module-products-list', {});
	const user = Joomla.getOptions('sellacious.user', {});

	const Paginator = {
		template: '#vue-template-list-paginator',
		props: {page: Number, limit: Number, total: Number, loading: Boolean, visible: Number},
		data() {
			return {
				autoload: params['list_pagination_type'] === 'scroll',
				paused: false,
			}
		},
		computed: {
			pages() {
				const pages = {};
				const {limit, page, total} = this;

				if (total < limit) return pages;

				const N = Math.ceil(total / LIMIT);

				pages.start = 1;
				pages.prev = page > 1 ? page - 1 : null;
				pages.next = page < N ? page + 1 : null;
				pages.last = N;

				const start = page > 6 ? page - 5 : 1;
				const end = Math.min(N, start + 9);
				const arr = [];

				for (let i = start; i <= end; i++) arr.push(`${i}`)

				pages.pages = arr;
				pages.N = N;

				return pages;
			}
		},
		methods: {
			navPage(page) {
				this.$emit('change', page)
				window.scrollTo({top: 0, behavior: 'smooth'});
			},
			load() {
				this.$emit('more', this.page + 1)
			},
			checkScroll() {
				const crossed = window.innerHeight + window.scrollY + 200 >= document.body.offsetHeight;
				if (!crossed && this.paused) {
					// FIXIT: This should only happen after the loading has finished
					this.paused = false;
				}
				if (crossed && !this.paused && this.total > this.visible) {
					this.paused = true;
					this.load()
				}
			}
		},
		mounted() {
			this.autoload && window.addEventListener('scroll', this.checkScroll)
		}
	}

	const App = new Vue({
		components: {Paginator},
		data() {
			return {
				items: [],
				params,
				opts: viewOpts,
				user,
				filters: viewOpts['state']['filter'],
				loading: true,
				page: 1,
				limit: LIMIT,
				total: 0,
				ordering: viewOpts['state']['list']['custom_ordering'] || 'order_max',
				product: {},
				context: params.context,
				pageLayout: params.page_layout || 'grid',
				hasMasonry: false,
				showOrderBy: viewOpts['state']['list']['show_order_by']
			}
		},
		computed: {
			modal() {
				return {
					attributes: {
						id: 'modal-quick-view-' + this.context,
						size: 'lg',
						width: '800',
						height: '600'
					},
					content: {
						title: 'COM_SELLACIOUS_PRODUCTS_QUICK_VIEW'
					},
					url: '',
					product: {name: ''},
				}
			},
			mod_params() {
				return {};
			}
		},
		methods: {
			reorder(e) {
				this.ordering = e.target.value;
				this.$nextTick(() => this.navPage(1));
			},
			refresh(filter) {
				this.filters = filter;
				this.items = [];
				this.total = 0;
				this.navPage(1);
				this.fetchTotal(this.filters);
			},
			navPage(page, append = false) {
				this.loading = true;
				if (!append) this.items = [];
				this.fetchList(this.filters, page);
			},
			fetchList(filter = {}, page = 1) {
				return $.ajax({
					url: baseUrl + '?option=com_sellacious&view=products&format=json',
					type: 'POST',
					dataType: 'json',
					cache: false,
					data: {filter, list: {page: page, limit: LIMIT}, custom_ordering: this.ordering},
					beforeSend() {
						this.loading = true;
					}
				}).done(r => {
					// Only update if current list is empty or page matches [preventing double load]
					if (r.success && (this.items.length === ((page - 1) * LIMIT) || this.items.length === 0)) {
						this.items = [...this.items, ...r.data.items];
						this.page = page;
						this.$nextTick(() => this.doMasonry());
					} else {
						Joomla.renderMessages(r.messages)
					}
				}).always(() => {
					this.loading = false;
				});
			},
			fetchTotal(filter = {}) {
				$.ajax({
					url: baseUrl + '?option=com_sellacious&view=products&layout=total&format=json',
					type: 'POST',
					dataType: 'json',
					cache: false,
					data: {filter, list: {start: 0, limit: 0}}
				}).done(r => {
					if (r.success) {
						this.limit = LIMIT;
						this.total = r.data.total;
					} else {
						Joomla.renderMessages(r.messages)
					}
				});
			},
			openModal(product, modal_context) {
				const self = this;
				self.product = product;
				setTimeout(() => {
					$('#modal-quick-view-' + modal_context).find('.quick-carousel').owlCarousel({
						autoplay: true,
						autoplayTimeout: 2000,
						autoplayHoverPause: true,
						loop: self.product.images.length > 1,
						nav: true,
						navText: [
							'<i class="fa fa-angle-left"></i>',
							'<i class="fa fa-angle-right"></i>'
						],
						rewind: true,
						responsive: {
							0: {
								items: 1
							}
						}
					});
				}, 400);
				$('#modal-quick-view-' + modal_context).ctechmodal('show');
			},
			doMasonry() {
				if (this.hasMasonry || this.pageLayout === 'masonry') {
					const productsPage = $('.product-blocks-container[data-page]');
					if (this.hasMasonry) {
						productsPage.isotope().isotope('destroy');
						this.hasMasonry = false;
					}
					if (this.pageLayout === 'masonry') {
						setTimeout(() => {
							productsPage.isotope({
								itemSelector: '.product-list-block',
								layoutMode: 'masonry'
							});
							this.hasMasonry = true;
						}, 500)
					}
				}
			}
		},
		mounted() {
			this.navPage(1);
			this.fetchTotal(this.filters);
			const self = this;
			$(document).on('click', '.switch-style-vue', function () {
				self.pageLayout = $(this).data('style');
				self.$nextTick(() => self.doMasonry());
			});
			window.addEventListener('sellacious:filter:change', e => this.refresh(e.detail));
		}
	});

	$(document).ready(() => App.$mount('#products-list-page'));
})(jQuery);

