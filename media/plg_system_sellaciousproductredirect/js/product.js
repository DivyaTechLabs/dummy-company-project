/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

(function ($) {
	$(document).ready(function () {
		$('#jform_basic_params_custom_product_url').closest('.input-row').hide();
		$('#jform_basic_params_custom_product_menu').closest('.input-row').hide();
		$('#jform_basic_params_custom_url_append_query').closest('.input-row').hide();

		$('#jform_basic_params_custom_url_type').on('change', function () {
			var value = $('#jform_basic_params_custom_url_type').val();

			if (value == 1) {
				$('#jform_basic_params_custom_product_url').closest('.input-row').show();
				$('#jform_basic_params_custom_product_menu').closest('.input-row').hide();
				$('#jform_basic_params_custom_url_append_query').closest('.input-row').show();
			} else if (value == 2) {
				$('#jform_basic_params_custom_product_url').closest('.input-row').hide();
				$('#jform_basic_params_custom_product_menu').closest('.input-row').show();
				$('#jform_basic_params_custom_url_append_query').closest('.input-row').show();
			} else {
				$('#jform_basic_params_custom_product_url').closest('.input-row').hide();
				$('#jform_basic_params_custom_product_menu').closest('.input-row').hide();
				$('#jform_basic_params_custom_url_append_query').closest('.input-row').hide();
			}
		}).triggerHandler('change');
	});
})(jQuery);
