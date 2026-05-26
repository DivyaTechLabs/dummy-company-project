/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
var SellaciousFieldProduct = {
	Variant: function () {
		return this;
	}
};

(function ($) {
	SellaciousFieldProduct.Variant.prototype = {
		init: function (selector, token, baseDir) {
			var $that = this;
			$that.token = token;
			$that.baseDir = baseDir;
			$that.element = $(selector);

			$that.element.on('click', '.change-state-variant', function () {
				var id = $(this).data('id');
				var state = $(this).data('state') == 0 ? 1 : 0;

				$that.changeStateVariant(id, state, function () {
					$that.getVariant(id, function (data) {
						$that.addRow(data);
					});

					$(document).trigger('changeStateVariant', id, state);
				});
			});

			$that.element.on('click', '.delete-variant', function (e) {
				var $target = $(e.target).is('.delete-variant') ? $(e.target) : $(e.target).closest('.delete-variant');
				if ($target.data('confirm')) {
					$target.data('confirm', false);
					$target.html('<i class="fa fa-times"></i> Delete');
					Joomla.renderMessages({info: ['Please wait while we attempt to remove the selected variant&hellip;']});
					var id = $(this).data('id');
					$that.removeVariant(id, function () {
						$that.element.find('#variant-row-' + id).fadeOut('slow').remove();

						if ($that.element.find('.pagination-load-more').length) {
							let $totalItems = $that.element.find('.pagination-load-more .pagination-count .total');
							let $currentItems = $that.element.find('.pagination-load-more .pagination-count .current');
							let total = parseInt($totalItems.text());
							let current = parseInt($currentItems.text());
							let limit = parseInt($that.element.find('.pagination-load-more').data('limit'));

							total = total - 1;
							current = current - 1;

							if (total <= limit) {
								$that.element.find('.pagination-load-more').remove();
							} else {
								$totalItems.text(total);
								$currentItems.text(current);
							}
						}

						$(document).trigger('removeVariant', id);
					});
				} else {
					$target.data('confirm', true);
					$target.html('<i class="fa fa-question-circle"></i> Sure');
					setTimeout(function () {
						$target.data('confirm', false);
						$target.html('<i class="fa fa-times"></i> Delete');
					}, 5000);
				}
			});

			$that.element.on('click', '.show-more-variants', function (){
				var $this = $(this);
				$that.loadVariants($this);
			});
		},

		loadVariants: function($element) {
			var $that = this;
			var product_id = $element.attr('data-product_id');
			var seller_uid = $element.attr('data-seller_uid');
			var list_start = $element.attr('data-list_start');
			var language = $element.attr('data-language');

			var data = {
				option: 'com_sellacious',
				task: 'variant.getItemsAjax',
				product_id: product_id,
				seller_uid: seller_uid,
				list_start: list_start,
				language: language,
			};

			data[$that.token] = 1;

			$element.find('i').removeClass('fa fa-arrow-down').addClass('fa fa-spin fa-spinner');
			$element.find('span').html(Joomla.JText._('COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON_LOADING'));

			$.ajax({
				url: 'index.php',
				type: 'POST',
				data: data,
				dataType: 'json'
			}).done(function (response) {
				if (response.success) {
					$that.element.find('tbody').append(response.data.html);

					if (response.data.start >= response.data.total) {
						$element.closest('.pagination-load-more').remove();
					} else {
						$element.attr('data-list_start', response.data.start);
						$element.closest('.pagination-load-more').find('.pagination-count').html(response.data.page_count);
					}
				}
			}).always(function () {
				$element.find('i').removeClass('fa fa-spin fa-spinner').addClass('fa fa-arrow-down');
				$element.find('span').html(Joomla.JText._('COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON'));
			}).fail(function (jqXHR) {
				Joomla.renderMessages({error: ['There was an error while processing your request. Please try later.']});
				console.log(jqXHR.responseText);
			});
		},

		// This method is retained as it's needed to the variant row whenever a variant is added/updated
		getVariant: function (id, callback) {
			var $that = this;
			var data = {};
			data['option'] = 'com_sellacious';
			data['task'] = 'variant.getItemAjax';
			data[$that.token] = 1;
			data['id'] = id;

			$.ajax({
				url: 'index.php',
				type: 'post',
				dataType: 'json',
				data: data
			}).done(function (response) {
				if (response.state == 1) {
					Joomla.removeMessages();
					if (typeof callback === 'function')
						callback(response.data);
				} else {
					Joomla.renderMessages({error: [response.message]});
				}
			}).fail(function (response) {
				Joomla.renderMessages({warning: ['Failed to load the details for selected variant due to some server error.']});
				console.log(response.responseText);
			});
		},

		// Ajax method to publish/unpublish variant from variant row itself
		changeStateVariant: function(id, state, callback) {
			var $that = this;
			var data = {};
			data['option'] = 'com_sellacious';
			data['task'] = 'variant.changeStateAjax';
			data[$that.token] = 1;
			data['id'] = id;
			data['state'] = state;

			$.ajax({
				url: 'index.php',
				type: 'post',
				dataType: 'json',
				data: data
			}).done(function (response) {
				if (response.state == 1) {
					Joomla.renderMessages({success: [response.message]});
					if (typeof callback === 'function')
						callback(response.data);
				} else {
					Joomla.renderMessages({error: [response.message]});
				}
			}).fail(function (response) {
				Joomla.renderMessages({warning: ['Failed to remove selected variant due to some server error.']});
				console.log(response.responseText);
			});
		},

		// Remove variant from the list
		removeVariant: function (id, callback) {
			var $that = this;
			var data = {};
			data['option'] = 'com_sellacious';
			data['task'] = 'variant.deleteAjax';
			data[$that.token] = 1;
			data['id'] = id;

			$.ajax({
				url: 'index.php',
				type: 'post',
				dataType: 'json',
				data: data
			}).done(function (response) {
				if (response.state == 1) {
					Joomla.renderMessages({success: [response.message]});
					if (typeof callback === 'function')
						callback(response.data);
				} else {
					Joomla.renderMessages({error: [response.message]});
				}
			}).fail(function (response) {
				Joomla.renderMessages({warning: ['Failed to remove selected variant due to some server error.']});
				console.log(response.responseText);
			});
		},

		addRow: function (data) {
			var $that = this;

			var $row = $that.element.find('#variant-row-' + data.id);
			var $new_row = $(data.html);

			if ($row.length) {
				$row.replaceWith($new_row);
			} else {
				if ($that.element.find('.pagination-load-more').length) {
					let $totalItems = $that.element.find('.pagination-load-more .pagination-count .total');
					let total = parseInt($totalItems.text());

					$totalItems.text(total + 1);
				} else {
					$that.element.find('#variants-list').find('tbody').append($new_row);
				}
			}

			$(document).trigger('addVariant', $.extend({}, data, {html: null}));
		}
	};
})(jQuery);
