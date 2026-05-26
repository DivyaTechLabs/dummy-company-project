/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
(function ($) {

	const $navbar_height = 0;   // Note: You will also need to change this variable in the "variable.less" file.

	// so far this is covering most hand held devices
	const isMobile = (/iphone|ipad|ipod|android|blackberry|mini|windows\sce|palm/i.test(navigator.userAgent.toLowerCase()));

	/**
	 * NAV or #LEFT-BAR resize detect
	 *
	 * Description: changes the page min-width of #CONTENT and NAV when navigation is resized.
	 *              This is to counter bugs for min page width on many desktop and mobile devices.
	 *
	 * Note:        This script uses JSthrottle technique so don't worry about memory/CPU usage
	 */
	function nav_page_height() {
		const setHeight = $('#main').height();

		const windowHeight = $(window).height() - $navbar_height;

		// if content height exceeds actual window height and menuHeight
		const hMenu = (setHeight > windowHeight) ? setHeight : windowHeight;
		const hBody = (setHeight > windowHeight) ? setHeight + $navbar_height : windowHeight;

		$('#left-panel').css('min-height', hMenu + 'px');
		$('body').css('min-height', hBody + 'px');
	}

	/*
	 * FULL SCREEN FUNCTION
	 */

	// Find the right method, call on correct element
	function launchFullscreen(element) {
		const $body = $('body');

		if (!$body.hasClass("full-screen")) {
			$body.addClass("full-screen");
			if (element.requestFullscreen) {
				element.requestFullscreen();
			} else if (element.mozRequestFullScreen) {
				element.mozRequestFullScreen();
			} else if (element.webkitRequestFullscreen) {
				element.webkitRequestFullscreen();
			} else if (element.msRequestFullscreen) {
				element.msRequestFullscreen();
			}
		} else {
			$body.removeClass("full-screen");
			if (document.exitFullscreen) {
				document.exitFullscreen();
			} else if (document.mozCancelFullScreen) {
				document.mozCancelFullScreen();
			} else if (document.webkitExitFullscreen) {
				document.webkitExitFullscreen();
			}
		}
	}

	/*
	 * END: FULL SCREEN FUNCTION
	 */

	$(document).ready(function () {

		const $body = $('body');

		if (!isMobile) {
			// Desktop
			$body.addClass('desktop-detected');
		} else {
			// Mobile
			$body.addClass('mobile-detected');
			FastClick.attach(document.body);    		// Removes the tap delay in i-devices - dependency: js/plugin/fastclick/fastclick.js
		}

		nav_page_height();

		$('#main').resize(function () {
			nav_page_height();

			if ($(window).width() < 979) {
				if (!$body.is('.mobile-view-activated')) {
					// Its important to hide this only first time,
					// else any height change would also make this happen
					$('#myTab3').hide();
				}
				$body.addClass('mobile-view-activated')
					.removeClass('minified');
				$.cookie('collapsedmenu', 0);
			} else if ($body.hasClass('mobile-view-activated')) {
				$body.removeClass('mobile-view-activated');
				$body.removeClass('hidden-menu');
				// Let's reset mobile view state of the tab bar already
				$('.tabbar-toggler').toggleClass('tabs-close', false).data('open', false);
				$('#myTab3').show();
			}
		});

		$('nav').resize(() => nav_page_height());

		// Collapse Left NAV
		$('.minifyme').click(e => {
			const c = $body.toggleClass('minified').is('.minified');
			$.cookie('collapsedmenu', c ? 1 : 0);
			e.preventDefault();
		});

		$('[data-menu="hidemenu"]').click(() => {
			$body.toggleClass('hidden-menu');
		});

		const $cacheBtn = $('[data-action="rebuild-cache"]');

		if ($cacheBtn.data('state') === 1) {
			let i;
			const f = () => {
				$.ajax({
					url: 'index.php?option=com_sellacious&task=checkCacheAjax',
					type: 'get',
					cache: false,
					dataType: 'json'
				}).done(r => {
					// Not running = 1, Running = 2
					if (r.state === 1) {
						clearInterval(i);
						$cacheBtn.removeClass('btn-disabled bg-color-white txt-color-red')
							.data('state', 0).find('i.fa').removeClass('fa-spin');
						/view=products/.test(window.location.href)
							? window.location.href = window.location.href + '' : null;
					}
				});
			};
			i = setInterval(f, 3000);
		}

		const $fCacheBtn = $('[data-action="rebuild-fields-cache"]');

		if ($fCacheBtn.data('state') === 1) {
			let i;
			const f = () => {
				$.ajax({
					url: 'index.php?option=com_sellacious&task=fields.checkCacheAjax',
					type: 'get',
					cache: false,
					dataType: 'json'
				}).done(r => {
					if (r.status && r.data) {
						clearInterval(i);
						$fCacheBtn.removeClass('btn-disabled bg-color-white txt-color-red')
							.data('state', 0).find('i.fa').removeClass('fa-spin');
					}
				});
			};
			i = setInterval(f, 3000);
		}

		const $indexMediaBtn = $('[data-action="indexFilePaths"]');

		if ($indexMediaBtn.data('state') === 1) {
			let i;
			const f = () => {
				$.ajax({
					url: 'index.php?option=com_sellacious&task=checkIndexingMediaAjax',
					type: 'get',
					cache: false,
					dataType: 'json'
				}).done(r => {
					// Not running = 1, Running = 2
					if (r.state === 1) {
						clearInterval(i);
						$cacheBtn.removeClass('btn-disabled bg-color-white txt-color-red')
							.data('state', 0).find('i.fa').removeClass('fa-spin');
						/view=products/.test(window.location.href)
							? window.location.href = window.location.href + '' : null;
					}
				});
			};
			i = setInterval(f, 3000);
		}

		let indexerTimer = 0;
		const indexerCheck = () => {
			$.ajax({
				url: 'index.php?option=com_sellacious&task=search.checkIndex&format=json',
				type: 'get',
				cache: false,
				dataType: 'json'
			})
				.done(r => {
					if (r.success) {
						const element = $('[data-action="build-search-index"]');
						if (r.data === null) {
							// Not active
							clearInterval(indexerTimer);
							element.find('.fa').removeClass('fa-spinner fa-spin').addClass('fa-search');
						} else if (r.data === true) {
							// Active, still running
							element.find('.fa').removeClass('fa-search').addClass('fa-spinner fa-spin');
						} else {
							// Active, has finished running
							clearInterval(indexerTimer);
							element.find('.fa').removeClass('fa-spinner fa-spin').addClass('fa-search');
							r.message && Joomla.renderMessages({success: [r.message]});
						}
					} else {
						clearInterval(indexerTimer);
					}
				})
				.fail(() => {
					clearInterval(indexerTimer);

				});
		};
		indexerTimer = setInterval(indexerCheck, 3000);

		$body.on("click", '[data-action="launchFullscreen"]', function (b) {
			b.preventDefault();
			launchFullscreen(document.documentElement);
		}).on("click", '[data-action="sync-media"]', function (b) {
			b.preventDefault();
			const $this = $(this);
			$this.find('.fa').addClass('fa-spin');
			$.ajax({
				url: 'index.php?option=com_sellacious&task=media.syncAjax',
				type: 'POST',
				cache: false,
				dataType: 'json'
			}).done(function (response) {
				if (response.state === 1) {
					Joomla.renderMessages({success: [response.message]});
				} else {
					Joomla.renderMessages({error: [response.message]});
				}
			}).fail(() => {
				Joomla.renderMessages({error: ['Sync failed due to a system error.']});
			}).always(() => {
				$this.find('.fa').removeClass('fa-spin')
			});
		}).on("click", '[data-action="rebuild-cache"]', function (b) {
			b.preventDefault();
			const $this = $(this);

			if (parseInt($this.data('state')) === 1) { return false; }

			$this.find('.fa').addClass('fa-spin');
			const $form = $('<form/>', {action: window.location.href, method: 'post'});

			$('<input>', {type: 'hidden', name: 'option', value: 'com_sellacious'}).appendTo($form);
			$('<input>', {type: 'hidden', name: 'task', value: 'products.refreshCache'}).appendTo($form);
			$('<input>', {type: 'hidden', name: $(this).data('token'), value: 1}).appendTo($form);
			$form.appendTo($body).submit();
		}).on("click", '[data-action="rebuild-fields-cache"]', function (b) {
			b.preventDefault();
			const $this = $(this);

			if (parseInt($this.data('state')) === 1) return false;

			$this.find('.fa').addClass('fa-spin');
			const $form = $('<form/>', {action: window.location.href, method: 'post'});

			$('<input>', {type: 'hidden', name: 'option', value: 'com_sellacious'}).appendTo($form);
			$('<input>', {type: 'hidden', name: 'task', value: 'fields.refreshCache'}).appendTo($form);
			$('<input>', {type: 'hidden', name: $(this).data('token'), value: 1}).appendTo($form);
			$form.appendTo($body).submit();
		}).on("click", '[data-action="systemAutofix"]', function (b) {
			b.preventDefault();
			const $this = $(this);
			$this.find('.fa').addClass('fa-spin');
			const $form = $('<form/>', {action: window.location.href, method: 'post'});

			$('<input>', {type: 'hidden', name: 'option', value: 'com_sellacious'}).appendTo($form);
			$('<input>', {type: 'hidden', name: 'task', value: $this.data('action')}).appendTo($form);
			$('<input>', {type: 'hidden', name: $(this).data('token'), value: 1}).appendTo($form);
			$form.appendTo($body).submit();
		}).on("click", '[data-action="switchLanguage"][data-lang]', function (b) {
			b.preventDefault();
			const $this = $(this);
			const lang = $this.data('lang');
			$this.find('.fa').addClass('fa-spin');
			const $form = $('<form/>', {action: window.location.href, method: 'post'});
			$('<input>', {type: 'hidden', name: 'lang', value: lang}).appendTo($form);
			$form.appendTo($body).submit();
		}).on("click", '[data-action="support"][data-href]', function (b) {
			b.preventDefault();
			const $this = $(this);
			const href = $this.data('href');
			$this.find('.fa').addClass('fa-spin');
			$.ajax({
				url: 'index.php?option=com_sellacious&task=activation.supportPINAjax',
				type: 'POST',
				cache: false,
				dataType: 'json'
			}).done(function (response) {
				let link;
				if (response.status === 1) {
					const token = response.data.pin + ':' + response.data.key;
					link = 'https://www.sellacious.com/index.php?option=com_jarvis&task=site.login&token=' + token + '&next=' + encodeURIComponent(href);
					// Update on page token
					$body.find('[data-action="support-pin"]').find('span').text(response.data.pin).addClass('hasPin');
				} else {
					link = 'https://www.sellacious.com' + href;
				}
				window.open(link, '_blank');
			}).fail(() => {
				window.open('https://www.sellacious.com' + href, '_blank');
			}).always(() => {
				$this.find('.fa').removeClass('fa-spin')
			});
		}).on("click", '[data-action="support-pin"]', function (b) {
			b.preventDefault();
			const $this = $(this);
			if ($this.is('.hasPin')) return;
			$this.find('.fa').addClass('fa-spin');
			$.ajax({
				url: 'index.php?option=com_sellacious&task=activation.supportPINAjax',
				type: 'POST',
				cache: false,
				dataType: 'json'
			}).done(function (response) {
				if (response.status === 1) {
					$this.addClass('hasPin').find('span').text(response.data.pin);
				} else {
					Joomla.renderMessages({warning: [response.message]});
				}
			}).fail(() => {
				Joomla.renderMessages({error: ['Sync failed due to a system error.']});
			}).always(function () {
				$this.find('.fa').removeClass('fa-spin')
			});
		}).on("click", '[data-action="build-search-index"]', function (b) {
			b.preventDefault();
			let $this = $(this);
			$this.find('.fa').removeClass('fa-search').addClass('fa-spinner fa-spin');
			let d = {}, token = Joomla.getOptions('csrf.token');
			d[token] = 1;
			$.ajax({
				url: 'index.php?option=com_sellacious&task=search.buildIndex&format=json',
				type: 'POST',
				cache: false,
				data: d,
				dataType: 'json'
			}).done(r => {
				if (r.success === true) {
					indexerTimer && clearInterval(indexerTimer);
					indexerTimer = setInterval(indexerCheck, 3000)
					Joomla.renderMessages({info: [r.message]});
				} else {
					Joomla.renderMessages({warning: [r.message]});
					$this.find('.fa').removeClass('fa-spinner fa-spin').addClass('fa-search');
				}
			}).fail(() => {
				$this.find('.fa').removeClass('fa-spinner fa-spin').addClass('fa-search');
				Joomla.renderMessages({error: ['Failed to rebuild search index due to a system error.']});
			});
		}).on("change", '.site_online', function (b) {
			b.preventDefault();
			let $this = $(this);
			let d = {}, token = Joomla.getOptions('csrf.token');

			d[token] = 1;
			d.config = {};
			d.config.offline = $this.is(':checked') ? 0 : 1;
			$.ajax({
				url: 'index.php?option=com_sellacious&task=saveConfig',
				type: 'POST',
				cache: false,
				data: d,
				dataType: 'json'
			}).done(function (response) {
				if (response.success !== true) {
					$.smallBox({
						title: "Error!",
						content: response.message,
						color: "#df481d",
						iconSmall: "fa fa-times bounce animated",
						timeout: 4000,
						sound: false
					});
				} else {
					$.smallBox({
						title: "Saved!",
						content: response.message || ($this.is(':checked') ? 'Your site is Online now.' : 'Your site is Offline now.'),
						color: "#599e51",
						iconSmall: "fa fa-times bounce animated",
						timeout: 2000,
						sound: false
					});
				}
			}).fail(() => {
				$.smallBox({
					title: "Error!",
					content: 'Failed to change Site Online Status due to a system error.',
					color: "#df481d",
					iconSmall: "fa fa-times bounce animated",
					timeout: 4000,
					sound: false
				});
			});
		});

		// Keep only 1 active popover per trigger -
		// also check and hide active popover if user clicks on document
		$body.on('click', function (e) {
			$('[rel="popover"]').each(function () {
				// the 'is' for buttons that trigger popups
				// the 'has' for icons within a button that triggers a popup
				if (!$(this).is(e.target) && $(this).has(e.target).length === 0 && $('.popover').has(e.target).length === 0) {
					$(this).popover('hide');
				}
			});
		});

		// css class workaround for sellacious template
		$('input.inputbox,.textarea').addClass('form-control');

		$('.premium-input').each(function () {
			$(this).closest('.input-row').addClass('premium-row');
			const closest = $(this).closest('.input-row').find('.form-label')
			closest.find('label').css({'padding-left': '20px'});
			const e = $('<span class="premium-input-pre"></span>');
			closest.prepend(e);
		});

		$('.form-label').each((k, el) => {
			const label = $(el).find('label');
			const info  = ' <sup><i class="fa fa-question-circle"></i></sup>';
			if (label.hasClass('hasPopover') || label.hasClass('hasTooltip')) {
				label.append(info);
			}
		});

		if (typeof $.fn.select2 === 'function') $('.hasSelect2').select2();

		$('.tabbar-toggler').click(function () {
			const open = $(this).data('open') || false;
			const $myTab3 = $('#myTab3');
			open ? $myTab3.slideUp(300) : $myTab3.slideDown(300);
			$(this).toggleClass('tabs-close', !open).data('open', !open);
		});

		$(document).on('show.bs.tab', 'a[data-toggle="tab"]', function () {
			const $tabbar = $('.tabbar-toggler');
			$tabbar.find('.active-tab').text($(this).text());
			if ($body.is('.mobile-view-activated')) $tabbar.triggerHandler('click');
		});

		$("#smartymenu").mCustomScrollbar({theme: "light-thick"});

		$('input.checkbox').on('change', function () {
			if ($(this).is(':checked')) {
				$(this).closest('label').addClass('input-selected');
			} else {
				$(this).closest('label').removeClass('input-selected');
			}
		})
	});

})(jQuery);

/**
 * Resizer with throttle
 * Source: http://benalman.com/code/projects/jquery-resize/examples/resize/
 */
(function ($, window, undefined) {

	const $throttle_delay = 350;  // Impacts the response rate of some of the responsive elements (lower value affects CPU but improves speed)

	let elements = $([]), jq_resize = $.resize = $.extend($.resize, {}), timeout_id, str_setTimeout = 'setTimeout', str_resize = 'resize', str_data = str_resize + '-special-event', str_delay = 'delay', str_throttle = 'throttleWindow';

	jq_resize[str_delay] = $throttle_delay;

	jq_resize[str_throttle] = true;

	$.event.special[str_resize] = {

		setup() {
			if (!jq_resize[str_throttle] && this[str_setTimeout]) return false;

			const elem = $(this);
			elements = elements.add(elem);
			$.data(this, str_data, {
				w: elem.width(),
				h: elem.height()
			});

			if (elements.length === 1) loopy();
		},

		teardown() {
			if (!jq_resize[str_throttle] && this[str_setTimeout]) return false;

			const elem = $(this);
			elements = elements.not(elem);
			elem.removeData(str_data);

			if (!elements.length) clearTimeout(timeout_id);
		},

		add(handleObj) {
			if (!jq_resize[str_throttle] && this[str_setTimeout]) return false;

			let old_handler;

			function new_handler(e, w, h) {
				const elem = $(this), data = $.data(this, str_data);
				data.w = w !== undefined ? w : elem.width();
				data.h = h !== undefined ? h : elem.height();

				try {
					old_handler.apply(this, arguments);
				} catch (e) {
					// ignore the undefined tip error
				}
			}

			if ($.isFunction(handleObj)) {
				old_handler = handleObj;
				return new_handler;
			} else {
				old_handler = handleObj.handler;
				handleObj.handler = new_handler;
			}
		}
	};

	function loopy() {
		timeout_id = window[str_setTimeout](function () {
			elements.each(function () {
				const elem = $(this), width = elem.width(), height = elem.height(), data = $.data(this, str_data);
				if (width !== data.w || height !== data.h) {
					elem.trigger(str_resize, [data.w = width, data.h = height]);
				}

			});
			loopy();
		}, jq_resize[str_delay]);
	}

	$.fn.textWidth = function (select) {
		let newSpan = '<span class="textWidth" style="width: auto; white-space: nowrap; overflow-x: visible;">';

		$(this).find('option').each((i, result) => newSpan += '<span>' + $(result).text() + '</span><br/>');

		newSpan += '</span>';

		$('body').append(newSpan);

		const $textWidth = $('.textWidth');

		$(select).prev('.select2-container').css({'min-width': Math.max($textWidth.width() + 40, 80)});

		$textWidth.remove();
	};

	$(window).on('load', () => {
		$('select').each(function () {
			$(this).textWidth($(this));
		});
	});

	$(document).ready(function () {
		if ($('#system-message-container').has('div.alert').length > 0) {
			$('#component-inner-container').css({minHeight: 'calc(100vh - 211px)'})
		} else {
			$('#component-inner-container').css({minHeight: 'calc(100vh - 165px)'})
		}

		$('document').on('close', '.alert', function () {
			$('#component-inner-container').css({minHeight: 'calc(100vh - 165px)'})
		});
	});

	/* To be used for displaying random images in the background of various list views*/
	const getRandom = (arr) => {
		let len = arr.length, i = Math.floor(Math.random() * Math.floor(len));

		return arr[i];
	};

})(jQuery, window);
