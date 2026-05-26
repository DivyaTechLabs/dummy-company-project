/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <info@bhartiy.com>
 * @copyright   Copyright (C) 2012-2023 Bhartiy Web Technologies. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

jQuery(function ($) {
	window.SellaInitTurnstile = function ($captchaElement) {
		'use strict';

		let id = $captchaElement.attr('id');
		let siteKey = $captchaElement.attr('data-sitekey');

		if (turnstile === undefined) {
			return;
		}

		turnstile.render("#" + id, {
			sitekey: siteKey,
			theme: "light",
			size: "flexible"
		});
	}
});
