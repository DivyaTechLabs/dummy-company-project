/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

jQuery(function ($) {
    $(document).ready(function () {
        Joomla.submitbutton = function (task, form) {
            // Call focusout events so that validation is checked on submit
            $(form).find('input').each(function () {
                $(this).trigger('focusout');
            });

            if (!$(form).find('input[aria-invalid="true"]').length && document.formvalidator.isValid(form)) {
                Joomla.submitform(task, form);
            } else {
                alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
            }
        }
    });
});
