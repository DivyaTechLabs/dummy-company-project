/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
(function ($) {
	$(document).ready(function () {
		$('.checkbox-extended-ui').on('change', function () {
			const value = this.checked ? '1' : '0';
			$(this).closest('.checkbox-extended').find('input[type="hidden"]').val(value).trigger('change');
		});
	})
})(jQuery);
