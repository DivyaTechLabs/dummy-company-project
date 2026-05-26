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
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;

/** @var  SellaciousViewOrder $this */
JHtml::_('jquery.framework');
JHtml::_('behavior.formvalidator');
JHtml::_('ctech.bootstrap');
JHtml::_('ctech.select2');
JHtml::_('bootstrap.tooltip', '.hasTooltip');

JHtml::_('script', 'com_sellacious/fe.view.order.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.order.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.modal.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.custom-attributes.css', array('version' => S_VERSION_CORE, 'relative' => true));

$order = new Registry($this->item);
$items = $order->get('items');

$electronic = false;

foreach ($items as $item)
{
	if ($item->product_type !== 'physical')
	{
		$electronic = true;
		break;
	}
}

$config     = ConfigHelper::getInstance('com_sellacious');
$c_currency = $this->helper->currency->current('code_3');
$o_currency = $order->get('currency');

$hasShippingAddress = $this->helper->order->hasShippingAddress($order->get('id'));

$show_dlink    = $config->getInt('show_order_download_link', 1);
$deliveryModes = ArrayHelper::getColumn($order->get('eproduct_delivery'), 'mode');

$dispatcher           = $this->helper->core->loadPlugins();
$invoice_order_status = $config->get('invoice_order_status', '');
$show_product_detail  = $config->get('product_detail_page', 0);

$cartWiseShipping = $order->get('shipping_rule_id') > 0;
$shipping_params  = (array) $order->get('shipping_params');
$checkout_forms   = $order->get('checkout_forms');
$orderParams      = new Registry($order->get('params'));

$payment     = $order->get('payment');
$paymentData = $this->helper->payment->getUserData($payment);

$sellerShippingRules         = $order->get('seller_shipping_rules');
$sellerwiseShippingInProduct = $orderParams->get('product_select_shipping', 0) == 1;

$order_return_available       = $order->get('order_return_available');
$order_exchange_available     = $order->get('order_exchange_available');
$order_cancellation_available = $order->get('order_cancellation_available');

$zero_shipping_text = '';
$ship_notes         = '';

$shipping_shoprules = $order->get('shipping_shoprules', array());
$sellers            = $this->helper->order->getSellers($order->get('id'), null, 'seller_uid' );

if ($cartWiseShipping)
{
	$zero_shipping_text = $orderParams->get('shipping_config.zero_shipping_text');
	$ship_notes         = $orderParams->get('shipping_config.notes');
}

$allowed_statuses = $config->get('allowed_status', []);
$order_status     = $order->get('status');
$canNonBuyerRate  = $config->get('allow_non_buyer_ratings');
$show_review_btn  = $canNonBuyerRate || (!$order_status->seller_uid && in_array($order_status->status, $allowed_statuses));
$isUpdateFailed   = $this->helper->order->isMarkedFailedForPaid($order);
?>

<div class="ctech-wrapper">
	<script>
		Joomla.submitbutton = function (task, form) {
			form = form || document.getElementById('adminForm');

			if (document.formvalidator.isValid(form)) {
				Joomla.submitform(task, form);
			} else {
				form && Joomla.removeMessages();
				alert('<?php echo JText::_('COM_SELLACIOUS_ORDER_FORM_VALIDATION') ?>');
			}
		};
	</script>
	<div id="order_requests"><?php echo $this->loadTemplate('modals', $items); ?></div>

	<?php if ($isUpdateFailed): ?>
	<div class="alert alert-warning" id="unapproved-paid" data-order="<?php echo $order->get('id'); ?>">
		<?php echo JText::_('COM_SELLACIOUS_ORDER_PAYMENT_SUCCESS_FOR_FAILED_NOTE') ?>
	</div>
	<?php endif; ?>
	<div class="order-details-wrapper">
		<form action="<?php echo JUri::getInstance()->toString() ?>" method="post" id="orderForm" name="orderForm">
			<div class="order-heading">
				<h4 class="ctech-float-left"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_DETAILS') ?></h4>
				<ul class="order-action-buttons ctech-float-right">
					<li>
						<?php $url = JRoute::_('index.php?option=com_sellacious&view=order&layout=print&tmpl=component&id=' . $order->get('id')); ?>
						<a target="_blank" href="<?php echo $url ?>">
							<div class="btn-action btn-print"><span
									class="ctech-text-primary"><?php echo strtoupper(JText::_('COM_SELLACIOUS_ORDER_PRINT_ORDER')); ?></span>
							</div>
						</a>
					</li>
					<?php if (!$invoice_order_status || count($order->get('invoice_ids', array())) > 0 || $order->get('status.status') == $invoice_order_status): ?>
					<li>
						<?php $url = JRoute::_('index.php?option=com_sellacious&view=order&layout=invoice&tmpl=component&id=' . $order->get('id')); ?>
						<a target="_blank" href="<?php echo $url ?>">
							<div class="btn-action btn-invoice"><span
									class="ctech-text-primary"><?php echo strtoupper(JText::_('COM_SELLACIOUS_ORDER_VIEW_INVOICE')); ?></span>
							</div>
						</a>
					</li>
					<?php endif; ?>
					<li>
						<?php $url = JRoute::_('index.php?option=com_sellacious&view=order&layout=receipt&id=' . $order->get('id')); ?>
						<a target="_blank" href="<?php echo $url ?>">
							<div class="btn-action btn-invoice"><span
									class="ctech-text-primary"><?php echo strtoupper(JText::_('COM_SELLACIOUS_ORDER_VIEW_RECEIPT')); ?></span>
							</div>
						</a>
					</li>
					<?php if ($config->get('show_order_download_link') && $electronic): ?>
					<li>
						<?php $url = JRoute::_('index.php?option=com_sellacious&view=downloads'); ?>
						<a href="<?php echo $url ?>" target="_blank">
							<div class="btn-action btn-invoice">
								<span class="ctech-text-primary"><?php echo strtoupper(JText::_('COM_SELLACIOUS_ORDER_VIEW_DOWNLOADS')); ?></span>
							</div>
						</a>
					</li>
					<?php endif; ?>
				</ul>
				<div class="ctech-clearfix"></div>
			</div>

			<div class="order-basic-details ctech-float-right">
				<span><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_DATE_LABEL'); ?> <?php echo JHtml::_('date', $order->get('created'), 'D, F d, Y h:i A'); ?>,</span>
				<span><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_ID'); ?>:&nbsp;<?php echo $order->get('order_number') ?> <small>(<?php echo JText::plural('COM_SELLACIOUS_ORDER_PREFIX_TOTAL_ITEMS_N', count($items)); ?>)</small></span>
			</div>
			<div class="ctech-clearfix"></div>

			<div class="order-rma-buttons ctech-text-md-right">
				<?php if (count($items) > 1 && $order_return_available): ?>
					<a href="#order-return-form-<?php echo $order->get('id') ?>" role="button" data-toggle="ctech-modal"
					   class="ctech-btn ctech-btn-outline-primary ctech-btn-sm btn-return-order hasTooltip"
					   title="<?php echo JText::_('COM_SELLACIOUS_ORDER_PLACE_RETURN_ORDER_DESC'); ?>">
						<span><?php echo JText::_('COM_SELLACIOUS_ORDER_PLACE_RETURN_ORDER'); ?></span>
					</a><?php
				endif;?>

				<?php if (count($items) > 1 && $order_exchange_available): ?>
					<a href="#order-exchange-form-<?php echo $order->get('id') ?>" role="button" data-toggle="ctech-modal"
					   class="ctech-btn ctech-btn-outline-primary ctech-btn-sm btn-return-order hasTooltip"
					   title="<?php echo JText::_('COM_SELLACIOUS_ORDER_PLACE_EXCHANGE_ORDER_DESC'); ?>">
						<span><?php echo JText::_('COM_SELLACIOUS_ORDER_PLACE_EXCHANGE_ORDER'); ?></span>
					</a><?php
				endif;?>

				<?php if (count($items) > 1 && $order_cancellation_available): ?>
					<a href="#order-cancellation-form-<?php echo $order->get('id') ?>" role="button" data-toggle="ctech-modal"
					   class="ctech-btn ctech-btn-outline-danger ctech-btn-sm btn-cancellation-order hasTooltip"
					   title="<?php echo JText::_('COM_SELLACIOUS_ORDER_PLACE_CANCELLATION_ORDER_DESC'); ?>">
						<span><?php echo JText::_('COM_SELLACIOUS_ORDER_PLACE_CANCELLATION_ORDER'); ?></span>
					</a><?php
				endif;?>
			</div>
			<div class="ctech-clearfix"></div>

			<div class="order-advanced-info">
				<div class="ctech-row">
					<div class="ctech-col-sm-7">
						<div id="address-viewer">
							<?php if ($hasShippingAddress) : ?>
								<div id="address-shipping-text">
									<div class="address_label"><?php echo JText::_('COM_SELLACIOUS_ORDER_SHIPPING_ADDRESS_LABEL'); ?></div>

									<?php if ($shipping_html = $this->helper->addressPreset->getFormatHtml($order->get('shipping_address'), true)):
										echo $shipping_html;
									else: ?>
										<span class="address_name ctech-text-primary"><?php echo $order->get('st_name') ?></span>
										<?php if ($order->get('st_mobile')): ?>
											<span class="address_mobile"><i class="fa fa-mobile-phone fa-lg"></i>
											<?php echo $order->get('st_mobile') ?></span> <br />
										<?php endif; ?>
										<?php if ($order->get('st_address')): ?>
											<span class="address_address"><?php echo $order->get('st_address') ?></span> <br />
										<?php endif; ?>
										<?php if ($order->get('st_landmark')): ?>
											<span class="address_landmark"><?php echo $order->get('st_landmark') ?>,</span>
										<?php endif; ?>
										<?php if ($order->get('st_district')): ?>
											<span class="address_district"><?php echo $order->get('st_district') ?>,</span> <br />
										<?php endif; ?>
										<?php if ($order->get('st_state')): ?>
											<span class="address_state_loc"><?php echo $order->get('st_state') ?></span>
										<?php endif; ?>
										<?php if ($order->get('st_zip')): ?>
											<span class="address_zip"> - <?php echo $order->get('st_zip') ?></span> <br />
										<?php endif; ?>
										<?php if ($order->get('st_country')): ?>
											<span class="address_country"><?php echo $order->get('st_country') ?></span>
										<?php endif; ?>
									<?php endif; ?>
								</div>
							<?php endif; ?>
							<div id="address-billing-text">
								<div class="address_label"><?php echo JText::_('COM_SELLACIOUS_ORDER_BILLING_ADDRESS_LABEL'); ?></div>

								<?php if ($billing_html = $this->helper->addressPreset->getFormatHtml($order->get('billing_address'), true)):
									echo $billing_html;
								else: ?>
									<span class="address_name ctech-text-primary"><?php echo $order->get('bt_name') ?></span>
									<?php if ($order->get('bt_mobile')): ?>
										<span class="address_mobile"><i class="fa fa-mobile-phone fa-lg"></i>
										<?php echo $order->get('bt_mobile') ?></span> <br />
									<?php endif; ?>
									<?php if ($order->get('bt_address')): ?>
										<span class="address_address"><?php echo $order->get('bt_address') ?></span> <br />
									<?php endif; ?>
									<?php if ($order->get('bt_landmark')): ?>
										<span class="address_landmark"><?php echo $order->get('bt_landmark') ?>,</span>
									<?php endif; ?>
									<?php if ($order->get('bt_district')): ?>
										<span class="address_district"><?php echo $order->get('bt_district') ?>,</span> <br />
									<?php endif; ?>
									<?php if ($order->get('bt_state')): ?>
										<span class="address_state_loc"><?php echo $order->get('bt_state') ?></span>
									<?php endif; ?>
									<?php if ($order->get('bt_zip')): ?>
										<span class="address_zip"> - <?php echo $order->get('bt_zip') ?></span> <br />
									<?php endif; ?>
									<?php if ($order->get('bt_country')): ?>
										<span class="address_country"><?php echo $order->get('bt_country') ?></span>
									<?php endif; ?>
								<?php endif; ?>
							</div>
						</div>
					</div>
					<div class="ctech-col-sm-5">
						<div class="w100p order-summary">
							<?php
							$cart_shoprules = (array) $order->get('shoprules');

							if (count($cart_shoprules)):
								?>
								<div class="order-summary-head">
									<div class="order-summary-title">
										<?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_SHOPRULE_SUMMARY') ?>
									</div>
								</div>
								<?php
								foreach ($cart_shoprules as $rule):
									if ($rule->change != 0): ?>
										<div class="order-summary-row">
											<div class="order-summary-row-label">
												<?php echo str_repeat('|&mdash;', $rule->level - 1) ?>
												<?php echo $this->escape($rule->title); ?>:
											</div>
											<div class="order-summary-row-value">
												<?php
												$value = $this->helper->currency->display(abs($rule->change), $o_currency, $c_currency);
												echo $rule->change >= 0 ? '(+) ' . $value : '(-) ' . $value;
												?>
											</div>
										</div>
									<?php
									endif;
								endforeach;
							endif;
							?>

							<?php if (!empty($sellerShippingRules)): ?>
								<table class="table table-noborder"><?php
								$sellerName = '';

								if ($sellerwiseShippingInProduct):
									foreach ($sellerShippingRules as $sellerUid => $shippingItems):
										foreach ($shippingItems as $itemUid => $sellerShippingRule):
											$productName = '';

											foreach ($items as $oi)
											{
												if ($oi->item_uid === $itemUid)
												{
													$productName = $oi->product_title;
													$sellerName  = $oi->seller_name;
													break;
												}
											}

											$sellerShipAmnt = $this->helper->currency->display($sellerShippingRule->total, $o_currency, $c_currency);
											$sellerCfg      = new Registry($sellerShippingRule->config);
											$sellerZeroText = $sellerCfg->get('zero_shipping_text');
											$sellerNotes    = $sellerCfg->get('notes');
											$indicator      = $sellerNotes ? '<span class="red">*</span>' : '';
											$sellerShipAmnt = $this->helper->currency->display($sellerShippingRule->total, $o_currency, $c_currency);
											$sellerShipAmnt = $sellerShippingRule->total < CURRENCY_PRECISION && $sellerZeroText ? '<span class="zero-text hasTooltip" title="' . $sellerZeroText . '">' . $sellerZeroText . '</span>' : '<span>' . $sellerShipAmnt . '</span>';
											?>
											<tr class="seller-ship-row itemwise">
												<td colspan="2" class="text-right"><?php echo $productName . '<br>(' . $sellerName . ')'; ?></td>
												<td class="text-right"><?php echo $sellerShippingRule->ruleTitle; ?></td>
												<td class="text-right"><?php echo $indicator . $sellerShipAmnt; ?></td>
											</tr><?php endforeach;
									endforeach;
								else:
									foreach ($sellerShippingRules as $sellerUid => $sellerShippingRule):
										$sellerCfg      = new Registry($sellerShippingRule->config);
										$sellerZeroText = $sellerCfg->get('zero_shipping_text');
										$sellerNotes    = $sellerCfg->get('notes');
										$indicator      = $sellerNotes ? '<span class="red">*</span>' : '';
										$sellerShipAmnt = $this->helper->currency->display($sellerShippingRule->total, $o_currency, $c_currency);
										$sellerShipAmnt = $sellerShippingRule->total < CURRENCY_PRECISION && $sellerZeroText ? '<span class="zero-text hasTooltip" title="' . $sellerZeroText . '">' . $sellerZeroText . '</span>' : '<span>' . $sellerShipAmnt . '</span>';
										$sellerName     = $sellers[$sellerUid]->seller_name;
										?>
										<tr class="seller-ship-row">
											<td colspan="2" class="text-right"><?php echo $sellerName; ?></td>
											<td class="text-right"><?php echo $sellerShippingRule->ruleTitle; ?></td>
											<td class="text-right"><?php echo $indicator . $sellerShipAmnt; ?></td>
										</tr>
									<?php endforeach;
								endif; ?>
								</table><?php
							endif; ?>

							<?php if (abs($order->get('product_shipping')) >= CURRENCY_PRECISION || $zero_shipping_text || $ship_notes): ?>
								<div class="order-summary-row">
									<div class="order-summary-single">
										<?php echo $order->get('shipping_rule') ? JText::sprintf('COM_SELLACIOUS_ORDER_PREFIX_ITEM_SHIPPING_RULE', $order->get('shipping_rule')) : ''; ?>
									</div>
								</div>
								<div class="order-summary-row">
									<?php if ($order->get('product_shipping') < CURRENCY_PRECISION && $zero_shipping_text): ?>
										<div class="order-summary-single">
											<?php echo JText::_('COM_SELLACIOUS_ORDER_TOTAL_SHIPPING') . '  ' . $zero_shipping_text . ($ship_notes ? '<span class="red">*</span>' : ''); ?>
										</div>
									<?php else: ?>
										<div class="order-summary-row-label">
											<?php echo JText::_('COM_SELLACIOUS_ORDER_TOTAL_SHIPPING'); ?>
										</div>
										<div class="order-summary-row-value">
											<?php echo $this->helper->currency->display($order->get('product_shipping'), $o_currency, $c_currency) . ($ship_notes ? '<span class="red">*</span>' : ''); ?>
										</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php
							if ($sellerShippingRules)
							{
								echo JLayoutHelper::render('views.order.seller_shipping_shoprules', array('shipping_shoprules' => $shipping_shoprules, 'sellers' => $sellers, 'items' => $items, 'label' => ''));
							}
							else
							{
								echo JLayoutHelper::render('views.order.shipping_shoprules', array('rules' => $shipping_shoprules, 'label' => ''));
							}
							?>

							<?php if ($coupon = $order->get('coupon')): ?>
								<div class="order-summary-row">
									<div class="order-summary-row-label">
										<span class="coupon-label"><?php echo $this->escape($coupon->code) . ' : <em class="ctech-text-info">' . $this->escape($coupon->coupon_title) . '</em>' ?></span>
									</div>
									<div class="order-summary-row-value">
										(-) <?php echo $this->helper->currency->display($coupon->amount, $o_currency, $c_currency) ?>
									</div>
								</div>
							<?php endif; ?>

							<div class="order-summary-row order-grand-total">
								<div class="order-summary-row-label">
									<?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_GRAND_TOTAL'); ?>
								</div>
								<div class="order-summary-row-value ctech-text-primary grand-total-price "><?php
									echo $this->helper->currency->display($order->get('grand_total'), $o_currency, $c_currency) ?>
								</div>
							</div>

							<?php if ($order->get('payment.fee_amount')): ?>
								<div class="order-summary-row">
									<div class="order-summary-row-label"><?php
										echo JText::sprintf('COM_SELLACIOUS_ORDER_HEADING_PAYMENT_FEE_METHOD', $order->get('payment.method_name')); ?></div>
									<div class="order-summary-row-value">
										<?php echo $this->helper->currency->display($order->get('payment.fee_amount'), $o_currency, $c_currency) ?>
									</div>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>

			<div class="order-items">
				<div class="order-items-wrapper">
					<?php foreach ($items as $oi):
						$seller_uid = $oi->seller_uid;
						$item_uid   = $oi->item_uid;
						$code       = $this->helper->product->getCode($oi->product_id, $oi->variant_id, $seller_uid);
						$p_url      = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $code);
						$title      = trim(sprintf('%s - %s', $oi->product_title, $oi->variant_title), '- ');
						$images     = $this->helper->product->getImages($oi->product_id, $oi->variant_id);
						$statuses   = $this->helper->order->getStatusLog($oi->order_id, $item_uid);

						if (empty($statuses))
						{
							$statuses = $this->helper->order->getStatusLog($oi->order_id, null, $seller_uid);
						}

						// Get status from child order if applicable
						$childOrderStatuses = null;
						$childOrder         = null;

						if ($statuses[0]->s_type == 'exchanged')
						{
							$childOrder = $this->helper->order->loadObject(array('list.select' => 'a.id, a.order_number', 'parent_id' => $oi->order_id));

							if ($childOrder->id > 0)
							{
								$childOrderStatuses = $this->helper->order->getStatusLog($childOrder->id, $item_uid);
							}
						}

						$item_params             = new Registry($oi->params);
						$item_zero_shipping_text = $item_params->get('shipping_config.zero_shipping_text');
						$item_ship_notes         = $item_params->get('shipping_config.notes');

						if (!empty($sellerShippingRules))
						{
							$seller_cfg      = $sellerwiseShippingInProduct ? $sellerShippingRules->$seller_uid->$item_uid->config : $sellerShippingRules->$seller_uid->config;
							$seller_cfg      = new Registry($seller_cfg);
							$item_ship_notes = $seller_cfg->get('notes');
						}
						?>
						<div class="order-item">
							<div class="order-item-basic-info">
								<?php foreach ($statuses as $si => $status): ?>
									<span class="<?php echo $si > 0 ? 'hidden toggle-element' : ''; ?> order-status-date">
									<?php echo JHtml::_('date', $status->created, 'M d, Y h:i A'); ?>
								</span>
									<span class="<?php echo $si > 0 ? 'hidden toggle-element' : ''; ?> hasTooltip order-status ctech-float-right"
										  data-placement="top" title="<?php echo $status->customer_notes ?>">
									<?php echo $status->s_title ?>
								</span>
								<?php endforeach; ?>
							</div>
							<div class="ctech-row">
								<div class="ctech-col-sm-12">
									<div class="item-image">
										<?php if ($show_product_detail == 0): ?>
											<span style="background-image:url('<?php echo reset($images); ?>')"></span>
										<?php else: ?>
											<a href="<?php echo $p_url ?>">
												<span style="background-image:url('<?php echo reset($images); ?>')"></span>
											</a>
										<?php endif; ?>
									</div>

									<div class="item-info">
										<?php echo $oi->package_items ? JText::_('COM_SELLACIOUS_CART_PACKAGE_ITEM_LABEL') : ''; ?>
										<a class="item-title" href="<?php echo ($show_product_detail == 0) ? 'javascript:void(0)' : $p_url ?>"><?php echo $this->escape($title) ?></a>
										<p class="item-price ctech-text-primary"><?php echo $this->helper->currency->display($oi->sub_total, $order->get('currency'), $c_currency); ?></p>

										<span class="order-quantity-label"><?php echo $oi->quantity_title; ?></span><?php echo $this->helper->product->formatStock($oi->quantity); ?>
										<br />
										<?php if (abs($oi->shipping_amount) >= CURRENCY_PRECISION || $oi->shipping_rule):
											$totalShipping = $oi->shipping_amount < CURRENCY_PRECISION && $item_zero_shipping_text ? $item_zero_shipping_text : $this->helper->currency->display($oi->shipping_amount, $order->get('currency'), $c_currency);
											$totalShipping .= $item_ship_notes ? '<span class="red">*</span>' : '';
											?>
											<span><?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_SHIPPING_AMOUNT_LABEL') ?>
												<?php echo $totalShipping; ?></span>
											<br/>
										<?php endif; ?>

										<?php if ($oi->package_items): ?>
											<hr class="simple">
											<ol class="package-items">
												<?php
												foreach ($oi->package_items as $pkg_item):
													$url = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $pkg_item->code);
													$pk_title = trim(sprintf('%s - %s', $pkg_item->product_title, $pkg_item->variant_title), '- ');
													$pk_sku = trim(sprintf('%s-%s', $pkg_item->product_sku, $pkg_item->variant_sku), '- ')
													?>
													<li><a class="dark-link-off" href="<?php echo $url ?>"><?php echo $pk_title ?>
														<?php echo $pk_sku ? '(' . $pk_sku . ')' : ''; ?></a></li><?php
												endforeach;
												?>
											</ol>
										<?php endif; ?>
										<span class="item-seller"><?php echo JText::_('COM_SELLACIOUS_ORDER_PREFIX_ITEM_SELLER')?></span>
										<span><?php echo $oi->seller_company ?: $oi->seller_name; ?></span>
										<?php echo implode('<br>', $oi->more_info);?>
									</div>

									<div class="col-sm-4 buttons-order-multiple ctech-text-right">
										<button id="view-status-btn"
												class="ctech-btn ctech-btn-outline-info ctech-btn-sm ctech-rounded-0 nowrap btn-status-item"><?php
											echo JText::_('COM_SELLACIOUS_ORDER_REVIEW__STATUS_ITEM_BUTTON'); ?></button>
										<div class="text-left w100p v-top toggle-box mb-2 hidden" id="status-table">
											<table class="oi-status w100p">
												<?php foreach ($statuses as $si => $status): ?>
													<tr class="<?php echo $si > 2 ? 'hidden toggle-element' : ''; ?>">
														<td class="nowrap" style="width:90px;"><?php
															echo JHtml::_('date', $status->created, 'M d, Y h:i A'); ?></td>
														<td class="text-right">
															<abbr class="hasTooltip" data-placement="top" title="<?php
															echo $status->customer_notes ?>"><?php echo $status->s_title ?></abbr>
														</td>
													</tr>
												<?php endforeach; ?>
											</table>

											<?php if (count($statuses) > 3): ?>
												<div class="w100p text-center bg-color-dark thin-line btn-toggle">
													<a class="dark-link btn-micro toggle-element"><i class="fa fa-caret-down fa-lg"></i></a>
													<a class="dark-link btn-micro toggle-element hidden"><i class="fa fa-caret-up fa-lg"></i></a>
												</div>
											<?php endif; ?>
										</div>

										<td class="text-right nowrap v-top item-total">

											<?php if ($show_review_btn || in_array($statuses[0]->status, $allowed_statuses)):
												$form = $this->helper->rating->getForm($oi->product_id, $oi->variant_id, $seller_uid);
												if (($form instanceof JForm) && count($form->getFieldset()) > 0):?>
													<a
													class="ctech-btn ctech-btn-sm ctech-btn-outline-info ctech-btn-sm ctech-rounded-0 nowrap btn-review-item"
													href="<?php
													echo JRoute::_('index.php?option=com_sellacious&view=product&p=' . $item_uid . '#reviewBox'); ?>"><?php
													echo JText::_('COM_SELLACIOUS_ORDER_REVIEW_ITEM_BUTTON'); ?></a><?php
												endif;
											endif;

											$shippedStatus = reset($statuses);

											if (isset($shippedStatus) && $shippedStatus->shipment)
											{
												$shipmentStatus = $shippedStatus->shipment;

												$shipmentInfo = '';

												foreach ($shipmentStatus as $shipment => $shippingInfo)
												{
													$shippingFieldValue = $shippingInfo->html ?: $shippingInfo->value;

													if (is_string($shippingFieldValue) && (trim($shippingFieldValue) !== '' && trim($shippingFieldValue) !== '–'))
													{
														$shippingFieldValue = $shippingInfo->field_type === 'color' || $shippingInfo->field_type === 'shipper'
															? $shippingFieldValue : htmlspecialchars($shippingFieldValue);

														$shipmentInfo .= sprintf('<span><b>%s</b>:%s</span>', $shippingInfo->label, $shippingFieldValue);
													}
												}

												if ($shipmentInfo !== ''):
													echo '<a class="ctech-btn ctech-btn-outline-primary ctech-btn-sm  btn-shipment-info" data-toggle="ctech-collapse" data-target="#shipment-info-box-' . $oi->id . '"><span> SHIPMENT INFO </span></a>'; ?>

													<div id="shipment-info-box-<?php echo $oi->id; ?>" class="ctech-collapse shipment-info-box">
														<?php echo $shipmentInfo; ?>
													</div>
												<?php endif;

												if (isset($shipmentStatus['tracking-url']) && trim($shipmentStatus['tracking-url']->value) != ''):
													$parsed = parse_url($shipmentStatus['tracking-url']->value);
													if (empty($parsed['scheme'])):
														$shipmentStatus['tracking-url']->value = 'http://' . ltrim($shipmentStatus['tracking-url']->value, '/');
													endif;
												?>
													<a href="<?php echo $shipmentStatus['tracking-url']->value; ?>" class="ctech-btn ctech-btn-outline-primary ctech-btn-sm  btn-track-shipment" target="_blank">
														<span><?php echo JText::_('COM_SELLACIOUS_ORDER_TRACK_SHIPMENT'); ?></span>
													</a>
												<?php endif;

											}

											if ($oi->return_available)
											{
												?><a href="#return-form-<?php echo $oi->id ?>" role="button" data-toggle="ctech-modal"
													 class="ctech-btn ctech-btn-outline-primary ctech-btn-sm btn-return-order">
												<span><?php echo JText::_('COM_SELLACIOUS_ORDER_PLACE_RETURN'); ?></span>
												</a><?php
											}

											if ($oi->exchange_available)
											{
												?><a href="#exchange-form-<?php echo $oi->id ?>" role="button" data-toggle="ctech-modal"
													 class="ctech-btn ctech-btn-outline-primary ctech-btn-sm btn-exchange-order">
												<span><?php echo JText::_('COM_SELLACIOUS_ORDER_PLACE_EXCHANGE'); ?></a><?php
											}

											if ($oi->cancellation_available)
											{
												?><a href="#cancellation-form-<?php echo $oi->id ?>" role="button" data-toggle="ctech-modal"
													 class="ctech-btn ctech-btn-outline-danger ctech-btn-sm btn-cancellation-order">
												<span><?php echo JText::_('COM_SELLACIOUS_ORDER_PLACE_CANCELLATION_BUTTON_LABEL'); ?></a><?php
											}
											?>
										</td>

										<?php if ($childOrderStatuses): ?>
											<div class="exchange-order">
												<?php echo JText::_('COM_SELLACIOUS_EXCHANGE_ORDER_ID'); ?>:&nbsp;<?php echo $childOrder->order_number; ?>
												<?php foreach ($childOrderStatuses as $csi => $childOrderStatus): ?>
													<div class="<?php echo $csi > 0 ? 'hidden toggle-element' : ''; ?> hasTooltip order-status"
														  data-placement="top" title="<?php echo $childOrderStatus->customer_notes ?>">
														<?php echo $childOrderStatus->s_title ?>
													</div>
												<?php endforeach; ?>
												<button id="view-status-btn"
														class="ctech-btn ctech-btn-outline-info ctech-btn-sm ctech-rounded-0 nowrap btn-status-item"><?php
													echo JText::_('COM_SELLACIOUS_ORDER_REVIEW__STATUS_ITEM_BUTTON'); ?></button>
												<div class="text-left w100p v-top toggle-box mb-2 hidden" id="exchange-status-table">
													<table class="oi-status w100p">
														<?php foreach ($childOrderStatuses as $csi => $childOrderStatus): ?>
															<tr class="<?php echo $csi > 2 ? 'hidden toggle-element' : ''; ?>">
																<td class="nowrap" style="width:90px;"><?php
																	echo JHtml::_('date', $childOrderStatus->created, 'M d, Y h:i A'); ?></td>
																<td class="text-right">
																	<abbr class="hasTooltip" data-placement="top" title="<?php
																	echo $childOrderStatus->customer_notes ?>"><?php echo $childOrderStatus->s_title ?></abbr>
																</td>
															</tr>
														<?php endforeach; ?>
													</table>

													<?php if (count($childOrderStatuses) > 3): ?>
														<div class="w100p text-center bg-color-dark thin-line btn-toggle">
															<a class="dark-link btn-micro toggle-element"><i class="fa fa-caret-down fa-lg"></i></a>
															<a class="dark-link btn-micro toggle-element hidden"><i class="fa fa-caret-up fa-lg"></i></a>
														</div>
													<?php endif; ?>
												</div>
												<div class="ctech-clearfix"></div>
											</div>
										<?php endif; ?>
									</div>

									<div class="col-sm-12">
										<?php
										if ($oi->shoprules && count($oi->shoprules))
										{
											?>
											<div>
												<div style="padding: 0">
													<table class="w100p shoprule-info">
														<?php
														foreach ($oi->shoprules as $ri => $rule)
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
																		$value = $this->helper->currency->display(abs($rule->change), $o_currency, $c_currency);
																		echo ($rule->change >= CURRENCY_PRECISION) ? '(+) ' . $value : '(-) ' . $value;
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

										echo JLayoutHelper::render('views.order.item_shipping_shoprules', array('shipping_shoprules' => $oi->shipping_shoprules, 'o_currency' => $o_currency));
										?>
									</div>
								</div>
							</div>

							<?php if ($item_ship_notes): ?>
								<div class="ctech-clearfix"></div>
								<div class="item-notes"><span class="red">*</span><?php echo $item_ship_notes; ?></div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<?php if (!empty($shipping_params) || !empty($checkout_forms)):?>
				<div class="order-additional-info">
					<?php echo $this->loadTemplate('shippingdata'); ?>
					<?php if (!empty($checkout_forms)): ?>
						<div class="order-additional-questions">
							<h5 class="additional-info-title"><?php echo JText::_('COM_SELLACIOUS_ORDER_ADDITIONAL_INFO_CHECKOUT_TITLE'); ?></h5>
							<?php foreach ($checkout_forms as $param): ?>
								<?php if ($param->value || $param->html): ?>
									<div class="additional-param">
										<span class="additional-param-label"><?php echo $param->label; ?></span>
										<span class="additional-param-value"><?php echo $param->html ?: $param->value; ?></span>
									</div>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ($paymentData): ?>
				<div class="order-additional-info">
					<div class="order-additional-questions">
						<h5 class="additional-info-title"><?php echo JText::_('COM_SELLACIOUS_ORDER_ADDITIONAL_INFO_PAYMENT_FORMS_TITLE'); ?></h5>
						<?php foreach ($paymentData as $datum): ?>
							<?php if ($datum['value']): ?>
								<div class="additional-param">
									<span class="additional-param-label"><?php echo $datum['label']; ?></span>
									<span class="additional-param-value"><?php echo $datum['html'] ?: $datum['value']; ?></span>
								</div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ($cartWiseShipping && $ship_notes): ?>
				<div class="ctech-clearfix"></div>
				<div class="cart-notes"><span class="red">*</span><?php echo $ship_notes; ?></div>
			<?php endif; ?>
		</form>
	</div>
	<div class="ctech-clearfix"></div>
</div>
<?php
$info = array();
$dispatcher->trigger('onAfterRenderOrder', array('com_sellacious.order', $order, &$info));

foreach ($info as $item)
{
	echo $item;
}
?>
