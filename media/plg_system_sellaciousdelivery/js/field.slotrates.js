/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {
    $('.field-slot-rates .variable_rates').on('change', function () {
        var field = $(this).closest('.field-slot-rates');
        var show = !!$(this).is(':checked');

        if (show) {
            field.find('.edit-rates').removeClass('hidden');
            field.find('.flat_rate').attr('readonly', true);
        } else {
            field.find('.edit-rates').addClass('hidden');
            field.find('.flat_rate').attr('readonly', false);
        }
    });
});
