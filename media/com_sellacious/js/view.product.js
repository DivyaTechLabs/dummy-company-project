/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
	// Fixed version of jQuery.clone function
	(function (original) {
		$.fn.clone = function () {
			var result = original.apply(this, arguments),
				o_textarea = this.find('textarea').add(this.filter('textarea')),
				r_textarea = result.find('textarea').add(result.filter('textarea')),
				o_select = this.find('select').add(this.filter('select')),
				r_select = result.find('select').add(result.filter('select'));

			var i, l;
			for (i = 0, l = o_textarea.length; i < l; ++i) $(r_textarea[i]).val($(o_textarea[i]).val());
			for (i = 0, l = o_select.length; i < l; ++i) r_select[i].selectedIndex = o_select[i].selectedIndex;

			return result;
		};
	})($.fn.clone);

	$(document).ready(function () {
		var seller_uid = $('#jform_seller_uid').val();

		if (seller_uid > 0) {
			// Shipping config
			var $flatShip = $('#jform_seller_flat_shipping').find('input[type="radio"]');
			var flatFee = $('#jform_seller_shipping_flat_fee').closest('div.input-row');
			var shipRules = $('#jform_seller_rules_shipping_rules').closest('div.input-row');
			$flatShip.change(function () {
				var value = $flatShip.filter(':checked').val();
				if (parseInt(value) === 1) {
					flatFee.removeClass('hidden');
					shipRules.addClass('hidden');
				} else {
					flatFee.addClass('hidden');
					shipRules.removeClass('hidden');
				}
			}).triggerHandler('change');

			// Allow / disallow returns and exchange of products by customer
			$('#jform_seller_return_days').change(function () {
				var allow = parseInt($(this).val());
				allow = isNaN(allow) ? 0 : allow;
				var ret = $('#jform_seller_return_tnc').closest('div.input-row');
				allow ? ret.removeClass('hidden') : ret.addClass('hidden');
			}).triggerHandler('change');

			$('#jform_seller_exchange_days').change(function () {
				var allow = parseInt($(this).val());
				allow = isNaN(allow) ? 0 : allow;
				var ret = $('#jform_seller_exchange_tnc').closest('div.input-row');
				allow > 0 ? ret.removeClass('hidden') : ret.addClass('hidden');
			}).triggerHandler('change');

			// Listing type new / used / refurbished
			var $iType = $('#jform_seller_listing_type').find('input[type="radio"]');

			$iType.change(function () {
				var parent_id = $iType.filter(':checked').val();
				var value = $('#jform_seller_item_condition input[type="radio"]:checked').val();

				var token = Joomla.getOptions('csrf.token');

				var data = {
					option: 'com_sellacious',
					task: 'product.getItemConditionsAjax',
					parent_id: parent_id,
					value: value
				};

				data[token] = 1;

				$.ajax({
					url: 'index.php',
					type: 'POST',
					dataType: 'json',
					cache: false,
					data: data
				}).done(function (response) {
					if (response.data) {
						let html = response.data;
						let input = $(html).find('.controls');
						$('#jform_seller_item_condition').closest('div.controls').replaceWith(input.prop('outerHTML'));

						if ($('#jform_seller_item_condition input[type="radio"]').length) {
							$('#jform_seller_item_condition').closest('.input-row').removeClass('hidden');
						} else {
							$('#jform_seller_item_condition').closest('.input-row').addClass('hidden');
						}
					}

					if (response.message) {
						Joomla.renderMessages({warning: [response.message]});
					}
				}).fail(function ($xhr) {
					Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
				});

			}).triggerHandler('change');
		}

		// E-Product delivery mode
		var $deliveryMode = $('#jform_seller_delivery_mode');
		var $eproductDelivery = $deliveryMode.find('input[type="radio"]');
		var message = '<div class="enterprise-message text text-danger padding-5">Only available with <b>Sellacious Enterprise</b></div>';
		$deliveryMode.closest('div.input-row').find('.controls').append(message);

		$eproductDelivery.change(function () {
			var value = $eproductDelivery.filter(':checked').val();
			var $iRow = $deliveryMode.closest('.controls').find('.enterprise-message');
			value === 'download' || value === 'none' ? $iRow.addClass('hidden') : $iRow.removeClass('hidden');
		}).triggerHandler('change');

		document.formvalidator.setHandler('primary_video', function(value, element) {
			var regex = /^(http:|https:|)\/\/(player.|www.)?(vimeo\.com|youtu(be\.com|\.be|be\.googleapis\.com))\/(video\/|embed\/|watch\?v=|v\/)?([A-Za-z0-9._%-]*)(&\S+)?/;
			value.match(regex);
			return (RegExp.$3.indexOf('youtu') > -1 || RegExp.$3.indexOf('vimeo') > -1);
		});

		const pricingType = $('#jform_seller_pricing_type');
		const fallback = $('#jform_prices_fallback');

		let priceType = pricingType.find('input:checked').length ? pricingType.find('input:checked').val() : pricingType.val();
		fallback.find('.hide-on-flat-price').toggleClass('hidden', priceType === 'flat');

		pricingType.on('change', 'input[type=radio]', function () {
			$(this).closest('form').submit();
		});

		$('#jform_seller_seller_sku').on('keyup', function (e) {
			let $this = $(this);
			let $form = $this.closest('form');
			var value = $this.val();

			if (!value) {
				return;
			}

			var productId = $form.find('#jform_id').val();
			var sellerUid = $form.find('#jform_seller_uid').val();

			var token = Joomla.getOptions('csrf.token');

			var data = {
				option: 'com_sellacious',
				task: 'product.isSkuUniqueAjax',
				product_id: productId,
				seller_uid: sellerUid,
				sku: value,
			};

			data[token] = 1;

			$.ajax({
				url: 'index.php',
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: data
			}).done(function (response) {
				if ($this.hasClass('validate-unique')) {
					if (response.success == true) {
						$this.attr('data-unique', 'true');
					} else {
						$this.attr('data-unique', 'false');
					}
				}

				if (response.message) {
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(function ($xhr) {
				Joomla.renderMessages({warning: ['Request failed due to unknown error.']});
			});
		});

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
			data.push({name: 'task', value: 'product.validateUniqueFieldAjax'});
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
