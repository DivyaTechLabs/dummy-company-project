<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\TestMode\TestModeHelper;

$prefix        = 'COM_SELLACIOUS_ORDERS_HEADING';
$listOrder     = $this->escape($this->state->get('list.ordering'));
$listDirn      = $this->escape($this->state->get('list.direction'));
$listSelect    = $this->state->get('list.columns');
$actionOptions = $this->state->get('list.actions');
?>
<tr role="row">
	<th style="width: 10px;">
		<label class="checkbox style-0">
			<input type="checkbox" name="checkall-toggle" value="" class="hasTooltip checkbox style-3"
				   title="<?php echo JHtml::tooltipText('JGLOBAL_CHECK_ALL') ?>" onclick="Joomla.checkAll(this);" />
			<span></span>
		</label>
	</th>
	<?php if(!$listSelect || in_array('a.id', $listSelect)): ?>
		<th class="nowrap hidden-phone" style="width:40px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_ID', 'a.id', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if(!$listSelect || in_array('a.created', $listSelect)): ?>
		<th class="nowrap hidden-phone" style="width:40px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_DATE', 'a.created', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if(!$listSelect || in_array('a.customer_name', $listSelect)): ?>
		<th class="nowrap text-left">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_HEADING_CUSTOMER', 'a.customer_name', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if(!$listSelect || in_array('a.st_company', $listSelect)): ?>
		<th class="nowrap text-left">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_COMPANY', 'a.st_company', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if (!$listSelect || in_array('order_items', $listSelect)): ?>
		<th class="nowrap text-left">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_ORDER_ITEMS', 'order_items', $listDirn, $listOrder); ?>
		</th>
	<?php elseif (TestModeHelper::isActive() && (!$listSelect || in_array('restore_stock_button', $listSelect))) : ?>
		<th class="nowrap text-left">
			<?php echo JText::_($prefix . '_RESTORE_STOCK'); ?>
		</th>
	<?php endif; ?>

	<?php if (!$listSelect || in_array('manufacturers', $listSelect)): ?>
		<th class="nowrap text-left">
			<?php echo JText::_($prefix . '_ORDER_MANUFACTURERS'); ?>
		</th>
	<?php endif; ?>

	<?php if(!$listSelect || in_array('a.order_number', $listSelect)): ?>
		<th class="nowrap text-left">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_ORDER_NUMBER', 'a.order_number', $listDirn, $listOrder); ?>
		</th>
	<?php elseif ((!$listSelect || in_array('view_items_button', $listSelect))): ?>
		<th class="nowrap text-center" style="width:90px;">
			<?php echo JText::_($prefix . '_VIEW_ORDER_ITEMS'); ?>
		</th>
	<?php endif; ?>

	<?php if(!$listSelect || in_array('ss.title', $listSelect)): ?>
		<th class="nowrap text-center" style="width:90px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_STATUS', 'ss.title', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if (!$listSelect || in_array('fulfilment_pending', $listSelect)): ?>
		<th class="nowrap hidden-phone" style="width:40px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_FULFILMENT_PENDING', 'fulfilment_pending', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(!$listSelect || in_array('payment_method', $listSelect)): ?>
		<th class="nowrap text-center" style="width:90px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_PAYMENT_METHOD', 'op.method_name', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if(!$listSelect || in_array('a.shipping_rule', $listSelect)): ?>
		<th class="nowrap text-center" style="width:90px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_SHIPMENT_METHOD', 'a.shipping_rule', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(!$listSelect || in_array('a.product_shipping', $listSelect)): ?>
		<th class="nowrap text-center" style="width:90px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_SHIPMENT_COST', 'a.product_shipping', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(!$listSelect || in_array('cu.amount', $listSelect)): ?>
		<th class="nowrap text-left" style="width:90px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_COUPON_AMOUNT', 'cu.amount', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(!$listSelect || in_array('a.cart_taxes', $listSelect)): ?>
		<th class="nowrap text-right" style="width:90px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_TAXES', 'a.cart_taxes', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(!$listSelect || in_array('a.cart_discounts', $listSelect)): ?>
		<th class="nowrap text-right" style="width:90px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_DISCOUNTS', 'a.cart_discounts', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(!$listSelect || in_array('a.product_subtotal', $listSelect)): ?>
		<th class="nowrap text-right" style="width:90px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_SUBTOTAL', 'a.product_subtotal', $listDirn, $listOrder, null, 'asc', JText::_('COM_SELLACIOUS_ORDERS_HEADING_TOOLTIP_SUBTOTAL'),); ?>
		</th>
	<?php endif; ?>
	<?php if(!$listSelect || in_array('a.grand_total', $listSelect)): ?>
		<th class="nowrap text-right" style="width:90px;">
			<?php echo JHtml::_('searchtools.sort', $prefix . '_TOTAL', 'a.grand_total', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if ($actionOptions): ?>
		<th style="width: 120px;" class="nowrap">
			<?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_ACTIONS'); ?>
		</th>
	<?php endif; ?>
</tr>
