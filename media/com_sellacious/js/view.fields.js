/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
function listItemTask2(id, task, prefix, form) {
	var f = form || document.adminForm,
		i = 0, cbx,
		cb = f[prefix + id];

	if (!cb) return false;

	while (true) {
		cbx = f[prefix + i];
		if (!cbx) break;
		cbx.checked = false;
		i++;
	}

	cb.checked = true;
	Joomla.submitform(task);

	return false;
}

(function ($) {
	$(document).ready(function () {
		$('.assigned_categories').tooltip({
			html: true,
			placement: 'auto',
			container: 'body',
			template: `<div class="assigned_categories_tip tooltip" role="tooltip"><div class="tooltip-arrow"></div><div class="tooltip-inner"></div></div>`
		});
	});
})(jQuery);
