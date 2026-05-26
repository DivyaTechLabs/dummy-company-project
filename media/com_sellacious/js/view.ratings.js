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
		const KEY_ESCAPE = 27;

		$(document).keyup(function(e) {
			if (e.keyCode == KEY_ESCAPE) {
				$('.static-modal').fadeTo('slow', 0).addClass('hidden');
			}
		});

		$('.hide-modal').click(function (e) {
			e.preventDefault();
			$('.static-modal').fadeTo('slow', 0).addClass('hidden');
		});

		$('.show-modal').click(function (e) {
			e.preventDefault();
			$('.static-modal').addClass('hidden');
			$(this).closest('td').find('.static-modal').fadeTo('fast', 1).removeClass('hidden');
		});
	});
})(jQuery);
