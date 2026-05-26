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

/** @var SellaciousViewOrderstatusform $this */
$me                 = JFactory::getUser();
$item               = $this->item;
$order              = $item->get('order');
$sellers            = $order->sellers;
$return             = $this->app->input->get('return', null, 'base64');
$statuses           = $order->statuses;
$shippingDetails    = $item->get('shipping_details');
$cartWiseShipping   = strlen($order->shipping_rule);
$sellerWiseShipping = !is_null($order->seller_shipping_rules);
$orderParams        = new Registry($order->params);
$shippingInProduct  = $orderParams->get('product_select_shipping', 0) == 1;

?>
<table class="status-form-table w100p">
	<thead>
	<tr>
		<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ORDER_NUMBER'); ?></td>
		<td style="width:70%;"><b><?php echo $order->order_number; ?></b></td>
	</tr>
	<?php if (count(array_filter($order->manufacturers)) > 0): ?>
		<tr>
			<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT_MANUFACTURER'); ?></td>
			<td style="width:70%;">
				<?php if (count(array_filter($order->manufacturers)) === 1): ?>
					<span><?php echo $order->manufacturers[0]->manufacturer_title ?: JText::_('COM_SELLACIOUS_NOT_AVAILABLE'); ?></span>
				<?php else: ?>
					<ul class="mfr-list">
						<?php foreach ($order->manufacturers as $manufacturer): ?>
							<li class="d-none" data-selleruid="<?php echo $manufacturer->seller_uid ?>">
								<?php echo $manufacturer->manufacturer_title ?: JText::_('COM_SELLACIOUS_NOT_AVAILABLE') ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</td>
		</tr>
	<?php endif; ?>
	<?php if (!$this->helper->access->check('order.item.edit.status') || (count($sellers) == 1)):
	$defaultSeller = count($sellers) == 1 ? $sellers[0]->seller_uid : $me->id; ?>
	<tr>
		<input type="hidden" name="jform[seller_exclusive]" value="1"/>
		<input type="hidden" name="jform[seller_uid]" value="<?php echo $defaultSeller ?>"/>
		<?php else:
		$defaultSeller = $item->get('default_seller', $order->sellers[0]->seller_uid);
		$sellerStatus  = $this->helper->order->getStatus($order->id, null, $defaultSeller);
		$statuses      = $this->helper->order->getStatuses($sellerStatus->s_context, $sellerStatus->s_id, false, true);
		?>
	<tr>
		<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_SELLER'); ?></td>
		<td style="width:70%;">
			<input type="hidden" name="jform[seller_exclusive]" value="1"/>
			<select name="jform[seller_uid]" title="" class="w100p order-sellers-list">
				<?php
				$params = array(
					'option.key'  => 'seller_uid',
					'option.text' => 'seller_name',
					'list.select' => $defaultSeller,
				);
				echo JHtml::_('select.options', $order->sellers, $params); ?>
			</select>
		</td>
	</tr>
	<tr>
		<?php endif; ?>
		<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_NEW_STATUS'); ?></td>
		<td style="width:70%;">
			<?php echo JHtml::_('form.token'); ?>
			<input type="hidden" name="jform[order_id]" value="<?php echo $order->id ?>"/>
			<select name="jform[status]" title="" class="w100p order-status-list">
				<option value=""><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_KEEP_CURRENT') ?></option>
				<?php
				$params = array(
					'option.key'  => 'id',
					'option.text' => 'title',
					'list.select' => $item->get('default_status', ''),
				);
				echo JHtml::_('select.options', $statuses, $params); ?>
			</select>
		</td>
	</tr>
	<?php
	foreach ($order->sellers as $seller):
		$shippingDetailsClass  = $seller->seller_uid == $defaultSeller ? '' : 'd-none';
		$shippingDetailsClass .= $seller->status->s_type === 'shipped' ? ' active' : '';

		if ($cartWiseShipping || ($sellerWiseShipping && !$shippingInProduct) || count($seller->items) == 1):
			$oItem = $seller->items[0];
			?>
			<tr class="seller-<?php echo $seller->seller_uid . ' ' . $shippingDetailsClass; ?> shipment_form_details">
				<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_SHIPPING_DETAILS'); ?></td>
				<td style="width:70%;">
					<strong><?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_HEADING_SHIPPING_RULE') ?></strong> :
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
		<?php else : ?>
			<tr class="seller-<?php echo $seller->seller_uid . ' ' . $shippingDetailsClass; ?> shipment_form_details">
				<td style="width:30%;"></td>
				<td style="width:70%;">
					<table class="table ">
						<thead>
						<tr>
							<td><strong><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT'); ?></strong></td>
							<td><strong><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_SHIPPED_VIA') ?></strong></td>
							<td><strong><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_SHIPPING_DETAILS') ?></strong></td>
						</tr>
						</thead>
						<tbody>
						<?php foreach ($seller->items as $oItem): ?>
							<tr>
								<td><?php echo $oItem->product_title; ?></td>
                                <td>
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
                                </td>
								<td>
									<?php $questions = '';
									if (isset($shippingDetails[$oItem->item_uid]['forms']))
									{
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
									}

									echo $questions ?: JText::_('COM_SELLACIOUS_NOT_AVAILABLE');
									?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</td>
			</tr>
		<?php endif;
	endforeach; ?>
	</thead>
	<tbody>
	<!-- Ajax loaded content here -->
	</tbody>
</table>

<script type="text/template" id='row-message-template'>
	<tr>
		<td colspan="2">
			<h5 class="red">Please wait&hellip;</h5>
		</td>
	</tr>
</script>
