/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {
    $('.field-quantitycombo input[type="number"]').on('change', function () {
        var $readonly = ($(this).val() == 0) ? true : false;
        var $checked = ($(this).val() == 0) ? true : false;
        $(this).attr('readonly', $readonly);

        $(this).next('label').find('input[type="checkbox"]').attr('checked', $checked);
    });

    $('.field-quantitycombo input[type="checkbox"]').on('change', function () {
        var field = $(this).closest('label').prev('input[type="number"]');
        var $readonly = $(this).is(':checked') ? true : false;

        if ($readonly) {
            field.val(0);
        }

        field.attr('readonly', $readonly);
    });
});
