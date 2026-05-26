/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

jQuery(document).ready(function ($) {
    $('.item_count_total').tooltip({
        html: true,
        placement: 'left',
        container: 'body',
        template: `<div class="item_count_total_tip tooltip" role="tooltip"><div class="tooltip-arrow"></div><div class="tooltip-inner"></div></div>`
    });
    
    $('.button-trash-all').on('click', function () {
        let $this = $(this);
        let form = document.adminForm;
        let task = $this.closest('.button-trash-all').data('task');

        if (form.boxchecked.value == 0) {
            alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));
        } else if (confirm(Joomla.JText._('COM_SELLACIOUS_CATEGORIES_TRASH_WITH_PRODUCTS_WARNING_MSG'))) {
            Joomla.submitform(task, form, 0);
        }

        return false;
    });

    $('.button-trash').on('click', function () {
        let $this = $(this);
        let form = document.adminForm;
        let task = $this.closest('.button-trash').data('task');

        if (form.boxchecked.value == 0) {
            alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));
        } else if (confirm(Joomla.JText._('COM_SELLACIOUS_CATEGORIES_TRASH_WITHOUT_PRODUCTS_WARNING_MSG'))) {
            Joomla.submitform(task, form, 0);
        }

        return false;
    });

  $('.button-unpublish-all').on('click', function () {
    let $this = $(this);
    let form = document.adminForm;
    let task = $this.closest('.button-unpublish-all').data('task');

    if (form.boxchecked.value == 0) {
      alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));
    } else if (confirm(Joomla.JText._('COM_SELLACIOUS_CATEGORIES_UNPUBLISH_WITH_PRODUCTS_WARNING_MSG'))) {
      Joomla.submitform(task, form, 0);
    }

    return false;
  });

  $('.button-unpublish').on('click', function () {
    let $this = $(this);
    let form = document.adminForm;
    let task = $this.closest('.button-unpublish').data('task');

    if (form.boxchecked.value == 0) {
      alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));
    } else if (confirm(Joomla.JText._('COM_SELLACIOUS_CATEGORIES_UNPUBLISH_WITHOUT_PRODUCTS_WARNING_MSG'))) {
      Joomla.submitform(task, form, 0);
    }

    return false;
  });

    $('.button-delete-all').on('click', function () {
        let $this = $(this);
        let form = document.adminForm;
        let task = $this.closest('.button-delete-all').data('task');

        if (form.boxchecked.value == 0) {
            alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));
        } else if (confirm(Joomla.JText._('COM_SELLACIOUS_CATEGORIES_DELETE_WITH_PRODUCTS_WARNING_MSG'))) {
            Joomla.submitform(task, form, 0);
        }

        return false;
    });

    $('.button-delete').on('click', function () {
        let $this = $(this);
        let form = document.adminForm;
        let task = $this.closest('.button-delete').data('task');

        if (form.boxchecked.value == 0) {
            alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));
        } else if (confirm(Joomla.JText._('COM_SELLACIOUS_CATEGORIES_DELETE_WITHOUT_PRODUCTS_WARNING_MSG'))) {
            Joomla.submitform(task, form, 0);
        }

        return false;
    });

	$('.button-publish').on('click', function () {
	   let action = $(this).hasClass('button-publish') ? 'publish' : 'unpublish';

		if (!confirm(Joomla.JText._('COM_SELLACIOUS_CATEGORIES_ACTION_CONFIRM_CATEGORIES_' + action.toUpperCase()))) {
			return false;
		}

		if (document.adminForm.boxchecked.value == 0) {
			alert(Joomla.JText._('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'));
		} else {
			Joomla.submitbutton('categories.' + action);
		}

		return false
	})

	 window.listItemTask = function (id, task) {
		if (task === 'categories.publish' || task === 'categories.unpublish') {
			let message = task.replace('.', '_')
			message = Joomla.JText._('COM_SELLACIOUS_CATEGORIES_ACTION_CONFIRM_' + message.toUpperCase());

			if (!confirm(message)) {
				return false;
			}
		}

		 return Joomla.listItemTask( id, task );
	}
});
