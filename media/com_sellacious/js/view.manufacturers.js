/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
jQuery(document).ready(function ($) {

	const token = Joomla.getOptions('csrf.token');
	let data = {};
	data[token] = 1;

	const append = (set, tag) => {
		const b = $('<span></span>', {'class': 'remove-tag', 'data-key': tag}).append('<i class="fa fa-times"></i>');
		const t = $('<span></span>', {'class': 'mfr-editor-tag'}).append(`${tag} `).append(b);

		set.find('.mfr-editor-tags').append(t)
	}

	const pluck = (set, el) => {
		el.closest('.mfr-editor-tag').remove();
	}

	const add = (set) => {
		const m = +set.data('id')
		const u = +set.data('uid')
		const t = set.find('.mfr-tag-input').val().trim()

		Joomla.removeMessages();

		if (m > 0 && t.length > 0) {
			set.find('.mfr-tag-input').val('');
			$.ajax('index.php?option=com_sellacious&task=manufacturers.addNameAlias&format=json', {
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: {mfr_id: m, user_id: u, keyword: t, ...data},
				timeout: 5000
			})
				.done(r => {
					if (r.success) {
						append(set, t);
					} else {
						Joomla.renderMessages({error: [r.message]});
					}
				})
				.fail(() => {
					Joomla.renderMessages({error: [r.message]});
				});
		}
	}

	const remove = (set, el) => {
		const m = +set.data('id')
		const u = +set.data('uid')
		const t = el.data('key')

		if (m > 0 && `${t}`.length > 0) {
			$.ajax('index.php?option=com_sellacious&task=manufacturers.removeNameAlias&format=json', {
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: {mfr_id: m, user_id: u, keyword: t, ...data},
				timeout: 5000
			})
				.done(r => {
					if (r.success) {
						pluck(set, el);
					} else {
						alert('Failed to add – "' + t + '"');
					}
				})
				.fail(() => {
					alert('Failed to add – "' + t + '"');
				});
		}
	}

	const setState = (task, element) => {
		const mid = +$(element).data('mid')
		const uid = +$(element).data('uid')
		const value = +element.checked

		$.ajax(`index.php?option=com_sellacious&task=manufacturers.${task}&format=json`, {
			type: 'POST',
			dataType: 'json',
			cache: false,
			data: {mfr_id: mid, user_id: uid, value, ...data},
			timeout: 5000
		})
			.done(r => {
				if (!r.success) {
					element.checked = !value
					alert('Failed to update');
				} else {
					element.checked = value
				}
			})
			.fail(() => alert('Failed to update'));
	};

	const checkImportStatus = function () {
		const activeTask = $('.button-import.import-active');

		if (activeTask.length) {
			$.ajax({
				url: 'index.php?option=com_sellacious&task=manufacturers.checkImport&format=json',
				type: 'get',
				cache: false,
				data: {seller_uid: $('#list_seller_uid').val()},
				dataType: 'json'
			}).done(response => {
				// Not running = 1, Running = 2
				if (response.data.status === 1) {

					$('.button-import').removeClass('import-active');

					Joomla.renderMessages({success: [response.message]});

					/view=manufacturers/.test(response.data.url)
						? window.location.href = response.data.url + '' : null;
				} else if (response.data.status === 2) {
					Joomla.renderMessages({info: [response.message]});
				}
			});
		}
	};

	const checkExportStatus = function () {
		const activeTask = $('.button-export.export-active');

		if (activeTask.length) {
			$.ajax({
				url: 'index.php?option=com_sellacious&task=manufacturers.checkExport&format=json',
				type: 'get',
				cache: false,
				data: {seller_uid: $('#list_seller_uid').val()},
				dataType: 'json'
			}).done(response => {
				// Not running = 1, Running = 2
				if (response.data.status === 1) {

					$('.button-export').removeClass('export-active');

					Joomla.renderMessages({success: [response.message]});

					/view=manufacturers/.test(response.data.url)
						? window.location.href = response.data.url + '' : null;
				} else if (response.data.status === 2) {
					Joomla.renderMessages({info: [response.message]});
				}
			});
		}
	};

	$(document).on('keypress', '.mfr-tag-input', function (e) {
		if (e.keyCode === 13) {
			e.preventDefault()
			add($(this).closest('.mfr-editor'));
		}
	})

	$(document).on('click', '.btn-tag-add', function (e) {
		e.preventDefault()
		add($(this).closest('.mfr-editor'));
	})

	$(document).on('click', '.remove-tag', function (e) {
		e.preventDefault()
		remove($(this).closest('.mfr-editor'), $(this));
	});

	$(document).on('click', '.state-switch', function (e) {
		e.preventDefault()
		setState('setSelling', this)
	});

	$(document).on('click', '.authorised-switch', function (e) {
		e.preventDefault()
		setState('setAuthorised', this)
	});

	// Import related functionality
	$('.button-import').on('click', function (e){
		e.preventDefault();

		$('.uploadform').toggleClass('active');
	});

	$('.uploadform-close').click(function () {
		$('.uploadform').toggleClass('active');
	});

	var $wrapper = $('#upload_wrapper');

	$wrapper.on('click', '.jff-fileplus-add', function (e) {
		e.preventDefault();
		$('#upload_wrapper').find('input[type="file"]').click();
	});

	$wrapper.find('input[type="file"]').change(function (event) {
		var files = event.target.files;

		if (files && files.length > 0) {
			$wrapper.find('.upload-input').addClass('hidden');
			$wrapper.find('.upload-process').removeClass('hidden');
			document.getElementById('import-form').submit();
		}
	});

	$('.button-export').on('click', function (){
		Joomla.submitbutton($(this).attr('data-task'));
	});

	checkImportStatus();
	checkExportStatus();
});
