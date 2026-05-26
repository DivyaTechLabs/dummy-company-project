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

/** @var SellaciousViewOrderstatusform $this */
$item   = $this->item;
$order  = $item->get('order');
$oItems = $item->get('order_items');

$return = $this->app->input->get('return', null, 'base64');
?>
<table class="status-form-table w100p">
	<thead>
	<tr>
		<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ORDER_NUMBER'); ?></td>
		<td style="width:70%;">
			<b><?php echo $order->order_number; ?></b>
			<?php echo JHtml::_('form.token'); ?>
			<input type="hidden" name="return" value="<?php echo $return; ?>">
			<input type="hidden" name="jform[order_id]" value="<?php echo $item->get('order')->id; ?>"/>

			<?php foreach ($oItems as $oItem): ?>
				<input type="hidden" name="jform[item_uid][]" value="<?php echo $oItem->item_uid; ?>"/>
			<?php endforeach; ?>
		</td>
	</tr>
	<?php if (count($oItems) == 1):
		$oItem = $oItems[0]; ?>
		<tr>
			<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT'); ?></td>
			<td style="width:70%;"><b><?php echo $oItem->product_title; ?></b></td>
		</tr>
		<tr>
			<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_OLD_STATUS'); ?></td>
			<td style="width:70%;"><b><?php echo $oItem->oi_status; ?></b></td>
		</tr>
	<?php else: ?>
		<tr>
			<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ITEMS'); ?></td>
			<td style="width:70%;">
				<table class="table table-noborder">
					<thead>
					<tr>
						<td><b><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT'); ?></b></td>
						<td><b><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_OLD_STATUS'); ?></b></td>
					</tr>
					</thead>
					<tbody>
					<?php foreach ($oItems as $oItem): ?>
						<tr>
							<td><?php echo $oItem->product_title; ?></td>
							<td><?php echo $oItem->oi_status; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</td>
		</tr>
	<?php endif; ?>
	</thead>
</table>
