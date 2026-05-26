/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {
    $('#jform_com_sellacious_delivery_time_scope input[type="radio"]').on('change click', function () {
        let scope = $('input[name="jform[com_sellacious][delivery_time_scope]"]:checked').val();

        if (scope == 'shipping') {
            $('#jform_com_sellacious_delivery_time_selection1').closest('label').addClass('hidden');
            $('#jform_com_sellacious_delivery_time_selection3').closest('label').addClass('hidden');
        } else {
            $('#jform_com_sellacious_delivery_time_selection1').closest('label').removeClass('hidden');
            $('#jform_com_sellacious_delivery_time_selection3').closest('label').removeClass('hidden');
        }
    }).eq(0).triggerHandler('change');
});
