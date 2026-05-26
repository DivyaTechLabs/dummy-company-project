/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
    $(document).ready(function () {
        let paths = Joomla.getOptions('system.paths', {});
        let base = paths.base || paths.root || '';

        // Switch to Test mode
        $(document).on('change', '.switch_test_mode_ui', function (b) {
            b.preventDefault();
            let $this = $(this);
            let d = {}, token = Joomla.getOptions('csrf.token');

            d[token] = 1;
            d.test_mode = $this.is(':checked') ? 0 : 1;

            $.ajax({
                url: `${base}/index.php?option=com_sellacious&task=setTestModeAjax`,
                type: 'POST',
                cache: false,
                data: d,
                dataType: 'json'
            }).done(function (response) {
                if (response.success === true) {
                    const content = response.message;
                    if (typeof $.smallBox === 'function') {
                        $.smallBox({
                            title: Joomla.JText._('COM_SELLACIOUS_TEST_MODE_SAVE_SUCCESS_TITLE'),
                            content: content,
                            color: "#599e51",
                            iconSmall: "fa fa-times bounce animated",
                            timeout: 2000,
                            sound: false
                        });
                    } else {
                        Joomla.renderMessages({success: [content]});
                    }
                    window.location.reload();
                } else {
                    if (typeof $.smallBox === 'function') {
                        $.smallBox({
                            title: Joomla.JText._('COM_SELLACIOUS_TEST_MODE_SAVE_FAILED_TITLE'),
                            content: response.message,
                            color: "#df481d",
                            iconSmall: "fa fa-times bounce animated",
                            timeout: 4000,
                            sound: false
                        });
                    } else {
                        Joomla.renderMessages({error: [response.message]});
                    }
                }
            }).fail(() => {
                if (typeof $.smallBox === 'function') {
                    $.smallBox({
                        title: Joomla.JText._('COM_SELLACIOUS_TEST_MODE_SAVE_FAILED_TITLE'),
                        content: Joomla.JText._('COM_SELLACIOUS_TEST_MODE_SET_FAILED'),
                        color: "#df481d",
                        iconSmall: "fa fa-times bounce animated",
                        timeout: 4000,
                        sound: false
                    });
                } else {
                    Joomla.renderMessages({error: [Joomla.JText._('COM_SELLACIOUS_TEST_MODE_SET_FAILED')]});
                }
            });
        });
    });
})(jQuery);
