<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

/** @var  Registry  $displayData */
$item   = $displayData;
$helper = SellaciousHelper::getInstance();
$me     = JFactory::getUser();

JHtml::_('script', 'com_sellacious/util.checkout-buttons.js', array('version' => S_VERSION_CORE, 'relative' => true));

$config = ConfigHelper::getInstance('com_sellacious');

$showAddToCart    = $config->inList('product', 'product_add_to_cart_display');
$showBuyNow       = $config->inList('product', 'product_buy_now_display');
$disable_checkout = $config->get('disable_checkout');
$display_stock    = $config->get('frontend_display_stock');
$reqLogin         = $config->get('login_to_see_price');
$stock            = $item->get('stock_capacity');
$minQty           = $item->get('quantity_min');

$validStock = $stock > 0 && (!$minQty || $stock >= $minQty);

if ($disable_checkout == 0 && ($showAddToCart || $showBuyNow) && (!$reqLogin || !$me->guest))
{
	if ($validStock || $item->get('disable_stock', 0) == 1)
	{
		if ($showAddToCart): ?>
			<button type="button" class="ctech-btn ctech-btn-warning btn-cart btn-add-cart gtag-addcart"
					data-item="<?php echo $item->get('code') ?>"><?php
			echo JText::_('COM_SELLACIOUS_PRODUCT_ADD_TO_CART'); ?> </button><?php
		endif;

		if ($showBuyNow): ?>
			<button type="button" class="ctech-btn ctech-btn-primary btn-cart btn-add-cart gtag-buynow"
					data-item="<?php echo $item->get('code') ?>" data-checkout="true"><?php
			echo JText::_('COM_SELLACIOUS_PRODUCT_BUY_NOW'); ?> </button><?php
		endif;
	}
}
