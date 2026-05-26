/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
jQuery($ => {
    $(document).ready(function () {
        $('.history-tl-container .tl-item a.item-info.has-resp').on('click', function (e) {
            e.preventDefault();

            $('.history-event-response').find('.tl-response').addClass('hidden');

            if ($(this).hasClass('active')) {
                // Hide response if active
                $(this).removeClass('active');
                $(this).attr('title', Joomla.JText._('COM_SELLACIOUS_TIMELINE_VIEW_RESPONSE_TIP'));
                $(this).tooltip('destroy').tooltip();
            } else {
                // Show response if inactive
                $(this).addClass('active');
                $(this).attr('title', Joomla.JText._('COM_SELLACIOUS_TIMELINE_VIEW_RESPONSE_CLOSE_TIP'));
                $(this).tooltip('destroy').tooltip();

                let eventId = $(this).data('event_id');
                let $responseEl = $('.history-event-response').find('.tl-response.event-' + eventId);

                $responseEl.removeClass('hidden');
                hljs.highlightElement($responseEl.find('code')[0]);
            }
        });
    });
});
