/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
(function ($) {
    $(document).ready(function (){
        $('.field-accountnumber .generate_accnum').on('click', function (e){
            e.preventDefault();

            let $btn = $(this);
            let userId = $btn.attr('data-user-id');
            let paths = Joomla.getOptions('system.paths', {});
            let base = paths.base || paths.root || '';
            let token = Joomla.getOptions('csrf.token');

            let data = {userId: userId};
            data[token] = 1;

            $.ajax({
                url: base + '/index.php?option=com_sellacious&task=user.generateAccountNumberAjax&format=json',
                type: 'POST',
                data: data,
                cache: false,
                dataType: 'json',
                beforeSend: function () {
                    $btn.addClass('btn-flash-loading');
                },
                complete: function () {
                    $btn.removeClass('btn-flash-loading');
                }
            }).done(function (response) {
                if (response.success) {
                    $btn.closest('.field-accountnumber').find('input[type="text"]').val(response.data.account_number);
                }
            }).fail(function (jqXHR) {
                Joomla.renderMessages({error: ['There was an error while processing your request. Please try later.']});
                console.log(jqXHR.responseText);
            });
        });
    });
})(jQuery);
