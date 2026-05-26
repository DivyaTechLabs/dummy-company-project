/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {
	$('select.hasSelect2').select2();

	var $cartAOI = $('#cart-aio-container');

	if ($cartAOI.length) {
		var o = new SellaciousViewCartAIO;
		o.token = Joomla.getOptions('csrf.token');
		o.init('#cart-aio-container');
		$cartAOI.data('CartAIO', o);
	}

	var $cartModal = $('#modal-cart');

	if ($cartModal.length) {
		var oo = new SellaciousViewCartAIO;
		oo.token = Joomla.getOptions('csrf.token');
		oo.initCart('#modal-cart .ctech-modal-body', true);
		$cartModal.find('.ctech-modal-body').html('<div id="cart-items"></div>');
		$cartModal.data('CartModal', oo);
		$(document).on('click', '.btn-cart-modal', function () {
			var o = $cartModal.data('CartModal');
			o.navStep('cart');
			$cartModal.ctechmodal('show')
		});
	} else {
		$('.btn-cart-modal').addClass('hidden');
	}
});
