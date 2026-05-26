<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

/** @var  SellaciousViewCoupons $this */
$totalUsage    = $this->helper->coupon->getUsage();
$totalRedeemed = $this->helper->coupon->getRedemption();
$g_currency    = $this->helper->currency->getGlobal('code_3');
?>
<ul id="sparks" class="pull-right transaction-summary" style="margin-top: 0">
	<li></li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_('COM_SELLACIOUS_COUPONS_TOTAL_USAGE_LABEL'); ?> <span class="txt-color-greenDark">
				<i class="fa fa-arrow-circle-up"></i>
				<?php echo $totalUsage ?>
			</span>
		</h5>
	</li>
	<li class="sparks-info span-0">
		<h5> <?php echo JText::_('COM_SELLACIOUS_COUPONS_TOTAL_REDEEMED_LABEL'); ?> <span class="txt-color-red">
				<i class="fa fa-arrow-circle-down"></i>
				<?php echo $this->helper->currency->display($totalRedeemed, $g_currency, null); ?>
			</span>
		</h5>
	</li>
</ul>

