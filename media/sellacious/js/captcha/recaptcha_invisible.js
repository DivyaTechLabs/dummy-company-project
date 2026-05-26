/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

jQuery(function ($) {
    window.SellaInitReCaptchaInvisible = function ($captchaElement) {
        'use strict';

        if (!$captchaElement.hasClass('g-recaptcha') || grecaptcha === undefined) {
            return;
        }

        // If reCaptcha was already rendered, then just refresh it
        if ($captchaElement.attr('data-recaptcha-widget-id')) {
            grecaptcha.execute($captchaElement.attr('data-recaptcha-widget-id'));

            return;
        }

        let optionKeys = ['sitekey', 'badge', 'size', 'tabindex', 'callback', 'expired-callback', 'error-callback'],
            options = {},
            optionKeyFq;

        for (var j = 0; j < optionKeys.length; j++) {
            optionKeyFq = ('data-' + optionKeys[j]);

            if ($captchaElement.attr(optionKeyFq)) {
                options[optionKeys[j]] = $captchaElement.attr(optionKeyFq);
            }
        }

        // Set the widget id of the recaptcha item
        $captchaElement.attr('data-recaptcha-widget-id', grecaptcha.render($captchaElement[0], options));

        // Execute the invisible reCAPTCHA
        grecaptcha.execute($captchaElement.attr('data-recaptcha-widget-id'));
    };
});
