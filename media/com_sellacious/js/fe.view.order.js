/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */


(function ($) {
	const refreshOrder = function() {
		let $unapprovedPaidNote = $('#unapproved-paid');
		let id = $unapprovedPaidNote.attr('data-order');
		let data = {};

		data[Joomla.getOptions('csrf.token')] = 1;

		$.ajax({
			url: `index.php?option=com_sellacious&task=order.getInfoAjax&id=${id}&format=json`,
			type: 'POST',
			data: data,
			cache: false,
			dataType: 'json'
		}).done(function (response) {
			if (response.status === 1 && response.data.corrected) {
				window.location.reload()
			}
		}).fail(function (jqXHR) {
			console.log(jqXHR.responseText);
		});
	}

	$(document).ready(function () {
		$('select').select2();

		let $unapprovedPaidNote = $('#unapproved-paid');

		if ($unapprovedPaidNote) {
			setInterval(refreshOrder, 5000);
		}

		const resizeIframeHeight = ($iframe) => {
			$iframe.closest('.ctech-embed-responsive').height($iframe[0].contentWindow.document.body.scrollHeight + 'px');
		};

		// Disable scrolling for all iframes first
		$('#order_requests .ctech-modal').each(function (){
			$(this).find('iframe').attr('scrolling', 'no').css('overflow', 'hidden');
		});

		// Resize iframe height when RMA form opens
		$('#order_requests .ctech-modal').on('shown.ctech-bs.modal', function (){
			let $modal = $(this);
			let $iframe = $modal.find('iframe');

			if ($iframe) {
				resizeIframeHeight($iframe);
			}
		});

		$('#order_requests .ctech-modal iframe').on('load', function (){
			let $iframe = $(this);

			// Re-enable iframe scrolling
			$iframe.removeAttr('scrolling').css('overflow', 'auto');

			if ($iframe.closest('.ctech-modal').hasClass('ctech-show')) {
				resizeIframeHeight($iframe);
			}
		});

		$(window).on('resize', function () {
			let $iframe = $('#order_requests .ctech-modal.ctech-show').find('iframe');

			if ($iframe.length) {
				resizeIframeHeight($iframe);
			}
		});

		$('.btn-toggle').each(function() {
			this.onselectstart = function () {
				return false;
			}
		}).on('click', function (e) {
			if (e.shiftKey) {
				// Check current state
				var frame = $(this).closest('.toggle-frame');
				var changed = $(this).closest('.toggle-element').is('.visibility-changed');

				// Reset All
				frame.find('.visibility-changed').filter('.hidden').removeClass('hidden').removeClass('visibility-changed');
				frame.find('.visibility-changed').not('.hidden').addClass('hidden').removeClass('visibility-changed');

				// Set all to reverse of current state
				if (!changed) frame.find('.toggle-element').toggleClass('hidden').toggleClass('visibility-changed');
				// document.getSelection().removeAllRanges();
			} else {
				var box = $(this).closest('.toggle-box');
				box.find('.toggle-element').toggleClass('hidden').toggleClass('visibility-changed');
			}
			return false;
		});

		$(document).on('click', '.btn-status-item', function (e) {
			e.preventDefault();
			$(this).next('.toggle-box').toggleClass('hidden');
		})
	});
})(jQuery);
