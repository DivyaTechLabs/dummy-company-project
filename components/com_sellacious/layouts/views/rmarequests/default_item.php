<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  SellaciousViewOrders  $this */
/** @var  stdClass  $tplData */
$item = $tplData;

$c_currency = $this->helper->currency->current('code_3');

$title  = trim(sprintf('%s - %s', $item->product_title, $item->variant_title), '- ');
$code   = $this->helper->product->getCode($item->product_id, $item->variant_id, $item->seller_uid);
$images = $this->helper->product->getImages($item->product_id, $item->variant_id);
$p_url  = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $code);
$o_url  = JRoute::_(sprintf('index.php?option=com_sellacious&view=order&id=%d', $item->order_id));

$request_status = $this->state->get('filter.request_status', SellaciousHelperRmarequest::REQUEST_STATUS_PENDING_PROCESS);
?>
<div class="ctech-row order-item-info">
	<div class="ctech-col-md-5">
		<div class="ctech-float-left">
			<div class="order-status-date hasTooltip" title="<?php echo JHtml::_('date', $item->requested_date, 'h:i A'); ?>">
				<i class="fa fa-calendar-alt"></i>
				<?php echo JHtml::_('date', $item->requested_date, 'M d, Y'); ?>
			</div>
			<div class="item-image">
				<a href="<?php echo $p_url; ?>">
					<span style="background-image:url('<?php echo reset($images); ?>')"></span>
				</a>
			</div>
		</div>
		<div class="ctech-float-left">
			<div>
				<a class="item-title hasTooltip" title="<?php echo $this->escape($title) ?>" href="<?php echo $p_url ?>"><?php echo $this->escape($title) ?></a>
				<span class="order-quantity-label"><?php echo $item->quantity_title; ?></span><?php echo $this->helper->product->formatStock($item->quantity); ?>
				<a class="ctech-btn ctech-btn-outline-primary ctech-btn-sm more-info" href="#">
					<span class="hide-on-more"><?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_SHOW_MORE');?> <i class="fa fa-caret-down"></i></span>
					<span class="item-more-info"><?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_SHOW_LESS');?> <i class="fa fa-caret-up"></i></span>
				</a>
			</div>
			<div class="item-more-info">
				<?php if (abs($item->shipping_amount) >= 0.01): ?>
					<div><?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_SHIPPING_AMOUNT_LABEL') ?>
						<?php echo $this->helper->currency->display($item->shipping_amount, $item->order_currency, $c_currency); ?></div>
				<?php endif; ?>
				<div>
					<span class="item-seller"><?php echo JText::_('COM_SELLACIOUS_ORDER_PREFIX_ITEM_SELLER')?></span>
					<span><?php echo $item->seller_company ?: $item->seller_name; ?></span>
				</div>
				<div>
					<a href="<?php echo $o_url?>"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_ID'); ?>:&nbsp;<?php echo $item->order_number ?></a>
				</div>
			</div>
		</div>
	</div>
	<div class="ctech-col-md-2 price-column">
		<p class="item-price">
			<a class="hasTooltip price-value" title="<?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_ORDER_GRAND_TOTAL', true);?>" href="javascript:void">
				<i class="fa fa-shopping-cart"></i>
				<?php echo $this->helper->currency->display($item->grand_total, $item->order_currency, $c_currency); ?>
			</a>
		</p>
		<p class="item-price item-more-info">
			<a class="hasTooltip price-value" title="<?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_ORDER_ITEM_PRICE', true);?>" href="javascript:void">
				<i class="fa fa-tag"></i>
				<?php echo $this->helper->currency->display($item->sub_total, $item->order_currency, $c_currency); ?>
			</a>
		</p>
		<?php if ($request_status == SellaciousHelperRmarequest::REQUEST_STATUS_PROCESSED && $item->total_refunded_amount > CURRENCY_PRECISION): ?>
			<p class="item-price">
				<a class="refundTooltip ctech-text-success" href="javascript:void"
				   title="<?php echo htmlspecialchars($this->loadTemplate('item_refunds', $item));?>">
					<i class="fa fa-undo"></i>
					<b><?php echo $this->helper->currency->display($item->total_refunded_amount, $item->order_currency, $c_currency); ?></b>
				</a>
			</p>
		<?php endif; ?>
	</div>
	<div class="ctech-col-md-3 status-column">
		<?php if ($request_status == SellaciousHelperRmarequest::REQUEST_STATUS_PROCESSED): ?>
			<a class="order-status hasTooltip" href="javascript:void"
				title="<?php echo $item->request_approved ? JText::_('COM_SELLACIOUS_RMAREQUEST_ORDER_ITEM_REQUEST_APPROVED') : JText::_('COM_SELLACIOUS_RMAREQUEST_ORDER_ITEM_REQUEST_DENIED'); ?>">
				<i class="fa <?php echo $item->request_approved ? 'fa-check-circle ctech-text-success' : 'fa-times-circle ctech-text-danger'; ?>"></i>
				<span><?php echo $item->oi_status; ?></span>
			</a>
			<p class="item-price item-more-info">&nbsp;</p>
			<?php if ($item->request_approved && $item->total_refunded_amount > CURRENCY_PRECISION): ?>
				<div class="ctech-text-success order-status">
					<b><?php echo $item->refunded_to_source; ?></b>
				</div>
			<?php endif; ?>
		<?php else: ?>
			<span class="order-status"><?php echo $item->oi_status; ?></span>
		<?php endif; ?>

		<?php if ($item->request_processed && $item->status_has_notes): ?>
			<a href="#status-details-<?php echo $item->id ?>" role="button" data-toggle="ctech-modal"
			   class="hasTooltip status-details" title="<?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_NOTES'); ?>">
				<i class="fa fa-info-circle"></i>
			</a>
		<?php endif; ?>

		<?php if ($item->in_exchange && $item->oi_status_type == 'exchanged' && $item->child_order): ?>
			<a class="ctech-btn ctech-btn-primary exchange-order ctech-btn-sm hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_CHECK_EXCHANGE_ORDER_STATUS');?>" href="<?php echo $o_url; ?>" target="_blank">
				#<?php echo $item->child_order->order_number; ?>
			</a>
		<?php endif; ?>
	</div>
	<div class="ctech-col-md-2">
		<a href="#request-details-<?php echo $item->id ?>" role="button" data-toggle="ctech-modal"
		   class="ctech-btn ctech-btn-outline-dark ctech-btn-sm hasTooltip request-details" title="<?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_FORM_DETAILS'); ?>">
			<i class="fa fa-list"></i>
		</a>
		<?php
		if ($item->message->id && ($item->return_in_process || $item->in_return))
		{
			$unreadClass = (int) $item->message->unread > 0 ? '' : 'ctech-d-none';
			?>
			<a href="#return-messages-<?php echo $item->id ?>" data-thread="<?php echo $item->message->id; ?>" role="button" data-toggle="ctech-modal" data-ref-id="<?php echo $item->id ?>"
			     class="ctech-btn ctech-btn-outline-light ctech-btn-sm message-btn btn-return-messages hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDER_RETURN_MESSAGE'); ?>">
				<i class="fa fa-comment"></i>
				<span class="message-count ctech-badge-primary ctech-float-right ctech-rounded-circle ctech-p-1 <?php echo $unreadClass; ?>"><?php echo $item->message->unread; ?></span>
			</a><?php
		}

		if ($item->message->id && ($item->exchange_in_process || $item->in_exchange))
		{
			$unreadClass = (int) $item->message->unread > 0 ? '' : 'ctech-d-none';
			?><a href="#exchange-messages-<?php echo $item->id ?>" data-thread="<?php echo $item->message->id; ?>" role="button" data-toggle="ctech-modal" data-ref-id="<?php echo $item->id ?>"
			     class="ctech-btn ctech-btn-outline-light ctech-btn-sm message-btn btn-exchange-messages hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDER_EXCHANGE_MESSAGE'); ?>">
				<i class="fa fa-comment"></i>
			<span class="message-count ctech-badge-primary ctech-float-right ctech-rounded-circle ctech-p-1 <?php echo $unreadClass; ?>"><?php echo $item->message->unread; ?></span>
			</a><?php
		}

		if ($item->message->id && ($item->cancellation_in_process || $item->in_cancellation))
		{
			$unreadClass = (int) $item->message->unread > 0 ? '' : 'ctech-d-none';
			?><a href="#cancellation-messages-<?php echo $item->id ?>" data-thread="<?php echo $item->message->id; ?>" role="button" data-toggle="ctech-modal" data-ref-id="<?php echo $item->id ?>"
			     class="ctech-btn ctech-btn-outline-light ctech-btn-sm message-btn btn-cancellation-messages hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDER_CANCELLATION_MESSAGE'); ?>">
				<i class="fa fa-comment"></i>
			<span class="message-count ctech-badge-primary ctech-float-right ctech-rounded-circle ctech-p-1 <?php echo $unreadClass; ?>"><?php echo $item->message->unread; ?></span>
			</a><?php
		}
		?>
	</div>
	<div class="ctech-col-md-12">
	<?php
	if ($item->shoprules && count($item->shoprules))
	{
	?>
		<div class="item-more-info">
			<div style="padding: 0">
				<table class="w100p shoprule-info">
					<?php
					foreach ($item->shoprules as $ri => $rule)
					{
						settype($rule, 'object');

						if ($rule->change != 0)
						{
							?>
							<tr>
								<td>
									<?php echo str_repeat('|&mdash;', $rule->level - 1) ?>
									<?php echo $this->escape($rule->title); ?>
								</td>
								<td class="text-right nowrap" style="width:90px;">
									<?php
									$value = $this->helper->currency->display(abs($rule->change), $item->order_currency, $c_currency);
									echo ($rule->change >= 0.01) ? '(+) ' . $value : '(-) ' . $value;
									?>
								</td>
							</tr>
							<?php
						}
					}
					?>
				</table>
			</div>
		</div>
	<?php
	}
	?>
	</div>
</div>
