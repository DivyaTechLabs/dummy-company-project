/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
function listItemTask2(id, task, prefix, form) {
	var f = form || document.adminForm,
		i = 0, cbx,
		cb = f[prefix + id];

	if (!cb) return false;

	while (true) {
		cbx = f[prefix + i];
		if (!cbx) break;
		cbx.checked = false;
		i++;
	}

	cb.checked = true;
	Joomla.submitform(task);

	return false;
}

(function ($) {
	// Bg rollover
	$.fn.extend({
		rollover: function () {
			var interval = [];
			$(this).each(function (i) {
				var $roller         = $(this);
				var $img            = $roller.find('img[data-rollover]');
				var $bgrollover     = $roller.find('.bgrollover');

				if ($img.length) {
					$img.each(function (i, img) {
						var images = $(img).data('rollover');
						$(img).removeAttr('data-rollover');
						interval[i] = 0;
						var count;
						if (count = images.length) {
							$roller.hover(function () {
								interval[i] = setInterval(function () {
									var ci = $(img).data('rolloverIndex') || 0;
									$(img).attr('src', images[ci]);
									$(img).data('rolloverIndex', ci + 1 < count ? ci + 1 : 0);
								}, 1500);
							}, function () {
								interval[i] && clearInterval(interval[i]);
							});
						}
					})
				} else if($bgrollover.length){
					$bgrollover.each(function (i, bgro) {
						var bgimages = $(bgro).data('rollover');
						$(bgro).removeAttr('data-rollover');
						interval[i] = 0;
						var bgcount;
						if (bgcount = bgimages.length) {
							$roller.hover(function () {
								interval[i] = setInterval(function () {
									var ci = $(bgro).data('rolloverIndex') || 0;
									$(bgro).css('background-image', 'url("'+bgimages[ci]+'")');
									$(bgro).data('rolloverIndex', ci + 1 < bgcount ? ci + 1 : 0);

								}, 1500);
							}, function () {
								interval[i] && clearInterval(interval[i]);
							});
						}
					})
				}
			});
		}
	});

	$(document).ready(function () {
		// Initiate bg rollover
		$('[data-rollover="container"]').rollover();

		var $token = '';

		$('input[type="hidden"]').each(function () {
			if ($(this).attr('name').length === 32 && parseInt($(this).val()) === 1) {
				$token = $(this).attr('name');
				return false;
			}
		});

		$('.btn-spl-listing').on('click', '.btn', function (e) {
			e.preventDefault();
			var $this = $(e.target);

			var id = $this.data('id');
			var catid = $this.data('catid');
			var seller_uid = $this.data('seller_uid');

			if (catid === null || !seller_uid || !id) return;

			var data = {};
			data['option'] = 'com_sellacious';
			data['task'] = 'listings.sellerListingAjax';
			data['cid'] = [id];
			data['remove'] = $this.is('.active') ? 1 : 0;
			data['catid'] = catid;
			data['seller_uid'] = seller_uid;
			data[$token] = 1;

			$.ajax({
				url: 'index.php',
				type: 'post',
				dataType: 'json',
				data: data
			}).done(function (response) {
				if (response.status === 1) {
					if (response['redirect']) {
						window.location.href = response['redirect'];
					} else {
						response.message.length && Joomla.renderMessages({success: [response.message]});
						if (data.remove) {
							$this.removeClass('active btn-danger btn-primary').addClass('btn-default').blur();
						} else {
							$this.removeClass('btn-primary btn-default').addClass('active btn-danger');
						}
					}
				} else {
					Joomla.renderMessages({error: [response.message]});
				}
			}).fail(function (response) {
				Joomla.renderMessages({warning: ['Failed to process your request due to some server error.']});
				console.log(response.responseText);
			});
		});

        $('.button-trash-cleanup').on('click', function () {
            let $this = $(this);

            if ($this.hasClass('trash-cleanup-active')) {
                return false;
            }

            let form = document.adminForm;
            let task = $this.closest('.button-trash-cleanup').data('task');

            if (confirm(Joomla.JText._('COM_SELLACIOUS_PRODUCTS_TRASH_CLEANUP_WARNING_MSG'))) {
                Joomla.submitform(task, form, 0);
            }

            return false;
        });

        $('.button-unpublished-2-trash').on('click', function () {
            let $this = $(this);

            if ($this.hasClass('u2t-active')) {
                return false;
            }

            let form = document.adminForm;
            let task = $this.closest('.button-unpublished-2-trash').data('task');

            if (confirm(Joomla.JText._('COM_SELLACIOUS_PRODUCTS_UNPUBLISHED_TO_TRASH_WARNING_MSG'))) {
                Joomla.submitform(task, form, 0);
            }

            return false;
        });

        const checkUnpublishToTrashStatus = function () {
            const activeTask = $('.button-unpublished-2-trash.u2t-active');

            if (activeTask.length) {
                let i;

                const f = () => {
                    $.ajax({
                        url: 'index.php?option=com_sellacious&task=products.checkUnpublishToTrashStatus&format=json',
                        type: 'get',
                        cache: false,
                        dataType: 'json'
                    }).done(response => {
                        // Not running = 1, Running = 2
                        if (response.data === 1) {
                            clearInterval(i);

                            $('.button-unpublished-2-trash').removeClass('u2t-active');

                            /view=products/.test(window.location.href)
                                ? window.location.href = window.location.href + '' : null;
                        } else if (response.data === 2) {
                            Joomla.renderMessages({info: [response.message]});
                        }
                    });

                    i = setInterval(f, 3000);
                }
            }
        };

        const checkTrashCleanupStatus = function () {
            const activeTask = $('.button-trash-cleanup.trash-cleanup-active');

            if (activeTask.length) {
                let i;

                const f = () => {
                    $.ajax({
                        url: 'index.php?option=com_sellacious&task=products.checkTrashCleanup&format=json',
                        type: 'get',
                        cache: false,
                        dataType: 'json'
                    }).done(response => {
                        // Not running = 1, Running = 2
                        if (response.data === 1) {
                            clearInterval(i);

                            $('.button-trash-cleanup').removeClass('trash-cleanup-active');

                            /view=products/.test(window.location.href)
                                ? window.location.href = window.location.href + '' : null;
                        } else if (response.data === 2) {
                            Joomla.renderMessages({info: [response.message]});
                        }
                    });

                    i = setInterval(f, 3000);
                }
            }
        };

        checkUnpublishToTrashStatus();
        checkTrashCleanupStatus();
    });
})(jQuery);
