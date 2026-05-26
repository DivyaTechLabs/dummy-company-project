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
        $('.hasPopover').popover({
            html: true,
            trigger: 'manual',
            container: $(this).attr('id'),
            placement: function (context, source) {
                var position = $(source).position();
                return position.top > 500 ? 'top' : 'bottom';
            },
            content: function () {
                $return = '<div class="hover-hovercard"></div>';
            }
        }).on("mouseenter", function () {
            var _this = this;
            $(this).popover("show");
            $(this).siblings(".popover").on("mouseleave", function () {
                $(_this).popover('hide');
            });
        }).on("mouseleave", function () {
            var _this = this;
            setTimeout(function () {
                if (!$(".popover:hover").length) {
                    $(_this).popover("hide")
                }
            }, 100);
        });
    });
})(jQuery);
