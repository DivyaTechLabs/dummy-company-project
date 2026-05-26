/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
(function ($) {
    $(document).ready(function () {
        $('.listviewtable-elements input[type="checkbox"]').on('change', function () {
            const checkedValue = this.checked ? '1' : '0';
            let value = $(this).val();
            $(this).closest('label').find('input[type="hidden"]').val(checkedValue);
        }).trigger('change');
    });
})(jQuery);
