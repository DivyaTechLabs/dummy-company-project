/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

jQuery(document).ready(function ($) {
	$("#show-hide-cols-btn").on("click", function () {
		$('.ColVis_collection').toggle(400, function(){
			if ($(this).is(":hidden")) {
				$("form#adminForm").submit();
			}
		});
	});

	$('.btn-preview-all-products').on('click', function () {
		var abandoned = $(this).data('abandoned');
		var id = $(this).data('id');

		var $data = {
			option: 'com_sellaciousreporting',
			task: 'sreports.getAllProductsPreviewAjax',
			abandoned: abandoned,
			id: id,
		};

		$.ajax({
			url: 'index.php',
			type: 'POST',
			dataType: 'json',
			cache: false,
			data: $data
		}).done(function (response) {
			if (response.success) {
				document.getElementById('all-products-preview-iframe').contentWindow.location.reload(true);
				$('#all-products-preview').addClass('in');
			} else {
				Joomla.renderMessages({warning: [response.message]});
			}
		}).fail(function ($xhr) {
			console.log($xhr.responseText);
		});
	});

	$('.preview-backdrop, .btn-close-drawer').on('click', function() {
		$('#all-products-preview').removeClass('in');
	});
});

jQuery(document).click(function(e)
{
	if (!jQuery(e.target).closest('#ul-columns-name').length && e.target.id != 'show-hide-cols-btn')
	{
		var hideShow = jQuery(".ColVis_collection").is(":hidden");
		jQuery(".ColVis_collection").hide(400, function () {
			if (!hideShow && jQuery(this).is(":hidden")) {
				jQuery("form#adminForm").submit();
			}
		});
	}
});
