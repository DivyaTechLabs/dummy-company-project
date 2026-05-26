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
use Joomla\Registry\Registry;

defined('_JEXEC') or die;

/** @var  SellaciousViewRmarequests  $this */
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$ordering  = ($listOrder == 'a.ordering');
$saveOrder = ($listOrder == 'a.ordering' && strtolower($listDirn) == 'asc');

$c_state    = $this->state->get('list.currency', 'current');
$c_currency = $c_state == 'current' ? '' : ($c_state == 'original' ? null : $this->helper->currency->getGlobal('code_3'));

$showActions = !$this->isPropEmpty('show_actions');
$canViewEdit = !$this->isPropEmpty('can_view_edit');
$canMsg      = !$this->isPropEmpty('can_msg');

foreach ($this->items as $i => $request)
{
	$orderNumber     = $request->exchange_approved ? $request->child_order->order_number : $request->order_number;
	$o_url           = JRoute::_('index.php?option=com_sellacious&view=orders&filter[search]=id:' . ($request->exchange_approved ? $request->child_order->id : $request->order_id), false);
	$status_url      = JRoute::_('index.php?option=com_sellacious&task=orderstatusform.edit&id=' . $request->order_item_id . '&order_id=' . $request->order_id, false);
	$form_url        = JRoute::_('index.php?option=com_sellacious&view=rmarequest&id=' . $request->id, false);
	$payment_url     = JRoute::_('index.php?option=com_sellacious&task=rmarequest.edit&id=' . $request->id, false);
	$pay_details_url = JRoute::_('index.php?option=com_sellacious&view=rmarequest&layout=manual_refund_details&id=' . $request->id, false);
	$statuses_url    = JRoute::_('index.php?option=com_sellacious&view=rmarequest&layout=statuses&id=' . $request->id, false);
	$retry_url       = JRoute::_('index.php?option=com_sellacious&task=rmarequests.retryRefund&id=' . $request->id, false);
	$txn_url         = JRoute::_('index.php?option=com_sellacious&view=transactions&layout=order&tmpl=component&filter[reason]=refund&filter[order_id]=' . (int) $request->order_id);
	$seller_name     = $this->escape($request->seller_name);

	if ($this->helper->seller->is($request->seller_uid, true))
	{
		$icon = '<span><i class="fa fa-check txt-color-blue hasTooltip" title="' . JText::_('COM_SELLACIOUS_PRODUCT_SELLER_VISIBLE_TIP') . '"></i></span>';
	}
	else
	{
		$icon = '<span><i class="fa fa-times txt-color-orange hasTooltip" title="' . JText::_('COM_SELLACIOUS_PRODUCT_SELLER_HIDDEN_TIP') . '"></i></span>';
	}

	$seller_name = $icon . $seller_name;
	$class       = 'in-process';

	if ($request->request_status == SellaciousHelperRmarequest::REQUEST_STATUS_PENDING_PROCESS || ($request->request_status == SellaciousHelperRmarequest::REQUEST_STATUS_IN_PROCESS && !$request->rma_status_id))
	{
		$class = 'pending-process';
	}
	elseif ($request->request_status == SellaciousHelperRmarequest::REQUEST_STATUS_PROCESSED)
	{
		$class = 'processed';
	}
	?>
	<tr id="order-item-<?php echo $i ?>" class="order-row <?php echo $class; ?>">
		<td class="center hidden-phone" style="width:40px">
			<span><?php echo (int) $request->id; ?></span>
		</td>
		<?php if ($canMsg): ?>
			<?php $unreadClass = (int) $request->message->unread > 0 ? '' : 'd-none'; ?>
			<td class="nowrap text-center col-messages">
				<?php if ($request->can_msg_return):?>
					<a class="btn-messages btn-return-messages hasTooltip"
					   title="<?php echo $request->return_in_process ? JText::_('COM_SELLACIOUS_RMAREQUESTS_MESSAGES', true) : JText::_('COM_SELLACIOUS_RMAREQUESTS_MESSAGES_ARCHIVE', true); ?>"
					   href="#return-messages-<?php echo $request->id ?>" data-thread="<?php echo $request->message->id; ?>" role="button" data-toggle="ctech-modal" data-ref-id="<?php echo $request->id ?>">
						<i class="fa fa-comment"></i>
					</a>
				<?php endif; ?>

				<?php if ($request->can_msg_exchange): ?>
					<a class="btn-messages btn-exchange-messages hasTooltip"
					   title="<?php echo $request->exchange_in_process ? JText::_('COM_SELLACIOUS_RMAREQUESTS_MESSAGES', true) : JText::_('COM_SELLACIOUS_RMAREQUESTS_MESSAGES_ARCHIVE', true); ?>"
					   href="#exchange-messages-<?php echo $request->id ?>" data-thread="<?php echo $request->message->id; ?>" role="button" data-toggle="ctech-modal" data-ref-id="<?php echo $request->id ?>">
						<i class="fa fa-comment"></i>
					</a>
				<?php endif; ?>

				<?php if ($request->can_msg_cancel): ?>
					<a class="btn-messages btn-cancellation-messages hasTooltip"
					   title="<?php echo $request->cancellation_in_process ? JText::_('COM_SELLACIOUS_RMAREQUESTS_MESSAGES', true) : JText::_('COM_SELLACIOUS_RMAREQUESTS_MESSAGES_ARCHIVE', true); ?>"
					   href="#cancellation-messages-<?php echo $request->id ?>" data-thread="<?php echo $request->message->id; ?>" role="button" data-toggle="ctech-modal" data-ref-id="<?php echo $request->id ?>">
						<i class="fa fa-comment"></i>
					</a>
				<?php endif; ?>
				<?php if ($request->message->unread > 0): ?>
					<span class="message-count btn-danger pull-right btn-rounded-circle btn-p-1 <?php echo $unreadClass; ?>"><?php echo $request->message->unread; ?></span>
				<?php endif; ?>
			</td>
		<?php endif; ?>
		<td style="width:100px" class="nowrap">
			<?php $time = JHtml::_('date', $request->created, 'h:i A'); ?>
			<span class="hasTooltip" title="<?php echo $time ?>"><?php
				echo JHtml::_('date', $request->created, 'M d, Y'); ?></span>
		</td>
		<td style="width:100px" class="nowrap">
			<?php echo $request->time_since_ordered; ?>
		</td>
		<td style="width:90px" class="nowrap text-center order-status-col">
			<span class="order-status">
				<?php if (!$request->request_processed && is_bool($request->approval_status)): ?>
					<?php if ($request->approval_status): ?>
						<a href="javascript:void;" class="hasTooltip text-success rma-status"
						   title="<?php echo $request->approval_status_title; ?>">
							<i class="fa fa-check-circle"></i>
						</a>
					<?php else: ?>
						<a href="javascript:void;" class="hasTooltip text-danger rma-status"
						   title="<?php echo $request->approval_status_title; ?>">
							<i class="fa fa-times-circle"></i>
						</a>
					<?php endif; ?>
				<?php endif; ?>
				<?php echo $request->oi_status; ?>
			</span>
		</td>
		<?php if ($canViewEdit): ?>
			<td class="nowrap text-center">
				<?php if ($request->can_view_edit): ?>
				<div class="btn-group">
					<a data-drawer-url="<?php echo $form_url; ?>" class="btn btn-primary" href="javascript:void" role="button">
						<i class="fa fa-list"></i>
						<?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_FORM_VALUES'); ?>
					</a>
				</div>
				<?php endif; ?>
			</td>
		<?php endif; ?>
		<td style="width:100px" class="nowrap">
			<?php $time = JHtml::_('date', $request->requested_date, 'h:i A'); ?>
			<span class="hasTooltip" title="<?php echo $time ?>"><?php
				echo JHtml::_('date', $request->requested_date, 'M d, Y'); ?></span>
		</td>
		<td style="max-width: 120px; text-overflow: ellipsis; overflow: hidden; padding-right: 5px;"><?php
			echo $this->escape($request->customer_name) ?></td>
		<td class="text-left"><?php
			echo $this->escape($request->product_title) ?></td>
		<td class="text-left">
			<a href="<?php echo $o_url; ?>" target="_blank">
				<span class="monospace"><?php echo $this->escape($orderNumber); ?></span>
				<?php
				if ($request->exchange_approved)
				{
					?>
					<a target="_blank" href="<?php echo JRoute::_('index.php?option=com_sellacious&view=orders&filter[search]=id:' . $request->child_order->id, false); ?>" class="button-mini pull-right hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDER_VIEW_EXCHANGE_ORDER');?>">
						<i class="fa fa-exchange"></i>
					</a>
					<?php
				}
				?>
			</a>
		</td>
		<td class="text-left"><?php
			echo $seller_name ?></td>
		<td class="text-left"><?php
			echo $request->quantity; ?></td>
		<td class="">
			<?php echo $request->payment_method; ?>
			<?php if (!$request->allow_auto_refund): ?>
				<a class="red hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_PAYMENT_METHOD_AUTO_REFUND_NOT_SUPPORTED'); ?>" href="javascript:void"><i class="fa fa-info-circle"></i></a>
			<?php endif; ?>
		</td>
		<td class="amount-cell">
			<?php echo $this->helper->currency->display($request->basic_price, $request->order_currency, $c_currency); ?>
		</td>
		<td class="amount-cell">
			<?php echo $this->helper->currency->display($request->shipping_amount, $request->order_currency, $c_currency); ?>
		</td>
		<td class="amount-cell">
			<?php echo $this->helper->currency->display($request->tax_amount, $request->order_currency, $c_currency); ?>
		</td>
		<td class="amount-cell">
			<?php echo $this->helper->currency->display($request->discount_amount, $request->order_currency, $c_currency); ?>
		</td>
		<td class="amount-cell strong">
			<?php echo $this->helper->currency->display($request->sub_total, $request->order_currency, $c_currency); ?>
		</td>
		<td class="amount-cell strong">
			<?php echo $this->helper->currency->display($request->seller_approved_refund, $request->order_currency, $c_currency); ?>
		</td>
		<td class="amount-cell strong">
			<?php echo $this->helper->currency->display($request->admin_approved_refund, $request->order_currency, $c_currency); ?>
		</td>
		<td class="amount-cell strong">
			<?php echo $this->helper->currency->display($request->total_refunded, $request->order_currency, $c_currency); ?>
		</td>
		<td class="">
			<?php if ($request->refunded_to_source): ?>
				<div class="refund_source_response">
					<?php echo $request->refunded_to_source; ?>
					<?php if ($request->refund_source_response):
						$response = new Registry($request->refund_source_response); ?>
						&nbsp;<a href="javascript:void" class="toggle_refund_response" data-request-id="<?php echo $request->id; ?>"><i class="fa fa-info-circle"></i></a>
						<div class="response_items response_<?php echo $request->id; ?> d-none">
							<div class="response_item_row">
								<span class="response_item-label"><?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_RETURN_TRANSACTION_ID'); ?></span>
								<span class="response_item-value"><strong><?php echo $response->get('refund_transaction_id'); ?></strong></span>
							</div>
						</div>
					<?php elseif ($request->allow_retry): ?>
						<a href="<?php echo $retry_url; ?>">
							<i class="fa fa-money"></i>
							<?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_RETRY'); ?>
						</a>
					<?php endif; ?>
				</div>
				<?php
			endif; ?>
		</td>
		<?php if ($showActions): ?>
		<th class="nowrap center rma-actions">
			<?php if ($request->edit_status_only): ?>
				<div class="btn-group">
					<a class="btn btn-primary btn-oi-status-edit" data-drawer-url="<?php echo $status_url; ?>" data-max-width="1050px" href="javascript:void" data-id="<?php $request->id ?>">
						<i class="fa fa-edit"></i>
						<?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_CHANGE_STATUS'); ?>
					</a>
				</div>
			<?php else: ?>
				<div class="btn-group" id="actionbtngroup">
					<a class="btn btn-primary dropdown-toggle" data-toggle="dropdown" href="#" <?php echo !$request->show_actions ? 'disabled' : '';?>>
						<?php echo JText::_('COM_SELLACIOUS_SELECT_ACTIONS'); ?> <span class="caret"></span>
					</a>
					<ul class="dropdown-menu">
						<?php if ($request->can_edit_status): ?>
						<li>
							<a data-drawer-url="<?php echo $status_url; ?>" data-max-width="1050px" href="javascript:void" class="btn-oi-status-edit" data-id="<?php $request->id ?>" role="button">
								<i class="fa fa-edit"></i>
								<?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_CHANGE_STATUS'); ?>
							</a>
						</li>
						<?php endif; ?>

						<?php if ($request->can_view_status): ?>
							<li>
								<a data-drawer-url="<?php echo $statuses_url; ?>" href="javascript:void" role="button">
									<i class="fa fa-info-circle"></i>
									<?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_STATUSES_DETAILS'); ?>
								</a>
							</li>
						<?php endif; ?>

						<?php if ($request->manual_payment_processed): ?>
						<li>
							<a data-drawer-url="<?php echo $pay_details_url; ?>" href="javascript:void" role="button">
								<i class="fa fa-list-alt"></i>
								<?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_MANUAL_PAYMENT_DETAILS'); ?>
							</a>
						</li>
						<?php elseif ($request->manual_payment_pending):?>
						<li>
							<a data-drawer-url="<?php echo $payment_url; ?>" href="javascript:void" role="button">
								<i class="fa fa-money"></i>
								<?php echo JText::_('COM_SELLACIOUS_RMAREQUESTS_RECORD_MANUAL_PAYMENT'); ?>
							</a>
						</li>
						<?php endif;?>

						<?php if ($request->can_view_transactions): ?>
						<li>
							<a target="_blank" href="<?php echo $txn_url; ?>">
								<i class="fa fa-table"></i>
								<?php echo JText::_('COM_SELLACIOUS_ORDERS_TRANSACTIONS'); ?>
							</a>
						</li>
						<?php endif; ?>
					</ul>
				</div>
			<?php endif; ?>
		</th>
		<?php endif; ?>
	</tr>
	<?php
}
