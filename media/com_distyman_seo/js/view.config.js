/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
	$(document).ready(function () {
		$(document).on('click', '#build_url_index', function () {
				if ($(this).data('state') == 1) {
					return 0
				}

				$(this).find('i.fa').addClass('fa-spin');
				$(this).removeClass('btn-primary').addClass(' btn-default txt-color-red')
				$(this).attr('data-state', 1); // Using data('state', 1) does not work
				$(this).find('span').html(Joomla.JText._('COM_DISTYMAN_SEO_BUTTON_BUILDING_URL_INDEX_LABEL'));
				$(this).attr('disabled', true);

				let token = {};
				token[Joomla.getOptions('csrf.token')] = 1

				$.ajax({
					url: 'index.php?option=com_distyman_seo&task=urlindex.generate&format=json',
					type: 'POST',
					data: $.extend({}, token),
					cache: false,
					dataType: 'json'
				}).done(function (response) {
					if (response.success) {
						alertSuccess(response.message)
					} else {
						alertError(response.error)
					}

					checkRebuildStatus();
				});
			}
		)

		$(document).on('click', '#generate_sitemap', function () {
				if ($(this).data('state') == 1) {
					return 0
				}

				$(this).find('i.fa').addClass('fa-spin');
				$(this).removeClass('btn-primary').addClass(' btn-default txt-color-red')
				$(this).attr('data-state', 1); // Using data('state', 1) does not work
				$(this).find('span').html(Joomla.JText._('COM_DISTYMAN_SEO_BUTTON_GENERATING_SITEMAP_LABEL'));
				$(this).attr('disabled', true);

				let token = {};
				token[Joomla.getOptions('csrf.token')] = 1

				let _this = this;

				$.ajax({
					url: 'index.php?option=com_distyman_seo&task=sitemap.generate&format=json',
					type: 'POST',
					data: $.extend({}, token),
					cache: false,
					dataType: 'json'
				}).done(function (response) {
					if (response.success) {
						alertSuccess(response.message)
					} else {
						alertError(response.error)
					}

					$(_this).find('i.fa').removeClass('fa-spin');
					$(_this).attr('data-state', 0);
					$(_this).attr('disabled', false);
					$(_this).removeClass(' btn-default txt-color-red').addClass('btn-primary');
					$(_this).find('span').html(Joomla.JText._('COM_DISTYMAN_SEO_BUTTON_GENERATE_SITEMAP_LABEL'));
				});
			}
		)
	});

	function checkRebuildStatus() {
		const activeTask = $('#build_url_index[data-state="1"]')

		if (activeTask.length > 0) {
			let i;
			const f = () => {
				$.ajax({
					url: 'index.php?option=com_distyman_seo&format=json&task=urlindex.checkRebuildStatus',
					type: 'get',
					cache: false,
					dataType: 'json'
				}).done(response => {
					// Not running = 1, Running = 2
					if (response.data === 1) {
						clearInterval(i);

						$('#build_url_index').find('i.fa').removeClass('fa-spin');
						$('#build_url_index').attr('data-state', 0);
						$('#build_url_index').attr('disabled', false);
						$('#build_url_index').removeClass(' btn-default txt-color-red').addClass('btn-primary');
						$('#build_url_index').find('span').html(Joomla.JText._('COM_DISTYMAN_SEO_BUTTON_BUILD_URL_INDEX_LABEL'));
					}
				});
			};
			i = setInterval(f, 3000);
		}
	}

	checkRebuildStatus();

	$(document).on('click', '.seo-env-change > label', function (e) {
		if (!$(this).hasClass('active')) {
			let currentVal = $('input[name="jform[seo][basic][website_environment]"]:checked').val();
			let message = 'COM_DISTYMAN_SEO_' + currentVal.toUpperCase() + '_MODE_SWITCH_ALERT';

			if (!confirm(Joomla.JText._(message))) {
				return false
			}
		}
	});
})(jQuery);
