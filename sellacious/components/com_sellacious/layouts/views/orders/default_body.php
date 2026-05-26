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

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\TestMode\TestModeHelper;

/** @var  SellaciousViewOrders  $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');

JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/plugin/jquery.iframe-drawer.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/util.modal.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/view.orders.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.orders.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$ordering  = ($listOrder == 'a.ordering');
$saveOrder = ($listOrder == 'a.ordering' && strtolower($listDirn) == 'asc');
$me        = JFactory::getUser();
$frmToken  = JSession::getFormToken();

$config        = ConfigHelper::getInstance('com_sellacious');
$actionOptions = $this->state->get('list.actions');

$c_state    = $this->state->get('list.currency', 'current');
$c_currency = $c_state == 'current' ? '' : ($c_state == 'original' ? null : $this->helper->currency->getGlobal('code_3'));

$invoice_order_status = $config->get('invoice_order_status', '');
$listSelect           = $this->state->get('list.columns');
$fulfilmentStatuses   = $this->state->get('list.fulfilment_pending_status');
$badgeClickAction     = $this->state->get('list.badge_click_action');

$creditTo    = $config->get('shipping_credit_to', 'seller');
$canDo       = AccessHelper::getAllowed('com_sellacious');
$canDelete   = $canDo->get('order.delete');
$viewOnlyOwn = !$canDo->get('order.list') && $canDo->get('order.list.own');
$seller_uid  = $canDo->get('order.list') ? $this->state->get('filter.seller_uid', 0) : (int) $me->id;

foreach ($this->items as $i => $order)
{
	$invoice_link = JRoute::_('index.php?option=com_sellacious&view=order&layout=invoice&id=' . (int) $order->id);
	$receipt_link = JRoute::_('index.php?option=com_sellacious&view=order&layout=receipt&id=' . (int) $order->id);
	$txn_link     = JRoute::_('index.php?option=com_sellacious&view=transactions&layout=order&tmpl=component&filter[order_id]=' . (int) $order->id);
	$items_link   = JRoute::_('index.php?option=com_sellacious&view=orderitems&order_id=' . (int) $order->id . '&fulfilment_statuses=' . urlencode(implode('.', $fulfilmentStatuses)), false);

	$selectShip      = $order->product_select_shipping;
	$itemTypes       = $order->item_types;
	$lastUpdated     = isset($order->fulfilment_pending) ? $order->fulfilment_pending : null;
	$pendingItems    = $order->pending_items_count;
	$toolTipTxt      = $pendingItems <= 1 ? JText::_('COM_SELLACIOUS_ORDER_VIEW_FULFILMENT_PENDING_TOOLTIP_PRODUCT_LABEL') : JText::_('COM_SELLACIOUS_ORDER_VIEW_FULFILMENT_PENDING_TOOLTIP_PRODUCTS_LABEL');
	$toolTip         = JText::sprintf('COM_SELLACIOUS_ORDER_VIEW_FULFILMENT_PENDING_TOOLTIP', $pendingItems, $toolTipTxt);
	$itemToolTip     = '<div>';
	$restoreItemUids = [];

	foreach ($order->items as $item)
	{
		$title      = $item->product_title;
		$params     = new Registry($item->params);
		$qtyTitle   = $params->get('quantity_title', JText::_('COM_SELLACIOUS_ORDER_PREFIX_ITEM_QUANTITY_N'));
		$canRestore = $params->get('test_mode.stock_handling', 1) && $order->can_restore_test_order_stock;

		if ($canRestore)
		{
			$restoreItemUids[] = $item->item_uid;
		}

		if ($item->variant_title)
		{
			$title = $item->product_title . '&nbsp;-&nbsp;' . $item->variant_title;
		}

		$itemToolTip .= sprintf('<div>%s&nbsp;&nbsp;(%d %s)</div>', $title, $item->quantity, $qtyTitle);
	}

	$itemToolTip .= '</div>';
	?>
	<tr id="order-<?php echo $i ?>" class="order-row">
		<td class="nowrap center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
					   value="<?php echo $order->id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo ($canDelete || $order->can_restore_test_order_stock) ? '' : ' disabled="disabled"' ?> />
				<span></span>
			</label>
		</td>
		<?php if (!$listSelect || in_array('a.id', $listSelect)): ?>
			<td class="center hidden-phone" style="width:40px">
				<span><?php echo (int) $order->id; ?></span>
			</td>
		<?php endif; ?>

		<?php if (!$listSelect || in_array('a.created', $listSelect)): ?>
			<td style="width:100px" class="nowrap">
				<?php $time = JHtml::_('date', $order->created, 'h:i A'); ?>
				<span class="hasTooltip" title="<?php echo $time ?>"><?php
					echo JHtml::_('date', $order->created, 'M d, Y'); ?></span>
			</td>
		<?php endif; ?>

		<?php if (!$listSelect || in_array('a.customer_name', $listSelect)): ?>
			<td class="order-column">
				<?php echo $this->escape($order->customer_name) ?>
			</td>
		<?php endif; ?>

		<?php if (!$listSelect || in_array('a.st_company', $listSelect)): ?>
			<td class="order-column">
				<?php echo $this->escape($order->st_company) ?>
			</td>
		<?php endif; ?>

		<?php if (!$listSelect || in_array('order_items', $listSelect)): ?>
			<td class="order-column">
				<?php echo $this->escape($order->order_items) ?>
				<span class="hasTooltip" title="<?php echo $itemToolTip; ?>">
					<i class="fa fa-info-circle" style="color:#3276b1;"></i>
				</span>

				<?php if ($order->can_restore_test_order_stock && (!$listSelect || in_array('restore_stock_button', $listSelect))): ?>
					<button type="button" class="button-save btn btn-primary hasTooltip btn-restore-stock"
							title="<?php echo JText::_('COM_SELLACIOUS_ORDER_ITEMS_RESTORE_STOCK') ?>"
							data-items="<?php echo implode('_', $restoreItemUids)?>">
						<i class="fa fa-cart-arrow-down"></i>
					</button>
				<?php endif; ?>
			</td>
		<?php elseif(TestModeHelper::isActive()  && (!$listSelect || in_array('restore_stock_button', $listSelect))): ?>
			<td class="order-column">
				<?php if ($order->can_restore_test_order_stock): ?>
					<button type="button" class="button-save btn btn-primary hasTooltip btn-restore-stock"
							title="<?php echo JText::_('COM_SELLACIOUS_ORDER_ITEMS_RESTORE_STOCK') ?>"
							data-items="<?php echo implode('_', $restoreItemUids)?>">
						<i class="fa fa-cart-arrow-down"></i>
					</button>
				<?php else:
					echo '&mdash;';
				endif; ?>
			</td>
		<?php endif; ?>

		<?php if (!$listSelect || in_array('manufacturers', $listSelect)): ?>
			<td>
				<?php if(count($order->manufacturers) === 1): ?>
					<span><?php echo $order->manufacturers[0] ?></span>
				<?php elseif(count($order->manufacturers) > 1): ?>
					<ul class="mfr-list">
						<?php foreach ($order->manufacturers as $manufacturer): ?>
							<li>
								<?php echo $manufacturer ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</td>
		<?php endif; ?>

		<?php if (!$listSelect || in_array('a.order_number', $listSelect)): ?>
			<td class="text-left">
				<span class="monospace"><?php echo $order->order_number; ?></span><?php

				if ($order->parent_id > 0 && $order->is_exchanged)
				{
					?>
					<a target="_blank" href="<?php echo JRoute::_('index.php?option=com_sellacious&view=orders&filter[search]=id:' . $order->parent_id, false); ?>" class="button-mini pull-right hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDER_VIEW_REFERRED_EXCHANGE_ORDER');?>">
						<i class="fa fa-exchange"></i>
					</a>
					<?php
				}

				if ((!$listSelect || in_array('view_items_button', $listSelect)) && !empty($order->items))
				{
					?>
					<a href="javascript:void" data-drawer-url="<?php echo $items_link; ?>" data-max-width="65%" type="button" class="button-mini pull-right hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDER_VIEW_ITEMS');?>">
						<i class="fa fa-plus"></i>
					</a>
					<?php
				}
				?>
			</td>
		<?php elseif ((!$listSelect || in_array('view_items_button', $listSelect))): ?>
			<td class="text-center">
				<?php
				if (!empty($order->items))
				{
					?>
					<a href="javascript:void" data-drawer-url="<?php echo $items_link; ?>" data-max-width="1050px" type="button" class="button-mini">
						<?php echo JText::_('COM_SELLACIOUS_ORDER_VIEW_ITEMS');?>
					</a>
					<?php
				}
				else
				{
					echo '&mdash;';
				}
				?>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('ss.title', $listSelect)): ?>
			<td class="nowrap text-center order-status-col">
				<div class="order-status">
					<div class="btn-group status-actions">
						<a class="dropdown-toggle" data-toggle="dropdown" href="#">
							<span class="status-text"><?php echo $order->order_status; ?></span>
							<span class="caret"></span>
						</a>

						<ul class="dropdown-menu text-align-left">
							<?php if ($canDo->some(array('order.item.edit.status', 'order.item.edit.status.own')) && $order->status_edit):
								$statusEditUrl = JRoute::_('index.php?option=com_sellacious&task=orderstatusform.edit&order_id=' . $order->id, false); ?>
								<li>
									<a href="#"
									   class="btn-order-status-edit"
									   data-drawer-url="<?php echo $statusEditUrl; ?>" data-max-width="1050px"><i
											class="fa fa-edit"></i>
										<?php echo JText::_('COM_SELLACIOUS_ORDERS_CHANGE_STATUS'); ?>
									</a>
								</li>
							<?php endif; ?>

							<li>
								<?php $paymentStatusUrl = JRoute::_('index.php?option=com_sellacious&task=paymentstatusform.edit&id=' . $order->id, false); ?>
								<a href="#"
								   data-drawer-url="<?php echo $paymentStatusUrl; ?>"><i
										class="fa fa-credit-card"></i>
									<?php echo JText::_('COM_SELLACIOUS_ORDER_ITEMS_CHANGE_PAYMENT_STATUS'); ?>
								</a>
							</li>
						</ul>
					</div>
				</div>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('fulfilment_pending', $listSelect)): ?>
			<td class="nowrap text-center">
				<?php if ($pendingItems): ?>
					<?php
						$nextStatus = isset($order->next_status[0]) ? $order->next_status[0] : '';

						if ($canDo->some(array('order.item.edit.status', 'order.item.edit.status.own')) && $order->status_edit)
						{
							$items_link = JRoute::_('index.php?option=com_sellacious&task=orderstatusform.edit&order_id='
								. $order->id . '&status_id=' . $nextStatus, false);
						}
						elseif (!$badgeClickAction && count($itemTypes) == 1)
						{
							$fulfilmentItemIds  = array_filter($order->fulfilment_item_ids);
							$status_update_link = JRoute::_('index.php?option=com_sellacious&task=orderitems.changeStatus&order_id='
								. $order->id . '&cid=' . urlencode(implode('.', $fulfilmentItemIds))
								. '&next_status_id=' . $nextStatus . '&fulfilment_statuses='
								. implode('.', $fulfilmentStatuses), false);
							$items_link         =  $status_update_link;
						}

						$dayLabel  = JText::_('COM_SELLACIOUS_ORDER_TOOLTIP_DAY_LABEL');
						$daysLabel = JText::_('COM_SELLACIOUS_ORDER_TOOLTIP_DAYS_LABEL');

						$showFulfilmentButton = in_array('complete_fulfilment_button', $listSelect);
					?>

					<?php if($showFulfilmentButton): ?>
						<span class="badge badge-sm badge-fulfilment hasTooltip" title="<?php echo $toolTip; ?>">
							<?php echo $pendingItems; ?>
						</span>
					<?php else: ?>
						<a href="#" data-drawer-url="<?php echo $items_link; ?>" data-max-width="65%" class="badge badge-sm badge-fulfilment hasTooltip" title="<?php echo $toolTip; ?>">
							<?php echo $pendingItems; ?>
						</a>
					<?php endif; ?>

					<span class="text-danger"><?php echo $lastUpdated <= 1 ? $lastUpdated . $dayLabel : $lastUpdated . $daysLabel ?></span>

					<?php if($showFulfilmentButton): ?>
						<button type="button" data-drawer-url="<?php echo $items_link; ?>" data-max-width="65%" class="btn btn-primary">
							<?php echo JText::_('COM_SELLACIOUS_ORDER_COMPLETE_FULFILMENT_BUTTON_LABEL'); ?>
						</button>
					<?php endif; ?>
				<?php endif; ?>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('payment_method', $listSelect)): ?>
			<td class="">
				<?php echo $order->payment_method; ?>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('a.shipping_rule', $listSelect)): ?>
			<td class="">
				<?php if (($order->seller_shipping_rule_ids || !empty($order->seller_shipping_rules)) && ($creditTo == 'seller' || empty($seller_uid))): ?>
					<?php if ($selectShip && !empty($order->seller_shipping_rules)):
						$sellerShippingRules = new Registry($order->seller_shipping_rules);

						if ($seller_uid = $this->state->get('filter.seller_uid'))
						{
							$sellerShippingRule = $sellerShippingRules->get($seller_uid);

							if ($sellerShippingRule)
							{
								?>
								<table class="table table-bordered">
									<?php foreach ($sellerShippingRule as $itemUid => $rule): ?>
										<tr role="row">
											<tbody>
											<tr>
												<td><?php echo $itemUid; ?></td>
												<td>
													<?php echo $rule->ruleTitle; ?>
													<?php if ($rule->label_supported && $rule->shipment_label_path): ?>
														<a target="_blank" class="hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDERS_SHIPMENT_LABEL'); ?>" href="<?php echo $rule->shipment_label_path ?>"><i class="fa fa-tags"></i></a>
													<?php endif; ?>
												</td>
											</tr>
											</tbody>
										</tr>
									<?php endforeach; ?>
								</table>
								<?php
							}
						}
						elseif (!$this->helper->access->check('order.list') && $this->helper->access->check('order.list.own'))
						{
							$sellerShippingRule = $sellerShippingRules->get($me->id);

							if ($sellerShippingRule)
							{
								?>
								<table class="table table-bordered">
									<?php foreach ($sellerShippingRule as $itemUid => $rule): ?>
										<tr role="row">
											<tbody>
											<tr>
												<td><?php echo $itemUid; ?></td>
												<td>
													<?php echo $rule->ruleTitle; ?>
													<?php if ($rule->label_supported && $rule->shipment_label_path): ?>
														<a target="_blank" class="hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDERS_SHIPMENT_LABEL'); ?>" href="<?php echo $rule->shipment_label_path ?>"><i class="fa fa-tags"></i></a>
													<?php endif; ?>
												</td>
											</tr>
											</tbody>
										</tr>
									<?php endforeach; ?>
								</table>
								<?php
							}
						}
						else
						{
							foreach ($sellerShippingRules as $sellerUid => $items)
							{
								$seller = $this->helper->seller->getItem(array('user_id' => $sellerUid));

								echo $seller->title;
								?>
								<table class="table table-bordered">
									<?php foreach ($items as $itemUid => $rule): ?>
										<tr role="row">
											<tbody>
											<tr>
												<td><?php echo $itemUid; ?></td>
												<td>
													<?php echo $rule->ruleTitle; ?>
													<?php if ($rule->label_supported && $rule->shipment_label_path): ?>
														<a target="_blank" class="hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDERS_SHIPMENT_LABEL'); ?>" href="<?php echo $rule->shipment_label_path ?>"><i class="fa fa-tags"></i></a>
													<?php endif; ?>
												</td>
											</tr>
											</tbody>
										</tr>
									<?php endforeach; ?>
								</table>
								<?php
							}
							?>
							<?php
						}
					elseif (!empty($order->seller_shipping_rule_ids) || !empty($order->seller_shipping_rules)):
						if ($seller_uid = $this->state->get('filter.seller_uid'))
						{
							echo isset($order->seller_shipping_rule_ids[$seller_uid]) ? $order->seller_shipping_rule_ids[$seller_uid]->shipping_title : '';
							?>
							<?php if ($order->seller_shipping_rules[$seller_uid]->label_supported && $order->seller_shipping_rules[$seller_uid]->shipment_label_path): ?>
								<a target="_blank" class="hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDERS_SHIPMENT_LABEL'); ?>" href="<?php echo $order->seller_shipping_rules[$seller_uid]->shipment_label_path ?>"><i class="fa fa-tags"></i></a>
							<?php endif;
						}
						elseif (!$this->helper->access->check('order.list') && $this->helper->access->check('order.list.own'))
						{
							if (isset($order->seller_shipping_rule_ids[$me->id]))
							{
								echo $order->seller_shipping_rule_ids[$me->id]->shipping_title;
							}
							elseif (isset($order->seller_shipping_rules[$me->id]))
							{
								echo $order->seller_shipping_rules[$me->id]->ruleTitle;
							}
							?>
							<?php if ($order->seller_shipping_rules[$me->id]->label_supported && $order->seller_shipping_rules[$me->id]->shipment_label_path): ?>
								<a target="_blank" class="hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDERS_SHIPMENT_LABEL'); ?>" href="<?php echo $order->seller_shipping_rules[$me->id]->shipment_label_path ?>"><i class="fa fa-tags"></i></a>
							<?php endif;
						}
						else
						{
							?>
							<table class="table table-bordered">
								<?php foreach ($order->seller_shipping_rules as $sellerShippingRule): ?>
									<tr role="row">
										<tbody>
										<tr>
											<td><?php echo $sellerShippingRule->sellerName; ?></td>
											<td>
												<?php echo $sellerShippingRule->ruleTitle; ?>
												<?php if ($sellerShippingRule->label_supported && $sellerShippingRule->shipment_label_path): ?>
													<a target="_blank" class="hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDERS_SHIPMENT_LABEL'); ?>" href="<?php echo $sellerShippingRule->shipment_label_path ?>"><i class="fa fa-tags"></i></a>
												<?php endif; ?>
											</td>
										</tr>
										</tbody>
									</tr>
								<?php endforeach; ?>
							</table>
						<?php }
					endif; ?>
				<?php elseif ($creditTo == 'seller' || empty($seller_uid)): ?>
					<?php echo $order->shipping_rule; ?><br>
					<?php echo $order->shipping_service; ?>
					<?php if ($order->label_supported && $order->shipment_label_path): ?>
						<a target="_blank" class="hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDERS_SHIPMENT_LABEL'); ?>" href="<?php echo $order->shipment_label_path ?>"><i class="fa fa-tags"></i></a>
					<?php endif; ?>
				<?php endif; ?>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('a.product_shipping', $listSelect)): ?>
			<td class="nowrap amount-cell">
				<?php if ($order->seller_shipping_rule_ids  && ($creditTo == 'seller' || $me->id == 0)):
					if ($selectShip):
						$sellerShippingRuleIds = new Registry($order->seller_shipping_rule_ids);

						if ($seller_uid = $this->state->get('filter.seller_uid'))
						{
							$sellerShippingRuleTotal = $sellerShippingRuleIds->get($seller_uid . '.total', 0);
							echo $this->helper->currency->display($sellerShippingRuleTotal, $order->currency, $c_currency);
						}
						elseif (!$this->helper->access->check('order.list') && $this->helper->access->check('order.list.own'))
						{
							$sellerShippingRuleTotal = $sellerShippingRuleIds->get($me->id . '.total', 0);
							echo $this->helper->currency->display($sellerShippingRuleTotal, $order->currency, $c_currency);
						}
						else
						{
							?>
							<table class="table table-bordered">
								<?php
								if ($order->seller_shipping_rule_ids):
									foreach ($order->seller_shipping_rule_ids as $sellerUid => $rule)
									{
										$seller = $this->helper->seller->getItem(array('user_id' => $sellerUid));
										?>
										<tr role="row">
											<tbody>
											<tr>
												<td><?php echo $seller->title;?></td>
												<td><?php echo $this->helper->currency->display($rule->total, $order->currency, $c_currency)?></td>
											</tr>
											</tbody>
										</tr>
										<?php
									}
								endif; ?>
							</table>
							<?php
						}
					else:
						if (!empty($order->seller_shipping_rules)):
							if ($seller_uid = $this->state->get('filter.seller_uid'))
							{
								echo isset($order->seller_shipping_rules[$seller_uid]) ? $this->helper->currency->display($order->seller_shipping_rules[$seller_uid]->total, $order->currency, $c_currency) : '';
							}
							elseif (!$this->helper->access->check('order.list') && $this->helper->access->check('order.list.own') && isset($order->seller_shipping_rules[$me->id]))
							{
								echo $this->helper->currency->display($order->seller_shipping_rules[$me->id]->total, $order->currency, $c_currency);
							}
							else
							{
								?>
								<table class="table table-bordered">
									<?php foreach ($order->seller_shipping_rules as $sellerShippingRule): ?>
										<tr role="row">
											<tbody>
											<tr>
												<td><?php echo $sellerShippingRule->sellerName;?></td>
												<td><?php echo $this->helper->currency->display($sellerShippingRule->total, $order->currency, $c_currency)?></td>
											</tr>
											</tbody>
										</tr>
									<?php endforeach; ?>
								</table>
								<strong><?php echo $this->helper->currency->display($order->display_product_shipping, $order->currency, $c_currency); ?></strong>
							<?php }
						endif;
					endif;
				else:
					echo $this->helper->currency->display($order->display_product_shipping, $order->currency, $c_currency);
				endif; ?>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('cu.amount', $listSelect)): ?>
			<td class="amount-cell">
				<?php
				if ($order->coupon_code)
				{
					echo $this->helper->currency->display($order->display_cu_amount, $order->currency, $c_currency);

					echo '<br/><small class="red">(' . $this->escape($order->coupon_code) . ')</small>';
				}
				else
				{
					echo 'NA';
				}
				?>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('a.cart_taxes', $listSelect)): ?>
			<td class="amount-cell">
				<?php echo $this->helper->currency->display($order->display_cart_taxes, $order->currency, $c_currency); ?>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('a.cart_discounts', $listSelect)): ?>
			<td class="amount-cell">
				<?php echo $this->helper->currency->display($order->display_cart_discounts, $order->currency, $c_currency); ?>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('a.product_subtotal', $listSelect)): ?>
			<td class="amount-cell strong">
				<?php echo $this->helper->currency->display($order->display_subtotal, $order->currency, $c_currency, null, 2); ?>
			</td>
		<?php endif; ?>

		<?php if(!$listSelect || in_array('a.grand_total', $listSelect)): ?>
			<td class="amount-cell strong">
				<?php echo $this->helper->currency->display($order->display_grand_total, $order->currency, $c_currency, null, 2); ?>
			</td>
		<?php endif; ?>

		<?php if ($actionOptions): ?>
			<td class="nowrap center">
				<?php if ($order->actions): ?>
					<div class="btn-group" id="actionbtngroup">
						<a class="btn btn-primary dropdown-toggle" data-toggle="dropdown" href="#">
							<?php echo JText::_('COM_SELLACIOUS_SELECT_ACTIONS'); ?> <span class="caret"></span></a>
						<ul class="dropdown-menu">
							<?php if (in_array('history', $order->actions)): ?>
								<li>
									<?php $link = JRoute::_('index.php?option=com_sellacious&view=order&layout=history&tmpl=component&id=' . $order->id); ?>
									<a class="btn-modal" href="<?php echo $link ?>"><span
											data-modal='{"h": "500", "w": "1100"}'>
								<i class="fa fa-clock-o"></i> <?php echo JText::_('COM_SELLACIOUS_ORDER_HISTORY'); ?></span></a>
								</li>
							<?php endif; ?>
							<?php if (in_array('invoice', $order->actions)): ?>
								<li><a target="_blank" href="<?php echo $invoice_link ?>"><i
											class="fa fa-file-text"></i> <?php echo JText::_('COM_SELLACIOUS_ORDERS_INVOICE'); ?>
									</a></li>
							<?php endif; ?>
							<?php if (in_array('transaction', $order->actions)): ?>
								<li><a target="_blank" href="<?php echo $txn_link ?>"><i
											class="fa fa-table"></i> <?php echo JText::_('COM_SELLACIOUS_ORDERS_TRANSACTIONS'); ?>
									</a></li>
							<?php endif; ?>
							<?php if (in_array('receipt', $order->actions)): ?>
								<li><a target="_blank" href="<?php echo $receipt_link ?>"><i
											class="fa fa-file-o"></i> <?php echo JText::_('COM_SELLACIOUS_ORDERS_RECEIPT'); ?>
									</a></li>
							<?php endif; ?>
							<?php if (in_array('resend_email_customer', $order->actions)): ?>
								<li>
									<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=orders.resendPaymentEmail&user=self&id=' . (int) $order->id . '&' . $frmToken . '=1'); ?>">
										<i class="fa fa-send-o"></i>
										<?php echo JText::_('COM_SELLACIOUS_ORDER_RESEND_EMAIL_BUTTON_CUSTOMER_TITLE'); ?>
									</a>
								</li>
							<?php endif; ?>
							<?php if (in_array('resend_email_seller', $order->actions)): ?>
								<li>
									<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=orders.resendPaymentEmail&user=seller&id=' . (int) $order->id . '&' . $frmToken . '=1'); ?>">
										<i class="fa fa-send-o"></i>
										<?php echo JText::_('COM_SELLACIOUS_ORDER_RESEND_EMAIL_BUTTON_SELLER_TITLE'); ?>
									</a>
								</li>
							<?php endif; ?>

							<?php if (in_array('resend_email_admin', $order->actions)): ?>
								<li>
									<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=orders.resendPaymentEmail&user=admin&id=' . (int) $order->id . '&' . $frmToken . '=1'); ?>">
										<i class="fa fa-send-o"></i>
										<?php echo JText::_('COM_SELLACIOUS_ORDER_RESEND_EMAIL_BUTTON_ADMIN_TITLE'); ?>
									</a>
								</li>
							<?php endif; ?>

							<?php if (in_array('invoice_customer', $order->actions)): ?>
								<li>
									<a href="<?php echo JRoute::_('index.php?option=com_sellacious&view=order&id=' . (int) $order->id . '&format=pdf&user_type=customer'); ?>">
										<i class="fa fa-download"></i>
										<?php echo JText::_('COM_SELLACIOUS_ORDER_DOWNLOAD_INVOICE_CUSTOMER_BUTTON'); ?>
									</a>
								</li>
							<?php endif; ?>

							<?php if (in_array('invoice_seller', $order->actions)): ?>
								<li>
									<a href="<?php echo JRoute::_('index.php?option=com_sellacious&view=order&id=' . (int) $order->id . '&format=pdf&user_type=seller'); ?>">
										<i class="fa fa-download"></i>
										<?php echo JText::_('COM_SELLACIOUS_ORDER_DOWNLOAD_INVOICE_SELLER_BUTTON'); ?>
									</a>
								</li>
							<?php endif; ?>

							<?php if (in_array('invoice_admin', $order->actions)): ?>
								<li>
									<a href="<?php echo JRoute::_('index.php?option=com_sellacious&view=order&id=' . (int) $order->id . '&format=pdf&user_type=admin'); ?>">
										<i class="fa fa-download"></i>
										<?php echo JText::_('COM_SELLACIOUS_ORDER_DOWNLOAD_INVOICE_ADMIN_BUTTON'); ?>
									</a>
								</li>
							<?php endif; ?>
						</ul>
					</div>
				<?php endif; ?>
			</td>
		<?php endif; ?>
	</tr>
<?php
}
?>

<?php echo JHtml::_('form.token'); ?>
