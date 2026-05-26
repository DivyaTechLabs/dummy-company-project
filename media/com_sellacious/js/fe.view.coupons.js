/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

jQuery(document).ready(function ($) {
	$(document).on('click', '.toggle-description', function (e) {
		e.preventDefault();

		$(this).find('.coupon-description-text').toggle();

		$(this).toggleClass('ctech-border-bottom ctech-border-primary ctech-text-dark ctech-text-primary active');
		$(this).closest('.coupon-description-container').find('.coupon-description').slideToggle('fast');
	})
});
