<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;

/** @var SellaciousViewOrder $this */
JHtml::_('jquery.framework');
JHtml::_('ctech.bootstrap');
JHtml::_('bootstrap.tooltip', '.hasTooltip');
JText::script('COM_SELLACIOUS_ORDER_ITEM_CONFIRM_DELETE');

JHtml::_('script', 'com_sellacious/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/fe.view.order.payment.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.order.payment.css', array('version' => S_VERSION_CORE, 'relative' => true));

$order  = new Registry($this->item);
$items  = $order->get('items');
$config = ConfigHelper::getInstance('com_sellacious');

$hasShippable        = $this->helper->order->hasShippable($order->get('id'));
$hasShippingAddress  = $this->helper->order->hasShippingAddress($order->get('id'));
$hasBillingAddress   = $this->helper->order->hasBillingAddress($order->get('id'));
$addressPending      = $this->helper->order->checkAddressPending($order->get('id'));
$allowAddressEdit    = $config->get('allow_order_address_change');
$allowDelete         = $config->get('allow_delete_item_from_unpaid_order', 0) == 1 && count($items) > 1;
$show_product_detail = $config->get('product_detail_page', 0);
$cartWiseShipping    = $order->get('shipping_rule_id') > 0;
$c_currency          = $this->helper->currency->current('code_3');
$o_currency          = $order->get('currency');

$shipping_params = (array) $order->get('shipping_params');
$checkout_forms  = $order->get('checkout_forms');
$orderParams     = new Registry($order->get('params'));

$sellerShippingRules         = $order->get('seller_shipping_rules');
$sellerwiseShippingInProduct = $orderParams->get('product_select_shipping', 0) == 1;

$zero_shipping_text = '';
$ship_notes         = '';

$shipping_shoprules = $order->get('shipping_shoprules', array());
$sellers            = $this->helper->order->getSellers($order->get('id'), null, 'seller_uid' );

if ($cartWiseShipping)
{
	$zero_shipping_text = $orderParams->get('shipping_config.zero_shipping_text');
	$ship_notes         = $orderParams->get('shipping_config.notes');
}
?>
<div class="ctech-wrapper">
	<div class="complete-order-box">
		<h4 class="orders-heading"><?php echo JText::sprintf('COM_SELLACIOUS_ORDER_HEADING_PAYMENT', $order->get('order_number')) ?></h4>

		<div class="complete-order-wrapper">
			<div class="order-basic-info">
				<span><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_DATE_LABEL'); ?> <?php echo JHtml::_('date', $order->get('created'), 'D, F d, Y h:i A'); ?></span>
				<span class="pull-right"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_ID'); ?>:&nbsp;<?php
					echo $order->get('order_number') ?> <small>(<?php echo JText::plural('COM_SELLACIOUS_ORDER_PREFIX_TOTAL_ITEMS_N', count($items)); ?>)</small></span>
			</div>
			<div class="ctech-clearfix"></div>

			<div class="order-advanced-info">
				<div class="ctech-row">
					<div class="ctech-col-sm-7">
						<div id="address-viewer">
							<?php if ($hasShippingAddress) : ?>
								<div id="address-shipping-text">
									<div class="address_label"><?php echo JText::_('COM_SELLACIOUS_ORDER_SHIPPING_ADDRESS_LABEL'); ?></div>
									<span class="address_name ctech-text-primary"><?php echo $order->get('st_name') ?></span>

									<?php if ($order->get('st_mobile')): ?>
										<span class="address_mobile">
											<i class="fa fa-mobile-phone fa-lg"></i><?php echo $order->get('st_mobile') ?></span>
									<?php endif; ?>
									<?php if ($order->get('st_address')): ?>
										<span class="address_address"><?php echo $order->get('st_address') ?></span>
									<?php endif; ?>
									<?php if ($order->get('st_landmark')): ?>
										<span class="address_landmark"><?php echo $order->get('st_landmark') ?>,</span>
									<?php endif; ?>
									<?php if ($order->get('st_district')): ?>
										<span class="address_district"><?php echo $order->get('st_district') ?>,</span>
									<?php endif; ?>
									<?php if ($order->get('st_state')): ?>
										<span class="address_state_loc"><?php echo $order->get('st_state') ?></span>
									<?php endif; ?>
									<?php if ($order->get('st_zip')): ?>
										<span class="address_zip"> - <?php echo $order->get('st_zip') ?></span>
									<?php endif; ?>
									<?php if ($order->get('st_country')): ?>
										<span class="address_country"><?php echo $order->get('st_country') ?></span>
									<?php endif; ?>
								</div>
							<?php endif; ?>
							<?php if ($hasBillingAddress) : ?>
								<div id="address-billing-text">
									<div class="address_label"><?php echo JText::_('COM_SELLACIOUS_ORDER_BILLING_ADDRESS_LABEL'); ?></div>
									<span class="address_name ctech-text-primary"><?php echo $order->get('bt_name') ?></span>
									<?php if ($order->get('bt_mobile')): ?>
										<span class="address_mobile">
											<i class="fa fa-mobile-phone fa-lg"></i><?php echo $order->get('bt_mobile') ?></span>
									<?php endif; ?>
									<?php if ($order->get('bt_address')): ?>
										<span class="address_address"><?php echo $order->get('bt_address') ?></span>
									<?php endif; ?>
									<?php if ($order->get('bt_landmark')): ?>
										<span class="address_landmark"><?php echo $order->get('bt_landmark') ?>,</span>
									<?php endif; ?>
									<?php if ($order->get('bt_district')): ?>
										<span class="address_district"><?php echo $order->get('bt_district') ?>,</span>
									<?php endif; ?>
									<?php if ($order->get('bt_state')): ?>
										<span class="address_state_loc"><?php echo $order->get('bt_state') ?></span>
									<?php endif; ?>
									<?php if ($order->get('bt_zip')): ?>
										<span class="address_zip"> - <?php echo $order->get('bt_zip') ?></span>
									<?php endif; ?>
									<?php if ($order->get('bt_country')): ?>
										<span class="address_country"><?php echo $order->get('bt_country') ?></span>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
					<div class="ctech-col-sm-5">
						<?php $oShoprules = $order->get('shoprules'); ?>

						<?php if (!empty($oShoprules)): ?>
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
												<td colspan="2" class="text-right">
													<?php echo $productName . '<br>(' . $sellerName . ')'; ?>
												</td>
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

								<?php if (abs($order->get('product_shipping')) >= CURRENCY_PRECISION || $zero_shipping_text || $ship_notes):
									$indicator = ($ship_notes ? '<span class="red">*</span>' : '');
								?>
									<div class="order-summary-row">
										<div class="order-summary-single">
											<?php echo $order->get('shipping_rule') ? JText::sprintf('COM_SELLACIOUS_ORDER_PREFIX_ITEM_SHIPPING_RULE', $order->get('shipping_rule')) : ''; ?>
										</div>
									</div>
									<div class="order-summary-row">
										<?php if ($order->get('product_shipping') < CURRENCY_PRECISION && $zero_shipping_text): ?>
											<div class="order-summary-single">
												<?php echo JText::_('COM_SELLACIOUS_ORDER_TOTAL_SHIPPING') . '  ' . $zero_shipping_text . $indicator; ?>
											</div>
										<?php else: ?>
											<div class="order-summary-row-label">
												<?php echo JText::_('COM_SELLACIOUS_ORDER_TOTAL_SHIPPING'); ?>
											</div>
											<div class="order-summary-row-value">
												<?php echo $this->helper->currency->display($order->get('product_shipping'), $o_currency, $c_currency) . $indicator ?>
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
											<span
												class="coupon-label"><?php echo $this->escape($coupon->code) . ' : <em class="ctech-text-info">' . $this->escape($coupon->coupon_title) . '</em>' ?></span>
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
						<?php endif; ?>
					</div>
				</div>

				<div class="ctech-row">
					<div class="ctech-col-sm-12">
						<?php if ($allowAddressEdit || !$hasBillingAddress || ($hasShippable && !$hasShippingAddress)): ?>
							<?php echo $this->loadTemplate('address', 'st') ?>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="order-items">
				<div class="order-items-wrapper">
					<?php foreach ($items as $oi):

						$item_uid   = $oi->item_uid;
						$seller_uid = $oi->seller_uid;
						$code       = $this->helper->product->getCode($oi->product_id, $oi->variant_id, $seller_uid);
						$p_url      = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $code);
						$title      = trim(sprintf('%s - %s', $oi->product_title, $oi->variant_title), '- ');
						$images     = $this->helper->product->getImages($oi->product_id, $oi->variant_id);
						$statuses   = $this->helper->order->getStatusLog($oi->order_id, $item_uid);

						if (empty($statuses))
						{
							$statuses = $this->helper->order->getStatusLog($oi->order_id, null, $seller_uid);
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
								<span class="order-status-date"><?php echo JHtml::_('date', $statuses[0]->created, 'M d, Y h:i A'); ?></span>
								<span class="ctech-float-right">
									<span class="hasTooltip order-status" data-placement="top" title="<?php echo $statuses[0]->customer_notes ?>">
										<?php echo $statuses[0]->s_title ?>
									</span>
									<?php if ($allowDelete && in_array($statuses[0]->s_type, array('order_placed', 'payment_failed'))): ?>
										<div class="ctech-btn ctech-btn-outline-danger ctech-btn-sm btn-remove-order-item hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_DELETE_TOOLTIP'); ?>" data-item-uid="<?php echo $item_uid; ?>">
											<i class="fa fa-trash-alt"></i>
										</div>
									<?php endif; ?>
								</span>
							</div>
							<div class="ctech-row">
								<div class="ctech-col-sm-12">
									<div class="item-image">
										<?php if ($show_product_detail == 0): ?>
												<span style="background-image:url('<?php echo reset($images); ?>')"></span>
										<?php else: ?>
											<a href="<?php echo $p_url; ?>">
												<span style="background-image:url('<?php echo reset($images); ?>')"></span>
											</a>
										<?php endif; ?>
									</div>
									<div class="item-info">
										<?php echo $oi->package_items ? JText::_('COM_SELLACIOUS_CART_PACKAGE_ITEM_LABEL') : ''; ?>
										<?php if ($show_product_detail == 0): ?>
											<?php echo $this->escape($title) ?>
										<?php else: ?>
											<a class="item-title" href="<?php echo $p_url ?>"><?php echo $this->escape($title) ?></a>
										<?php endif; ?>
										<p class="item-price ctech-text-primary"><?php echo $this->helper->currency->display($oi->sub_total, $order->get('currency'), $c_currency); ?></p>
										<?php if (abs($oi->shipping_amount) >= CURRENCY_PRECISION || $oi->shipping_rule):
											$totalShipping = $oi->shipping_amount < CURRENCY_PRECISION && $item_zero_shipping_text ? $item_zero_shipping_text : $this->helper->currency->display($oi->shipping_amount, $order->get('currency'), $c_currency);
											$totalShipping .= $item_ship_notes ? '<span class="red">*</span>' : '';
											?>
											<small><?php echo JText::_('COM_SELLACIOUS_ORDER_ITEM_SHIPPING_AMOUNT_LABEL') ?>
												<?php echo $totalShipping; ?></small>
											<br/>
										<?php endif; ?>

										<br>
										<span class="order-quantity-label"><?php echo $oi->quantity_title; ?></span><?php echo $this->helper->product->formatStock($oi->quantity); ?>
										<br/>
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
														(<?php echo $pk_sku ?>)</a></li><?php
												endforeach;
												?>
											</ol>
										<?php endif; ?>
										<span class="item-seller"><?php echo JText::_('COM_SELLACIOUS_ORDER_PREFIX_ITEM_SELLER')?></span>
										<span><?php echo $oi->seller_company ?: $oi->seller_name; ?></span>
										<?php echo implode('<br>', $oi->more_info);?>
									</div>
									<?php echo JLayoutHelper::render('views.order.item_shipping_shoprules', array('shipping_shoprules' => $oi->shipping_shoprules, 'o_currency' => $o_currency)); ?>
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

			<?php if (!empty($shipping_params) || !empty($checkout_forms)): ?>
				<div class="order-additional-info">
					<?php echo $this->loadTemplate('shippingdata'); ?>
					<?php if (!empty($checkout_forms)): ?>
						<div class="order-additional-questions">
							<h5 class="additional-info-title"><?php echo JText::_('COM_SELLACIOUS_ORDER_ADDITIONAL_INFO_CHECKOUT_TITLE'); ?></h5>
							<?php foreach ($checkout_forms as $param): ?>
								<div class="additional-param">
									<span class="additional-param-label"><?php echo $param->label; ?></span>
									<span class="additional-param-value"><?php echo $param->html ?: $param->value; ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ($cartWiseShipping && $ship_notes): ?>
				<div class="ctech-clearfix"></div>
				<div class="cart-notes"><span class="red">*</span><?php echo $ship_notes; ?></div>
			<?php endif; ?>

			<?php if (!$addressPending): ?>
			<div id="payment-forms">
				<?php
				$options    = array('debug' => 0);
				$args       = new stdClass;
				$args->cart = $this->helper->cart->getCart();

				if (count($sellers) == 1)
				{
					foreach ($sellers as $seller)
					{
						$sellerUid = $seller->seller_uid;
						break;
					}

					$args->methods = $this->helper->paymentMethod->getMethods('cart', $sellerUid, true, $order->get('customer_uid') ?: false, $order->get('id'));
				}
				else
				{
					$args->methods = $this->helper->paymentMethod->getMethods('cart', 0, true, $order->get('customer_uid') ?: false, $order->get('id'));
				}

				$html = JLayoutHelper::render('com_sellacious.payment.forms', $args, '', $options);

				echo $html;
				?>
			</div>
			<?php else: ?>
				<p class="text-center red"><?php echo JText::_('COM_SELLACIOUS_ORDER_ADDRESSES_PENDING_MESSAGE'); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<input type="hidden" id="order_id" name="order_id" value="<?php echo $order->get('id') ?>"/>
	<?php echo JHtml::_('form.token'); ?>
</div>
<div class="ctech-wrapper custom-attributes-container">
    <form action="index.php" method="post" class="form-validate form-vertical" id="remove-item-form" enctype="multipart/form-data">
        <input type="hidden" name="option" value="com_sellacious"/>
        <input type="hidden" name="task" value="order.removeItem"/>
        <input type="hidden" name="jform[order_id]" value="<?php echo $order->get('id'); ?>">
        <input type="hidden" name="jform[item_uid]" id="remove-item-uid" value="">
        <?php echo JHtml::_('form.token'); ?>
    </form>
</div>
