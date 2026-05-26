/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */

const JFormFieldAjaxGtmTags = function () {
	this.options = {
		id: 'jform',
		name: 'jform'
	};
};

(function ($) {
	JFormFieldAjaxGtmTags.prototype = {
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
				multiple: true,
				minimumResultsForSearch: -1,
				placeholder: self.options.hint || ' ',
				ajax: {
					url: self.options.ajax_url,
					dataType: 'json',
					data(term, page) {
						return {
							account: $('#jform_tagmanager_account_id').val(),
							container: $('#jform_tagmanager_container_id').val(),
							workspace: $('#jform_tagmanager_workspace_id').val(),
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
					const values = $(element).val();

					if (values === '') return;

					$.ajax({
						url: self.options.info_url,
						dataType: 'json',
						data: {
							ids: values.split(','),
							default_options: self.options.default_options,
						},
					}).done(response => {
						let results = [];
						let new_values = [];

						if (response.success) {
							for (let i in response.data.collection) {
								new_values.push(response.data.collection[i].id)
								results.push({
									...response.data.collection[i],
									id: response.data.collection[i].id,
									disabled: +response.data.collection[i].disabled,
									text: response.data.collection[i].title
								})
							}
						}

						$(element).val(new_values);

						callback(results);

						$(element).trigger('select2:init', {results, multiple: true})
					}).fail(response => {
						console.log(response.responseText);
					});
				},
			});

			$(document).on('change', $id, function(e) {
				let self = $(this);
				let data = {
					account: $('#jform_tagmanager_account_id').val(),
					container: $('#jform_tagmanager_container_id').val(),
					workspace: $('#jform_tagmanager_workspace_id').val(),
					trigger: self.closest('tr[data-row]').data('row'),
					tags: self.val()
				};

				data[Joomla.getOptions('csrf.token')] = 1;

				$.ajax({
					url: 'index.php?option=com_distyman_seo&task=gtm.updateTags&format=json',
					type: 'POST',
					dataType: 'json',
					data: data,
					beforeSend: function () {
						self.closest('table').parent('div').find('.alert-text').html('');
						self.closest('table').addClass('is-loading');
					},
				}).done(res => {
					self.closest('table').parent('div').find('.alert-text').html('');
				}).fail(err => {
					self.closest('table').parent('div').find('.alert-text').html('<div class="text-danger"><i class="fa fa-warning"></i><span> ' + err.statusText + '</span></div>');
				}).always(function() {
					self.closest('table').removeClass('is-loading');
				});
			})
		}
	}

	$(document).ready(function() {
		$('.ajaxgtmtags').each(function () {
			const el = $(this);
			const o = new JFormFieldAjaxGtmTags;
			o.setup({
				ajax_url: el.data('tag-ajax-url'),
				info_url: el.data('tag-info-url'),
				id: el.attr('id'),
				name: el.attr('name'),
				hint: el.data('hint'),
				default_options: el.data('default-options'),
			});
		});
	})

	$(document).on('click', '.jff-radiomatrix .publish', function() {
		const form = document.getElementById('adminForm');

		Joomla.submitform('gtm.publishWorkspace', form)
	});

	$(document).on('change', '.jff-matrix-radioswitch-ui', function(e) {
		const self = $(this);
		const trigger = self.data('trigger');

		let data = {
			account: $('#jform_tagmanager_account_id').val(),
			container: $('#jform_tagmanager_container_id').val(),
			workspace: $('#jform_tagmanager_workspace_id').val(),
			trigger: trigger,
			enabled: this.checked ? '1' : '0',
		};

		data[Joomla.getOptions('csrf.token')] = 1;

		$.ajax({
			url: 'index.php?option=com_distyman_seo&task=gtm.updateTrigger&format=json',
			type: 'POST',
			data: data,
			dataType: 'json',
			beforeSend: function () {
				self.closest('table').parent('div').find('.alert-text').html('');
				self.closest('table').addClass('is-loading');
			},
		}).done(function(res) {
			self.closest('.jff-matrix-radioswitch').find('input[name]').val(data.enabled).trigger('change');
			self.closest('table').parent('div').find('.alert-text').html('<div class="text-success"><i class="fa fa-check"></i><span> ' + res.data.message + '</span></div>');

			if (data.enabled === '1') {
				self.closest('tr').find('.jff-matrix-select2').show();
				self.closest('tr').find('.jff-matrix-select2 + span').hide();
			} else {
				setTimeout(function() {
					// Trigger change after message appears
					self.closest('tr').find('.jff-matrix-select2 input').val('').trigger('change');
				}, 3000)
				self.closest('tr').find('.jff-matrix-select2').hide();
				self.closest('tr').find('.jff-matrix-select2 + span').show();
			}
		}).fail(function(err) {
			self.prop('checked', !self.prop('checked'));
			self.closest('table').parent('div').find('.alert-text').html('<div class="text-danger"><i class="fa fa-warning"></i><span> ' + err.statusText + '</span></div>');
		}).always(function() {
			self.closest('table').removeClass('is-loading');
		})
	});
})(jQuery);
