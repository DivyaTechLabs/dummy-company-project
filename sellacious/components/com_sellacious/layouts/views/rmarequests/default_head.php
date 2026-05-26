<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/** @var SellaciousViewRmarequests $this */
$prefix    = 'COM_SELLACIOUS_RMAREQUESTS_HEADING';
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

$showActions = !$this->isPropEmpty('show_actions');
$canViewEdit = !$this->isPropEmpty('can_view_edit');
$canMsg      = !$this->isPropEmpty('can_msg');
?>
<tr role="row">
	<th class="nowrap hidden-phone" style="width:40px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_ID', 'a.id', $listDirn, $listOrder); ?>
	</th>
	<?php if ($canMsg): ?>
		<th class="nowrap text-center">
			<?php echo JText::_($prefix . '_MESSSAGES'); ?>
		</th>
	<?php endif; ?>
	<th class="nowrap hidden-phone" style="width:40px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_DATE', 'order_created', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_TIME_SINCE_ORDERED', 'time_since_ordered', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-center" style="width:90px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_STATUS', 'ss.title', $listDirn, $listOrder); ?>
	</th>
	<?php if ($canViewEdit): ?>
		<th class="nowrap text-center">
			<?php echo JText::_($prefix . '_REQUEST_DETAILS'); ?>
		</th>
	<?php endif; ?>
	<th class="nowrap text-left">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_REQUESTED_DATE', 'requested_date', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_CUSTOMER', 'b.customer_name', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_PRODUCT_TITLE', 'a.product_title', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_ORDER_NUMBER', 'b.order_number', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JText::_($prefix . '_PRODUCT_SELLER'); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JText::_($prefix . '_PRODUCT_QUANTITY'); ?>
	</th>
	<th class="nowrap text-center" style="width:90px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_PAYMENT_METHOD', 'payment_method', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-center" style="width:90px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_SALES_PRICE', 'a.basic_price', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-center" style="width:90px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_SHIPPING_COST', 'a.shipping_amount', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-center" style="width:90px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_TAX', 'a.tax_amount', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-center" style="width:90px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_DISCOUNTS', 'a.discount_amount', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-center" style="width:90px;">
		<?php echo JHtml::_('searchtools.sort', $prefix . '_TOTAL', 'a.sub_total', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JText::_($prefix . '_TOTAL_SELLER_REFUNDED'); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JText::_($prefix . '_TOTAL_ADMIN_REFUNDED'); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JText::_($prefix . '_TOTAL_REFUNDED'); ?>
	</th>
	<th class="nowrap text-left">
		<?php echo JText::_($prefix . '_REFUNDED_TO_SOURCE'); ?>
	</th>
	<?php if ($showActions): ?>
	<th class="nowrap rma-actions">
		<?php echo JText::_($prefix . '_ACTIONS'); ?>
	</th>
	<?php endif; ?>
</tr>
