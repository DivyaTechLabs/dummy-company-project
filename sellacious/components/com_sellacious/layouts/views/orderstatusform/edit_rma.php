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
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/** @var SellaciousViewOrderstatusform $this */
$item    = $this->item;
$order   = $item->get('order');
$oItems  = $item->get('order_items');
$request = $item->get('rma_request');

// Handling only 1 item for RMA here
$oItem    = new Registry($oItems[0]);
$o_url    = JRoute::_('index.php?option=com_sellacious&view=orders&filter[search]=id:' . $order->id, false);
$s_types  = $item->get('status_types');
$statuses = $item->get('statuses');

// Approver form
$parts   = explode('.', $request->context);
$ctx     = $parts[2];
$orderId = $oItem->get('order_id');
$itemUid = $oItem->get('item_uid');
$rmaForm = $this->helper->rmaRequest->getForm($ctx, $orderId, $itemUid, 'approver', true, true);
$canDo   = AccessHelper::getAllowed('com_sellacious');

$noRefunds = $this->helper->order->getOrderParam($order->id, 'cancellation_refund', 'request') == 'none';

JText::script('COM_SELLACIOUS_ORDERS_STATUS_RETURN_ACTION_MISSING_ERROR');
?>
<div class="orderstatus">
	<div class="box-toolbar">
		<div class="pull-left">
			<h1 class="page-title">
				<span class="fa fa-lg fa-file"></span>
				<?php echo JText::sprintf('COM_SELLACIOUS_ORDER_STATUSFORM_RMA_TITLE', $request->id); ?>
			</h1>
		</div>
		<div class="pull-right">
			<div class="btn-toolbar rma-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
				<div class="btn-wrapper btn-group" id="toolbar-save">
					<button type="button" class="button-save btn btn-success btn-small btn-rma-status-save">
						<i class="fa fa-save"></i>
						<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_SAVE') ?></span>
					</button>
				</div>
				<div class="btn-wrapper btn-group" id="toolbar-cancel">
					<button type="button" class="button-cancel btn btn-default btn-small btn-oi-status-close"
					        onclick="window.parent && window.parent.jQuery('.iframe-drawer-close').click();">
						<i class="icon-cancel"></i>
						<span class="hidden-xs"> <?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_CLOSE_DISCARD') ?></span>
					</button>
				</div>
				<div class="clearfix"></div>
			</div>
		</div>
	</div>

	<div class="clearfix"></div>
	<br>
	<div class="orderstatus-form">
		<article class="col-sm-7 col-md-12 col-lg-12">
			<form name="rma-status-form" class="rma-status-form" method="post" action="" enctype="multipart/form-data">
				<table class="status-form-table w100p">
					<thead>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ORDER_NUMBER'); ?></td>
						<td style="width:70%;"><a href="<?php echo $o_url; ?>" target="_blank"><b><?php echo $order->order_number; ?></b></a></td>
					</tr>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT'); ?></td>
						<td style="width:70%;"><b><?php echo $oItem->get('product_title'); ?></b></td>
					</tr>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_OLD_STATUS'); ?></td>
						<td style="width:70%;"><span class="<?php echo str_replace('.', '_', $request->context);?>"><b><?php echo $oItem->get('oi_status'); ?></b></span></td>
					</tr>
					<?php
					// Load approver fields first, if allowed
					if ($rmaForm && $canDo->some(array('rmarequest.edit', 'rmarequest.edit.own'))):
						echo JLayoutHelper::render('com_sellacious.order.item.status_form', array('form' => $rmaForm, 'full' => false));
					endif;
					?>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_NEED_MORE_INFO'); ?> </td>
						<td style="width:70%;">
							<?php $class = $item->get('is_cancellation') ? 'btn-message-cancellation' : ($item->get('is_exchange') ? 'btn-message-exchange' : 'btn-message-return'); ?>
							<a href="javascript:void" class="btn btn-primary <?php echo $class; ?>" data-ref-id="<?php echo $request->id; ?>">
								<i class="fa fa-comment"></i>
								<?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_MESSAGE_CUSTOMER'); ?>
							</a>
							<div class="clearfix"></div>
						</td>
					</tr>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_ACTION'); ?> </td>
						<td style="width:70%;">
							<?php echo JHtml::_('form.token'); ?>
							<input type="hidden" name="jform[order_id]" value="<?php echo $orderId ?>"/>
							<input type="hidden" name="jform[item_uid][]" value="<?php echo $itemUid ?>"/>
							<input type="hidden" name="jform[partial]" value="0"/>
							<div class="btn-group item-status" data-toggle="buttons">
								<?php if ($item->get('is_return')): ?>
									<?php if (in_array('returned', $s_types) && isset($statuses['returned'])): ?>
										<label for="status_returned" class="btn btn-default">
											<input type="radio" id="status_returned" name="jform[status]" value="<?php echo $statuses['returned']->id; ?>" />
											<span><?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_APPROVE'); ?></span>
										</label>
										<label for="status_returned_partial" class="btn btn-default">
											<input type="radio" id="status_returned_partial" name="jform[status]" value="<?php echo $statuses['returned']->id; ?>" />
											<span><?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_APPROVE_PARTIAL'); ?></span>
										</label>
									<?php endif; ?>
									<?php if (in_array('return_cancelled', $s_types) && isset($statuses['return_cancelled'])): ?>
										<label for="status_return_cancelled" class="btn btn-default">
											<input type="radio" id="status_return_cancelled" name="jform[status]" value="<?php echo $statuses['return_cancelled']->id; ?>" />
											<span><?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_DECLINE'); ?></span>
										</label>
									<?php endif; ?>
								<?php elseif ($item->get('is_cancellation')): ?>
									<?php if (in_array('cancelled', $s_types) && isset($statuses['cancelled'])): ?>
										<label for="status_cancelled" class="btn btn-default">
											<input type="radio" id="status_cancelled" name="jform[status]" value="<?php echo $statuses['cancelled']->id; ?>" />
											<span><?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_APPROVE'); ?></span>
										</label>
										<?php if (!$noRefunds): ?>
										<label for="status_cancelled_partial" class="btn btn-default">
											<input type="radio" id="status_cancelled_partial" name="jform[status]" value="<?php echo $statuses['cancelled']->id; ?>" />
											<span><?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_APPROVE_PARTIAL'); ?></span>
										</label>
										<?php endif; ?>
									<?php endif; ?>
									<?php if (in_array('cancellation_denied', $s_types) && isset($statuses['cancellation_denied'])): ?>
										<label for="status_cancellation_denied" class="btn btn-default">
											<input type="radio" id="status_cancellation_denied" name="jform[status]" value="<?php echo $statuses['cancellation_denied']->id; ?>" />
											<span><?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_DECLINE'); ?></span>
										</label>
									<?php endif; ?>
								<?php elseif ($item->get('is_exchange')): ?>
									<?php if (in_array('exchanged', $s_types) && isset($statuses['exchanged'])): ?>
										<label for="status_exchanged" class="btn btn-default">
											<input type="radio" id="status_exchanged" name="jform[status]" value="<?php echo $statuses['exchanged']->id; ?>" />
											<span><?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_APPROVE'); ?></span>
										</label>
									<?php endif; ?>
									<?php if (in_array('exchange_cancelled', $s_types) && isset($statuses['exchange_cancelled'])): ?>
										<label for="status_exchange_cancelled" class="btn btn-default">
											<input type="radio" id="status_exchange_cancelled" name="jform[status]" value="<?php echo $statuses['exchange_cancelled']->id; ?>" />
											<span><?php echo JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_DECLINE'); ?></span>
										</label>
									<?php endif; ?>
								<?php endif; ?>
							</div>
						</td>
					</tr>
					</thead>
					<tbody>
					<!-- Ajax loaded content here -->
					</tbody>
				</table>

				<input type="hidden" name="option" value="com_sellacious"/>
				<input type="hidden" name="task" value="orders.setItemStatusAjax"/>
			</form>
		</article>
		<div class="clearfix"></div>
	</div>
</div>
