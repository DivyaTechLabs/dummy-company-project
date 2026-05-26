/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

(function ($) {
	$(document).ready(function () {
		var validateUniqueField = function ($field) {
			let $form = $field.closest('form');
			var value = $field.val();

			if (!value) {
				return;
			}

			var token = Joomla.getOptions('csrf.token');
			var data = $form.serializeArray();
			var uniqueFieldName = $field.attr('name').split(/[[\]]{1,2}/);

			uniqueFieldName = uniqueFieldName.filter(function (el) {
				return el != "";
			});


			uniqueFieldName = uniqueFieldName.filter(function (el) {
				return el != "";
			});


			if (uniqueFieldName.length < 3) {
				return;
			}

			let group = uniqueFieldName.length == 3 ? uniqueFieldName[1] : uniqueFieldName[1] + '.' + uniqueFieldName[2];
			let name = uniqueFieldName[uniqueFieldName.length - 1];

			data.push({name: 'uniquefield_group', value: group});
			data.push({name: 'uniquefield_name', value: name});
			data.push({name: 'uniquefield_value', value: value});
			data.push({name: 'option', value: 'com_sellacious'});
			data.push({name: 'task', value: 'variant.validateUniqueFieldAjax'});
			data.push({name: token, value: 1});

			$.ajax({
				url: 'index.php',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: data,
				async: false
			}).done(function (response) {
				$field.next('.unique-field-status').remove();

				if ($field.hasClass('validate-unique')) {
					if (response.success == true) {
						$field.attr('data-unique', 'true');

						let msg = Joomla.JText._('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_STATUS_SUCCESS');
						let html = `<span class="unique-field-status success" title="${msg}"><i class="fa fa-check-circle"></i></span>`;
						$(html).appendTo($field.parent());
						$('.unique-field-status').tooltip();
					} else {
						$field.attr('data-unique', 'false');

						let msg = Joomla.JText._('COM_SELLACIOUS_PRODUCT_FIELD_UNIQUE_FIELD_STATUS_FAILURE');
						let html = `<span class="unique-field-status failed" title="${msg}"><i class="fa fa-times-circle"></i></span>`;
						$(html).appendTo($field.parent());
						$('.unique-field-status').tooltip();
					}
				}

				let $container = $field.closest('.input-row');

				if (response.message) {
					$container.renderInlineMessages({warning: [response.message]});
				} else {
					$container.removeInlineMessages();
				}
			}).fail(function ($xhr) {
				Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
			});
		};

		$('.validate-unique').on('input', function(){
			let $field = $(this);
			let $container = $field.closest('.input-row');

			// If field is empty, remove the unique status and message
			if ($field.val().trim() == '') {
				$field.next('.unique-field-status').remove();
				$container.removeInlineMessages();
			}
		});

		document.formvalidator.setHandler('unique', function(value, element) {
			validateUniqueField($(element));

			return $(element).attr('data-unique') != 'false';
		});
	});
})(jQuery);
