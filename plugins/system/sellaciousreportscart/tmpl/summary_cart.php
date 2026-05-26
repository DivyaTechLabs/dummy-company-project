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

/** @var  \Sellacious\Report\CartReport $this */
$c_currency = $this->helper->currency->current('code_3');
?>
<ul id="sparks" class="pull-right report-summary">
	<li></li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_('PLG_SYSTEM_SELLACIOUSREPORTSCART_SUMMARY_TOTAL_CART'); ?><span class="txt-color-greenDark">
				<i class="fa fa-shopping-cart"></i>&nbsp;<?php
				echo $displayData['total_cart']; ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5>
			<?php echo JText::_('PLG_SYSTEM_SELLACIOUSREPORTSCART_SUMMARY_TOTAL_CART_VALUE'); ?>
			<span class="txt-color-greenDark">
				<?php echo $this->helper->currency->display($displayData['total_cart_value'], $c_currency, null); ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5>
			<?php echo JText::_('PLG_SYSTEM_SELLACIOUSREPORTSCART_SUMMARY_AVERAGE_CART_VALUE'); ?>
			<span class="txt-color-greenDark">
				<?php echo $this->helper->currency->display($displayData['average_cart_value'], $c_currency, null); ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_('PLG_SYSTEM_SELLACIOUSREPORTSCART_SUMMARY_CONVERSION_RATE'); ?><span class="txt-color-greenDark">
				<i class="fa fa-percent"></i>&nbsp;<?php
				echo $displayData['conversion_rate']; ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_('PLG_SYSTEM_SELLACIOUSREPORTSCART_SUMMARY_ABANDONED_CARTS'); ?><span class="txt-color-greenDark">
				<i class="fa fa-shopping-cart"></i>&nbsp;<?php
				echo $displayData['abandoned_cart']; ?>
			</span>
		</h5>
	</li>
	<li></li>
</ul>

<div class="clearfix"></div>
<hr class="thin-line">

