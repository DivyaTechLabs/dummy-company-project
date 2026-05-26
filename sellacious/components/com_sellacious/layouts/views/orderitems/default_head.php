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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var SellaciousViewOrderItems $this */
$config = ConfigHelper::getInstance('com_sellacious');

$listOrder   = $this->escape($this->state->get('list.ordering'));
$listDirn    = $this->escape($this->state->get('list.direction'));
$listColumns = $this->list_columns;
$qtyHeading  = $config->get('product_qty_title', 'default');

if ($qtyHeading === 'Other')
{
	$qtyHeading = $config->get('product_qty_title_other', 'Qty');
}
elseif ($qtyHeading === 'default')
{
	$qtyHeading = JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY');
}
?>
<tr role="row">
	<th style="width: 10px;">
		<label class="checkbox style-0">
			<input type="checkbox" name="checkall-toggle" value="" class="hasTooltip checkbox style-3"
			       title="<?php echo JHtml::tooltipText('JGLOBAL_CHECK_ALL') ?>" onclick="Joomla.checkAll(this);" />
			<span></span>
		</label>
	</th>
	<?php if (in_array('product_title', $listColumns)): ?>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_ITEM_TITLE', 'a.product_title', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>
	<?php if (!$this->only_electronic && in_array('listing_type', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_ITEM_HEADING_LISTING_TYPE', 'a.product_listing_type', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if (in_array('seller', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_HEADING_SELLER'); ?>
		</th>
	<?php endif; ?>
	<?php if (in_array('manufacturer', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_HEADING_MANUFACTURER'); ?>
		</th>
	<?php endif; ?>
	<?php if (in_array('quantity', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', $qtyHeading, 'a.quantity', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(in_array('status', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_HEADING_STATUS'); ?>
		</th>
	<?php endif; ?>
	<?php if (in_array('fulfil_now', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_HEADING_FULFIL_NOW'); ?>
		</th>
	<?php endif; ?>
	<?php if(in_array('list_price', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_ITEM_HEADING_LIST_PRICE', 'list_price', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(in_array('sales_price', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_ITEM_HEADING_SALES_PRICE', 'a.basic_price', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(in_array('shipping_rule', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_ITEM_HEADING_SHIPPING_RULE', 'a.shipping_rule', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(in_array('shipping_cost', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_ITEM_HEADING_SHIPPING_COST', 'a.shipping_amount', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(in_array('tax_amount', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_ITEM_HEADING_TAX', 'a.tax_amount', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(in_array('discount_amount', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_ITEM_HEADING_DISCOUNTS', 'a.discount_amount', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<?php if(in_array('grand_total', $listColumns)): ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_ORDER_ITEM_HEADING_TOTAL', 'a.sub_total', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
</tr>
