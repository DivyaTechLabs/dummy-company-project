/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

jQuery(function ($) {
    $(document).ready(function () {
        $('.filter_request_status a').on('click', function (e){
            e.preventDefault();

            if ($(this).closest('li').hasClass('active')) {
                return false;
            }

            var status = $(this).data('status');

            $('#filter_request_status').val(status);
            $(this).closest('form').submit();
        });

        $(document).on('click', '.toggle_refund_response', (e) => {
            e.preventDefault();
            e.stopPropagation();

            let resp = $(e.target).closest('.refund_source_response').find('.response_items')
            $('.response_items').not(resp).addClass('d-none');
            resp.toggleClass('d-none');
        });

        $(document).on('click', '.response_items', (e) => {
            e.stopPropagation();
        });

        $(document).on('click', () => {
            $('.response_items').addClass('d-none');
        })
    });
});
