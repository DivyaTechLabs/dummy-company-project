/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
const UploaderFormField = function (element, options) {
	this.element = null;
	this.params = {
		extensions: [],
		maxSize: 0
	};
	this.index = 0;
	this.template = '';
	this.url_template = '';
	this.init(element, options);
};

jQuery(function ($) {

	UploaderFormField.prototype = {

		init(element, options) {
			const uploader = this;
			uploader.params = $.extend({}, uploader.params, options);
			uploader.element = $(element);
			uploader.index = uploader.element.find('.jff-uploader-row').length;
			uploader.rebuild();

			uploader.element
				.on('change', 'input[type="file"]', function (event) {
					if (event.target.files) {
						if (uploader.fileValidate(event.target)) {
							uploader.fileSelect(event.target);
						} else {
							event.target.value = null;
						}
						uploader.rebuild();

						uploader.element.trigger('onUploaderUpdate', [uploader]);
					}
				})
				.on('click', '.btn-remove', function (event) {
					uploader.fileRemove($(event.target).closest('.jff-uploader-row'));
					uploader.rebuild();

					uploader.element.trigger('onUploaderUpdate', [uploader]);
				})
				.on('change', '.jff-url-filename', function () {
					//TODO validate url is reachable
					let uri = $(this).val();

					// Generate Preview
					if (/\.(jpg|jpeg|png|gif|webp|svg)$/i.test(uri)) {
						$(this).closest('.jff-uploader-row').find('.jff-url-preview-box').empty();

						let validUrlPattern = /^http(s|)?:\/\/[\w-]+(\.[\w-]+)*(:[0-9]+)?(\/.*)?$/;
						let absUrlPattern = /^http(s|)?:\/\//;

						if (!absUrlPattern.test(uri)) {
							const paths = Joomla.getOptions('system.paths', {});
							const base = paths.root || '';
							uri = window.location.protocol + '//' + window.location.host + base + '/' + uri;
						}

						if (!validUrlPattern.test(uri)) {
							Joomla.renderMessages({error: ['Invalid URL']});
							$(this).val("");
							return false;
						}

						const imgSM = $('<img' + '/>', {src: uri, 'class': 'jff-uploader-preview-sm'});
						const imgLG = $('<img' + '/>', {src: uri, 'class': 'jff-uploader-preview-lg'});
						$(this).closest('.jff-uploader-row').find('.jff-url-preview-box').append(imgSM).append(imgLG);
					}
				})
				.on('click', '.add_url', function (event) {
					event.preventDefault();
					uploader.addUrlRow();
					uploader.rebuild();
				});
			const $template = $('#' + uploader.params.id + '_script');
			uploader.template = $template.html();
			$template.remove();

			const $urlTemplate = $('#' + uploader.params.id + '_url_row_script');
			uploader.url_template = $urlTemplate.length ? $urlTemplate.html() : null;
			$urlTemplate.remove();
		},

		fileValidate(input) {
			const uploader = this;
			if (!input.files || input.files.length === 0) {
				return false;
			}
			const file = input.files[0];
			if (uploader.params.extensions && uploader.params.extensions.length > 0) {
				const vRegex = new RegExp('\\.(' + uploader.params.extensions.join('|') + ')$', 'i');
				if (!vRegex.test(file.name)) {
					alert(Joomla.JText._('LIB_SELLACIOUS_ERROR_FILE_UPLOAD_TYPE_NOT_ALLOWED', 'Upload not allow for this file type.'));
					return false;
				}
			}
			if (!isNaN(uploader.params.maxSize)) {
				if (uploader.params.maxSize > 0 && uploader.params.maxSize < file.size) {
					alert(Joomla.JText._('LIB_SELLACIOUS_ERROR_FILE_UPLOAD_SIZE_EXCEEDED', 'File size exceeded the allowed limit.'));
					return false;
				}
			}
			return true;
		},

		fileSelect(input) {
			const uploader = this;
			if (input.files) {
				uploader.index++;
				const file = input.files[0];
				const inputName = `${uploader.params.name}[${uploader.index}][file]`;
				const inputId = `${uploader.params.id}_${uploader.index}_file`;
				const cInput = $(input).attr('name', inputName).attr('id', inputId);

				let fileName = file.name;
				fileName = fileName.replace(/[\/\\?%*:\s+|"<>]/g, '_');

				const $newRow = $(uploader.template.replace(/XXX/g, uploader.index));
				$newRow.find('input[type="file"]').replaceWith(cInput);
				$newRow.find('.jff-uploader-filename').val(fileName);
				$newRow.find('.jff-filename').val(fileName);
				uploader.element.find('.jff-uploader-list').append($newRow);

				const emptyInput = $('<input/>', {type: 'file', id: `${uploader.params.id}_picker`});
				uploader.element.find('.jff-uploader-input-wrapper').empty().append(emptyInput);

				if (/\.(jpg|jpeg|png|gif|webp|svg)$/i.test(file.name)) {
					uploader.renderPreview(file, function (previewUri) {
						const imgSM = $('<img' + '/>', {src: previewUri, 'class': 'jff-uploader-preview-sm'});
						const imgLG = $('<img' + '/>', {src: previewUri, 'class': 'jff-uploader-preview-lg'});
						$newRow.find('.jff-uploader-preview-box').append(imgSM).append(imgLG);
					});
				}
			}
		},

		fileRemove(row) {
			if (row.data('id')) {
				row.addClass('hidden').find('.jff-uploader-remove').prop('checked', true);
			} else {
				row.remove();
			}
		},

		rebuild() {
			const uploader = this;
			const rows = uploader.element.find('.jff-uploader-row').not('.hidden');
			const controls = uploader.element.find('.jff-uploader-controls');
			controls.toggleClass('hidden', uploader.params.limit > 0 && rows.length >= uploader.params.limit);
			uploader.element.toggleClass('jff-has-items', rows.length > 0);
		},

		renderPreview(file, callback) {
			const reader = new FileReader();
			reader.onload = function (e) {
				callback(e.target.result);
			};
			reader.readAsDataURL(file);
		},

		addUrlRow() {
			const uploader = this;
			uploader.index++;

			const $newRow = $(uploader.url_template.replace(/XXX/g, uploader.index));
			uploader.element.find('.jff-uploader-list').append($newRow);
			$newRow.find('.hasTooltip').tooltip();
		}
	};

	$.fn.extend({
		uploader: function () {
			$(this).each(function () {
				let uploader = $(this).data('uploader-instance');
				if (uploader) {
					uploader.rebuild();
				} else {
					const options = $(this).data('uploader');
					uploader = new UploaderFormField(this, options);
					$(this).data('uploader-instance', uploader);
				}
			});
		}
	});

	$('[data-uploader]').uploader();
});
