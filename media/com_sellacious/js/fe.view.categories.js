/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */

jQuery(document).ready(function ($) {
	$('.product_categories .alphabet-bar a').on('click', function(e) {
		e.preventDefault();
		const anchor = $(this).attr('href');
		$(anchor).get(0).scrollIntoView({behavior: "smooth", block: "top"});
	});
});
