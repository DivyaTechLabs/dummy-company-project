/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
	$(document).ready(function () {
		var token = Joomla.getOptions('csrf.token');
		$('.checkboxes.btn-group').each(function () {
			let checkboxGrp = $(this);
			$(this).find('input[type="checkbox"]').on('change', function () {
				let name = $(this).attr('name');
				let values = $('input[name="' + name + '"]:checked').map(function () {
					return $(this).val();
				}).get();

				if (!values.length) {
					$('<input>').attr({
						type: 'hidden',
						name: name,
						value: ''
					}).appendTo(checkboxGrp);
				}
			}).triggerHandler('change')
		});

		// Todo: Optimize to be called on specific clicks and not global ones
		$(':input').on('change click', function () {
			// Layout Switcher
			var lsdChk = $('#jform_com_sellacious_list_switcher_display');
			var lsdRdo = $('#jform_com_sellacious_list_style');
			var showSwitcher = $('#jform_com_sellacious_list_style_switcher');
			var lsdOpts = lsdChk.find('input[type="checkbox"]');
			var totalChecked = 0;

			lsdOpts.each(function () {
				var cbVal = $(this).val();
				var targetOption = lsdRdo.find('input[value="' + cbVal + '"]');
				if ($(this).is(':checked')) {
					totalChecked++;
					targetOption.attr('disabled', null);
					targetOption.closest('label').removeClass('hidden');
				} else {
					targetOption.attr('disabled', 'disabled').attr('checked', null).removeAttr('active');
					targetOption.closest('label').removeClass('active').addClass('hidden');
				}
			});

			var lsdRdoAct = lsdRdo.find('input[type="radio"]:not([disabled])');
			var lsdRdoValue = lsdRdo.find('input[type="radio"]:checked').val();

			if (lsdRdoValue === undefined && lsdRdoAct.length > 0) {
				lsdRdoAct.each(function () {
					$(this).attr('checked', null);
					$(this).closest('label').removeClass('active');
				});
				lsdRdoAct.first().attr('checked', 'checked');
				lsdRdoAct.first().closest('label').addClass('active');
			}

			if (totalChecked < 2) {
				lsdRdo.closest('.input-row').addClass('hidden');
				showSwitcher.closest('.input-row').addClass('hidden');
			} else {
				lsdRdo.closest('.input-row').removeClass('hidden');
				showSwitcher.closest('.input-row').removeClass('hidden');
			}

			var shippedBy = $('#jform_com_sellacious_shipped_by').find('input[type="radio"]:checked').val();
			var shippedByFields = [
				'#jform_com_sellacious_shipping_address_line1',
				'#jform_com_sellacious_shipping_country',
				'#jform_com_sellacious_shipping_state',
				'#jform_com_sellacious_shipping_district',
				'#jform_com_sellacious_shipping_zip',
			];
			var starHtml = '<span class="star">&nbsp;*</span>';

			shippedByFields.forEach(function (element){
				let $sLbl = $(element).closest('.input-row').find('label');

				if (shippedBy == 'shop') {
					$(element).attr('required', true).addClass('required');

					if (!$sLbl.find('.star').length) {
						$sLbl.append(starHtml);
					}
				} else {
					$(element).attr('required', false).removeClass('required');
					$sLbl.find('.star').remove();
				}
			});
		})
		// This is too costly for the browser if called for each element, hence call for just the first one
			.eq(0).triggerHandler('change');

		$('#jform_com_sellacious_category_menu_menutype').change(function () {
			var menutype = $(this).val();
			var $categoryMenuParent = $('#jform_com_sellacious_category_menu_parent');
			var oldVal = $categoryMenuParent.val();
			$categoryMenuParent.val('1').trigger('change');
			$categoryMenuParent.find('option').each(function () {
				$(this).val() === '1' || $(this).remove();
			});
			if (menutype === '-') {
				$categoryMenuParent.closest('.input-row').hide();
			} else {
				$categoryMenuParent.closest('.input-row').show();
				$.ajax({
					url: 'index.php?option=com_menus&task=item.getParentItem&menutype=' + menutype,
					dataType: 'json'
				}).done(function (data) {
					$.each(data, function (i, val) {
						var option = $('<option>');
						option.text(val.title).val(val.id);
						$categoryMenuParent.append(option);
					});
					$categoryMenuParent.val(oldVal).trigger('change');
				});
			}
		}).triggerHandler('change');

		var orgForm = $("form#adminForm").serialize();

		$("form#adminForm").on("change", function (event) {
			var changedForm = $("form#adminForm").serialize();

			if (changedForm != orgForm) {
				$("form#adminForm").attr("data-form-changed", true);
			}
		});

		$('.btn-refresh-rating-cache').on('click', function (e) {
			e.preventDefault();

			var btn = $(this);
			var data = {
				option: 'com_sellacious',
				task: 'products.refreshCacheAjax',
				key: 'productratings'
			};

			data[token] = 1;

			$.ajax({
				url: 'index.php',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: data,
				beforeSend: function () {
					btn.attr("disabled", true);
					btn.text(Joomla.JText._('COM_SELLACIOUS_CONFIG_RATING_CACHE_REFRESHING'));
				},
				complete: function () {
					btn.attr("disabled", false);
					btn.text(Joomla.JText._('COM_SELLACIOUS_CONFIG_REFRESH_RATING_CACHE'));
				}
			}).done(function (response) {
				if (response.success === true) {
					Joomla.renderMessages({success: [Joomla.JText._('COM_SELLACIOUS_CONFIG_RATING_REFRESH_SUCCESS')]});
				} else {
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(function (jqXHR) {
				Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
				console.log(jqXHR.responseText);
			});
		});

		$(document).on('subform-row-add', function (event, row) {
			$(row).find('select').select2();
		});

		$(document).on('change', '.multi-variant-config', function () {
			if (this.value == '0') {
				$('.variant-search-keyword').prop('disabled', true).parent().hide();
			} else {
				$('.variant-search-keyword').prop('disabled', false).parent().show();
			}
		});

		$(document).on('click', '.order-status-change > label', function () {
			if (!$(this).hasClass('active')) {
				if (confirm(Joomla.JText._('COM_SELLACIOUS_CONFIG_ORDER_STATUS_CHANGE_ALERT_MESSAGE'))) {
					$(this).children('input:first-child').attr('checked', true);
					$(this).next().children('input:first-child').attr('checked', false);
					$('select.lock-count-order-status, select.lock-count-order-status-order, select.fulfilment-pending-status, select.fulfilment-pending-status-order').attr('disabled', true);
					$("form#adminForm").submit();
				} else {
					return false;
				}
			}
		});

		$(document).on('change', '.lock-count-order-status, .fulfilment-pending-status, .invoice_order_status', function () {
			let group = [];

			$(this).find('option:selected').each(function () {
				if (!group.includes($(this).data('group'))) {
					group.push($(this).data('group'));
				}
			});

			$(this).find('option').each(function () {
				if (group.includes($(this).data('group')) && !this.selected) {
					$(this).attr('disabled', true);
				} else {
					$(this).attr('disabled', false);
				}
			});
		});

		$('.lock-count-order-status, .fulfilment-pending-status, .invoice_order_status').trigger('change');

		$(document).on('change', '.logs_retention_period_input', function () {
			let message = Joomla.JText._('COM_SELLACIOUS_CONFIG_LOGS_RETENTION_PERIOD_CHANGE_MESSAGE');
			alert(message.replace('%d', $(this).val()));
		})

		Joomla.submitbutton = function (task) {
			const form = document.getElementById('adminForm');
			const productWise = '0';

			if ($('.order-status-change > label').children('input:checked').val() == productWise) {
				const allowedProductType = $('.allowed-product-type > label').children('input:checked').val();
				const allowedProductPackage = $('.allowed-product-package > input').val() != '0';
				const lockStatusesCount = $('.lock-count-order-status').find('option:selected').length;

				let allowedTotalStatuses = 0;

				if (allowedProductType == 'both' || allowedProductType == 'physical') {
					allowedTotalStatuses++;
				}

				if (allowedProductType == 'both' || allowedProductType == 'electronic') {
					allowedTotalStatuses++;
				}

				if (allowedProductPackage) {
					allowedTotalStatuses++;
				}

				if (lockStatusesCount < allowedTotalStatuses) {
					Joomla.renderMessages({warning: [Joomla.JText._('COM_SELLACIOUS_CONFIG_FIELD_LOCK_FUNDS_ORDER_STATUS_WARNING')]});
					return false;
				}
			}

			Joomla.submitform(task, form);
		}

		$('.unique-fields').on('change', function(e) {
			let $this = $(this);
			if ($this.val() && $this.val().length < 2 && e.added) {
				let res = confirm(Joomla.JText._('COM_SELLACIOUS_CONFIG_FIELD_UNIQUE_FIELDS_WARNING'));

				if (!res) {
					$this.select2('val', $this.val().filter(r => r != e.added.id))
				}
			}
		})
	});
})(jQuery);
