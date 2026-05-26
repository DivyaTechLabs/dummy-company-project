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
use Sellacious\Config\ConfigHelper;
use Sellacious\Form\CheckoutQuestionsFormHelper;
use Sellacious\TestMode\TestModeHelper;

/** @var  stdClass         $displayData */
/** @var  Sellacious\Cart  $cart */
$cart       = $displayData->cart;
$helper     = SellaciousHelper::getInstance();
$config     = ConfigHelper::getInstance('com_sellacious');
$g_currency = $helper->currency->getGlobal('code_3');

//IMPORTANT: Call all external methods before rendering any html, to avoid any exception after html.
$itemisedShip = $config->get('itemised_shipping', SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT);
$items        = $cart->getItems();
$totals       = $cart->getTotals();

$round_enabled       = $config->get('round_grand_total', 0);
$show_product_detail = $config->get('product_detail_page', 0);
?>
<?php if (TestModeHelper::isActive()):
	$stockHanding = $cart->getParam('test_mode.stock_handling', 1);
	?>
	<div id="switch_test_mode_handle_stock_wrap" class="jff-radioswitch ctech-float-left margin-top-10">
		<label for="switch_test_mode_handle_stock_ui" class="radio-switch">
			<input type="checkbox" id="switch_test_mode_handle_stock_ui" value="1"
			       class="jff-radioswitch-ui" data-true="1"
			       data-false="0" <?php echo $stockHanding ? 'checked' : ''; ?>>
			<span></span>
			<label class="radioswitch-label" data-true=""
			       data-false=""><?php echo JText::_('COM_SELLACIOUS_CART_TEST_MODE_HANDLE_STOCK'); ?></label>
		</label>
		<input type="hidden" name="switch_test_mode_handle_stock" id="switch_test_mode_handle_stock" value="1">
	</div>
<?php endif; ?>
<div class="clearfix"></div>
<div class="cart-summary-section clearfix">
	<div class="cart-items-table clearfix w100p">
		<?php
		foreach ($items as $i => $item)
		{
			$link               = $item->getLinkUrl();
			$item_uid           = $item->getUid();
			$ship_tbd           = $item->getShipping('tbd');
			$ship_free          = $item->getShipping('free');
			$ship_total         = $item->getShipping('total');
			$ship_notes         = '';
			$sellerUid          = $item->getProperty('seller_uid');
			$sellerName         = $item->getProperty('seller_store') ? $item->getProperty('seller_store') : ($item->getProperty('seller_name') ? $item->getProperty('seller_name') : ($item->getProperty('seller_company') ? $item->getProperty('seller_company') : $item->getProperty('seller_username')));
			$shoprules          = $item->getShoprules();
			$shipping_shoprules = (array) $item->getShipping('shippingShopRules', array());
			$product_title      = trim($item->getProperty('title') . ' - ' . $item->getProperty('variant_title'), '- ');
			$image              = $item->getImageUrl();
			$manuf              = $item->getProperty('manufacturer');
			// Fixme: Render package items
			$package_items = null; // $item->get('package_items');
			?>
			<div class="cart-item clearfix">
				<div class="cart-item-image">
					<span class="cart-item-image-container" style="background-image: url('<?php echo $image ?>')"></span>
				</div>
				<div class="cart-item-information">
					<?php if ($show_product_detail == 0): ?>
						<span class="cart-item-title hasTooltip" data-placement="bottom" title="<?php echo $product_title; ?>"><span class="cart-item-quantity"><?php echo $item->getQuantity() . '&times;'; ?></span> <?php echo $product_title; ?></span>
					<?php else: ?>
						<a href="<?php echo $link ?>" class="cart-item-title hasTooltip" data-placement="bottom" title="<?php echo $product_title; ?>"><span class="cart-item-quantity"><?php echo $item->getQuantity() . '&times;'; ?></span> <?php echo $product_title; ?></a>
					<?php endif; ?>
					<?php if (count($shoprules)): ?>
						<a href="#" class="pull-right shoprule-info-toggle hasTooltip"
						   title="<?php echo JText::_('COM_SELLACIOUS_CART_ITEM_SHOPRULE_INFO_TIP') ?>"
						   data-uid="<?php echo $item_uid ?>"><i class="fa fa-plus-square-o"></i> </a>
					<?php endif; ?>
					<?php if ($package_items): ?>
						<hr class="simple">
						<ol class="package-items">
							<?php
							foreach ($package_items as $pkg_item):
								$pkg_item_title = trim($pkg_item->product_title . ' - ' . $pkg_item->variant_title, '- ');
								$pkg_item_sku   = trim($pkg_item->product_sku . '-' . $pkg_item->variant_sku, '- ');
								$url = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $pkg_item->code);
								?><li><a class="normal" href="<?php echo $url ?>"><?php echo $pkg_item_title ?> (<?php echo $pkg_item_sku ?>)</a></li><?php
							endforeach;
							?>
						</ol>
					<?php endif; ?>

					<!-- Seller -->
					<div class="item-seller">
						<?php
						if ($config->inList('seller', 'cart_product_owner_names', array('seller'))): ?>
							<div>
								<em><small><span
											class="sold-by-label"><?php echo JText::_('COM_SELLACIOUS_CART_ITEM_SOLD_BY'); ?></span></small></em>
								<?php echo $sellerName; ?>
							</div>
						<?php endif; ?>

						<?php
						if ($config->inList('manufacturer', 'cart_product_owner_names', array('seller')) && $manuf): ?>
							<div>
								<em><small><span
											class="sold-by-label"><?php echo JText::_('COM_SELLACIOUS_CART_ITEM_MANUFACTURER'); ?></span></small></em>
								<?php echo $item->getProperty('manufacturer') ?>
							</div>
						<?php endif; ?>
					</div>

					<?php if ($er = $item->check()): ?>
						<div class="red small"><?php echo implode('<br>', $er); ?></div>
					<?php endif; ?>

					<div class="cart-item-price">
						<div class="dropdown-prices ctech-d-none">
							<?php if (round($item->getPrice('list_price'), 2) >= CURRENCY_PRECISION): ?>
								<div class="item-price price-row">
									<span class="cart-item-attr-label"><?php echo JText::_('COM_SELLACIOUS_CART_ITEM_HEADING_LIST_PRICE'); ?></span>
									<span class="cart-item-attr-value ctech-font-weight-bold"><del><?php echo $helper->currency->display($item->getPrice('list_price'), $g_currency, '', true); ?></del></span>
								</div>
							<?php endif; ?>

							<div class="item-price price-row">
								<span class="cart-item-attr-label"><?php echo JText::_('COM_SELLACIOUS_CART_ITEM_HEADING_SELLING_PRICE'); ?></span>
								<span class="cart-item-attr-value ctech-font-weight-bold"><?php echo $helper->currency->display($item->getPrice('basic_price'), $g_currency, '', true); ?></span>
							</div>

							<?php if ($itemisedShip == SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT):
								$zero_shipping_text = $item->getShipping('config.zero_shipping_text');
								$ship_notes         = $item->getShipping('config.notes');
								$indicator          = $ship_notes ? '<span class="red">*</span>' : '';
								?>
								<div class="price-row cart-item-itemised-shipping <?php echo $ship_tbd ? 'tbd' : '' ?>">
									<?php
									echo '<span class="cart-item-attr-label">';
										echo JText::_('COM_SELLACIOUS_CART_ITEM_HEADING_SHIPPING');
									echo '</span>';
									echo '<span class="cart-item-attr-value">';
										if ($ship_free)
										{
											$shippingQuote = $zero_shipping_text ?: JText::_('COM_SELLACIOUS_ORDER_SHIPMENT_FREE');
											echo $shippingQuote . $indicator;
										}
										elseif ($ship_tbd)
										{
											echo JText::_('COM_SELLACIOUS_ORDER_SHIPMENT_TBD') . $indicator;
										}
										else
										{
											echo $helper->currency->display($ship_total, $g_currency, '') . $indicator;
										}
									echo '</span>';
									?>
									<?php if (count($shipping_shoprules)): ?>
										<a href="#" class="pull-right shipping-shoprule-info-toggle hasTooltip"
										   title="<?php echo JText::_('COM_SELLACIOUS_CART_ITEM_SHOPRULE_INFO_TIP') ?>"
										   data-uid="<?php echo $item_uid ?>"><i class="fa fa-plus-square-o"></i> </a>
									<?php endif; ?>
								</div>
							<?php elseif ($itemisedShip == SellaciousHelperShipping::SHIPPING_SELECTION_SELLER):
								$productWise    = $config->get('product_select_shipping', false);
								$sellerShipping = $cart->getSellerShipping(array('tbd', 'free', 'total', 'config.zero_shipping_text', 'config.notes'), $sellerUid);
								$sellerShipData = $productWise ? $sellerShipping[$item_uid] : $sellerShipping;

								$ssConfig = new Registry($sellerShipData->config);

								$seller_ship_tbd   = $sellerShipData->tbd;
								$seller_ship_free  = $sellerShipData->free;
								$seller_ship_total = $sellerShipData->total;

								$zero_shipping_text = $ssConfig->get('zero_shipping_text');
								$ship_notes         = $ssConfig->get('notes');
								$indicator          = $ship_notes ? '<span class="red">*</span>' : ''
								?>
								<div class="price-row cart-sellerwise-shipping <?php echo $ship_tbd ? 'tbd' : '' ?>">
									<?php
									echo '<span class="cart-item-attr-label">';
										echo JText::sprintf('COM_SELLACIOUS_CART_ITEM_HEADING_SHIPPING_SELLER', $sellerName);
									echo '</span>';

									echo '<span class="cart-item-attr-value">';
										if ($seller_ship_free)
										{
											$shippingQuote = $zero_shipping_text ?: JText::_('COM_SELLACIOUS_ORDER_SHIPMENT_FREE');
											echo $shippingQuote . $indicator;
										}
										elseif ($seller_ship_tbd)
										{
											echo JText::_('COM_SELLACIOUS_ORDER_SHIPMENT_TBD') . $indicator;
										}
										else
										{
											echo $helper->currency->display($seller_ship_total, $g_currency, '') . $indicator;
										}
									echo '</span>';
									?>
								</div>
							<?php endif; ?>

							<?php if (round($item->getPrice('tax_amount'), 2) >= CURRENCY_PRECISION): ?>
								<div class="item-price price-row">
									<span  class="cart-item-attr-label"><?php echo JText::_('COM_SELLACIOUS_CART_ITEM_HEADING_TAX'); ?></span>
									<span class="ctech-text-danger cart-item-attr-value"><?php echo $helper->currency->display($item->getPrice('tax_amount'), $g_currency, ''); ?></span>
								</div>
							<?php endif; ?>

							<?php if (round($item->getPrice('discount_amount'), 2) >= CURRENCY_PRECISION): ?>
								<div class="price-row">
									<span class="cart-item-attr-label">
										<?php echo JText::_('COM_SELLACIOUS_CART_ITEM_HEADING_DISCOUNT'); ?>
									</span>
									<span class="ctech-text-success cart-item-attr-value">
										<?php echo $helper->currency->display($item->getPrice('discount_amount'), $g_currency, ''); ?> Off
									</span>
								</div>
							<?php endif; ?>

							<?php
							if (count($shoprules))
							{
								echo $this->subLayout('shoprules', array('shoprules' => $shoprules, 'quantity' => $item->getQuantity()));
							}
							?>

							<?php if ($ship_notes): ?>
								<div class="ctech-clearfix"></div>
								<div class="cart-notes"><span class="red">*</span><?php echo $ship_notes; ?></div>
							<?php endif; ?>
						</div>
						<span class="ctech-text-primary total-price ctech-d-block">
							<?php echo $helper->currency->display($item->getPrice('sub_total') + $ship_total, $g_currency, ''); ?> <a href="#" class="prices-dropdown-toggle"><i class="fa fa-info-circle"></i></a>
						</span>
					</div>

					<div class="shipment-form-data margin-top-10">
						<?php echo $item->renderShipping(); ?>
					</div>

					<?php
					if ($coqHtml = CheckoutQuestionsFormHelper::render('cart_summary', $cart, $item_uid, true)): ?>
						<div class="ctech-clearfix coq_wrapper">
							<div>
								<div class="coq_data" id="coq_data_<?php echo $item_uid; ?>"><?php echo $coqHtml; ?></div>
								<a href="#checkout-questions-<?php echo $item_uid;?>" role="button" data-toggle="ctech-modal"
								   class="btn-checkout-questions ctech-text-primary"><i class="fa fa-pencil-alt"></i></a>
							</div>
						</div><?php
						echo JHtml::_('ctechBootstrap.modal', 'checkout-questions-' . $item_uid, JText::_('COM_SELLACIOUS_PRODUCT_CHECKOUT_QUESTIONS_FORM_TITLE'), '', '', array('url' => JRoute::_('index.php?option=com_sellacious&view=product&p=' . $item_uid . '&layout=coq&tmpl=component')));
					endif; ?>

					<?php
					if (count($shipping_shoprules))
					{
						echo $this->subLayout('shipping_shoprules', array('shipping_shoprules' => $shipping_shoprules, 'quantity' => $item->getQuantity()));
					}
					?>
				</div>
			</div>
			<?php
		}
		?>
	</div>

	<?php echo $this->subLayout('prices', array('cart' => $cart, 'totals' => $totals)) ?>

	<?php if ($itemisedShip == SellaciousHelperShipping::SHIPPING_SELECTION_CART): ?>
		<?php $ship_notes = $cart->getShipping('config.notes');

		if ($ship_notes): ?>
			<div class="ctech-clearfix"></div>
			<div class="cart-notes"><span class="red">*</span><?php echo $ship_notes; ?></div>
		<?php endif;?>
	<?php endif;?>
</div>
