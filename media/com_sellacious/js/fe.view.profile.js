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
        $(document).on('change', '.address-country', function (e){
            var paths = Joomla.getOptions('system.paths', {});
            var baseUrl = (paths.base || paths.root || '') + '/index.php';
            var token = Joomla.getOptions('csrf.token');
            var country = parseInt($(this).val());
            var form = $('#profile_tabs_address');

            if (country > 0) {
                var data = {
                    option: 'com_sellacious',
                    task: 'user.getAddressFormAjax',
                    country_id: country,
                    format: 'json'
                };
                data[token] = 1;

                $.ajax({
                    url: baseUrl,
                    type: 'POST',
                    dataType: 'json',
                    cache: false,
                    data: data,
                    beforeSend: function () {
                        var $overlay = form.find('.ajax-overlay');
                        if (!$overlay.length) {
                            $overlay = $('<div>', {'class': 'ajax-overlay'});
                            form.append($overlay);
                        }
                        form.toggleClass('ajax-running', true);
                    },
                    complete: function () {
                        form.toggleClass('ajax-running', false);
                    }
                }).done(function (response) {
                    if (response.success) {
                        form.find('.custom-attributes-container').html(response.data.html);

                        $('#profile_tabs_address').find('.hasTooltip').tooltip();
                        $('#profile_tabs_address').find('select.hasSelect2').select2();
                        $('#profile_tabs_address').popover({trigger: 'hover'});
                    }
                });
            }
        });
    });
});
