/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {
    $(document).on('change', '.field-timecombo select', function () {
        let numField = $(this).parent('.field-timecombo').find("input[type='number']");
        let value = $(this).val();

        if (value != 'today' && value != 'tomorrow') {
            numField.removeClass('hidden');

            if (value == 'days') {
                numField.attr('min', 2);

                if (numField.val() < 2) {
                    numField.val(2);
                }
            }
        } else {
            numField.addClass('hidden');
        }
    });
});
