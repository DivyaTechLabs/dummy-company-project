/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */

/** @var  Vue */

Vue.filter('t', str => Joomla.JText._(str, str));

Vue.component('category-block-default', {
	template: '#vue-category-block-default',
	props: ['category', 'params', 'user']
})

Vue.component('category-block-textimage', {
	template: '#vue-category-block-textimage',
	props: ['category', 'params', 'user']
})

Vue.component('category-block-textonly', {
	template: '#vue-category-block-textonly',
	props: ['category', 'params', 'user']
})

Vue.component('category-block-icontext', {
	template: '#vue-category-block-icontext',
	props: ['category', 'params', 'user']
})

Vue.component('category-block-elegant', {
	template: '#vue-category-block-elegant',
	props: ['category', 'params', 'user']
})

Vue.component('category-block-list', {
	template: '#vue-category-block-list',
	props: ['category', 'params', 'user']
})

const initCategoryBlock = (el, context, categories, params, user) => new Vue({
	el,
	data() {
		return {
			categories,
			user,
			params,
			block_style: params.block_style,
			context
		}
	},
	mounted() {

	}
})

jQuery(document).ready(function ($) {
	const user = Joomla.getOptions('sellacious.user');

	$('.category-blocks-container').each((i, block) => {
		const id = $(block).data('id');
		const categories = Joomla.getOptions(`sellacious.category.data.module-${id}`);
		const params     = Joomla.getOptions(`sellacious.category.params.module-${id}`);

		initCategoryBlock(block, id, categories, params, user);
	})
});
