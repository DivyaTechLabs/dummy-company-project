/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function () {
	document.formvalidator.setHandler('mobile', function (value) {
		return /^(\+\d{1,3}[- ]?)?\d{10,12}$/.test(value);
	});
});
