/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */


var JFormFieldVariantPrices = function () {
	this.options = {
		id         : null,
		rowTemplate: {
			html        : '',
			replacements: ''
		}
	};
	this.element = null;
};

(function ($) {
	JFormFieldVariantPrices.prototype = {

		setup: function (options) {
			$.extend(this.options, options);

			var $that = this;
			$that.element = $('#' + $that.options.id);

			$that.rebuild();

			$(document).on('addVariant', function (event, data) {
				$that.addRow(data);
				$that.rebuild();
			});

			$(document).on('removeVariant', function (event, id) {
				$that.removeRow(id);
				$that.rebuild();
			});

			$(document).on('changeStateVariant', function (event, id, state) {
				if (state == 0) {
					$that.removeRow(id);
				}

				$that.rebuild();
			});

			$(document).on('click', '.show-more-variant-prices', function (){
				var $this = $(this);
				$that.loadVariantPrices($this);
			});
		},

		loadVariantPrices: function($element) {
			var $that = this;
			var field_name = $element.attr('data-field_name');
			var field_id = $element.attr('data-field_id');
			var product_id = $element.attr('data-product_id');
			var list_start = $element.attr('data-list_start');
			var seller_uid = $element.attr('data-seller_uid');
			var price_type = $element.attr('data-price_type');
			var token = Joomla.getOptions('csrf.token');

			var data = {
				option: 'com_sellacious',
				task: 'variant.getPricesAjax',
				field_name: field_name,
				field_id: field_id,
				product_id: product_id,
				seller_uid: seller_uid,
				price_type: price_type,
				list_start: list_start,
			};

			data[token] = 1;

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

		rebuild: function () {
			var $that = this;
			if ($that.element.find('tbody').find('tr').length == 0) {
				$that.element.find('thead').addClass('hidden');
				$that.element.find('tfoot').removeClass('hidden');
			} else {
				$that.element.find('thead').removeClass('hidden');
				$that.element.find('tfoot').addClass('hidden');
			}
		},

		replaceCodes: function (data) {
			data = data || {};
			var $that = this;
			var html = $that.options.rowTemplate.html;
			var codes = $that.options.rowTemplate.replacements;

			$.each(codes, function (key, code) {
				if (key != 'fields') {
					html = html.replace(new RegExp(code, 'g'), data[key] || '');
				}
			});

			var fields = [];
			var $html = $(html);
			var $specs = $html.find('.variant-specs');

			$.each(data.fields.slice(0, 3), function (fdi, field_data) {
				var field_html = $specs.html();
				$.each(codes.fields[0] || {}, function (key, code) {
					field_html = field_html.replace(code, field_data[key] || '');
				});
				fields.push(field_html);
			});

			$specs.html(fields.join('')).append('&hellip;');

			return $html;
		},

		addRow: function (data) {
			var $that = this;
			var $new_row = $that.replaceCodes(data);
			var $row = $that.element.find('#' + $that.options.id + '_variant-row-' + data.id);

			if (data.state == 0) {
				$row.find('.variant-summary').closest('tr').remove();
			} else {
				if ($row.length) {
					// This is a quick fix (and appropriate too) to retain the editable (e.g. price mod, stock) value for existing variant
					var $summary = $new_row.find('.variant-summary');
					$row.find('.variant-summary').replaceWith($summary);
				} else {
					if ($that.element.closest('.controls').find('.pagination-load-more').length) {
						let $totalItems = $that.element.closest('.controls').find('.pagination-load-more .pagination-count .total');
						let total = parseInt($totalItems.text());

						$totalItems.text(total + 1);
					} else {
						$that.element.find('tbody').append($new_row);
					}
				}
			}
		},

		removeRow: function (id) {
			var $that = this;
			$that.element.find('#' + $that.options.id + '_variant-row-' + id).fadeOut('slow').remove();

			if ($that.element.closest('.controls').find('.pagination-load-more').length) {
				let $totalItems = $that.element.closest('.controls').find('.pagination-load-more .pagination-count .total');
				let $currentItems = $that.element.closest('.controls').find('.pagination-load-more .pagination-count .current');
				let total = parseInt($totalItems.text());
				let current = parseInt($currentItems.text());
				let limit = parseInt($that.element.closest('.controls').find('.pagination-load-more').data('limit'));

				total = total - 1;
				current = current - 1;

				if (total <= limit) {
					$that.element.closest('.controls').find('.pagination-load-more').remove();
				} else {
					$totalItems.text(total);
					$currentItems.text(current);
				}
			}
		}
	}
})(jQuery);
