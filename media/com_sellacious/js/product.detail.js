/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Asfaque Ali Ansari <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(function ($) {
	var $slider = $('.products-slider-detail');
	var item_count = $slider.find('a').length;

	if (item_count == 1) $slider.addClass('onethumb');

	$slider.owlCarousel({
		margin: 5,
		dots: false,
		autoWidth: true,
		nav: item_count >= 4,
		mouseDrag: item_count >= 4,
		touchDrag: item_count >= 4,
		navText: ['<i class="fa fa-angle-left"></i>', '<i class="fa fa-angle-right"></i>'],
		responsive: {
			0: {items: 4}
		}
	});
});
