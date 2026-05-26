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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var   JObject  $displayData */
$item   = $displayData;
$helper = SellaciousHelper::getInstance();
$config = ConfigHelper::getInstance('com_sellacious');
$me     = JFactory::getUser();

$showAddToCart                = $config->inList('product', 'product_add_to_cart_display');
$showBuyNow                   = $config->inList('product', 'product_buy_now_display');
$disable_checkout             = $config->get('disable_checkout');
$display_stock_product_detail = $config->get('display_stock_in_product_detail');
$show_minimum_qty             = $config->get('show_minimum_qty');
$show_maximum_qty             = $config->get('show_maximum_qty');
$disable_stock                = $item->get('disable_stock');
$reqLogin                     = $config->get('login_to_see_price');

if ($disable_checkout == 0 && ($showAddToCart || $showBuyNow) && (!$reqLogin || !$me->guest))
{
	$stock      = $item->get('stock_capacity');
	$minQty     = $item->get('quantity_min');
	$maxQty     = $item->get('quantity_max');
	$checkStock = $stock >= max(1, $minQty);

	if ($checkStock || $item->get('disable_stock', 0) == 1)
	{
		$qty      = 1;
		$cart     = $helper->cart->getCart();
		$cartItem = $cart->getItemByCode($item->get('code'));
		$qty      = $cartItem ? $qty : ($minQty > 0 ? $minQty : $qty);
		?>
		<?php if ($minQty > 0 && $show_minimum_qty): ?>
		<div><?php echo JText::sprintf('COM_SELLACIOUS_PRODUCT_MINIMUM_QUANTITY', $minQty); ?></div>
		<?php endif; ?>

		<?php if ($maxQty > 0 && $show_maximum_qty): ?>
		<div><?php echo JText::sprintf('COM_SELLACIOUS_PRODUCT_MAXIMUM_QUANTITY', $maxQty); ?></div>
		<?php endif; ?>

		<div class="qtyarea">
			<div class="quantitybox">
				<label><?php echo $item->get('qty_title'); ?>
					<input type="number" name="quantity" id="product-quantity" min="<?php echo $qty; ?>" data-uid="<?php echo $item->get('code') ?>" value="<?php echo $qty; ?>"/>
				</label>
			</div>
		</div>

		<?php
		if ($display_stock_product_detail == 1): ?>
			<div class="fa fa-check-circle"></div>
			<?php
			echo $disable_stock == 0 ? $item->get('stock_capacity') . ' ' : '';
			echo JText::_('COM_SELLACIOUS_PRODUCT_STOCK_IN_CART');
		endif;
	}
	elseif ($stock > 0)
	{
		?>
		<div class="qtyarea">
			<button disabled="disabled" class="disabled ctech-btn lbl-no-stock ctech-btn-default hasTooltip" data-original-title="<?php echo JText::_('COM_SELLACIOUS_PRODUCTS_NOT_ENOUGH_STOCK'); ?>">
				<i class="fa fa-exclamation-circle"></i> <?php echo JText::_('COM_SELLACIOUS_PRODUCTS_NOT_ENOUGH_STOCK') ?>
			</button>
		</div>
		<?php
	}
	else
	{
		?>
		<div class="qtyarea">
			<button disabled="disabled" class="disabled ctech-btn lbl-no-stock ctech-btn-default hasTooltip outofstock" data-original-title="<?php echo JText::_('COM_SELLACIOUS_PRODUCT_OUT_OF_STOCK'); ?>">
				<i class="fa fa-times"></i> <?php echo JText::_('COM_SELLACIOUS_PRODUCT_OUT_OF_STOCK') ?>
			</button>
		</div>
		<?php
	}
}
