/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
SellaciousViewAddresses = function () {
	this.token = '__INVALID_TOKEN__';
	this.hash = '';
	this.baseUrl = '';
	this.ajax = null;

	return this;
};

jQuery(function ($) {

	SellaciousViewAddresses.prototype = {
		elements: {
			container: '#addresses',
			editor: '#address-editor',
			viewer: '#address-viewer',
			boxes_container: '#address-items',
			modals_container: '#address-modals',
			box_single_class: '.address-item',
			modal_form: '.address-form-content'
		},

		element: function (name, selectorOnly) {
			return selectorOnly ? this.elements[name] : this.container.find(this.elements[name]);
		},

		init: function (elements) {
			var $this = this;

			$.extend($this.elements, elements);
			$this.container = $($this.elements.container);

			var paths = Joomla.getOptions('system.paths', {});
			$this.baseUrl = (paths.base || paths.root || '') + '/index.php';

			$this.container

				.on('click', '.remove-address', function () {
					var address_id = $(this).data('id');
					if (address_id && confirm(Joomla.JText._('COM_SELLACIOUS_USER_CONFIRM_ADDRESS_REMOVE_MESSAGE')))
						$this.remove(address_id);
				});

			if ($('#ctech-modal-wrapper').length) {
				$('#address-modals').appendTo('#ctech-modal-wrapper');
				$('#address-form-0').appendTo('#ctech-modal-wrapper')
			} else {
				$('body').append('<div class="ctech-wrapper" id="ctech-modal-wrapper"></div>');
				$('#address-modals').appendTo('#ctech-modal-wrapper');
				$('#address-form-0').appendTo('#ctech-modal-wrapper')
			}

			$(document).on('click', '.btn-save-address', function () {
				var formKey = $this.element('modal_form', true);
				var $form = $(this).closest('.ctech-modal').find(formKey);
				var data = $this.validate($form);

				if (data) $this.save(data, function () {
					// Todo: Reset the form filled values in add new address
				});
			});

			$(document).on('change', '.address-country', function (e){
				var country = parseInt($(this).val());
				var form = $(this).closest('.address-form');
				var modalBody = form.closest('.ctech-modal-body');
				var addressId = form.find('.address-id').val();

				if (country > 0) {
					var data = {
						option: 'com_sellacious',
						task: 'cart.getAddressFormAjax',
						country_id: country,
						address_id: addressId,
						format: 'json'
					};
					data[$this.token] = 1;
					$this.ajax = $.ajax({
						url: $this.baseUrl,
						type: 'POST',
						dataType: 'json',
						cache: false,
						data: data,
						beforeSend: function () {
							var $overlay = modalBody.find('.ajax-overlay');
							if (!$overlay.length) {
								$overlay = $('<div>', {'class': 'ajax-overlay'});
								modalBody.append($overlay);
							}
							modalBody.toggleClass('ajax-running', true);
						},
						complete: function () {
							modalBody.toggleClass('ajax-running', false);
						}
					}).done(function (response) {
						if (response.success) {
							form.replaceWith(response.data.html);

							$('.ctech-show.ctech-modal').find('.hasTooltip').tooltip();
							$('.ctech-show.ctech-modal').find('select.hasSelect2').select2();
							$('.ctech-show.ctech-modal').popover({trigger: 'hover'});
						}
					});
				}
			});

			this.loadEditor();
		},

		loadEditor: function () {
			var $this = this;
			if ($this.ajax) $this.ajax.abort();

			$('.ctech-modal-backdrop').remove();

			$this.element('boxes_container').html('<br><h3>' + Joomla.JText._("COM_SELLACIOUS_UI_PROGRESS_WAIT_MESSAGE") + '</h3>').removeClass('hidden');
			$this.element('modals_container').html('');

			var data = {
				option: 'com_sellacious',
				task: 'user.getAddressesHtmlAjax'
			};
			data[$this.token] = 1;
			$this.ajax = $.ajax({
				url: $this.baseUrl,
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: data
			}).done(function (response) {
				if (response.status === 1031) { // Not logged in
					Joomla.renderMessages({warning: [response.message]});
				} else if (response.status === 1032) {
					$this.element('boxes_container').html(response.data[0]);
					$($this.element('modals_container', true)).html(response.data[1]);

					$this.element('boxes_container').find('.hasTooltip').tooltip();
					$this.element('boxes_container').find('.hasSelect2').select2();
					$this.element('boxes_container').popover({trigger: 'hover'});

					$($this.element('modals_container', true)).find('.hasTooltip').tooltip();
					$($this.element('modals_container', true)).find('.hasSelect2').select2();
					$($this.element('modals_container', true)).popover({trigger: 'hover'});
				} else {
					$this.element('boxes_container').html('<a class="ctech-btn ctech-btn-small ctech-pull-right btn-refresh ctech-btn-default margin-5">' +
						'<i class="fa fa-sync"></i> </a><div class="clearfix"></div>');
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(function (jqXHR) {
				$this.element('boxes_container').html('<a class="ctech-btn ctech-btn-sm ctech-float-right btn-refresh ctech-btn-default margin-5">' +
					'<i class="fa fa-sync"></i> </a><div class="clearfix"></div>');
				Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
				console.log(jqXHR.responseText);
			}).always(function () {
				$('select').select2();
			});
		},

		remove: function (address_id) {
			var $this = this;
			if ($this.ajax) $this.ajax.abort();
			var data = {
				option: 'com_sellacious',
				task: 'user.removeAddressAjax',
				id: address_id
			};
			data[$this.token] = 1;
			$this.ajax = $.ajax({
				url: $this.baseUrl,
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: data
			}).done(function (response) {
				if (response.status === 1031) {
					// Not logged in
					Joomla.renderMessages({warning: [response.message]});
				} else if (response.status === 1033) {
					// Removed
					Joomla.renderMessages({success: [response.message]});
					$this.loadEditor();
				} else {
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(function (jqXHR) {
				Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
				console.log(jqXHR.responseText);
			});
		},

		getFormFields: function ($form) {
			let $formFields = {};

			if ($form.length) {
				$form.find('[class*=" address-"],[class^="address-"]').each(function () {
					var field = $(this).attr('class').match(/address-([\w]+)/i);
					if (field) $formFields[field[1]] = $(this).is('.required') ? 1 : 0;
				});
			}

			return $formFields;
		},

		validate: function ($form) {
			var $this = this;
			var data = {};
			var invalid = {};
			var valid = true;

			var fields = $this.getFormFields($form);

			$.each(fields, function (fieldKey, required) {
				var field = $form.find('.address-' + fieldKey);
				var field_input = field.is('fieldset') ? field.find('input:checked') : field.filter(':input');
				var labels = $(field).closest('tr').find('label');
				var value = $.trim(field_input.val());
				if (required && value === '') {
					field_input.addClass('invalid');
					labels.addClass('invalid');
					valid = false;
					invalid[fieldKey] = value;
				} else {
					field_input.removeClass('invalid');
					labels.removeClass('invalid');
					data[fieldKey] = value;
				}
			});
			if (valid)
				return data;
			Joomla.renderMessages({warning: ['Invalid or incomplete address form.']});
			console.log('Invalid form:', data, invalid);
			return false;
		},

		save: function (address, callback) {
			var $this = this;

			if ($this.ajax) $this.ajax.abort();

			if (!address.hasOwnProperty('name') || address.name == '') {
				middle = address.middle_name ? ' ' + address.middle_name : ''
				last = address.last_name ? ' ' + address.last_name : ''
				first = address.first_name ? address.first_name : ''
				address.name = first + middle + last
			}

			const id = address.id || '0'

			var data = {
				option: 'com_sellacious',
				task: 'user.saveAddressAjax',
				address: address,
				id: id
			};
			data[$this.token] = 1;

			$this.ajax = $.ajax({
				url: $this.baseUrl,
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: data
			}).done(function (response) {
				if (response.status === 1031) { // Not logged in
					$this.container.find('#address-form-' + id).ctechmodal('hide');
					Joomla.renderMessages({warning: [response.message]});
				} else if (response.status === 1035) { // Saved
					$('#address-form-' + id).find('input, textarea, select, radio').val('')
					$('#address-form-' + id).ctechmodal('hide');
					Joomla.renderMessages({success: [response.message]});
					$this.loadEditor();
					if (typeof callback === 'function') callback();
				} else {
					alert(response.message);
				}
			}).fail(function (jqXHR) {
				Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
				console.log(jqXHR.responseText);
			});
		}
	};

	$(document).ready(function () {
		var o = new SellaciousViewAddresses;
		o.token = Joomla.getOptions('csrf.token');
		o.init();
		$('#addresses').find('select').select2();
	});
});

