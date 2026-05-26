/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
    $(document).ready(function () {
        $(document).on('click', '.copy-all',function () {
            var slotIndex = $(this).data('slot-index');
            var rates = $(this).closest('.slot-rates');
            var value = rates.find('.rate-box-' + slotIndex).val();

            rates.find('.rate-box').val(value);
        });
    });
})(jQuery);
