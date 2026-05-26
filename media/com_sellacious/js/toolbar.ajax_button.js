/**
 * @version     __DEPLOY_VERSION__
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
(function ($) {
	$(document).ready(function () {
		$(document).on('click', '.btn-ajax-task', function (e) {
			e.preventDefault();

			const $btn = $(this);
			const option = $btn.data("option");
			const task = $btn.data("task");
			const $form = $("#adminForm");

			if ($form.length === 0) {
				Joomla.renderMessages({error: ['Invalid Form.']});

				return false;
			}

			let paths = Joomla.getOptions('system.paths', {});
			let base = paths.base || paths.root || '';
			let token = Joomla.getOptions('csrf.token');
			let url = base + '/index.php?option=' + option + '&task=' + task + '&format=json';

			const formData = new FormData($form[0]);
			formData.append("option", option);
			formData.append("task", task);
			formData.append(token, 1);

			$.ajax({
				url: url,
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				cache: false,
				dataType: 'json',
				beforeSend: function () {
					$btn.prop("disabled", true).addClass("loading");
				},
				complete: function () {
					$btn.prop("disabled", false).removeClass("loading");
				}
			}).done(function (response) {
				if (response.success) {
					if (response.message) {
						Joomla.renderMessages({success: [response.message]});
					}
				} else {
					if (response.message) {
						Joomla.renderMessages({error: [response.message]});
					}
				}
			}).fail(function (jqXHR) {
				Joomla.renderMessages({error: ['There was an error while processing your request. Please try later.']});
				console.log(jqXHR.responseText);
			});
		});
	});
})(jQuery);
