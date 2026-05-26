/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {
	// Initialize cart modal
	var $cartModal = $('#modal-cart');

	if ($cartModal.length) {
		var oo = new SellaciousViewCartAIO;
		oo.token = Joomla.getOptions('csrf.token');
		oo.initCart('#modal-cart .ctech-modal-body', true);
		$cartModal.find('.ctech-modal-body').html('<div id="cart-items"></div>');
		$cartModal.data('CartModal', oo);
	}

	$('.btn-toggle').click(function () {
		$(this).find('[data-toggle="true"]').toggleClass('hidden');
	});

	$(".btn-group > .btn").click(function () {
		$(".btn-group > .btn").removeClass("active");
		$(this).addClass("active");
	});

	$('.switch-style').click(function () {
		const productsPage = $('.product-blocks-container[data-page]');
		const switchedLayout = $(this).data('style');

		productsPage.removeClass('product-list')
			.removeClass('product-grid').removeClass('product-masonry').addClass(switchedLayout);

		if (switchedLayout === 'product-list') {
			productsPage.isotope().isotope('destroy');
		} else if (switchedLayout === 'product-grid') {
			productsPage.isotope().isotope('destroy');
			if (typeof setGridHeight === 'function') {
				setGridHeight();
				setGridHeight = null;
			}
		} else if (switchedLayout === 'product-masonry') {
			setTimeout(function () {
				productsPage.isotope({
					itemSelector: '.product-list-block',
					layoutMode: 'masonry'
				});
			}, 400);
		}
	}).filter('.ctech-active').triggerHandler('click');

	if (!$('.mod-sellacious-filters').length) {
		$('.filter-icon').remove();
	}

	$('#filters-toggle').on('click', function (e) {
		e.preventDefault();
		$('.mod-sellacious-filters').addClass('slide');

		if (!$('.filter-backdrop').length) {
			let backdrop = '<div class="filter-backdrop hide-backdrop"></div>';
			$('body').append(backdrop);
			$('.filter-backdrop').removeClass('hide-backdrop');
		} else {
			$('.filter-backdrop').removeClass('hide-backdrop');
		}
	})

	$(document).on('click', '#filters-close', function (e) {
		e.preventDefault();
		$('.filter-backdrop').addClass('hide-backdrop');
		$('.mod-sellacious-filters').removeClass('slide');
	})
});

