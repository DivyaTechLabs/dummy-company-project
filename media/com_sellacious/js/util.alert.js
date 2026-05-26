/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

function alertError(message) {
	jQuery.smallBox({
		title: "Error!",
		content: message,
		color: "#df481d",
		iconSmall: "fa fa-times bounce animated",
		timeout: 4000,
		sound: false
	});
}

function alertSuccess(message) {
	jQuery.smallBox({
		title: "Success!",
		content: message,
		color: "#468847",
		iconSmall: "fa fa-times bounce animated",
		timeout: 4000,
		sound: false
	});
}
