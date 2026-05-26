<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
defined('_JEXEC') or die;

/** @var  \Sellacious\Report\SellerReport $this */
$c_currency = $this->helper->currency->current('code_3');
?>
<ul id="sparks" class="pull-right report-summary">
	<li></li>
	<li class="sparks-info span-0">
		<h5>
			<?php echo JText::_('PLG_SYSTEM_SELLACIOUSREPORTSCART_SUMMARY_TOTAL_SALE_VALUE'); ?>
			<span class="txt-color-greenDark">
				<?php echo $this->helper->currency->display($displayData['total_sale_value'], $c_currency, null); ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_('PLG_SYSTEM_SELLACIOUSREPORTSCART_SUMMARY_TOTAL_ORDER_NO'); ?><span class="txt-color-greenDark">
				<i class="fa fa-shopping-cart"></i>&nbsp;<?php
				echo $displayData['total_order_no']; ?>
			</span>
		</h5>
	</li>
	<li></li>
</ul>

<div class="clearfix"></div>
<hr class="thin-line">

