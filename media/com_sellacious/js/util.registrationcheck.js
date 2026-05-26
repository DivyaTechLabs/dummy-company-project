/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 *
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Rajesh Lohar <hello@codeacious.tech> - https://www.codeacious.tech
 */

(function ($) {
	$(document).on('focusout', '.check_if_exist', function() {
		const token      = Joomla.getOptions('csrf.token');
		var currentField = this;
		var fieldName    = $(currentField).attr('name');

		if (fieldName == 'jform[email]' || fieldName == 'jform[username]') {
			var field = fieldName.substring(6, fieldName.length - 1);
		} else {
			 var field = fieldName.substring(15, fieldName.length - 1);
		}

		var value = $(currentField).val();

		var data = {
			field: field,
			value: value
		};

		data[token] = 1;

		if (value != '') {
			$.ajax({
				url: 'index.php?option=com_sellacious&task=user.validateUnique',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: data,
				success(response) {
					showMessage(response, currentField, field);
				},
				error(response) {
					showMessage(response, currentField, field);
				}
			});
		}
	});

	$(document).on('focusout', '.check_if_not_exist', function() {
		const token      = Joomla.getOptions('csrf.token');
		var currentField = this;
		var fieldName    = $(currentField).attr('name');

		if (fieldName == 'jform[email]' || fieldName == 'jform[username]') {
			var field = fieldName.substring(6, fieldName.length - 1);
		} else {
			 var field = fieldName.substring(15, fieldName.length - 1);
		}

		var value = $(currentField).val();

		var data = {
			field: field,
			value: value,
			type_of_check: 'not_exists',
			show_login_link: false
		};

		data[token] = 1;

		if (value != '') {
			$.ajax({
				url: 'index.php?option=com_sellacious&task=user.validateUnique',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: data,
				success(response) {
					showMessage(response, currentField, field);
				},
				error(response) {
					showMessage(response, currentField, field);
				}
			});
		}
	});

	function showMessage (response, currentField, field) {
		var id = $(currentField).attr('id');

		if (response.data) {
			$('#' + id).addClass('invalid').attr('aria-invalid', 'true');
			$('#' + id + '-lbl').addClass('invalid');
			$('.invalid_' + field).remove();
			$('#' + id).after('<label class="invalid_' + field + '">' + response.message + '<label>');
		} else {
			$('.invalid_' + field).remove();
			$('#' + id).removeClass("invalid").attr('aria-invalid', 'false');
			$('#' + id + "-lbl").removeClass("invalid");
		}
	}
})(jQuery);
