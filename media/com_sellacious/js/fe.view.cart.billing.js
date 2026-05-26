/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */


jQuery(function($) {
	$(document).ready(function() {
		var checks = $('#jform_billing_type1,#jform_billing_type0');
		checks.change(function() {
			var val = checks.filter(':checked').val();
            if (val == '1') {
				$('.ot-domestic').hide();
				$('.ot-international').show();
			}
			else {
				$('.ot-domestic').show();
				$('.ot-international').hide();
			}
		}).trigger('change');
	});
});
