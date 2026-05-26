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

/** @var SellaciousViewOrderItems $this */

$model      = SellaciousModel::getInstance('Orders', 'SellaciousModel');
$c_state    = $model->getState('list.currency', 'current');
$c_currency = $c_state == 'current' ? '' : ($c_state == 'original' ? null : $this->helper->currency->getGlobal('code_3'));

$items       = $this->items;
$listColumns = $this->list_columns;
$colSpan     = 0;

if (in_array('tax_amount', $listColumns))
{
	$colSpan = array_search('tax_amount', $listColumns) + 2;
}
elseif (in_array('discount_amount', $listColumns))
{
	$colSpan = array_search('discount_amount', $listColumns) + 2;
}
?>
<?php if(in_array('tax_amount', $listColumns)): ?>
	<tr>
		<td class="text-right" colspan="<?php echo $colSpan; ?>"><?php echo JText::_('COM_SELLACIOUS_ORDER_CART_TAXES'); ?></td>
		<td class="amount-cell"><?php echo $this->helper->currency->display($this->order->cart_taxes, $this->order->order_currency, $c_currency); ?></td>
		<?php if(in_array('discount_amount', $listColumns)): ?>
			<td class="text-center">-</td>
		<?php endif; ?>
		<?php if(in_array('grand_total', $listColumns)): ?>
			<td class="text-center">-</td>
		<?php endif; ?>
	</tr>
<?php endif; ?>
<?php if(in_array('discount_amount', $listColumns)): ?>
	<tr>
		<td class="text-right" colspan="<?php echo $colSpan; ?>"><?php echo JText::_('COM_SELLACIOUS_ORDER_CART_DISCOUNTS'); ?></td>
		<?php if(in_array('tax_amount', $listColumns)): ?>
			<td class="text-center">-</td>
		<?php endif; ?>
		<td class="amount-cell"><?php echo $this->helper->currency->display($this->order->cart_discounts, $this->order->order_currency, $c_currency); ?></td>
		<?php if(in_array('grand_total', $listColumns)): ?>
			<td class="text-center">-</td>
		<?php endif; ?>
	</tr>
<?php endif; ?>
