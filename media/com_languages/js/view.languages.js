/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {
	$('.btn-install').click(function () {
		var url = $(this).data('url');
		var code = $(this).data('lang');
		$(this).closest('form').append($('<input>', {type: 'hidden', name: 'install_url', value: url}));
		$(this).closest('form').append($('<input>', {type: 'hidden', name: 'lang_code', value: code}));
		Joomla.submitbutton('install.install');
	});
});
