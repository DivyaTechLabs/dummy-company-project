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

jQuery(document).ready(function ($) {
	$('.btn-modal').click(function () {
		var $cWrapper = $(this).closest('td');
		var content = $cWrapper.find('.mail-content').html();
		var $backdrop = $('<div class="modal-shadow"></div>');
		var $close = $('<div class="pull-right btn-close"><i class="fa fa-times"></i></div>');
		var $content = $('<div/>').html(content);
		var $body = $('<div class="mail-body-modal"></div>').append($close).append($content);
		$('<div class="mail-modal-container"></div>').append($backdrop).append($body).appendTo('body');
	});

	$('body').on('click', '.btn-close', function () {
		$('.mail-modal-container').remove();
	}).on('keyup', function (e) {
		const KEY_ESCAPE = 27;
		if (e.keyCode == KEY_ESCAPE)
			$('.mail-modal-container').remove();
	});
});
