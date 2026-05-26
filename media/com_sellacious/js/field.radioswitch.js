/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
	$(document).on('change', '.jff-radioswitch-ui', function() {
		const value = $(this).data(this.checked ? 'true' : 'false');
		$(this).closest('.jff-radioswitch').find('input[name]').val(value).trigger('change');
	});

	$(document).on('radioswitch:update', '.jff-radioswitch', function(e, checked, silent) {
		const ui = $(this).find('.jff-radioswitch-ui');
		const el = $(this).find('input[name]');

		ui.prop('checked', checked);
		const value = ui.data(checked ? 'true' : 'false');
		el.val(value);
		silent || el.trigger('change');
	});
})(jQuery);
