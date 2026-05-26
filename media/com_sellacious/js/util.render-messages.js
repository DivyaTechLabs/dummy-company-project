/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
	$.fn.extend({
		renderInlineMessages(messages, timeOut = null) {
			const self = this;
			self.removeInlineMessages();
			for (let type in messages) {
				if (!messages.hasOwnProperty(type)) continue;
				let message = `<div class="sella-msg-box alert alert-${type} alert-dismissible fade in" role="alert">`
					+ `<button type="button" class="close" data-dismiss="alert" aria-label="Close">`
					+ `<span aria-hidden="true">&times;</span>`
					+ `</button>`;
				for (let i = messages[type].length - 1; i >= 0; i--) message += messages[type][i] + '\n';
				message += '</div>';
				$(message).insertAfter(self);
			}
			if (timeOut !== null) {
				self.data('message-timeout', setTimeout(() => self.removeInlineMessages(), timeOut));
			}
		},
		removeInlineMessages() {
			const self = this;
			const timer = self.data('message-timeout');
			if (timer) {
				clearTimeout(timer);
				self.data('message-timeout', null);
				self.next('.sella-msg-box').fadeOut(2000, () => self.next('.sella-msg-box').remove());
			} else {
				self.next('.sella-msg-box').remove();
			}
		}
	});
})(jQuery);
