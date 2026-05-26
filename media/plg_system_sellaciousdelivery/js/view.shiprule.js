/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {
	let method = $('input[name="jform[method_name]"]:checked').val();

	if (method != 'delivery_shipping') {
		$('#jform_params_plg_system_sellaciousdelivery_slot_rates').closest('.input-row').addClass('hidden');
		$('input[name="jform[plg_system_sellaciousdelivery][next_hour_rates]"]').closest('.input-row').addClass('hidden');
	}

	$(document).on('subform-row-add', function (event, row) {
		$(row).find('select').select2();
		var slotswitch = $(row).find('.jff-radioswitch.add_to_slot_rates');
		var index = slotswitch.closest('tr').index();

		slotswitch.attr('id', slotswitch.attr('id') + '_' + index);

		slotswitch.find('input[type="checkbox"]').each(function () {
			$(this).attr('id', $(this).attr('id') + '_' + index);
			let label = $(this).closest('label');
			label.attr('for', label.attr('for') + '_' + index);
		});
	});
});
