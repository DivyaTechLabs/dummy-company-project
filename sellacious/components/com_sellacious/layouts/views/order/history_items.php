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
use Sellacious\User\User;

defined('_JEXEC') or die;

$dispatcher = $this->helper->core->loadPlugins();

/** @var  $this  SellaciousViewOrder */
foreach ($this->item->get('items') as $obj)
{
	foreach ($obj->history as $history)
	{
		$code = $this->helper->product->getCode($obj->product_id, $obj->variant_id, $obj->seller_uid);
		$link = JRoute::_('../index.php?option=com_sellacious&view=product&p=' . $code);
		$tip  = $obj->product_title . ' ' . $obj->variant_title;
		?>
		<tr class="<?php echo $history->state ? 'strong' : '' ?>">
			<td class="nowrap">
			<?php if ($history->state == 1): ?>
				<a target="_blank" href="<?php echo $link ?>" class="hasTooltip" title="<?php echo $this->escape($tip); ?>">
					<?php echo substr($obj->product_title, 0, 30) . '&hellip;' . $obj->variant_title; ?>
				</a>
			<?php endif; ?>
			</td>
			<td class="nowrap">
			<?php
			if ($history->state == 1):
				echo $obj->local_sku . '&hellip; ' . $obj->variant_sku;
			endif;
			?>
			</td>
			<td>
			<?php if ($history->state == 1): ?>
				<?php echo $this->escape($obj->seller_company) ?>
			<?php endif; ?>
			</td>
			<td><?php echo htmlspecialchars($history->s_title); ?></td>
			<td class="nowrap">
				<?php echo JHtml::_('date', $history->created, 'M d, Y'); ?>
				<small><?php echo JHtml::_('date', $history->created, 'H:i A'); ?></small>
			</td>
			<?php if (in_array('notes', $this->activeCols)): ?>
				<td><?php echo htmlspecialchars($history->notes); ?></td>
			<?php endif; ?>
			<?php if (in_array('customer_notes', $this->activeCols)): ?>
				<td><?php echo htmlspecialchars($history->customer_notes); ?></td>
			<?php endif; ?>
			<td style="padding:0 4px 4px">
				<?php
				if (!empty($history->shipment))
				{
					?>
					<table class="table table-hover" style="width: 100%; margin-top: -1px">
						<?php
						$shipmentInfo = array();

						foreach ($history->shipment as $shipment => $shippingInfo)
						{
							$shippingFieldValue = $shippingInfo->html ?: $shippingInfo->value;

							if (is_string($shippingFieldValue) && (trim($shippingFieldValue) !== '' && trim($shippingFieldValue) !== '–'))
							{
								$shippingFieldValue = $shippingInfo->field_type === 'color' || $shippingInfo->field_type === 'shipper'
									? $shippingFieldValue : htmlspecialchars($shippingFieldValue);

								$shipmentInfo[] = sprintf('<tr><th style="width:20%%;" class="nowrap">%s:</th><td>%s</td></tr>', $shippingInfo->label, $shippingFieldValue);
							}
						}

						echo implode($shipmentInfo);
						?>
					</table>
					<?php
				}
				?>
				<?php
				$additionalInfo = array();
				$dispatcher->trigger('onRenderOrderItem', array('com_sellacious.order', $obj, &$additionalInfo));

				foreach ($additionalInfo as $info)
				{
					echo $info;
				}
				?>
			</td>
			<td>
				<?php
				$user     = JFactory::getUser($history->created_by);
				$userType = '';
				$name     = $user->name ? $user->name : 'N/A';

				if ($user->authorise('app.manage'))
				{
					$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_ADMIN');
				}
				elseif ($this->helper->manufacturer->getCategory($history->created_by))
				{
					$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_MANUFACTURER');
				}
				elseif ($this->helper->staff->getCategory($history->created_by))
				{
					$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_STAFF');
				}
				elseif ($this->helper->seller->getCategory($history->created_by))
				{
					$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_SELLER');
				}
				elseif ($history->created_by == $this->item->get('customer_uid'))
				{
					$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_CUSTOMER');

					if (!$this->item->get('customer_uid'))
					{
						$name = $this->item->get('customer_name');
					}
				}
				else
				{
					$userType = JText::sprintf('COM_SELLACIOUS_ORDER_USERTYPE_UNKNOWN', $name);
				}

				echo $name . ' (' . $userType . ')';
				?></td>
		</tr>
		<?php
	}
}
