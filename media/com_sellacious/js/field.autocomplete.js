/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

const JFormFieldAutocomplete = function () {
	this.options = {
		id: 'jform',
		name: 'jform'
	};
};

($ => {
	JFormFieldAutocomplete.prototype = {
		setup(options) {
			$.extend(this.options, options);
			this.select2();
			return this;
		},

		select2() {
			const self = this;
			const $id = `#${self.options.id}`;

			$($id).select2({
				allowClear: true,
				multiple: self.options.multiple,
				minimumInputLength: 0,
				placeholder: self.options.hint || ' ',
				ajax: {
					url: self.options.ajax_url,
					dataType: 'json',
					data(term, page) {
						return {
							query: term,
							list_start: self.options.limit * (page - 1),
							list_limit: self.options.limit,
							default_options: self.options.default_options,
						};
					},
					results(response, /*page*/) {
						// Parse the results into the format expected by Select2.
						// If we are using custom formatting functions we do not need to alter remote JSON data
						let results = [];

						if (response.success) {
							$.each(response.data, (i, item) => {
								results.push({
									...item,
									id: +item.id,
									disabled: +item.disabled,
									text: (item.full_title || item.title),
									formatted_text: item.formatted_title,
								});
							});
						}

						return {results: results};
					}
				},
				initSelection(element, callback) {
					// The input tag has a value attribute preloaded that points to a preselected item's id
					// This function resolves that id attribute to an object that select2 can render
					// using its formatResult renderer - that way the item title is shown preselected
					const values = $(element).val();

					if (values === '') return;

					$.ajax({
						url: self.options.info_url,
						dataType: 'json',
						data: {
							id: values.split(','),
							default_options: self.options.default_options,
						},
					}).done(response => {
						let results = [];
						let new_values = [];

						if (response.success) {
							$.each(response.data, (i, item) => {
								new_values.push(item.id);
								results.push({
									...item,
									id: +item.id,
									disabled: +item.disabled,
									text: (item.full_title || item.title),
									formatted_text: item.formatted_title,
								});
							});
						}

						// {id, text} for single-select, [{id, text},{id, text}] for multi-select
						const values = self.options.multiple ? results : results[0];

						$(element).val(new_values.join(','));

						callback(values);

						$(element).trigger('select2:init', {values, multiple: self.options.multiple})
					}).fail(response => {
						console.log(response.responseText);
					});
				},
				formatResult(result) {
					if (result.class) {
						return "<span class='" + result.class + "'>" + result.text + "</span>";
					} else {
						return result.text;
					}
				},
				formatSelection(result) {
					if (result.class) {
						return "<span class='" + result.class + "'>" + (result.formatted_text || result.text) + "</span>";
					} else {
						return result.formatted_text || result.text;
					}
				}
			});
		}
	}

	$(document).ready(() => {
		$('.field-autocomplete').each(function () {
			const el = $(this);
			const o = new JFormFieldAutocomplete;
			o.setup({
				ajax_url: el.data('ajax-url'),
				info_url: el.data('info-url'),
				id: el.attr('id'),
				name: el.attr('name'),
				multiple: el.data('multiple'),
				hint: el.data('hint'),
				limit: el.data('limit'),
				default_options: el.data('default-options'),
			});
		});
	});
})(jQuery);
