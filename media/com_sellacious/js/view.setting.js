/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
(function ($) {
    $(document).ready(function () {
        $(document).on('subform-row-add', function (event, row) {
            $(row).find('select').select2();
        });

        $('select').select2();

        let selectors = [
            '#jform_captcha_recaptcha_recaptcha_on_forms',
            '#jform_captcha_recaptcha_invisible_recaptcha_invisible_on_forms',
            '#jform_captcha_turnstile_turnstile_on_forms'
        ];

        let toggleDisableOption = function (selectors, option, flag) {
            if (flag === undefined) flag = true;

            $.each(selectors, function (i, selector) {
                $(selector + ' option[value="' + option + '"]').prop('disabled', flag);
            });
        };

        let disableOptions = function (current, others) {
            $(current).find('option:selected').each(function () {
               toggleDisableOption(others, this.value);
            });
        };

        // Form selected for one captcha plugin should not be allowed to select in another
        $.each(selectors, function (i, element){
            let $current = $(element);
            let others = selectors.slice();
            others.splice(i, 1);

            $current.on('select2-selecting', function (e){
                toggleDisableOption(others, e.choice.id);
            });

            $current.on('select2-removing', function (e){
                toggleDisableOption(others, e.choice.id, false)
            });

            disableOptions($current, others);
        })
    });
})(jQuery);
