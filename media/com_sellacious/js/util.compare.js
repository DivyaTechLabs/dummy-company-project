/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(function ($) {

	// For compare bar position override just create a div#compare-bar on the page anywhere, it will be used instead.
	$(document).ready(function () {

		const paths = Joomla.getOptions('system.paths', {});
		const base = paths.base || paths.root || '';

		const updateCheckboxes = function (selected) {
			$('.btn-compare').each(function () {
				const value = $(this).data('item');
				if (selected && selected.indexOf(value) >= 0) {
					$(this).prop('checked', true);
					$(this).addClass('checked');
					$(this).closest('label').addClass('active');
				} else {
					$(this).prop('checked', false);
					$(this).removeClass('checked');
					$(this).closest('label').removeClass('active');
				}
			});
		};

		const buildBar = function (data) {
			if (data && data.html) {
				const bar = '#compare-bar';
				if ($(bar).length === 0)
					$('<div id="compare-bar" class="w100p"></div>').appendTo('body');
				$(bar).html(data.html).append('<div class="ctech-clearfix"></div>');
			}
		};

		$('body').on('click', '.compare-remove', function () {
			const code = $(this).data('item');

			$.ajax({
				url: base + '/index.php?option=com_sellacious&task=compare.removeAjax',
				type: 'POST',
				data: {p: code},
				cache: false,
				dataType: 'json',
				success: function (response) {
					if (+response.state === 1) {
						updateCheckboxes(response.data.output);
						buildBar(response.data);
					}
				},
				error: function (jqXHR) {
					Joomla.renderMessages({error: ['There was an error while processing your request. Please try later.']});
					console.log(jqXHR.responseText);
				}
			});
		}).on('click', '.btn-compare', function () {
			// Bind compare click handler
			const $this = $(this);

			// Since data is not automatically toggle like prop-checked, we do it manually
			$this.toggleClass('checked');

			const checked = $this.is(':checked') || $this.is('.checked');
			const code = $this.data('item');
			const lbl = $this.closest('label');

			checked ? lbl.addClass('active') : lbl.removeClass('active');

			$.ajax({
				url: base + '/index.php?option=com_sellacious&task=compare.' + (checked ? 'addAjax' : 'removeAjax'),
				type: 'POST',
				data: {p: code},
				cache: false,
				dataType: 'json',
				success: function (response) {
					if (+response.state === 1) {
						Joomla.renderMessages({success: [response.message]});
						buildBar(response.data);
					} else {
						Joomla.renderMessages({error: [response.message]});
						$this.prop('checked', !checked);
						$this.toggleClass('checked');
						checked ? lbl.removeClass('active') : lbl.addClass('active');
					}
				},
				error: function (jqXHR) {
					Joomla.renderMessages({error: ['There was an error while processing your request. Please try later.']});
					console.log(jqXHR.responseText);
					$this.prop('checked', !checked);
					$this.toggleClass('checked');
					checked ? lbl.removeClass('active') : lbl.addClass('active');
				}
			});
		});

		// Check current/initial compare list on page load
		$.ajax({
			url: base + '/index.php?option=com_sellacious&task=compare.addAjax',
			type: 'POST',
			data: {p: ''},
			cache: false,
			dataType: 'json',
			success: function (response) {
				// We did not send any thing. So just use received data
				if (+response.state === 0 || +response.state === 1) {
					updateCheckboxes(response.data.output);
					buildBar(response.data);
				}
			},
			error: function (jqXHR) {
				console.log(jqXHR.responseText);
			}
		});

		$(document).on('click', '#compare-bar-toggle', function (e) {
			e.preventDefault();
			$('.compare-backdrop').slideDown();
			$('#compare-bar-items').show();
		});

		$(document).on('click', '#close-compare-bar', function (e) {
			e.preventDefault();
			$('.compare-backdrop').slideUp();
			$('#compare-bar-items').hide();
		})
	});
});
