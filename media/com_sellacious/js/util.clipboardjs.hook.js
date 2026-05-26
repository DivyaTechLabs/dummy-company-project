/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {
	if (typeof ClipboardJS !== 'undefined') {
		new ClipboardJS('[data-clipboardjs]', {
			text(trigger) {
				const $el = $(trigger);
				if ($el.data('clipboardjs') === 'text') {
					return $el.data('copyText');
				} else if ($el.data('clipboardjs') === 'content') {
					return $el.text();
				} else if ($el.data('clipboardjs') === 'html') {
					return $el.html();
				}
			}
		})
			.on('success', e => {
				const $element = $(e.trigger);
				let cb;
				if ($element.hasClass('hasTooltip')) {
					let tip = $element.data('cb_tooltip')
					if (typeof tip === 'undefined') {
						tip = $element.data('original-title') || $element.attr('title');
						$element.data('cb_tooltip', tip);
					}
					cb = () => $element.tooltip('destroy').attr('title', tip).tooltip();
				} else {
					cb = () => $element.tooltip('destroy');
				}

				$element.tooltip('destroy').attr('title', 'Copied!').tooltip().tooltip('show');
				setTimeout(cb, 2000);
			})
			.on('error', $.noop);
	}
})
