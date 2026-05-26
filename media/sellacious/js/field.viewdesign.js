/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */

(function ($) {
	$(document).ready(() => {
		$('.view-option').on('click', (e) => {
			const $this  = $(e.target)
			const design = $this.closest('.view-option').data('design');
			$this.closest('.view-selector').find('input[type="hidden"]').val(design);
			$this.closest('.view-selector').find('.view-option').removeClass('selected')
			$this.closest('.view-option').addClass('selected')

			var $productBlockEnableDiv = $('#jform_com_sellacious_product_block_enable_detail_page_btn-lbl');
			if (design === 'traditional')
			{
				$productBlockEnableDiv.closest('.input-row').show();
			}
			else
			{
				$productBlockEnableDiv.closest('.input-row').hide();
			}
		})
	})
})(jQuery)
