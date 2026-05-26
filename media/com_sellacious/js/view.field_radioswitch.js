/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */
function radioSwitchTask(id, option, task, cid, prefix, form) {
    var f = form || document.adminForm,
        i = 0, cbx,
        cb = jQuery(f).find('#' + id);

    if (!cb) return false;

    cb.checked = true;

    jQuery(f).append('<input type="hidden" name="cid" value="' + cid + '">')

    let searchParams = new URLSearchParams(window.location.href);
    searchParams.set('option', option)
    searchParams.set('task', task)

    f.action = `${location.pathname}?${searchParams}`;

    Joomla.submitform(task);

    return false;
}
