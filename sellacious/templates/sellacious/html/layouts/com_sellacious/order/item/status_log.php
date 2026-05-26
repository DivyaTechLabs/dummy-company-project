<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Shipping\ShippingParam;
use Sellacious\Shipping\ShippingParamList;

/** @var  stdClass[] $displayData */
$data = $displayData;

$helper      = SellaciousHelper::getInstance();
$records     = ArrayHelper::getValue($displayData, 'log');
$sellerUids  = array_unique(array_filter(ArrayHelper::getColumn($records, 'seller_uid')));
$order       = (object) ArrayHelper::getValue($displayData, 'order');
$itemCount   = ArrayHelper::getValue($displayData, 'itemCount', 0);
$orderParams = new Registry($order->params);
$viewConfig  = ArrayHelper::getValue($displayData, 'viewConfig', array());
$activeCols  = $viewConfig->get('order_status_change_fields', array('customer_notes', 'notes'));
?>
<h3><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_LOG_TITLE'); ?></h3>
<table class="w100p table-bordered table">
	<thead>
	<tr>
		<?php if ($itemCount > 1): ?>
			<th style="width:10%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_PRODUCT_NAME'); ?></th>
		<?php endif; ?>
		<th style="width:18%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_LOG_DATE'); ?></th>
		<th style="width:10%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_LOG_STATUS'); ?></th>

		<?php if (!empty($sellerUids)): ?>
			<th style="width:10%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_LOG_SELLER'); ?></th>
		<?php endif; ?>

		<?php if (in_array('customer_notes', $activeCols)): ?>
			<th style="width:20%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_LOG_CUSTOMER_NOTE'); ?></th>
		<?php endif; ?>

		<?php if (in_array('notes', $activeCols)): ?>
			<th style="width:20%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_LOG_NOTE'); ?></th>
		<?php endif; ?>
		<th style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_LOG_DETAILS'); ?></th>
		<th style="width:10%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUS_LOG_UPDATED_BY'); ?></th>
	</tr>
	</thead>
	<tbody>
	<?php foreach ($records as $record): ?>
		<tr class="<?php echo $record->state ? 'strong' : '' ?>">
			<?php if ($itemCount > 1): ?>
				<td>
					<?php if ($record->state == 1): ?>
						<p class="orderstatus-form-product-title"><?php echo $record->product_title; ?></p>

						<?php if ($record->variant_title): ?>
							<span><?php echo '&nbsp;-&nbsp;' . $record->variant_title; ?></span>
						<?php endif; ?>
					<?php endif; ?>
				</td>
			<?php endif; ?>
			<td>
				<?php echo JHtml::_('date', $record->created, 'F d, Y'); ?>&nbsp;<?php echo JHtml::_('date', $record->created, 'H:i A'); ?>
			</td>
			<td><?php echo htmlspecialchars($record->s_title); ?></td>

			<?php if (!empty($sellerUids)): ?>
				<td>
					<?php if ($record->seller_uid > 0):
						$seller = JFactory::getUser($record->seller_uid);
						echo $seller->name;
					endif; ?>
				</td>
			<?php endif; ?>

			<?php if (in_array('customer_notes', $activeCols)): ?>
				<td><?php echo htmlspecialchars($record->customer_notes); ?></td>
			<?php endif; ?>

			<?php if (in_array('notes', $activeCols)): ?>
				<td><?php echo htmlspecialchars($record->notes); ?></td>
			<?php endif; ?>
			<td style="padding: 0; border: 0;">
				<table class="table table-bordered table-hover" style="margin: -1px; width: calc(100%+2px);">
				<?php
				if (!empty($record->shipment))
				{
					$info = array();

					foreach ($record->shipment as $shipment => $shippingInfo)
					{
						$shippingFieldValue = $shippingInfo->html ?: $shippingInfo->value;
						$shippingFieldValue = $shippingInfo->field_type === 'color' || $shippingInfo->field_type === 'shipper'
							? $shippingFieldValue : htmlspecialchars($shippingFieldValue);

						if (is_string($shippingFieldValue) && (trim($shippingFieldValue) !== '' && trim($shippingFieldValue) !== '–'))
						{
							$info[] = sprintf(
								'<tr><th style="width:20%%;" class="nowrap">%s:</th><td>%s</td></tr>',
								$shippingInfo->label,
								$shippingFieldValue
							);
						}
					}

					echo implode($info);
				}
				?>
				</table>
				<div class="text-normal">
					<?php
					if ($record->s_type == "shipped")
					{
						$shippingMethod = '';

						if ($order->shipping_rule)
						{
							$shippingMethod = $order->shipping_rule;
						}
						elseif ($order->seller_shipping_rules)
						{
							$sellerUid        = $record->seller_uid;
							$shippingRules    = new Registry($order->seller_shipping_rules);
							$itemisedShipping = $orderParams->get('product_select_shipping', 0);

							if ($sellerUid == '0')
							{
								$seller    = $helper->order->getSellers($record->order_id, $record->item_uid);
								$sellerUid = $seller[0]->seller_uid;
							}

							if ($itemisedShipping)
							{
								$shippingMethod = $shippingRules->get($sellerUid . '.' . $record->item_uid . '.ruleTitle', '');
							}
							else
							{
								$shippingMethod = $shippingRules->get($sellerUid . '.ruleTitle', '');
							}
						}
						else
						{
							$shippingRules  = ArrayHelper::getValue($displayData, 'shippingRules', array());
							$shippingMethod = isset($shippingRules[$record->item_uid]) ? $shippingRules[$record->item_uid] : '';
						}

						echo '<strong>' . JText::_('COM_SELLACIOUS_ORDER_ITEM_HEADING_SHIPPING_RULE') . '</strong> : ' . ($shippingMethod ? : JText::_('COM_SELLACIOUS_NOT_AVAILABLE')) . '<br>';
					}
					?>
				</div>
			</td>
			<td>
			<?php
			$user     = JFactory::getUser($record->created_by);
			$userType = '';
			$name     = $user->name ? $user->name : 'N/A';

			if (AccessHelper::allow('app.manage', null, $user->id))
			{
				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_ADMIN');
			}
			elseif ($helper->manufacturer->getCategory($record->created_by))
			{
				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_MANUFACTURER');
			}
			elseif ($helper->staff->getCategory($record->created_by))
			{
				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_STAFF');
			}
			elseif ($helper->seller->getCategory($record->created_by))
			{
				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_SELLER');
			}
			elseif ($record->created_by == $order->customer_uid)
			{
				$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_CUSTOMER');

				if (!$order->customer_uid)
				{
					$name = $order->customer_name;
				}
			}
			else
			{
				$userType = JText::sprintf('COM_SELLACIOUS_ORDER_USERTYPE_UNKNOWN', $user->get('name', 'N/A'));
			}

			echo $name . ' (' . $userType . ')';
			?></td>
		</tr>
		<?php endforeach; ?>
	</tbody>
</table>
