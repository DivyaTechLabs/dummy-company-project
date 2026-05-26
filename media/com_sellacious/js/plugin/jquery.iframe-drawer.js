/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {
	const openDrawer = (src, maxWidth = '867px', button = true) => {
		// TODO: move below static styles to a separate CSS file
		const drawerCloseStyle = {
			right: maxWidth,
			position: 'fixed',
			top: '4px',
			left: 'unset',
			zIndex: 9999,
			borderRadius: 0,
			height: '28px',
			width: '28px',
			fontSize: '18px',
			color: '#000000',
			margin: '-4px 1px',
			background: '#ffffff',
			display: 'block',
			padding: 0,
			lineHeight: 1.5,
			border: 'none',
		};

		const drawerOverlayStyle = {
			position: 'fixed',
			top: 0,
			right: 0,
			bottom: 0,
			left: 0,
			background: '#000000',
			opacity: '0.75',
			zIndex: '1019'
		};

		const drawerStyle = {
			position: 'fixed',
			right: 0,
			bottom: 0,
			width: '90%',
			maxWidth: maxWidth,
			zIndex: '10000',
			background: '#ffffff'
		};

		// Create drawer elements
		const iframe = $('<iframe/>', {src}).css({width: '100%', height: '100%', border: 0});
		const overlay = $('<div/>', {'class': 'iframe-drawer iframe-drawer-overlay'}).css(drawerOverlayStyle);
		const container = $('<div/>', {'class': 'iframe-drawer iframe-drawer-container'});

		container.css(drawerStyle).append(iframe);
		$('body').append(overlay).append(container)

		if (button) {
			const btn = $('<a/>', {
				'class': 'btn iframe-drawer iframe-drawer-close'
			}).css(drawerCloseStyle).html('<i class="fa fa-times"></i>').one('click', closeDrawer);
			$('body').append(btn);
		}

		// On mobile view, drawer will appear sliding up from bottom
		if ($(window).width() < 767) {
			container.animate({top: 0});
		} else {
			container.css({top: 0})
		}
	}

	const closeDrawer = () => {
		// Avoid jquery, it may refer to iframe's instance
		document.querySelectorAll('.iframe-drawer').forEach(n => n.remove());
		document.body.style.overflow = ''
	}

	$.fn.iframeDrawer = function () {
		$(this).on('click', '[data-drawer-url]', function () {
			const src = $(this).data('drawerUrl');
			const maxWidth = $(this).data('maxWidth') || '867px';

			openDrawer(src, maxWidth);
		});
	};

	$.fn.openIframeDrawer = openDrawer;
	$.fn.closeIframeDrawer = closeDrawer;

	window.openIframeDrawer = openDrawer;
	window.closeIframeDrawer = closeDrawer;

	$(document).ready(() => $(document).iframeDrawer());
})(jQuery);
