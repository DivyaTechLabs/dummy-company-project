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
            // Call blur events so that validation is checked on submit
            $(form).find('input').each(function () {
                $(this).trigger('blur');
            });

            if (!$(form).find('input[aria-invalid="true"]').length && document.formvalidator.isValid(form)) {
                Joomla.submitform(task, form);
            } else {
                alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
            }
        }

        $('.toggle-password').on('click', function () {
            let $this = $(this);
            let $input = $this.closest('.ctech-col-form-input').find('input');
            $input.attr('type', $input.attr('type') === 'password' ? 'text' : 'password');
            $this.toggleClass('fa-eye-slash fa-eye');
        });

        $('#jform_password2').on('blur', function () {
            let $field = $(this);
            let val = $field.val();
            let equalToVal = $('#jform_password1').val();

            if (val === '' || equalToVal === '') {
                return;
            }

            let err = $field.parent().find('.errors');

            if (val !== equalToVal) {
                if (!err.length) {
                    err = $('<div>', {class: 'errors', style: 'color: #f00'});
                    $field.parent().append(err);
                }

                if (!$field.hasClass('invalid')) {
                    $field.addClass('invalid').attr('aria-invalid', 'true');
                    $field.closest('.ctech-form-group').find('label').addClass('invalid');
                }

                err.html(Joomla.JText._('COM_SELLACIOUS_USERS_FIELD_RESET_PASSWORD2_MESSAGE'));
            } else {
                err.html('');

                $field.removeClass('invalid').attr('aria-invalid', 'false');
                $field.closest('.ctech-form-group').find('label').removeClass('invalid');
            }
        });

        $('.validate-password').on('blur', function () {
            let $field = $(this);
            let val = $field.val();

            if (val === '') {
                return;
            }

            let regex = new RegExp('^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)(?=.*[\\W_]).{8,}$');
            let err = $field.parent().find('.errors');

            if (!regex.test(val)) {
                if (!err.length) {
                    err = $('<div>', {class: 'errors', style: 'color: #f00'});
                    $field.parent().append(err);
                }

                if (!$field.hasClass('invalid')) {
                    $field.addClass('invalid').attr('aria-invalid', 'true');
                    $field.closest('.ctech-form-group').find('label').addClass('invalid');
                }

                err.html(Joomla.JText._('COM_SELLACIOUS_USERS_FIELD_RESET_PASSWORD1_MESSAGE'));
            } else if (err.length) {
                err.html('');

                $field.removeClass('invalid').attr('aria-invalid', 'false');
                $field.closest('.ctech-form-group').find('label').removeClass('invalid');
            }
        });
    });
});
