/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Versha Verma <hello@codeacious.tech> - https://www.codeacious.tech
 */

/** @var  Vue */

Vue.filter('t', text => Joomla.JText._(text, text))

const initStoreBlock = (el, stores, params, user, id, context) => new Vue({
	el,
	data() {
		return {
			params: params,
			user: user,
			stores: stores,
			block_style: params.block_style,
			context
		}
	},
})

jQuery(document).ready(function ($) {
	const user = Joomla.getOptions('sellacious.user');
	$('.store-blocks-container').each((i, block) => {
		const id = $(block).data('module');
		const stores = Joomla.getOptions('sellacious.stores.data.module-' + id);
		const params = Joomla.getOptions('sellacious.stores.params.module-' + id);

		initStoreBlock(block, stores, params, user, id);

	})
})
