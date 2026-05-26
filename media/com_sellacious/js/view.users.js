/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

jQuery(document).ready(function ($) {
    $('.button-delete-all-mfr').on('click', function () {
        let $this = $(this);
        let form = document.adminForm;
        let task = $this.closest('.button-delete-all-mfr').data('task');

        if (form.boxchecked.value == 0) {
            alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));
        } else if (confirm(Joomla.JText._('COM_SELLACIOUS_USERS_DELETE_MANUFACTURERS_WITH_PRODUCTS_WARNING_MSG'))) {
            Joomla.submitform(task, form, 0);
        }

        return false;
    });

    $('.button-delete-mfr').on('click', function () {
        let $this = $(this);
        let form = document.adminForm;
        let task = $this.closest('.button-delete-mfr').data('task');

        if (form.boxchecked.value == 0) {
            alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));
        } else if (confirm(Joomla.JText._('COM_SELLACIOUS_USERS_DELETE_MANUFACTURERS_WITHOUT_PRODUCTS_WARNING_MSG'))) {
            Joomla.submitform(task, form, 0);
        }

        return false;
    });
});
