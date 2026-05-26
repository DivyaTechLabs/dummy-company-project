<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Cart;
use Sellacious\Config\ConfigForm\Security as SecurityForm;
use Sellacious\Event\EventHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Form\CheckoutQuestionsFormHelper;
use Sellacious\Order\InvoiceHelper;
use Sellacious\Shipping\ShippingParam;
use Sellacious\Shipping\ShippingParamList;
use Sellacious\Shipping\ShippingQuote;
use Sellacious\TestMode\TestModeHelper;

/**
 * Sellacious cart helper.
 *
 * @since  1.0.0
 */
class SellaciousHelperCart extends SellaciousHelperBase
{
	/**
	 * Get login form for checkout
	 *
	 * @param   bool  $secure  Whether to retrieve a login form with captcha
	 *
	 * @return  JForm
	 *
	 * @since   2.4.0
	 */
	public function getLoginForm(bool $secure = true): JForm
	{
		$form = JForm::getInstance('com_sellacious.cart_login', 'cart_login');
		$user = $this->getCart()->getCheckoutUser();

		$form->bind(['email' => $user->email]);

		if ($secure)
		{
			// Check whether captcha needs to be displayed or not
			SecurityForm::processCaptchaField($form, 'cart_login', 'captcha', 'cart_login');
		}
		else
		{
			$form->removeField('captcha', 'cart_login');
		}

		return $form;
	}

	/**
	 * Get auto register form and check whether captcha needs to be displayed or not
	 *
	 * @return  JForm
	 *
	 * @since   2.4.0
	 */
	public function getRegisterForm()
	{
		$form = JForm::getInstance('com_sellacious.cart_register', 'cart_register');

		SecurityForm::processCaptchaField($form, 'cart_register', 'captcha', 'cart_register');

		return $form;
	}

	/**
	 * Return the sellacious cart object
	 *
	 * @param   int    $userId
	 * @param   array  $options  Configuration options for the cart instance
	 *
	 * @return  Sellacious\Cart
	 *
	 * @since   1.0.0
	 */
	public function getCart($userId = null, $options = array())
	{
		return Sellacious\Cart::getInstance($userId, $options);
	}

	/**
	 * Method to round off price total
	 *
	 * @param    float  $total  The total price
	 *
	 * @return   float|int
	 *
	 * @since    1.7.0
	 */
	public function getRoundedTotal($total)
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		$round_enabled = $config->get('round_grand_total', 0);
		$nearest       = $config->get('grand_total_rounding_number', 0.01);
		$direction     = $config->get('grand_total_rounding_direction', 1);

		if (!$round_enabled)
		{
			return $total;
		}

		if ($direction == 1)
		{
			$total = ceil($total / $nearest) * $nearest;
		}
		elseif ($direction == 2)
		{
			$total = floor($total / $nearest) * $nearest;
		}

		return $total;
	}

	/**
	 * Create order from the cart for given user
	 *
	 * @param   int  $user_id  The user for whom cart object to be processed.
	 *                         If unspecified the global instance is used.
	 *
	 * @return  int  The order id for the generated order.
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function makeOrder($user_id = null)
	{
		$cart = $this->getCart($user_id);

		$user    = $cart->getCheckoutUser();
		$user_id = $user->id;

		if (!$cart->count() || !$cart->validate() || ($user->guest && !$cart->getParam('guest_checkout')))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CART_INVALID_STATE_FOR_PLACE_ORDER'));
		}

		$config         = ConfigHelper::getInstance('com_sellacious');
		$items          = $cart->getItems();
		$itemisedShip   = $config->get('itemised_shipping', SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT);
		$packages       = array();
		$products       = array();
		$shippingParams = array();
		$cartOptions    = $cart->getOptions();

		$shippingInProduct = $cartOptions->get('product_select_shipping', 0);

		$status_change    = $config->get('order_status_change', 0);
		$seller_recursive = $status_change == 1;

		$isTestMode = TestModeHelper::isActive();

		foreach ($items as $index => $item)
		{
			$item_uid = $item->getUid();
			$product  = new stdClass;

			$categoriesLevels = $this->helper->product->getCategoriesLevels($item->getProperty('id'));
			$itemCondition    = $item->getProperty('item_condition');
			$listingType      = $itemCondition ?: $item->getProperty('listing_type');
			$listingType      = $this->helper->listingtype->getTitleById($listingType);

			$product->id                     = null;
			$product->order_id               = null;
			$product->item_uid               = $item_uid;
			$product->source_id              = $item->getSourceId();
			$product->transaction_id         = $item->getTransactionId();
			$product->cart_id                = $cart->getId();
			$product->quantity               = $item->getQuantity();
			$product->product_id             = $item->getProperty('id');
			$product->product_type           = $item->getProperty('type');
			$product->product_title          = $item->getProperty('title');
			$product->product_categories     = implode(';', $categoriesLevels);
			$product->product_listing_type   = $listingType;
			$product->local_sku              = $item->getProperty('local_sku');
			$product->marketplace_sku        = $item->getProperty('marketplace_sku');
			$product->manufacturer_sku       = $item->getProperty('manufacturer_sku');
			$product->manufacturer_id        = $item->getProperty('manufacturer_id');
			$product->manufacturer_title     = $item->getProperty('manufacturer');
			$product->features               = $item->getProperty('features');
			$product->specifications         = $item->getSpecifications();
			$product->variant_id             = $item->getProperty('variant_id');
			$product->variant_title          = $item->getProperty('variant_title');
			$product->variant_sku            = $item->getProperty('variant_sku');
			$product->seller_uid             = $item->getProperty('seller_uid');
			$product->seller_code            = $item->getProperty('seller_code');
			$product->seller_name            = $item->getProperty('seller_name');
			$product->seller_company         = $item->getProperty('seller_company');
			$product->seller_email           = $item->getProperty('seller_email');
			$product->seller_money_back      = $item->getProperty('money_back');
			$product->seller_flat_shipping   = $item->getProperty('flat_shipping');
			$product->seller_whats_in_box    = $item->getProperty('whats_in_box');
			$product->return_days            = $item->getProperty('return_days');
			$product->return_tnc             = $item->getProperty('return_tnc');
			$product->exchange_days          = $item->getProperty('exchange_days');
			$product->exchange_tnc           = $item->getProperty('exchange_tnc');
			$product->cost_price             = $item->getPrice('cost_price');
			$product->price_margin           = $item->getPrice('margin');
			$product->price_perc_margin      = $item->getPrice('margin_type');
			$product->list_price             = $item->getPrice('list_price');
			$product->calculated_price       = $item->getPrice('calculated_price');
			$product->override_price         = $item->getPrice('ovr_price');
			$product->product_price          = $item->getPrice('product_price');
			$product->sales_price            = $item->getPrice('sales_price');
			$product->variant_price          = $item->getPrice('variant_price');
			$product->basic_price            = $item->getPrice('basic_price');
			$product->discount_amount        = $item->getPrice('discount_amount');
			$product->tax_amount             = $item->getPrice('tax_amount');
			$product->sub_total              = $item->getPrice('sub_total');
			$product->subtotal_with_shipping = $item->getPrice('sub_total') + $item->getShipping('sub_total');
			$product->shipping_rule_id       = $item->getShipping('ruleId');
			$product->shipping_rule          = $item->getShipping('ruleTitle');
			$product->shipping_handler       = $item->getShipping('ruleHandler');
			$product->shipping_service       = $item->getShipping('serviceName');
			$product->shipping_service_code  = $item->getShipping('serviceCode');
			$product->shipping_free          = $item->getShipping('free');
			$product->shipping_amount        = $item->getShipping('total');
			$product->shipping_taxes         = $item->getShipping('tax_amount');
			$product->shipping_discounts     = $item->getShipping('discount_amount');
			$product->shipping_subtotal      = $item->getShipping('sub_total');
			$product->shipping_tbd           = $item->getShipping('tbd');
			$product->dimension              = $item->getDimension();

			// What is this 'rules'? Quotes snapshot?
			$product->shipping_rules       = $item->getShipping('rules');
			$product->shipping_shoprules   = $item->getShipping('shippingShopRules');
			$product->shipping_note        = $item->getShipping('note');
			$product->shoprules            = $item->getShoprules();

			if ($cart->getItemParam($item_uid, 'shippingformdata'))
			{
				$shippingParams[$item_uid] = $cart->getItemParam($item_uid, 'shippingformdata');
			}

			$cfg = $item->getShipping('config');
			$cfg = $cfg instanceof Registry ? $cfg->toObject() : new stdClass();

			// Custom quantity title
			$params = new Registry();
			$params->set('quantity_title', $item->getProperty('quantity_title'));
			$params->set('shipping_config', $cfg);

			// TEST mode params
			if ($isTestMode)
			{
				$params->set('test_mode', array('stock_handling' => $cart->getParam('test_mode.stock_handling', 1)));
			}

			$product->params = $params->toArray();

			// Product can be a package
			$products[$index] = $product;
			$packages[$index] = $item->getProperty('package_items');
		}

		// Todo: Client table record for the customer
		$user   = $cart->getCheckoutUser();
		$totals = $cart->getTotals();
		$billTo = $cart->getBillTo();
		$shipTo = $cart->getShipTo();
		$userId = $cart->getCheckoutUser()->get('id');
		$hash   = $cart->getHashCode();

		if (count($shippingParams) === 0)
		{
			$shippingParams = $cart->getParam('shippingformdata', array());
		}

		$shippingParams = json_encode($this->createShippingParams($shippingParams, $cart));

		$oNumber = $this->helper->order->genOrderNumber($userId, $hash);

		$order = new stdClass;

		$order->cart_hash                  = $cart->getHashCode();
		$order->order_number               = $oNumber;
		$order->customer_uid               = $user->get('id');
		$order->customer_name              = $user->get('name');
		$order->customer_email             = $user->get('email');
		$order->customer_reg_date          = $user->get('registerDate');
		$order->customer_ip                = $this->helper->location->getClientIP();
		$order->bt_name                    = $billTo->get('name');
		$order->bt_first_name              = $billTo->get('first_name');
		$order->bt_middle_name             = $billTo->get('middle_name');
		$order->bt_last_name               = $billTo->get('last_name');
		$order->bt_address                 = $billTo->get('address');
		$order->bt_landmark                = $billTo->get('landmark');
		$order->bt_district                = $billTo->get('district_title');
		$order->bt_state                   = $billTo->get('state_title');
		$order->bt_state_id                = $billTo->get('state_loc');
		$order->bt_city                    = $billTo->get('city');
		$order->bt_zip                     = $billTo->get('zip');
		$order->bt_country                 = $billTo->get('country_title');
		$order->bt_country_id              = $billTo->get('country');
		$order->bt_mobile                  = $billTo->get('mobile');
		$order->bt_company                 = $billTo->get('company');
		$order->bt_po_box                  = $billTo->get('po_box');
		$order->bt_province                = $billTo->get('province');
		$order->bt_street                  = $billTo->get('street');
		$order->bt_locality                = $billTo->get('locality');
		$order->bt_settlement              = $billTo->get('settlement');
		$order->bt_municipality            = $billTo->get('municipality');
		$order->bt_federal_entity          = $billTo->get('federal_entity');
		$order->bt_residential             = $billTo->get('residential');
		$order->st_name                    = $shipTo->get('name');
		$order->st_first_name              = $shipTo->get('first_name');
		$order->st_middle_name             = $shipTo->get('middle_name');
		$order->st_last_name               = $shipTo->get('last_name');
		$order->st_address                 = $shipTo->get('address');
		$order->st_landmark                = $shipTo->get('landmark');
		$order->st_district                = $shipTo->get('district_title');
		$order->st_state                   = $shipTo->get('state_title');
		$order->st_state_id                = $shipTo->get('state_loc');
		$order->st_city                    = $shipTo->get('city');
		$order->st_zip                     = $shipTo->get('zip');
		$order->st_country                 = $shipTo->get('country_title');
		$order->st_country_id              = $shipTo->get('country');
		$order->st_mobile                  = $shipTo->get('mobile');
		$order->st_company                 = $shipTo->get('company');
		$order->st_po_box                  = $shipTo->get('po_box');
		$order->st_province                = $shipTo->get('province');
		$order->st_street                  = $shipTo->get('street');
		$order->st_locality                = $shipTo->get('locality');
		$order->st_settlement              = $shipTo->get('settlement');
		$order->st_municipality            = $shipTo->get('municipality');
		$order->st_federal_entity          = $shipTo->get('federal_entity');
		$order->st_residential             = $shipTo->get('residential');
		$order->bt_same_st                 = $cart->get('billing') == $cart->get('shipping');
		$order->currency                   = $cart->getCurrency();
		$order->product_total              = $totals->get('items.basic');
		$order->product_taxes              = $totals->get('items.tax_amount');
		$order->product_discounts          = $totals->get('items.discount_amount');
		$order->product_subtotal           = $totals->get('items.sub_total');
		$order->product_shipping           = $totals->get('shipping');
		$order->product_shipping_taxes     = $totals->get('shipping_tax_amount');
		$order->product_shipping_discounts = $totals->get('shipping_discount_amount');
		$order->product_shipping_subtotal  = $totals->get('shipping_subtotal');
		$order->product_ship_tbd           = $totals->get('ship_tbd');
		$order->cart_total                 = $totals->get('cart_total');
		$order->cart_taxes                 = $totals->get('cart.tax_amount');
		$order->cart_discounts             = $totals->get('cart.discount_amount');
		$order->grand_total                = $totals->get('grand_total');
		$order->shipping_rule_id           = $cart->getShipping('ruleId');
		$order->shipping_rule              = $cart->getShipping('ruleTitle');
		$order->shipping_handler           = $cart->getShipping('ruleHandler');
		$order->shipping_service           = $cart->getShipping('serviceName');
		$order->shipping_service_code      = $cart->getShipping('serviceCode');
		$order->shoprules                  = $cart->getShoprules();
		$order->shipping_shoprules         = $totals->get('shipping_shoprules');
		$order->shipping_params            = $shippingParams;
		$order->checkout_forms             = json_encode($cart->getParam('checkoutformdata'));
		$order->order_status               = '';
		$order->seller_shipping_rules      = $cart->getSellerShipping(array('ruleId', 'ruleTitle', 'ruleHandler', 'serviceName', 'serviceCode', 'sellerName', 'total', 'config'));
		$order->test_mode                  = (int) $isTestMode;

		if ($shippingInProduct)
		{
			$sellerShipping = $cart->getSellerShipping(array('ruleId', 'total'));
			$ruleIds        = array();

			if (!empty($sellerShipping))
			{
				foreach ($sellerShipping as $sellerUid => $rules)
				{
					foreach ($rules as $rule)
					{
						$ruleIds[$sellerUid]['rule_ids'][] = $rule->ruleId;
						$ruleIds[$sellerUid]['total']      = isset($ruleIds[$sellerUid]['total']) ? $ruleIds[$sellerUid]['total'] + $rule->total : $rule->total;
					}
				}
			}

			$order->seller_shipping_rule_ids          = $ruleIds;
			$order->params['product_select_shipping'] = 1;
		}
		else
		{
			$order->seller_shipping_rule_ids = $cart->getSellerShipping('ruleId');
		}

		$order->params['rma_approval']        = $config->get('rma_approval', 'admin_seller');
		$order->params['cancellation_refund'] = $config->get('cancellation_refund', 'request');
		$order->params['allow_cancellation']  = $config->get('purchase_cancellation', 1);

		// TEST mode params
		if ($isTestMode)
		{
			$order->params['test_mode'] = array('stock_handling' => $cart->getParam('test_mode.stock_handling', 1));
		}

		if ($itemisedShip == SellaciousHelperShipping::SHIPPING_SELECTION_CART)
		{
			$order->params['shipping_config'] = (object) $cart->getShipping('config');
		}

		// Save rounding off difference if applicable
		if (abs($totals->get('grand_total_rounding_diff')) > CURRENCY_PRECISION)
		{
			// Float precision fix for avoiding a lot of decimal digits when saving params in json
			ini_set("precision", 14);
			ini_set("serialize_precision", -1);

			$order->params['grand_total_rounding_diff'] = $totals->get('grand_total_rounding_diff');
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onBeforePlaceOrder', array('com_sellacious.cart', &$order, &$products, $cart));

		$orderTable = $this->getTable('Order');
		$orderTable->save((array) $order);
		$order->id  = $orderTable->get('id');

		// Just in case
		if (!$order->id)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CART_CREATE_ORDER_FAILED'));
		}

		$this->saveOrderShipRates($order->id, $cart);

		$oShift = (int) $config->get('order_number_shift', 0);
		$oPad   = (int) $config->get('order_number_pad', 4);
		$oPad   = max($oPad, 1);

		$value  = str_replace('{OID}', str_pad($order->id + $oShift, $oPad, '0', STR_PAD_LEFT), $oNumber);

		$orderTable->set('order_number', $value);
		$orderTable->store();

		$dispatcher->trigger('onContentAfterSave', array('com_sellacious.order', $orderTable, true));

		if ($errors = $dispatcher->getErrors())
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CART_CREATE_ORDER_FAILED') . ':<br/>' . implode('<br>', $errors));
		}

		// Save cart items
		foreach ($products as $index => $product)
		{
			$table = $this->getTable('OrderItem');

			$product->order_id = $order->id;
			$table->bind((array) $product);
			$table->check();
			$table->store();

			$product->id = $table->get('id');

			// Save package items
			if ($pkg_items = $packages[$index])
			{
				foreach ($pkg_items as $pkg_item)
				{
					$pkgTable = $this->getTable('OrderPackageItem');
					$pkg_item = ArrayHelper::fromObject($pkg_item);

					foreach (array_keys($pkg_item) as $prop)
					{
						if (!property_exists($pkgTable, $prop))
						{
							unset($pkg_item[$prop]);
						}
					}

					unset($pkg_item['id']);

					$pkg_item['order_id']      = $order->id;
					$pkg_item['order_item_id'] = $table->get('id');

					$pkgTable->bind($pkg_item);
					$pkgTable->check();
					$pkgTable->store();
				}
			}
		}

		// Trigger after order items are also saved. This is added so that anything additional can be stored related to order.
		// We can't use onAfterPlaceOrder trigger because it will be used to send notifications which require shortcodes to have values first.
		EventHelper::trigger('onContentAfterSave', ['context' => 'com_sellacious.order.items', 'table' => $orderTable, 'isNew' => true]);

		CheckoutQuestionsFormHelper::saveFormInOrder('order', $cart, $order->id);

		$dispatcher->trigger('onAfterPlaceOrder', array('com_sellacious.cart', $order, $products, $cart));

		// Save coupon details
		if ($cart->get('coupon.code'))
		{
			$coupon = $cart->getCoupon();

			$this->setCouponUsed($coupon->toObject(), $totals->get('coupon_discount'), $order->id, $user_id);
		}

		$this->saveOrderAsFile($order->id, $cart);

		if ($seller_recursive)
		{
			$this->helper->order->setStatusForSellers('order', 'order_placed', $order->id, true, JText::_('COM_SELLACIOUS_STATUS_TYPE_ORDER_PLACED'));
		}
		else
		{
			$this->helper->order->setStatusByType('order', 'order_placed', $order->id, '', true, true, JText::_('COM_SELLACIOUS_STATUS_TYPE_ORDER_PLACED'));
		}

		InvoiceHelper::save($order->id);

		return $order->id;
	}

	/**
	 * Method to build and return the Jform instance of the checkout form for front-end
	 *
	 * @param   bool    $loadData  Whether to bind the data to the form
	 * @param   string  $context  The context on which the checkout form will be displayed
	 * @param   string  $uid      Product code (if the checkoutform is itemised)
	 *
	 * @return  JForm
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.4
	 */
	public function getCheckoutForm($loadData = false, $context = 'checkout_questions', $uid = null)
	{
		// If checkout is disabled (Catalog mode), no need to get a form
		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('disable_checkout'))
		{
			return null;
		}

		$xml  = '<form> </form>';
		$name = 'com_sellacious.cart.checkoutform';
		$name = $context ? $name . '.' . $context : $name;
		$name = $uid ? $name . '.' . $uid : $name;
		$form = JForm::getInstance($name, $xml, array('control' => 'jform'));

		JFormHelper::addFieldPath(JPATH_SELLACIOUS . '/components/com_sellacious/models/fields');
		JFormHelper::addRulePath(JPATH_SELLACIOUS . '/components/com_sellacious/models/rules');

		CheckoutQuestionsFormHelper::prepareCheckOutForm($context, $form, $uid);

		if (!$form)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CART_CHECKOUT_CHECKOUTFORM_BUILD_FAILURE'));
		}

		$cart = $this->getCart();
		$data = (object) $cart->getParam('checkoutform', array());

		$dispatcher = $this->helper->core->loadPlugins();

		$dispatcher->trigger('onContentPrepareForm', array($form, $data));

		if ($errors = $dispatcher->getErrors())
		{
			throw new Exception(implode('<br/>', $errors));
		}

		$fields = $form->getXml()->xpath('//field[@name]');

		if (count($fields) == 0)
		{
			return null;
		}

		CheckoutQuestionsFormHelper::prepareCheckoutFormData($context, $form, $data, $cart, $uid);

		$dispatcher->trigger('onContentPrepareData', array('com_sellacious.cart.checkoutform', $data));

		if ($errors = $dispatcher->getErrors())
		{
			throw new Exception(implode('<br/>', $errors));
		}

		if ($loadData)
		{
			$form->bind($data);
		}

		return $form;
	}

	/**
	 * Method to prepare Checkoutform data for rendering
	 *
	 * @param   array  $data  Raw data
	 *
	 * @return  array
	 *
	 * @since   1.4.4
	 */
	public function buildCheckoutformData($data)
	{
		// The source $data is array[field_id => value] + array[plugin_key => value]
		$formData = ArrayHelper::getValue($data, 'checkoutform', array(), 'array');
		$values   = $this->buildFormData($formData);

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onRenderFormValues', array('com_sellacious.cart.checkoutform', new Registry($data), &$values));

		return $values;
	}

	/**
	 * Method to prepare Shipment form data for rendering
	 *
	 * @param   array  $formData  Raw data
	 *
	 * @return  array
	 *
	 * @since   1.4.4
	 */
	public function buildShipmentFormData($formData)
	{
		$values = $this->buildFormData($formData);

		// Todo: Plugins yet not taken care of in this context
		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onRenderFormValues', array('com_sellacious.cart.shipmentform', new Registry($formData), &$values));

		return $values;
	}

	/**
	 * Save cart object to JSON encoded file so that we can investigate or use the stored details
	 *
	 * @param   int   $order_id
	 * @param   Cart  $cart
	 *
	 * @return  bool
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function saveOrderAsFile($order_id, $cart)
	{
		$hash  = $cart->getHashCode();
		$user  = $cart->getCheckoutUser();
		$items = $cart->getItems();

		$registry = new Registry;
		$registry->set('hash', $hash);
		$registry->set('currency', $cart->getCurrency());
		$registry->set('user', json_decode(json_encode($user->getProperties(false))));
		$registry->set('bill_to', $cart->getBillTo());
		$registry->set('ship_to', $cart->getShipTo());
		$registry->set('items', json_decode(json_encode($items)));
		$registry->set('totals', $cart->getTotals());

		if ($cart->get('coupon.code'))
		{
			$registry->set('coupon', $cart->getCoupon());
		}

		$path     = JPATH_SITE . '/images/com_sellacious/orders';
		$filename = sprintf('%s-%s-%s.order', $order_id, $user->id, $hash);

		if (!is_dir($path))
		{
			@mkdir($path, 0755, true);
		}

		if (!is_writable($path))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_ORDER_FILE_NOT_WRITABLE'));
		}

		return file_put_contents($path . '/' . $filename, $registry->toString());
	}

	/**
	 * Set the coupon usage in the order table
	 *
	 * @param   stdClass  $coupon    The coupon object
	 * @param   float     $amount    The Coupon amount
	 * @param   int       $order_id  The Order id
	 * @param   int       $user_id   The customer's user id
	 *
	 * @return  bool
	 *
	 * @since   1.3.0
	 */
	private function setCouponUsed($coupon, $amount, $order_id, $user_id)
	{
		$me     = $this->getCart()->getCheckoutUser();
		$now    = JFactory::getDate()->toSql();
		$query  = $this->db->getQuery(true);
		$values = array($coupon->id, $order_id, $user_id, $coupon->title, $coupon->coupon_code, $amount, 1, $now, $me->id);

		$query->insert($this->db->qn('#__sellacious_coupon_usage'))
			->columns('coupon_id, order_id, user_id, coupon_title, code, amount, state, created, created_by')
			->values(implode(', ', (array) $this->db->q($values)));

		return (bool) $this->db->setQuery($query)->execute();
	}

	/**
	 * Get the shipping rule forms for shipping selection
	 *
	 * @return  array
	 *
	 * @since   1.4.3
	 */
	public function getShippingForms()
	{
		$cart           = $this->getCart();
		$config         = ConfigHelper::getInstance('com_sellacious');
		$itemisedShip   = $config->get('itemised_shipping', SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT);
		$selectShipping = $config->get('product_select_shipping', true);
		$forms          = array();

		if ($itemisedShip == SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT)
		{
			$items = $cart->getItems();

			foreach ($items as $item)
			{
				$uid    = $item->getUid();
				$quotes = $item->getShipQuotes() ?: array();
				$cQid   = $item->getShipQuoteId();

				foreach ($quotes as $quote)
				{
					$shippingform = null;

					if ($cQid == $quote->id)
					{
						$shippingform = $cart->getItemParam($uid, 'shippingform');
					}

					$form = $this->helper->shippingRule->getForm($quote->ruleId, 'cart[' . $uid . '][' . $quote->id . ']', $quote->service, $shippingform, $uid);
					$xml  = $form ? $form->getXml() : null;

					// Only add this form if it has at least one field.
					if ($xml instanceof SimpleXMLElement && count($xml->xpath('//field')))
					{
						$form->bind($shippingform);

						$forms[$uid][$quote->id] = $form;
					}
				}
			}
		}
		elseif ($itemisedShip == SellaciousHelperShipping::SHIPPING_SELECTION_SELLER)
		{
			$sellers      = $cart->getSellers();
			$sellerQuotes = (array) $cart->getSellerShipQuotes() ?: array();

			foreach ($sellers as $sellerUid => $seller)
			{
				if (isset($sellerQuotes['seller___' . $sellerUid]))
				{
					$quotes = (array) $sellerQuotes['seller___' . $sellerUid];

					if ($selectShipping)
					{
						foreach ($quotes as $itemUid => $quoteItems)
						{
							$cQid = $cart->getSellerShipQuoteId($sellerUid, $itemUid);

							foreach ($quoteItems as $quote)
							{
								if (!is_object($quote))
								{
									// Don't want to entertain flat shipping quotes
									continue;
								}

								if (isset($forms[$sellerUid][$itemUid][$quote->id]))
								{
									continue;
								}

								$shippingform = null;

								if ($cQid == $quote->id)
								{
									$shippingform = $cart->getParam('shippingform.' . $sellerUid . '.' . $itemUid);
								}

								$form = $this->helper->shippingRule->getForm($quote->ruleId, 'cart[' . $sellerUid . '][' . $itemUid . '][' . $quote->id . ']', $quote->service, $shippingform, $itemUid);
								$xml  = $form ? $form->getXml() : null;

								// Only add this form if it has at least one field.
								if ($xml instanceof SimpleXMLElement && count($xml->xpath('//field')))
								{
									$form->bind($shippingform);

									$forms[$sellerUid][$itemUid][$quote->id] = $form;
								}
							}
						}
					}
					else
					{
						$cQid = $cart->getSellerShipQuoteId($sellerUid);

						foreach ($quotes as $quote)
						{
							if (isset($forms[$sellerUid][$quote->id]))
							{
								continue;
							}

							$shippingform = null;

							if ($cQid == $quote->id)
							{
								$shippingform = $cart->getParam('shippingform.' . $sellerUid);
							}

							$form = $this->helper->shippingRule->getForm($quote->ruleId, 'cart[' . $sellerUid . '][' . $quote->id . ']', $quote->service, $shippingform);
							$xml  = $form ? $form->getXml() : null;

							// Only add this form if it has at least one field.
							if ($xml instanceof SimpleXMLElement && count($xml->xpath('//field')))
							{
								$form->bind($shippingform);

								$forms[$sellerUid][$quote->id] = $form;
							}
						}
					}
				}
			}
		}
		elseif ($itemisedShip == SellaciousHelperShipping::SHIPPING_SELECTION_CART)
		{
			$quotes = $cart->getShipQuotes() ?: array();
			$cQid   = $cart->getShipQuoteId();

			foreach ($quotes as $quote)
			{
				$shippingform = null;

				if ($cQid == $quote->id)
				{
					$shippingform = $cart->getParam('shippingform', array());
				}

				$form = $this->helper->shippingRule->getForm($quote->ruleId, 'cart[' . $quote->id . ']', $quote->service, $shippingform);
				$xml  = $form ? $form->getXml() : null;

				// Only add this form if it has at least one field.
				if ($xml instanceof SimpleXMLElement && count($xml->xpath('//field')))
				{
					$form->bind($shippingform);

					$forms[$quote->id] = $form;
				}
			}
		}

		return $forms;
	}

	/**
	 * Form fields id ~ value associative array to prepare rendered data per field
	 *
	 * @param   array  $formData
	 *
	 * @return  array
	 *
	 * @since   1.4.4
	 *
	 * @deprecated   Use field helper method directly
	 */
	protected function buildFormData($formData)
	{
		return $this->helper->field->buildData($formData);
	}

	/**
	 * Convert rendered data from buildFormData function to array data
	 *
	 * @param   array  $values
	 *
	 * @return  array
	 *
	 * @since   1.6.0
	 */
	public function convertFormData($values)
	{
		$formData = array();

		foreach ($values as $key => $value)
		{
			if(is_object($value))
			{
				$fieldId = $value->field_id ? : 0;
				$formValue = $value->value;

				$formData[$fieldId] = $formValue;
			}
		}

		return $formData;
	}

	/**
	 * Save the shipping amounts for each batch of cart/seller/item as applicable
	 * so that we can transfer correct shipping cost to correct beneficiary.
	 *
	 * @param   int   $orderId
	 * @param   Cart  $cart
	 *
	 * @return  void
	 *
	 * @throws  \Exception
	 *
	 * @since   1.5.2
	 */
	protected function saveOrderShipRates($orderId, $cart)
	{
		$records = array();
		$config  = ConfigHelper::getInstance('com_sellacious');

		$shippedBy      = $config->get('shipped_by');
		$itemised       = $config->get('itemised_shipping');
		$selectShipping = $config->get('product_select_shipping', 0);

		// If itemised: credit per item directly to whoever concerned
		if ($itemised == SellaciousHelperShipping::SHIPPING_SELECTION_PRODUCT)
		{
			$items = $cart->getItems();

			foreach ($items as $index => $sellerShip)
			{
				// Shall we process Internal items only?
				$iShip = $sellerShip->getShipping();

				if ($iShip->total >= CURRENCY_PRECISION)
				{
					$sellerUid = $sellerShip->getProperty('seller_uid');

					// Flat shipping
					if ($sellerShip->getShipQuoteId() == null)
					{
						$sellerUid = $shippedBy == 'seller' ? $sellerUid : 0;
					}
					else
					{
						$sellerUid = $iShip->creditAmountTo == 'rule_owner' ? $iShip->ruleOwner : ($iShip->creditAmountTo == 'shop' ? 0 : $sellerUid);
					}

					$records[] = (object) array(
						'order_id'     => $orderId,
						'seller_uid'   => $sellerUid,
						'item_uid'     => $sellerShip->getProperty('code'),
						'rule_id'      => $iShip->ruleId,
						'rule_title'   => $iShip->ruleTitle,
						'rule_handler' => $iShip->ruleHandler,
						'amount'       => $iShip->total,
						'tbd'          => $iShip->tbd,
					);
				}
			}
		}
		// Seller-wise shipping
		elseif ($itemised == SellaciousHelperShipping::SHIPPING_SELECTION_SELLER)
		{
			$sShip = $cart->getSellerShipping();

			if ($selectShipping)
			{
				foreach ($sShip as $sellerUid => $itemQuotes)
				{
					/** @var ShippingQuote $sellerShip */
					foreach ($itemQuotes as $uid => $sellerShip)
					{
						if ($sellerShip->total >= CURRENCY_PRECISION)
						{
							$creditTo = $sellerShip->sellerUid;

							// Flat shipping
							if (!$sellerShip->ruleId)
							{
								$creditTo = $shippedBy == 'seller' ? $creditTo : 0;
							}
							else
							{
								$creditTo = $sellerShip->creditAmountTo == 'rule_owner' ? $sellerShip->ruleOwner : ($sellerShip->creditAmountTo == 'shop' ? 0 : $creditTo);
							}

							$records[]  = (object)array(
								'order_id'     => $orderId,
								'seller_uid'   => $creditTo,
								'item_uid'     => $uid,
								'rule_id'      => $sellerShip->ruleId,
								'rule_title'   => $sellerShip->ruleTitle,
								'rule_handler' => $sellerShip->ruleHandler,
								'amount'       => $sellerShip->total,
								'tbd'          => $sellerShip->tbd,
							);
						}
					}
				}
			}
			else
			{
				foreach ($sShip as $sQuote => $sellerShip)
				{
					if ($sellerShip->total >= CURRENCY_PRECISION)
					{
						$creditTo = $sellerShip->sellerUid;

						// Flat shipping
						if (!$sellerShip->ruleId)
						{
							$creditTo = $shippedBy == 'seller' ? $creditTo : 0;
						}
						else
						{
							$creditTo = $sellerShip->creditAmountTo == 'rule_owner' ? $sellerShip->ruleOwner : ($sellerShip->creditAmountTo == 'shop' ? 0 : $creditTo);
						}

						$records[]  = (object)array(
							'order_id'     => $orderId,
							'seller_uid'   => $creditTo,
							'item_uid'     => 0,
							'rule_id'      => $sellerShip->ruleId,
							'rule_title'   => $sellerShip->ruleTitle,
							'rule_handler' => $sellerShip->ruleHandler,
							'amount'       => $sellerShip->total,
							'tbd'          => $sellerShip->tbd,
						);
					}
				}
			}
		}
		// Cart-wise shipping, Flat shipping (null): Use Collated Groups
		elseif ($cart->getShipQuoteId() === null)
		{
			// shipped by Shop: Credit the shop directly
			if ($shippedBy == 'shop')
			{
				$cShip = $cart->getShipping();

				if ($cShip->total >= CURRENCY_PRECISION)
				{
					$records[] = (object) array(
						'order_id'     => $orderId,
						'seller_uid'   => 0,
						'item_uid'     => 0,
						'rule_id'      => $cShip->ruleId,
						'rule_title'   => $cShip->ruleTitle,
						'rule_handler' => $cShip->ruleHandler,
						'amount'       => $cShip->total,
						'tbd'          => $cShip->tbd,
					);
				}
			}
			else
			{
				// shipped by seller
				$quoteList = (object)$cart->getParam('shipping_quotes.flat_collate');
				$quoteList = ArrayHelper::fromObject($quoteList);

				foreach ($quoteList as $sUid => $quotes)
				{
					foreach ($quotes as $pid => $quote)
					{
						if (isset($quote['total']) && round($quote['total'], 2) >= CURRENCY_PRECISION)
						{
							$sUid      = $quote['creditAmountTo'] == 'rule_owner' ? $quote['ruleOwner'] : ($quote['creditAmountTo'] == 'shop' ? 0 : $sUid);
							$records[] = (object)array(
								'order_id'     => $orderId,
								'seller_uid'   => $sUid,
								'item_uid'     => $pid,
								'rule_id'      => $quote['ruleId'],
								'rule_title'   => $quote['ruleTitle'],
								'rule_handler' => $quote['ruleHandler'],
								'amount'       => $quote['total'],
								'tbd'          => $quote['tbd'],
							);
						}
					}
				}
			}
		}
		// Cart-wise shipping, Rule based shipping: Use Collated Groups
		else
		{
			$quoteId      = $cart->getShipQuoteId();
			$quoteCollate = $cart->getParam('shipping_quotes.collate');

			$collate   = new Registry($quoteCollate);
			$quoteList = $collate->get($quoteId);
			$quoteList = ArrayHelper::fromObject($quoteList);

			foreach ($quoteList as $sUid => $quotes)
			{
				foreach ($quotes as $pid => $quote)
				{
					if (isset($quote['total']) && round($quote['total'], 2) >= CURRENCY_PRECISION)
					{
						$sUid      = $quote['creditAmountTo'] == 'rule_owner' ? $quote['ruleOwner'] : ($quote['creditAmountTo'] == 'shop' ? 0 : $sUid);
						$records[] = (object) array(
							'order_id'     => $orderId,
							'seller_uid'   => $sUid,
							'item_uid'     => $pid,
							'rule_id'      => $quote['ruleId'],
							'rule_title'   => $quote['ruleTitle'],
							'rule_handler' => $quote['ruleHandler'],
							'amount'       => $quote['total'],
							'tbd'          => $quote['tbd'],
						);
					}
				}
			}
		}

		foreach ($records as $record)
		{
			$this->db->insertObject('#__sellacious_order_shiprates', $record, 'id');
		}
	}

	/**
	 * Create shipping params for the cart.
	 *
	 * @param   mixed            $params  Shipping param fields
	 * @param   Sellacious\Cart  $cart    Cart Object
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function createShippingParams($params, $cart)
	{
		$shippingParamList = new ShippingParamList;
		$userId            = $cart->getCheckoutUser()->id;

		foreach ($params as $key => $fields)
		{
			if (isset($fields->field_id))
			{
				$shippingParam = new ShippingParam($fields, $userId, array_keys($cart->getItems()));
				$shippingParamList->addParam($shippingParam);
			}
			elseif ($this->helper->product->parseCode($key, $product, $variant, $seller))
			{
				foreach ($fields as $field)
				{
					$shippingParam = new ShippingParam($field, $userId, [$key]);

					if (strpos($key, '_'))
					{
						list($sellerUid, $itemUid) = explode('_', $key);
						$shippingParam = new ShippingParam($field, $userId, [$itemUid], [$sellerUid]);
					}

					$shippingParamList->addParam($shippingParam);
				}
			}
			elseif ($this->helper->seller->is($key))
			{
				foreach ($fields as $field)
				{
					$shippingParam = new ShippingParam($field, $userId, [], [$key]);
					$shippingParamList->addParam($shippingParam);
				}
			}
		}

		return $shippingParamList->toArray();
	}
}
