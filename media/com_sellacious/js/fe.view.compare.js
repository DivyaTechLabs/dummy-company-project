/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
Joomla = window.Joomla || {};
Joomla.submitbutton = function (task, form) {
	Joomla.submitform(task, form);
};

jQuery(function ($) {
	let addToCart = function(product_code, qty, checkout, checkoutQuestionData) {
		if (checkout === undefined) {
			checkout = false;
		}

		if (checkoutQuestionData === undefined) {
			checkoutQuestionData = null;
		}

		let data = new FormData();
		data.append('p', product_code);
		data.append('quantity', qty);

		$(document).trigger('onAddCartOptions');

		if (checkoutQuestionData) {
			for (key in checkoutQuestionData) {
				if (checkoutQuestionData.hasOwnProperty(key)) {
					data.append(key, checkoutQuestionData[key]);
				}
			}
		}

		var paths = Joomla.getOptions('system.paths', {});
		var baseUrl = (paths.base || paths.root || '') + '/index.php';

		$.ajax({
			url: baseUrl + '?option=com_sellacious&task=cart.addAjax&format=json',
			type: 'POST',
			data: data,
			cache: false,
			dataType: 'json',
			processData: false,
			contentType: false
		}).done(function (response) {
			if (response.state === 1) {
				$(document).trigger('cartUpdate', ['add', {uid: response.data.uid}]);
				Joomla.renderMessages({success: [response.message]});
				if (checkout && response.data['redirect']) {
					window.location.href = response.data['redirect'];
				} else if (typeof loadModalCart === 'function') {
					// Open cart in modal
					loadModalCart.call(this, response.data['token']);
				}
			} else {
				Joomla.renderMessages({error: [response.message]});
			}
		}).fail(function (jqXHR) {
			Joomla.renderMessages({error: ['There was an error while processing your request. Please try later.']});
			console.log(jqXHR.responseText);
		});
	};

	$(document).ready(function () {
		$('.remove-compare').click(function () {
			$(this).find('input[type="checkbox"]').prop('checked', true);
			Joomla.submitform('compare.remove', this.form);
		});

		$('.btn-add-cart').click(function () {
			var $this = $(this);

			var code = $this.data('item');
			var checkout = $this.data('checkout');
			if (!code) return;

			var q = $('#product-quantity').val() || 1;

			let coq = $('#checkout-questions-form-' + code);

			if (coq.length) {
				$('.ctech-show').ctechmodal('hide');
				coq.ctechmodal('show');
				return;
			}

			addToCart(code, q, checkout);
		});

		window.addEventListener('message', function (e) {
			let message = typeof e.data !== 'object' ? $.parseJSON(e.data) : e.data;

			if (message && typeof message =='object' && message.triggerEvent == 'addToCart' && message.args.uid !== undefined) {
				let uid = message.args.uid;
				let data = message.args.data;

				$('.ctech-show').ctechmodal('hide');
				addToCart(uid, false, true, data);
			}
		});
	});
});
