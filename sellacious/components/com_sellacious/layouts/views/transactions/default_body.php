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

/** @var SellaciousViewTransactions $this */
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$me        = JFactory::getUser();

JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.framework');

JHtml::_('script', JPATH_SELLACIOUS_DIR . '/templates/sellacious/js/plugin/x-editable/x-editable.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/view.transactions.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.transactions.css', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_TRANSACTION_HEADING_STATE_X_', true);
JText::script('COM_SELLACIOUS_TRANSACTION_HEADING_STATE_X_0', true);
JText::script('COM_SELLACIOUS_TRANSACTION_HEADING_STATE_X_1', true);
JText::script('COM_SELLACIOUS_TRANSACTION_HEADING_STATE_X_2', true);
JText::script('COM_SELLACIOUS_TRANSACTION_HEADING_STATE_X_-1', true);
JText::script('COM_SELLACIOUS_TRANSACTION_HEADING_STATE_X_-2', true);

$canChange = $this->helper->access->check('transaction.withdraw.approve');

// For alternate row color fix
echo '<tr></tr>';

foreach ($this->items as $i => $item)
{
	$canDelete   = $this->helper->access->check('transaction.delete', $item->id) ||
	               ($this->helper->access->check('transaction.delete.own') && $item->context_id == $me->id);
	$lockedUntil = JFactory::getDate($item->locked_until);
	?>
	<tr role="row">
		<td class="nowrap center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
					   value="<?php echo $item->id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo ($canDelete) ? '' : ' disabled="disabled"' ?> />
				<span></span>
			</label>
		</td>
		<td>
			<?php
				if ($item->user_id == 0)
				{
					echo JText::_('COM_SELLACIOUS_TRANSACTION_CONTEXT_SHOP_OWNER');
				}
				else
				{
					echo $this->escape($item->on_account_of);
				}
			?>
		</td>
		<td>
			<?php if ($item->context === 'user.id' && $item->context_id === $item->user_id): ?>
				<div style='color: #666; font-style: italic; text-align: center;'>
					<?php echo JText::_('COM_SELLACIOUS_TRANSACTION_CONTEXT_SELF_VALUE'); ?>
				</div>
			<?php else: ?>
					<?php echo $this->escape($item->context_title); ?>
			<?php endif; ?>
		</td>
		<td class="text-center" style="width:100px;">
			<?php echo $this->escape($item->txn_number); ?>
		</td>
		<td class="text-center" style="width:100px;">
			<?php echo $item->order_id ? $item->order_id : '-' ?>
		</td>
		<td class="text-center">
			<?php echo $item->reason ?>
		</td>
		<td class="text-right nowrap" style="width:100px;">
			<?php echo $item->cr_amount == 0 ? null : $this->helper->currency->display($item->cr_amount, $item->currency, null); ?>
		</td>
		<td class="text-right nowrap" style="width:100px;">
			<?php echo $item->dr_amount == 0 ? null : $this->helper->currency->display($item->dr_amount, $item->currency, null); ?>
		</td>
		<td class="text-center" style="width:120px;">
			<?php echo JHtml::_('date', $item->txn_date, 'M d, Y'); ?>
		</td>
		<td class="text-center nowrap" style="width:100px;">
			<?php if ($canChange && $item->state == SellaciousHelperTransaction::STATE_APPROVAL_HOLD): ?>
				<span class="txn-state-<?php echo $item->state ?>" data-type="txn_status" data-pk="<?php echo $item->id ?>"><?php
					echo JText::plural('COM_SELLACIOUS_TRANSACTION_HEADING_STATE_X', $item->state); ?></span>
			<?php elseif ($item->state == SellaciousHelperTransaction::STATE_LOCKED): ?>
				<span style='color: red'><?php
					echo JText::_('COM_SELLACIOUS_TRANSACTION_HEADING_IS_LOCKED'); ?>
					<i class="hasTooltip fa fa-info-circle" title="<?php echo $item->locked_reason; ?>"></i>
				</span>
			<?php else: ?>
				<?php echo JText::plural('COM_SELLACIOUS_TRANSACTION_HEADING_STATE_X', $item->state); ?>
			<?php endif; ?>
		</td>
		<td>
			<?php echo $item->notes; ?>
		</td>
		<td class="center hidden-phone">
			<?php $invoice = JRoute::_('index.php?option=com_sellacious&view=transaction&layout=receipt&id=' . $item->id); ?>
			<a href="<?php echo $invoice ?>" class="btn btn-xs btn-primary"><?php echo JText::_('COM_SELLACIOUS_TRANSACTION_BUTTON_LABEL_RECEIPT'); ?></a>
		</td>
		<td class="center hidden-phone">
			<span><?php echo (int) $item->id; ?></span>
		</td>
	</tr>
	<?php
}
