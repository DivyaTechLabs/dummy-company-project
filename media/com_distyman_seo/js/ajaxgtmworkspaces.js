/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

const JFormFieldAjaxGtmWorkspaces = function () {
	this.options = {
		id: 'jform',
		name: 'jform'
	};
};

($ => {
	JFormFieldAjaxGtmWorkspaces.prototype = {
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
				multiple: false,
				minimumResultsForSearch: -1,
				placeholder: self.options.hint || ' ',
				ajax: {
					url: self.options.ajax_url,
					dataType: 'json',
					data(term, page) {
						return {
							container: $('#jform_tagmanager_container_id').val(),
							page: page,
							default_options: self.options.default_options,
						};
					},
					results(response, /*page*/) {
						// Parse the results into the format expected by Select2.
						// If we are using custom formatting functions we do not need to alter remote JSON data
						let results = [];

						if (response.success) {
							$.each(response.data.collection, (i, item) => {
								results.push({
									...item,
									id: item.id,
									disabled: +item.disabled,
									text: item.title,
								});
							});
						}

						return {results: results, page: response.data.page};
					}
				},
				processResults: function (data, params) {
					params.page = data.page;

					return {
						results: data.results,
						page: params.page
					};
				},
				initSelection(element, callback) {
					// The input tag has a value attribute preloaded that points to a preselected item's id
					// This function resolves that id attribute to an object that select2 can render
					// using its formatResult renderer - that way the item title is shown preselected
					const value = $(element).val();

					if (value === '') return;

					$.ajax({
						url: self.options.info_url,
						dataType: 'json',
						data: {
							id: value,
							default_options: self.options.default_options,
						},
					}).done(response => {
						let result = {};
						let new_value = 0;

						if (response.success) {
							new_value = response.data.id;
							result = {
								...response.data,
								id: response.data.id,
								disabled: +response.data.disabled,
								text: response.data.title
							};
						}

						$(element).val(new_value);

						callback(result);

						$(element).trigger('select2:init', {result, multiple: false})
					}).fail(response => {
						console.log(response.responseText);
					});
				},
			});
		}
	}

	$(document).ready(() => {
		$('.ajaxgtmworkspaces').each(function () {
			const el = $(this);
			const o = new JFormFieldAjaxGtmWorkspaces;
			o.setup({
				ajax_url: el.data('ajax-url'),
				info_url: el.data('info-url'),
				id: el.attr('id'),
				name: el.attr('name'),
				hint: el.data('hint'),
				default_options: el.data('default-options'),
			});
		});
	});
})(jQuery);
