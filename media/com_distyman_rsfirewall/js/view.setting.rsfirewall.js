/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
(function ($) {
    RSFirewall.Continents = {
        '--': ['A1', 'A2', 'O1'],
        'EU': ['AD', 'AL', 'AT', 'AX', 'BA', 'BE', 'BG', 'BY', 'CH', 'CZ', 'CY', 'DE', 'DK', 'EE', 'ES', 'EU', 'FI', 'FO', 'FR', 'GB', 'GG', 'GI', 'GR', 'HR', 'HU', 'IE', 'IM', 'IS', 'IT', 'JE', 'LI', 'LT', 'LU', 'LV', 'MC', 'MD', 'ME', 'MK', 'MT', 'NL', 'NO', 'PL', 'PT', 'RO', 'RS', 'RU', 'SE', 'SI', 'SJ', 'SK', 'SM', 'TR', 'UA', 'VA'],
        'AS': ['AE', 'AF', 'AM', 'AP', 'AZ', 'BD', 'BH', 'BN', 'BT', 'CC', 'CN', 'CX', 'GE', 'HK', 'ID', 'IL', 'IN', 'IO', 'IQ', 'IR', 'JO', 'JP', 'KG', 'KH', 'KP', 'KR', 'KW', 'KZ', 'LA', 'LB', 'LK', 'MM', 'MN', 'MO', 'MV', 'MY', 'NP', 'OM', 'PH', 'PK', 'PS', 'QA', 'SA', 'SG', 'SY', 'TH', 'TJ', 'TL', 'TM', 'TW', 'UZ', 'VN', 'YE'],
        'NA': ['AG', 'AI', 'AN', 'AW', 'BB', 'BM', 'BS', 'BZ', 'CA', 'CR', 'CU', 'DM', 'DO', 'GD', 'GL', 'GP', 'GT', 'HN', 'HT', 'JM', 'KN', 'KY', 'LC', 'MQ', 'MS', 'MX', 'NI', 'PA', 'PM', 'PR', 'SV', 'TC', 'TT', 'US', 'VC', 'VG', 'VI'],
        'AF': ['AO', 'BF', 'BI', 'BJ', 'BW', 'CD', 'CF', 'CG', 'CI', 'CM', 'CV', 'DJ', 'DZ', 'EG', 'EH', 'ER', 'ET', 'GA', 'GH', 'GM', 'GN', 'GQ', 'GW', 'KE', 'KM', 'LR', 'LS', 'LY', 'MA', 'MG', 'ML', 'MR', 'MU', 'MW', 'MZ', 'NA', 'NE', 'NG', 'RE', 'RW', 'SC', 'SD', 'SH', 'SL', 'SN', 'SO', 'ST', 'SZ', 'TD', 'TG', 'TN', 'TZ', 'UG', 'YT', 'ZA', 'ZM', 'ZW'],
        'AN': ['AQ', 'BV', 'GS', 'HM', 'TF'],
        'SA': ['AR', 'BO', 'BR', 'CL', 'CO', 'EC', 'FK', 'GF', 'GY', 'PE', 'PY', 'SR', 'UY', 'VE'],
        'OC': ['AS', 'AU', 'CK', 'FJ', 'FM', 'GU', 'KI', 'MH', 'MP', 'NC', 'NF', 'NR', 'NU', 'NZ', 'PF', 'PG', 'PN', 'PW', 'SB', 'TK', 'TO', 'TV', 'UM', 'VU', 'WF', 'WS']
    };

    RSFirewall.initCountryBlocking = function () {
        var RSFirewallFixCheckboxes = function () {
            RSFirewall.fixCheckAllCountries();
            RSFirewall.fixCheckContinents();
        };

        RSFirewallFixCheckboxes();

        $('input[name="jform[com_rsfirewall][blocked_countries][]"]').each(function (){
            $(this).change(RSFirewallFixCheckboxes);
        });

        $('input[name="jform[com_rsfirewall][blocked_continents][]"]').each(function (){
            $(this).change(RSFirewallFixCheckboxes);
        });

        $('input[name="jform[com_rsfirewall][blocked_countries_checkall][]"]').each(function (){
            $(this).change(RSFirewallFixCheckboxes);
        });
    };

    RSFirewall.checkCountries = function (el) {
        for (var continent in RSFirewall.Continents) {
            if (RSFirewall.Continents.hasOwnProperty(continent) && el.value === continent) {
                var countries = RSFirewall.Continents[continent];
                for (var i = 0; i < countries.length; i++) {
                    $('#jform_com_rsfirewall_blocked_countries').find('[value="' + countries[i] + '"]').prop('checked', el.checked);
                }
            }
        }
    };

    RSFirewall.checkAllCountries = function (value) {
        var items = document.getElementsByName('jform[com_rsfirewall][blocked_countries][]');
        for (var i = 0; i < items.length; i++) {
            items[i].checked = value;
        }
    };

    RSFirewall.fixCheckAllCountries = function () {
        var items = document.getElementsByName('jform[com_rsfirewall][blocked_countries][]');
        var checked = 0;
        for (var i = 0; i < items.length; i++) {
            if (items[i].checked === true) {
                checked++;
            }
        }
        var checkAll = document.getElementsByName('jform[com_rsfirewall][blocked_countries_checkall][]')[0];
        if (checked === 0 || checked < items.length) {
            checkAll.checked = false;
        } else if (checked === items.length) {
            checkAll.checked = true;
        }
    };

    RSFirewall.fixCheckContinents = function () {
        var continents = document.getElementsByName('jform[com_rsfirewall][blocked_continents][]');
        for (var i = 0; i < continents.length; i++) {
            var countries = RSFirewall.Continents[continents[i].value];
            var checked = 0;
            for (var j = 0; j < countries.length; j++) {
                if ($('#jform_com_rsfirewall_blocked_countries').find('[value="' + countries[j] + '"]').prop('checked')) {
                    checked++;
                }
            }
            continents[i].checked = checked === countries.length;
        }
    };

    RSFirewall.GeoIPDownload = function (element) {
        $(element).attr('disabled', 'disabled');

        let GeoIPDownloadErrorHandler = function (message) {
            var $parent = $(element).parent();

            $parent.children('.geoip-error').remove();

            $parent.append('<p class="geoip-error"><strong class="text-error">' + message + '</strong></p>').hide().fadeIn();

            $(element).removeAttr('disabled');
        };

        let token = Joomla.getOptions('csrf.token');
        let data = {
            'license_key': $('#jform_com_rsfirewall_maxmind_license_key').val()
        };

        data[token] = 1;

        $.ajax({
            type: 'POST',
            url: 'index.php?option=com_distyman_rsfirewall&task=setting.downloadGeoIPDatabase&format=json',
            dataType: 'json',
            converters: {
                "text json": RSFirewall.parseJSON
            },
            data: data,
        }).done(function (response) {
            $(element).removeAttr('disabled');

            if (response.success) {
                if (!$('.rsfirewall-geoip-works').length) {
                    Joomla.renderMessages({success: [response.message]});
                }

                $(document.getElementsByName('jform[com_rsfirewall][blocked_continents][]')).removeAttr('disabled');
                $(document.getElementsByName('jform[com_rsfirewall][blocked_countries][]')).removeAttr('disabled');
                $(document.getElementsByName('jform[com_rsfirewall][blocked_countries_checkall][]')).removeAttr('disabled');

                $(element).parents('.alert').remove();
            } else {
                Joomla.renderMessages({warning: [response.message]});
            }
        }).fail(function (jqXHR, textStatus, errorThrown) {
            $(element).removeAttr('disabled');
            Joomla.renderMessages({error: [Joomla.JText._('COM_RSFIREWALL_DOWNLOAD_GEOIP_SERVER_ERROR').replace('%s', errorThrown)]});
        });
    };

    $(document).ready(function () {
        $('#jform_com_rsfirewall_blocked_countries input, #jform_com_rsfirewall_blocked_continents input, #jform_com_rsfirewall_blocked_countries_checkall input').on('click', function (element) {
            if ((element.target.value === 'US' || element.target.value === 'checkall' || element.target.value === 'NA') && element.target.checked) {
                $('.us-country-blocked').removeClass('hidden');
            } else if ((element.target.value === 'US' || element.target.value === 'checkall' || element.target.value === 'NA') && !element.target.checked) {
                $('.us-country-blocked').addClass('hidden');
            }
        });

        RSFirewall.initCountryBlocking();

        // Sellacious backend password parameter URL preview
        let passParameterPreview = function () {
            let $parameter = $('#jform_sellacious_password_password_parameter');
            let paths = Joomla.getOptions('system.paths', {});
            let base = paths.root || '';
            let sellaciousDir = Joomla.getOptions('jpath_sellacious_dir');

            let uri = window.location.protocol + '//' + window.location.host + base + '/' + sellaciousDir + '/?';
            let html = '<br /><p><small>' + Joomla.JText._('COM_DISTYMAN_RSFIREWALL_BACKEND_CONFIG_PASSWORD_EXAMPLE') + uri;
            let value = $parameter.val();
            html += '<span id="sellacious_password_placeholder">' + (value ? value + '=' : '') + '</span>' + 'YOUR_PASSWORD_HERE</p>';

            $(html).insertAfter($parameter);

            $parameter.on('input', function (){
                let $placeholder = $('#sellacious_password_placeholder');
                this.value = this.value.replace(/\s+|\?|&/g, '_');

                let value = this.value.length > 0 ? this.value + '=' : '';
                $placeholder.html(value);
            });
        };

        passParameterPreview();
    });
})(jQuery);
