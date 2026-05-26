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

        $('.more-info').on('click', function (e){
           e.preventDefault();

           $(this).closest('.order-item-info').toggleClass('show-more');
        });

        $('.tooltipAlt').tooltip({
           template: '<div class="ctech-tooltip tooltip-alt" role="tooltip">' + '<div class="arrow"></div>' + '<div class="ctech-tooltip-inner"></div></div>'
        });

        let getUnreadByThread = () => {
            let threadIds = [];
            $('.message-history').each((i, thread) => {
                let id = parseInt($(thread).data('thread-id'));
                if (id > 0) {
                    threadIds.push(id)
                }
            });

            const paths = Joomla.getOptions('system.paths', {});
            const base  = paths.root || '';
            const threadIdsS = JSON.stringify(threadIds);

            fetch(`${base}/index.php?option=com_sellacious&task=messages.getUnreadCountByThread&format=json&threadIds=${threadIdsS}`, {
                cache: 'no-cache',
                redirect: 'follow',
                referrer: 'no-referrer'
            })
                .then((response) => response.json())
                .then((response) => {
                    threadIds.forEach((id) => {
                        if (response.data[id].unread > 0) {
                            $(`.message-btn[data-thread="${id}"]`).find('.message-count').html(response.data[id].unread).removeClass('ctech-d-none');
                        } else {
                            $(`.message-btn[data-thread="${id}"]`).find('.message-count').addClass('ctech-d-none');
                        }
                    })
                })
        };
        setInterval(getUnreadByThread, 3000);
    });
});
