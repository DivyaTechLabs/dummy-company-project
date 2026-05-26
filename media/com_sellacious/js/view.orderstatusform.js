/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
(function ($) {
	// Fixed version of jQuery.clone function
	(function (original) {
		$.fn.clone = function () {
			let result = original.apply(this, arguments),
				o_textarea = this.find('textarea').add(this.filter('textarea')),
				r_textarea = result.find('textarea').add(result.filter('textarea')),
				o_select = this.find('select').add(this.filter('select')),
				r_select = result.find('select').add(result.filter('select'));

			let i, l;
			for (i = 0, l = o_textarea.length; i < l; ++i) $(r_textarea[i]).val($(o_textarea[i]).val());
			for (i = 0, l = o_select.length; i < l; ++i) r_select[i].selectedIndex = o_select[i].selectedIndex;

			return result;
		};
	})($.fn.clone);

	$(document).ready(function () {
		$('select').select2();

		const popOver = function () {
			$('select').select2();

			$('.form-label').each((k, el) => {
				const label = $(el).find('label');
				const info = ' <sup><i class="fa fa-question-circle"></i></sup>';
				if (label.hasClass('hasPopover') || label.hasClass('hasTooltip')) {
					label.append(info);
				}
			});

			$('.hasCalendar').addClass('calendar-input');
			$('.hasPopover').popover({"html": true, "trigger": "hover focus", "container": "body"});
			$('.hasCalendar.calendar-input').each(function () {
				Calendar.setup({
					inputField: this.id,
					ifFormat: $(this).data('format'),
					button: `${this.id}_img`,
					align: 'Tl',
					singleClick: true
				});
			});
			$('.minicolors').each(function () {
				$(this).minicolors({
					control: $(this).attr('data-control') || 'hue',
					format: $(this).attr('data-validate') === 'color' ? 'hex' : ($(this).attr('data-format') === 'rgba' ? 'rgb' : $(this).attr('data-format')) || 'hex',
					keywords: $(this).attr('data-keywords') || '',
					opacity: $(this).attr('data-format') === 'rgba' ? true : false || false,
					position: $(this).attr('data-position') || 'default',
					theme: 'bootstrap'
				});
			});

			$('[data-uploader]').uploader();
		}

		let saveItemStatusAjax = function ($form, formData, isApply = false, contentType = 'application/x-www-form-urlencoded; charset=UTF-8', processData = true) {
			$.ajax({
				url: 'index.php',
				type: 'POST',
				dataType: 'json',
				cache: false,
				contentType: contentType,
				processData: processData,
				data: formData
			}).done(function (response) {
				if (response.status == 1) {
					$form.find(':input').addClass('ajax-success');

					Joomla.renderMessages({success: [response.message]});

					if (isApply) {
						Joomla.loadingLayer('hide');
						$('#toolbar-cancel button').toggleClass('button-cancel button-cancel-refresh');
						$('.button-cancel-refresh', '#toolbar-cancel').find('span').text(Joomla.JText._('COM_SELLACIOUS_ORDER_STATUSFORM_CLOSE_AND_REFRESH'));
						window.parent.jQuery('.iframe-drawer-close').unbind('click');
						window.parent.jQuery('.iframe-drawer-close').one('click', function () {
							Joomla.renderMessages({info: [Joomla.JText._('COM_SELLACIOUS_ORDER_STATUSFORM_REFRESH_ORDERS_VIEW')]});
							window.parent.location.reload();
						});

						if (response.data.is_return || response.data.is_exchange) {
							$('.oi-status-list').remove();
							$form.find('tbody').empty();
							$('.osf-toolbar #toolbar-save, .osf-toolbar #toolbar-apply').remove();
						} else if (response.data.statuses !== undefined) {
							$('.select2-container.oi-status-list').remove();
							$('#item-details').html(response.item_details);
							$('select.oi-status-list').replaceWith(response.data.statuses);
							$('.oi-status-list').select2();
						}

						if ($('select.oi-status-list').length) {
							$('select.oi-status-list').trigger('change');
						}

						updateLog();
					} else if (response.return) {
						setTimeout(function () {
							Joomla.renderMessages({info: [Joomla.JText._('COM_SELLACIOUS_ORDER_STATUSFORM_REFRESH_ORDERS_VIEW')]});
							Joomla.loadingLayer('show');
							window.parent.location.reload();
						}, 2000);
					} else {
						setTimeout(function () {
							Joomla.renderMessages({info: [Joomla.JText._('COM_SELLACIOUS_ORDER_STATUSFORM_CLOSING_WINDOW')]});
							Joomla.loadingLayer('show');
							window.parent.location.reload(false);
						}, 2000);
					}
				} else {
					$form.find(':input').addClass('ajax-failed');
					setTimeout(function () {
						$form.find(':input').removeClass('ajax-failed');
					}, 3000);
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(function ($xhr) {
				$form.find(':input').addClass('ajax-failed');
				setTimeout(function () {
					$form.find(':input').removeClass('ajax-failed');
				}, 3000);
				console.log($xhr.responseText);
			}).always(function () {
				Joomla.loadingLayer('hide');
				$form.find('.ajax-wait').removeClass('ajax-wait').removeAttr('disabled');
			});
		};

		const updateLog = function () {
			let head = $('.status-form-table').find('thead');
			let args = $('<form>').append(head.clone()).serializeObject();
			let status = args.jform;

			$('.mfr-list li').addClass('d-none');

			let mfrListItem = $('.mfr-list').find(`li[data-selleruid="${status.seller_uid}"]`);

			if (mfrListItem.length === 1) {
				mfrListItem.css({listStyle: 'none'});
				$('.mfr-list').css({padding: 0});
			} else {
				$('.mfr-list').css({padding: '0 15px'});
			}

			if (head.find('select[name="jform[seller_uid]"]').length) {
				status.seller_uid = head.find('select[name="jform[seller_uid]"]').select2('data').id;
			}

			if (head.find('select[name="jform[seller_uid]"]').length || $('[name="jform[seller_uid]"]', head).val()) {
				mfrListItem.removeClass('d-none');
			}

			$('.status-log-container').empty();
			let token = Joomla.getOptions('csrf.token');

			let data = {
				option: 'com_sellacious',
				task: 'orders.getItemStatusLogAjax',
				jform: {
					order_id: status.order_id,
				}
			};
			data[token] = 1;

			if (status.seller_exclusive == 1 && status.seller_uid) {
				data.jform.seller_uid = status.seller_uid;
			}

			if (status.item_uid) {
				data.jform.item_uid = status.item_uid;
			}

			if (status.shipping_rule) {
				data.jform.shipping_rule = status.shipping_rule;
			}

			$.ajax({
				url: 'index.php',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: data,
				success: function (response) {
					if (response.status == 1) {
						$('.status-log-container').html(response.data);
					} else {
						Joomla.renderMessages({warning: [response.message]});
					}
				},
				error: function ($xhr) {
					console.log($xhr.responseText);
				}
			});
		};

		updateLog();

		$(document).on('change', 'select.order-status-list', function () {
			let $formTable = $(this).closest('.status-form-table');

			let token = Joomla.getOptions('csrf.token');
			let head = $formTable.find('thead');
			let foot = $formTable.find('tfoot');

			let $table = $('<table>').append(head.clone()).append(foot.clone());
			let values = $('<form>').append($table).serializeObject();
			let $data = $.extend({}, values, {
				option: 'com_sellacious',
				task: 'orders.getItemStatusFormAjax'
			});
			$data[token] = 1;

			if ($data.jform.status === "") {
				$data.jform.status = $('.order-status-list').select2('data').id;
			}

			let sellerUid = $formTable.find('select[name="jform[seller_uid]"]').select2('data').id;
			let shippedStatuses = Joomla.getOptions('shippedStatuses');
			let className = sellerUid ? '.seller-' + sellerUid : '';
			$('.shipment_form_details' + className).not('.active').toggleClass('d-none', !shippedStatuses.includes($data.jform.status));
			$formTable.find('> tbody').empty().append($('#row-message-template').html());

			$.ajax({
				url: 'index.php',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: $data
			}).done(function (response) {
				if (response.status == 1) {
					$formTable.find('> tbody').empty();
					let html = $(response.data);
					html.find('.textarea,.inputbox').not('input:checkbox').addClass('form-control').attr('form', 'order-status-form');
					$formTable.find('> tbody').append(html);

					popOver();
				} else {
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(function ($xhr) {
				Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
			});
		});

		$('select.order-status-list').trigger('change');

		$(document).on('change', 'select.oi-status-list', function () {
			let $formTable = $(this).closest('.status-form-table');

			let token = Joomla.getOptions('csrf.token');
			let head = $formTable.find('thead');

			let $table = $('<table>').append(head.clone());
			let values = $('<form>').append($table).serializeObject();
			let $data = $.extend({}, values, {
				option: 'com_sellacious',
				task: 'orders.getItemStatusFormAjax'
			});
			$data[token] = 1;

			if ($data.jform.status === "") {
				$data.jform.status = $('.oi-status-list').select2('data').id;
			}

			let shippedStatuses = Joomla.getOptions('shippedStatuses');
			$('.shipment_form_details').toggleClass('d-none', !shippedStatuses.includes($data.jform.status));

			$formTable.find('> tbody').empty().append('<tr><td colspan="2"><h5 class="red">' + Joomla.JText._("COM_SELLACIOUS_UI_PROGRESS_WAIT_MESSAGE") + '</h5></td></tr>');

			$.ajax({
				url: 'index.php',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: $data
			}).done(function (response) {
				if (response.status == 1) {
					Joomla.removeMessages();
					$formTable.find('> tbody').empty();
					let html = $(response.data);
					html.find('.textarea,.inputbox').not('input:checkbox').addClass('form-control').attr('form', 'item-status-form');
					$formTable.find('> tbody').append(html);

					popOver();
				} else {
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(function ($xhr) {
				console.log($xhr.responseText);
			});
		});

		$('select.oi-status-list').trigger('change');

		$('select.order-sellers-list').change(function () {
			let $this = $(this);
			let $formTable = $this.closest('.status-form-table');

			updateLog();

			let token = Joomla.getOptions('csrf.token');
			let head = $formTable.find('thead');
			let foot = $formTable.find('tfoot');

			let $table = $('<table>').append(head.clone()).append(foot.clone());
			let values = $('<form>').append($table).serializeObject();
			let $data = $.extend({}, values, {
				option: 'com_sellacious',
				task: 'orders.getSellerStatusesAjax'
			});
			$data[token] = 1;

			$data.jform.seller_uid = $formTable.find('select[name="jform[seller_uid]"]').select2('data').id;
			let sellerUid = $formTable.find('select[name="jform[seller_uid]"]').select2('data').id;
			let className = sellerUid ? '.seller-' + sellerUid : '';
			$('.shipment_form_details').not(className).addClass('d-none');
			$('.shipment_form_details.active' + className).removeClass('d-none');
			$('.shipment_form_details' + className).not('.d-none').addClass('active')

			$formTable.find(".btn-order-status-save").attr('disabled', true);

			$.ajax({
				url: 'index.php',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: $data
			}).done(function (response) {
				if (response.success) {
					$formTable.find(".btn-order-status-save").attr('disabled', false);
					$formTable.find('.order-status-list').select2('destroy');
					$formTable.find('.order-status-list').replaceWith(response.data);
					$formTable.find('.order-status-list').select2();
					$formTable.find('.order-status-list').trigger('change');
				} else {
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(function ($xhr) {
				Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
			});
		});

		$('.btn-order-status-save, .btn-order-status-apply').click(function () {
			try {
				let $this = $(this);
				let $form = $('.status-form-table');
				let $form_clone = $form.clone();
				let isApply = $this.hasClass('btn-order-status-apply');

				let inputs = $form_clone.find(':input');
				let values = $('<form>').append($form_clone).serializeObject();

				if ($form.find('#jform_notes').attr('required') && (values.jform.notes == undefined || values.jform.notes == '')) {
					Joomla.renderMessages({warning: [Joomla.JText._('COM_SELLACIOUS_ORDERS_STATUS_NOTES_MISSING')]});
					return false;
				}

				if (!document.formvalidator.isValid($form_clone[0])) {
					alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
					return false;
				}

				// Tweak to include array indexes which otherwise gets ignored due to numeric fist character.
				$.each(inputs, function () {
					let s = $(this).attr('name');
					/^\d/.test(s) && (values[s] = $(this).val());
				});

				let $data = $.extend({}, values, {
					option: 'com_sellacious',
					task: 'orders.setOrderStatusAjax'
				});

				if ($data.jform.seller_uid === "") {
					$data.jform.seller_uid = $form.find('select[name="jform[seller_uid]"]').select2('data').id;
				}

				if ($data.jform.status === "") {
					$data.jform.status = $('.order-status-list').select2('data').id;
				}

				$form.find('tbody').find(':input').not(':disabled').addClass('ajax-wait').attr('disabled', 'disabled');

				if (isApply) {
					Joomla.loadingLayer('show');
				}

				// todo: We should run validation against the selected form
				if ($data['jform']) $.ajax({
					url: 'index.php',
					type: 'POST',
					dataType: 'json',
					cache: false,
					data: $data
				}).done(function (response) {
					if (response.success) {
						$form.find(':input').addClass('ajax-success');
						setTimeout(function () {
							$form.find(':input').removeClass('ajax-success');
						}, 3000);

						Joomla.renderMessages({success: [response.message]});

						if (isApply) {
							Joomla.loadingLayer('hide');
							$('select.order-sellers-list').triggerHandler('change');
							$('#toolbar-cancel button').toggleClass('button-cancel button-cancel-refresh');
							$('.button-cancel-refresh', '#toolbar-cancel').find('span').text(Joomla.JText._('COM_SELLACIOUS_ORDER_STATUSFORM_CLOSE_AND_REFRESH'));
							window.parent.jQuery('.iframe-drawer-close').unbind('click');
							window.parent.jQuery('.iframe-drawer-close').one('click', function () {
								Joomla.renderMessages({info: [Joomla.JText._('COM_SELLACIOUS_ORDER_STATUSFORM_REFRESH_ORDERS_VIEW')]});
								window.parent.location.reload();
							});

							updateLog();
						} else if (response.return) {
							setTimeout(function () {
								Joomla.renderMessages({info: [Joomla.JText._('COM_SELLACIOUS_ORDER_STATUSFORM_REFRESH_ORDERS_VIEW')]});
								Joomla.loadingLayer('show');
								window.parent.location.reload();
							}, 2000);
						} else {
							setTimeout(function () {
								Joomla.renderMessages({info: [Joomla.JText._('COM_SELLACIOUS_ORDER_STATUSFORM_CLOSING_WINDOW')]});
								Joomla.loadingLayer('show');
								window.parent.location.reload(false);
							}, 2000);
						}
					} else {
						$form.find(':input').addClass('ajax-failed');
						setTimeout(function () {
							$form.find(':input').removeClass('ajax-failed');
						}, 3000);
						Joomla.renderMessages({warning: [response.message]});
					}
				}).fail(function ($xhr) {
					$form.find(':input').addClass('ajax-failed');
					setTimeout(function () {
						$form.find(':input').removeClass('ajax-failed');
					}, 3000);
					Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
				}).always(function () {
					$form.find('.ajax-wait').removeClass('ajax-wait').removeAttr('disabled');

					if (isApply) {
						Joomla.loadingLayer('hide');
					}
				});
			} catch (e) {
				console.log(e);
			}
		});

		$('.item-status .btn').on('click', function () {
			let input = $(this).find('input');
			let val = input.val();

			let $formTable = $(this).closest('.status-form-table');

			let $id = input.attr('id');

			if ($id == 'status_returned_partial' || $id == 'status_cancelled_partial') {
				$('input[name="jform[partial]"]').val(1);
			} else {
				$('input[name="jform[partial]"]').val(0);
			}

			let head = $formTable.find('thead');
			let $table = $('<table>').append(head.clone());
			let values = $('<form>').append($table).serializeObject();
			let $data = $.extend({}, values, {
				option: 'com_sellacious',
				task: 'orders.getItemStatusFormAjax'
			});

			$data.jform.status = val;

			let token = Joomla.getOptions('csrf.token');
			$data[token] = 1;

			Joomla.loadingLayer("show");

			$.ajax({
				url: 'index.php',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: $data
			}).done(function (response) {
				if (response.status == 1) {
					$formTable.find('> tbody').empty();
					let html = $(response.data);
					html.find('.textarea,.inputbox').not('input:checkbox').addClass('form-control');
					$formTable.find('> tbody').append(html);
				} else {
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(function ($xhr) {
				console.log($xhr.responseText);
			}).always(function () {
				Joomla.loadingLayer("hide");
			});
		});

		$('.btn-message-return').on('click', function () {
			let $this = $(this);
			let refId = $this.data('ref-id');

			if (refId && window.parent && window.parent.jQuery('a[href="#return-messages-' + refId + '"]')) {
				window.parent.jQuery('#return-messages-' + refId).ctechmodal('show');
			}
		});

		$('.btn-message-exchange').on('click', function () {
			let $this = $(this);
			let refId = $this.data('ref-id');

			if (refId && window.parent && window.parent.jQuery('a[href="#exchange-messages-' + refId + '"]')) {
				window.parent.jQuery('#exchange-messages-' + refId).ctechmodal('show');
			}
		});

		$('.btn-message-cancellation').on('click', function () {
			let $this = $(this);
			let refId = $this.data('ref-id');

			if (refId && window.parent && window.parent.jQuery('a[href="#cancellation-messages-' + refId + '"]')) {
				window.parent.jQuery('#cancellation-messages-' + refId).ctechmodal('show');
			}
		});

		$(document).on('input', '#jform_refunded_amount', function () {
			if (parseFloat($(this).val()) > parseFloat($('#jform_total_amount').val())) {
				$(this).closest('.input-group').renderInlineMessages({warning: [Joomla.JText._('COM_SELLACIOUS_ORDERS_STATUS_REFUNDED_AMOUNT_EXCEEDS_ERROR')]});
			} else {
				$(this).closest('.input-group').removeInlineMessages();
			}
		});

		$(document).on('input', '#jform_refunded_amount_admin, #jform_refunded_amount_seller', function () {
			let value = parseFloat($('#jform_refunded_amount_admin').val()) + parseFloat($('#jform_refunded_amount_seller').val());

			if (value > parseFloat($('#jform_total_amount').val())) {
				$(this).closest('.input-group').renderInlineMessages({warning: [Joomla.JText._('COM_SELLACIOUS_ORDERS_STATUS_REFUNDED_AMOUNT_EXCEEDS_ERROR')]});
			} else {
				$(this).closest('.input-group').removeInlineMessages();
			}
		});

		$('.btn-oi-status-save, .btn-oi-status-apply').click(function () {
			try {
				let $this = $(this);
				let $form = $('form.item-status-form');
				let isApply = $this.hasClass('btn-oi-status-apply');

				var formData = new FormData($form[0]);

				if ($('.item-status').length && !$('.item-status input[type="radio"]:checked').length) {
					$('.item-status').renderInlineMessages({warning: [Joomla.JText._('COM_SELLACIOUS_ORDERS_STATUS_RETURN_ACTION_MISSING_ERROR')]});
					return false;
				}

				if (!document.formvalidator.isValid($form[0])) {
					alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
					return false;
				}

				formData.append('option', 'com_sellacious');
				formData.append('task', 'orders.setItemStatusAjax');

				if (formData.get('jform[status]') === "") {
					formData.append('jform[status]', $('.oi-status-list').select2('data').id);
				}

				let inputs = $('.status-form-table tbody', $form).find(':input');
				inputs.each(function () {
					formData.append(this.name, this.value);
				});

				if (isApply) {
					Joomla.loadingLayer('show');
					formData.append('get_next_statuses', 1);
				}

				$form.find('tbody').find(':input').not(':disabled').addClass('ajax-wait').attr('disabled', 'disabled');

				saveItemStatusAjax($form, formData, isApply, false, false);
			} catch (e) {
				console.log(e);
			}
		});

		$('.btn-rma-status-save').click(function () {
			try {
				var $form = $('form.rma-status-form');
				var formData = new FormData($form[0]);

				if ($('.item-status').length && !$('.item-status input[type="radio"]:checked').length) {
					$('.item-status').renderInlineMessages({warning: [Joomla.JText._('COM_SELLACIOUS_ORDERS_STATUS_RETURN_ACTION_MISSING_ERROR')]});
					return false;
				}

				if (!document.formvalidator.isValid($form)) {
					alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
					return false;
				}

				// In case we don't get the status value
				if (formData.get('jform[status]') === "") {
					formData.append('jform[status]', $('.oi-status-list').select2('data').id);
				}

				$form.find('tbody').find(':input').not(':disabled').addClass('ajax-wait').attr('disabled', 'disabled');

				saveItemStatusAjax($form, formData, false, false, false);
			} catch (e) {
				console.log(e);
			}
		});
	});
})(jQuery);
