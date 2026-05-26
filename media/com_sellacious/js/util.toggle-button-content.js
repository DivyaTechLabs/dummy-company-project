/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */

(function ($) {
	$(document).ready(function () {
		$(document).on('click', '.toggle-button-content', (e) => {
			e.preventDefault();

			$(this).find('.toggle-title, .toggle-subtitle').toggleClass('ctech-d-none')
		})
	})
})(jQuery)
