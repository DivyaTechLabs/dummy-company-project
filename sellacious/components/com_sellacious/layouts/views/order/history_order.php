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

/** @var  $this  SellaciousViewOrder */
$item = $this->item;

foreach ($item->get('history') as $history)
{
	$code = $this->helper->product->getCode($item->get('product_id'), $item->get('variant_id'), $item->get('seller_uid'));
	$link = JRoute::_('../index.php?option=com_sellacious&view=order&p=' . $code);
	?>
	<tr class="<?php echo $history->state ? 'strong' : '' ?>">
		<td class="nowrap">
			<?php if ($history->state == 1): ?>
			<?php echo JText::_('COM_SELLACIOUS_HISTORY_ORDER'); ?><a target="_blank" href="<?php echo $link ?>" class="hasTooltip"
			   title="<?php echo $this->escape($item->get('order_number')); ?>"><?php echo $item->get('order_number'); ?>
			</a>
			<?php endif; ?>
		</td>
		<td class="nowrap"></td>
		<td></td>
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
		<td></td>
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
			?>
		</td>
	</tr>
	<?php
}

