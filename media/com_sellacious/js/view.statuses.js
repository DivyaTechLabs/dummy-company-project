/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

jQuery(document).ready(function ($) {
	$('.row-reference').click(function () {
		var ref = $(this).data('ref');
		var $target = $('#row-' + ref);
		if ($target.length == 0) return;
		$target.toggleClass('highlight');
		$('.highlight').not($target).removeClass('highlight');
	});
});
