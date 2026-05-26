/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

jQuery(document).ready(function ($) {
    // Category edit: Order and order items column settings to be required only when Scope is category
    $('#jform_params_category_order_view_settings_order_view_scope input[type="radio"]').on('change', function () {
        let $this = $(this);
        let $ordersField = $('#jform_params_category_order_view_settings_order_view_columns');
        let $orderItemsField = $('#jform_params_category_order_view_settings_order_item_form_columns');

        if ($this.is(':checked')) {
            if ($this.val() == 'global') {
                $ordersField.attr('required', false);
                $ordersField.removeClass('required');

                $orderItemsField.attr('required', false);
                $orderItemsField.removeClass('required');
            } else {
                $ordersField.attr('required', true);
                $ordersField.addClass('required');

                $orderItemsField.attr('required', true);
                $orderItemsField.addClass('required');
            }
        }
    }).trigger('change');
});
