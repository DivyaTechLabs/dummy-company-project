<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

/** @var SellaciousViewOrderstatusform $this */
$item             = $this->item;
$order            = $item->get('order');
$oItems           = $item->get('order_items');
$shippingDetails  = $item->get('shipping_details');
$showDetails      = $oItems[0]->oi_status == "Shipped";
$cartWiseShipping = strlen($order->shipping_rule);

$return = $this->app->input->get('return', null, 'base64');

$config             = ConfigHelper::getInstance('com_sellacious');
$qtyHeading         = $config->get('product_qty_title', 'default');
$qtyProductOverride = $config->get('product_qty_product_override', 1);
$qtyCatOverride     = $config->get('product_qty_category_override', 1);

if ($qtyHeading === 'Other')
{
	$qtyHeading = $config->get('product_qty_title_other', 'Qty');
}
elseif ($qtyHeading === 'default')
{
	$qtyHeading = JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY');
}
?>
<form name="item-status-form" class="item-status-form" method="post" action="" enctype="multipart/form-data">
	<table class="status-form-table w100p">
		<thead>
		<tr>
			<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ORDER_NUMBER'); ?></td>
			<td style="width:70%;"><b><?php echo $order->order_number; ?></b></td>
		</tr>

		<?php if (count($order->manufacturers) === 1): ?>
			<tr>
				<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT_MANUFACTURER'); ?></td>
				<td style="width:70%;"><b><?php echo $order->manufacturers[0] ?></b></td>
			</tr>
		<?php endif; ?>

		<?php if (count($oItems) == 1):
			$oItem    = $oItems[0];
			$params   = new Registry($oItem->params);
			$qtyTitle = $params->get('quantity_title', JText::_('COM_SELLACIOUS_PRODUCTS_QUANTITY'));
			$qtyTitle = $qtyProductOverride || $qtyCatOverride ? ' (' . $qtyTitle . ')' : '';
			?>
			<tr>
				<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT'); ?></td>
				<td style="width:70%;"><b><?php echo $oItem->product_title; ?></b></td>
			</tr>
			<tr>
				<td style="width:30%;"><?php echo $qtyHeading; ?></td>
				<td style="width:70%;"><b><?php echo $oItem->quantity . $qtyTitle; ?></b></td>
			</tr>
			<tr>
				<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_OLD_STATUS'); ?></td>
				<td style="width:70%;"><b><?php echo $oItem->oi_status; ?></b></td>
			</tr>
		<?php else: ?>
			<tr>
				<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ITEMS'); ?></td>
				<td style="width:70%;">
					<table class="table ">
						<thead>
						<tr>
							<td><b><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT'); ?></b></td>
							<td><b><?php echo $qtyHeading ?></b></td>
							<?php if (count(array_filter($order->manufacturers)) > 1): ?>
								<td>
									<b><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT_MANUFACTURER'); ?></b>
								</td>
							<?php endif; ?>
							<td><b><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_OLD_STATUS'); ?></b></td>
							<td class="<?php echo $showDetails ? '' : 'shipment_form_details d-none'; ?>">
								<strong><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_SHIPPED_VIA'); ?></strong>
							</td>
							<td class="<?php echo $showDetails ? '' : 'shipment_form_details d-none'; ?>">
								<strong><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_SHIPPING_DETAILS'); ?></strong>
							</td>
						</tr>
						</thead>
						<tbody id="item-details">
						<?php
						$itemDetails = array('orderItems' => $oItems, 'shippingDetails' => $shippingDetails);
						echo JLayoutHelper::render('com_sellacious.orderstatusform.item_details', $itemDetails);
						?>
						</tbody>
					</table>
				</td>
			</tr>
		<?php endif; ?>
		<tr>
			<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_NEW_STATUS'); ?> </td>
			<td style="width:70%;">
				<?php echo JHtml::_('form.token'); ?>
				<input type="hidden" name="return" value="<?php echo $return; ?>">
				<input type="hidden" name="jform[order_id]" value="<?php echo $item->get('order')->id; ?>"/>

				<?php foreach ($oItems as $oItem): ?>
					<input type="hidden" name="jform[item_uid][]" value="<?php echo $oItem->item_uid; ?>"/>
					<input type="hidden" name="jform[shipping_rule][<?php echo $oItem->item_uid ?>]" value="<?php echo $oItem->shipping_rule; ?>"/>
				<?php endforeach; ?>

				<?php if (!$item->get('is_return') && !$item->get('is_exchange')): ?>
					<select name="jform[status]" title="" class="w100p oi-status-list">
						<option value="<?php echo $item->get('current_status', '') ?>">
							<?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_KEEP_CURRENT') ?>
						</option>
						<?php
						$params = array(
							'option.key'  => 'id',
							'option.text' => 'title',
							'list.select' => $item->get('default_status', $item->get('current_status', '')),
						);
						echo JHtml::_('select.options', $item->get('statuses'), $params); ?>
					</select>
				<?php endif; ?>
			</td>
		</tr>
		<?php if (count($oItems) == 1) : ?>
			<tr class="<?php echo $showDetails ? '' : 'shipment_form_details d-none' ?>">
				<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_SHIPPING_DETAILS'); ?></td>
				<td style="width:70%;">
					<strong><?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_HEADING_SHIPPING_RULE'); ?></strong> :
					<?php
					if (isset($shippingDetails[$oItem->item_uid]['method']) && strlen($shippingDetails[$oItem->item_uid]['method']) > 0)
					{
						echo $shippingDetails[$oItem->item_uid]['method'];
					}
					else
					{
						echo JText::_('COM_SELLACIOUS_NOT_AVAILABLE');
					}
					?>
					<br>
					<?php
					if (isset($shippingDetails[$oItem->item_uid]['forms']))
					{
						$questions = '';

						foreach ($shippingDetails[$oItem->item_uid]['forms'] as $field)
						{
							if (!$field->html)
							{
								continue;
							}

							if ($field->field_type != 'shipper')
							{
								$questions .= '<strong>' . $field->label . '</strong> ';
							}

							$questions .= $field->html . '<br>';
						}

						echo $questions;
					}
					?>
				</td>
			</tr>
		<?php endif; ?>
		</thead>
		<tbody>
		<!-- Ajax loaded content here -->
		</tbody>
	</table>
</form>
