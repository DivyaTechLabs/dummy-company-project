/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
	$(document).ready(function () {
		$('.btn-restore-stock').on('click', function (){
			if (!confirm(Joomla.JText._('COM_SELLACIOUS_ORDER_RESTORE_STOCK_CONFIRM_ORDER'))) {
				return false;
			}

			$(this).closest('tr').find('input[type="checkbox"]').prop('checked', true);
			let itemUids = $(this).data('items');
			$('#adminForm').append(`<input type="hidden" name="restoreItemUids" value="${itemUids}" />`);
			Joomla.submitbutton('orders.restoreStock');
		});
	});
})(jQuery);
