<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Order;

// no direct access.
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JFactory;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Order\Shipping\AbstractShipping;
use Sellacious\Order\Shipping\ItemShipping;
use Sellacious\Order\Shipping\OrderShipping;
use Sellacious\Order\Shipping\SellerShipping;
use Sellacious\Shipping\ShippingHandler;
use Sellacious\Shoprule\ShopruleHandler;
use SellaciousHelper;
use SellaciousHelperShoprule;
use stdClass;

/**
 * Sellacious Order Object.
 *
 * @since   2.4.0
 */
class Order
{
	/**
	 * @var  JDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 * @var  SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * @var  Registry
	 *
	 * @since   2.4.0
	 */
	protected $order;

	/**
	 * @var  array
	 *
	 * @since   2.4.0
	 */
	protected $ignoreUids = array();

	/**
	 * @var  Registry
	 *
	 * @since   2.4.0
	 */
	public $itemTotal;

	/**
	 * @var  Registry
	 *
	 * @since   2.4.0
	 */
	public $cartTotal;

	/**
	 * @var  OrderShipping
	 *
	 * @since   2.4.0
	 */
	public $orderShipping;

	/**
	 * Order constructor.
	 *
	 * @param   int    $orderId         Id of the order
	 * @param   array  $ignoreItemUids  Order items to ignore for eg. when applying rules
	 *
	 * @since   2.4.0
	 */
	public function __construct($orderId, $ignoreItemUids = array())
	{
		$this->dbo        = JFactory::getDbo();
		$this->ignoreUids = $ignoreItemUids;

		try
		{
			$this->helper = SellaciousHelper::getInstance();
		}
		catch (Exception $e)
		{
		}

		$this->setupOrder($orderId);
	}

	/**
	 * Method to apply shop rule on order
	 *
	 * @param   stdClass  $rule
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function applyShopRule($rule)
	{
		$rule = new Registry($rule);

		$value       = null;
		$rule_id     = $rule->get('id');
		$method_name = $rule->get('method_name');

		$origin = $this->helper->shipping->getShipOrigin();

		if ($method_name != '*')
		{
			$handlers = $this->helper->shopRule->getHandlers();
			$handler  = ArrayHelper::getValue($handlers, $rule->get('method_name'));

			if ($handler instanceof ShopruleHandler)
			{
				if ($handler->name == 'slabs.quantity')
				{
					$slabValue = 0;
					$items     = $this->order->get('items');

					foreach ($items as $item)
					{
						if ($rule->get('seller_uid') > 0 && $item->seller_uid != $rule->get('seller_uid'))
						{
							continue;
						}

						$slabValue += $item->quantity;
					}

					$slab = $this->matchSlab($rule_id, $slabValue, $origin);

					if ($slab)
					{
						$rule->set('percent', $slab->unit == '%');
						$rule->set('amount', $slab->price);
					}
				}
				elseif ($handler->name == 'slabs.price')
				{
					if ($rule->get('seller_uid') > 0)
					{
						$slabValue = 0;
						$items     = $this->order->get('items');

						foreach ($items as $item)
						{
							if ($item->seller_uid == $rule->get('seller_uid'))
							{
								$slabValue += $item->sub_total;
							}
						}
					}
					else
					{
						$slabValue = $this->order->get('product_subtotal');
					}

					$slab = $this->matchSlab($rule_id, $slabValue, $origin);

					if ($slab)
					{
						$rule->set('percent', $slab->unit == '%');
						$rule->set('amount', $slab->price);
					}
				}
			}
		}

		if ($rule->get('seller_uid') > 0)
		{
			$base  = 0;
			$items = $this->order->get('items');

			foreach ($items as $item)
			{
				if ($item->seller_uid == $rule->get('seller_uid'))
				{
					$base += $item->sub_total;
				}
			}
		}
		else
		{
			$base = $this->order->get('product_subtotal');
		}

		$rule->set('rule.inclusive', true);
		$rule->set('rule.input', $base);
		$rule->set('rule.change', 0);
		$rule->set('rule.output', $base);

		// We are setting product shoprules in-effective here
		if ($rule->get('sum_method') == SellaciousHelperShoprule::SUM_FOR_CART)
		{
			try
			{
				$dispatcher  = $this->helper->core->loadPlugins('sellaciousrules');
				$plugin_args = array('com_sellacious.shoprule.order', &$rule, $this->order);
				$responses   = $dispatcher->trigger('onValidateOrderShoprule', $plugin_args);
			}
			catch (Exception $e)
			{
				// Currently, rules (may) get applied on exception. Should we handle this exception?
				$responses = array();
			}

			// Plugin shall return false value to prevent a rule from being applied.
			if (!in_array(false, $responses, true))
			{
				if ($this->calculate($rule))
				{
					// Simplify object. But keep rule->XXX reference to be used later
					$value = $rule->toObject();

					$value->inclusive = $rule->get('rule.inclusive');
					$value->input     = $rule->get('rule.input');
					$value->change    = $rule->get('rule.change');
					$value->output    = $rule->get('rule.output');
				}
			}
		}

		return $value;
	}

	/**
	 * Method to apply coupon on order
	 *
	 * @param   stdClass  $coupon
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function applyCoupon(stdClass $coupon)
	{
		$o_items = $this->order->get('items');
		$items   = array();

		// Verify seller
		if ($coupon->seller_uid > 0)
		{
			foreach ($o_items as $item)
			{
				if ($item->seller_uid == $coupon->seller_uid)
				{
					$items[] = $item;
				}
			}
		}
		else
		{
			$items = array_values($o_items);
		}

		if (count($items) == 0)
		{
			return null;
		}

		// Convert coupon currency to order currency if it is a seller specific rule
		$coupon->discount_percent = substr($coupon->discount_amount, -1) == '%';
		$coupon->discount_amount  = rtrim($coupon->discount_amount, '%');

		if ($coupon->seller_uid > 0)
		{
			$s_currency = $this->helper->currency->forSeller($coupon->seller_uid, 'code_3');
			$c_currency = $this->order->get('currency');

			if (!$coupon->discount_percent)
			{
				$coupon->discount_amount = $this->helper->currency->convert($coupon->discount_amount, $s_currency, $c_currency, 5);
			}

			$coupon->min_purchase       = $this->helper->currency->convert($coupon->min_purchase, $s_currency, $c_currency, 5);
			$coupon->max_discount       = $this->helper->currency->convert($coupon->max_discount, $s_currency, $c_currency, 5);
			$coupon->max_discount_total = $this->helper->currency->convert($coupon->max_discount_total, $s_currency, $c_currency, 5);
		}

		// Verify overall usage limit
		$redeemed = $this->helper->coupon->getRedemption($coupon->coupon_id);
		$redeemed = $redeemed - $coupon->amount;

		if ($coupon->max_discount_total > 0 && $redeemed >= $coupon->max_discount_total)
		{
			return null;
		}

		// Call plugins to validate further
		$dispatcher = $this->helper->core->loadPlugins('sellaciousrules');
		$params     = new Registry($coupon->params);

		$coupon->params = $params->toObject();
		$coupon         = new Registry($coupon);

		// Plugins may manipulate the items list and/or the coupon attributes as needed
		$responses = $dispatcher->trigger('onValidateOrderCoupon', array('com_sellacious.order.coupon', $this->order, &$items, &$coupon));

		// Plugins collectively removed all items saying ineligible from test queue, or at least one of them returned false
		if (in_array(false, $responses, true) || count($items) == 0)
		{
			return null;
		}

		$base = array();

		foreach ($items as $item)
		{
			$base[] = $item->basic_price * $item->quantity;
		}

		$base = array_sum($base);

		if ($base < $coupon->get('min_purchase'))
		{
			return null;
		}

		// Calculate discountable value
		$rate     = $coupon->get('discount_amount');
		$discount = $coupon->get('discount_percent') ? $base * $rate / 100 : $rate;

		if (($limit = $coupon->get('max_discount')) >= CURRENCY_PRECISION)
		{
			$discount = round(min(abs($discount), abs($limit)), 2);
		}

		// Is that really a discount :P
		if ($discount < CURRENCY_PRECISION)
		{
			return null;
		}

		$coupon->set('value', $discount);

		return $coupon->toObject();
	}

	/**
	 * Handle the plugin responses and does the calculations as needed to modify the price
	 *
	 * @param   Registry  $rule  The shoprule object with all filters
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	protected function calculate($rule)
	{
		// Any plugin not able to decide should simply set it false. *NEVER* set it to true, leave as is instead.
		if ($rule->get('rule.inclusive'))
		{
			// Plugin may have changed these parameters; we must use updated values.
			$type   = $rule->get('type');
			$base   = $rule->get('rule.input');
			$amount = $rule->get('amount');
			$change = $rule->get('percent') ? abs($base * $amount) / 100 : abs($amount);

			if ($type == 'tax')
			{
				$rule->set('rule.change', $change);
				$rule->set('rule.output', $base + $change);
			}
			elseif ($type == 'discount')
			{
				$rule->set('rule.change', -$change);

				// Do not set min=0 here, we should not push (-)ve to 0 at every step rather at final result only.
				$rule->set('rule.output', $base - $change);
			}
		}

		return true;
	}

	/**
	 * Method to setup order object
	 *
	 * @param   int  $orderId
	 *
	 * @since   2.4.0
	 */
	protected function setupOrder($orderId)
	{
		static $orders = array();

		if (isset($orders[$orderId]))
		{
			$this->order = $orders[$orderId];
			return;
		}

		$order       = $this->helper->order->getItem((int) $orderId);
		$this->order = new Registry($order);

		$where      = $this->ignoreUids ? array('a.item_uid NOT IN (' . implode(',', $this->dbo->q($this->ignoreUids)) . ')') : array();
		$orderItems = $this->helper->order->getOrderItems($orderId, null, $where);

		$this->order->set('items', $orderItems);

		if ($this->ignoreUids)
		{
			$productSubTotal = 0;

			foreach ($orderItems as $orderItem)
			{
				$productSubTotal += $orderItem->basic_price + $orderItem->tax_amount - $orderItem->discount_amount;
			}

			$this->order->set('product_subtotal', $productSubTotal);
		}

		$this->setupShipping();
	}

	/**
	 * Method to setup shipping object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setupShipping()
	{
		$sellerShippingRules = ArrayHelper::fromObject($this->order->get('seller_shipping_rules'), false);

		if (strlen($this->order->get('shipping_rule')))
		{
			$this->orderShipping = $this->buildCartwiseShipping();
		}
		elseif (count($sellerShippingRules) > 0)
		{
			$this->orderShipping = $this->buildSellerwiseShipping();
		}
		else
		{
			$this->orderShipping = $this->buildItemwiseShipping();
		}
	}

	/**
	 * Method to build the cartwise shipping object
	 *
	 * @return  OrderShipping
	 *
	 * @since   2.4.0
	 */
	public function buildCartwiseShipping()
	{
		$address       = $this->helper->order->getOrderAddress($this->order);
		$address       = new Registry($address);
		$orderShipping = new OrderShipping($this->order->get('id'), null, $this->order->get('shipping_rule_id'));
		$orderShipping->recalculate($address);

		return $orderShipping;
	}

	/**
	 * Method to build the sellerwise shipping object
	 *
	 * @return  OrderShipping
	 *
	 * @since   2.4.0
	 */
	public function buildSellerwiseShipping()
	{
		$orderShipping         = new OrderShipping($this->order->get('id'), null, null);
		$params                = new Registry($this->order->get('params'));
		$productSelectShipping = $params->get('product_select_shipping', '0');
		$address               = $this->helper->order->getOrderAddress($this->order);
		$address               = new Registry($address);
		$sellerShippingRules   = $this->order->get('seller_shipping_rules');

		foreach ($sellerShippingRules as $sellerUid => $shippingRule)
		{
			if ($productSelectShipping == 1)
			{
				$sellerShipping = new SellerShipping($this->order->get('id'), $sellerUid, null);
				$shippingRules = ArrayHelper::fromObject($shippingRule, false);

				foreach ($shippingRules as $itemUid => $itemRule)
				{
					if (in_array($itemUid, $this->ignoreUids))
					{
						continue;
					}

					$itemShipping = new ItemShipping($this->order->get('id'), $itemUid, $itemRule->ruleId);
					$itemShipping->recalculate($address);

					$sellerShipping->addChild($itemShipping);
				}

				$orderShipping->addChild($sellerShipping);
			}
			else
			{
				$sellerShipping = new SellerShipping($this->order->get('id'), $sellerUid, $shippingRule->ruleId);
				$sellerShipping->recalculate($address);

				$orderShipping->addChild($sellerShipping);
			}
		}

		return $orderShipping;
	}

	/**
	 * Method to build the cartwise shipping object
	 *
	 * @return  OrderShipping
	 *
	 * @since   2.4.0
	 */
	public function buildItemwiseShipping()
	{
		$orderShipping = new OrderShipping($this->order->get('id'), null, null);
		$address       = $this->helper->order->getOrderAddress($this->order);
		$address       = new Registry($address);

		foreach ($this->order->get('items') as $item)
		{
			$itemShipping = new ItemShipping($this->order->get('id'), $item->item_uid, $item->shipping_rule_id);
			$itemShipping->recalculate($address);

			$orderShipping->addChild($itemShipping);
		}

		return $orderShipping;
	}

	/**
	 * Method to get shipping object
	 *
	 * @return  OrderShipping
	 *
	 * @since   2.4.0
	 */
	public function getShipping()
	{
		return $this->orderShipping;
	}

	/**
	 * Method to find a suitable slab for the given order item(s) shop rule
	 *
	 * @param   int       $ruleId
	 * @param   int       $value
	 * @param   Registry  $origin
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function matchSlab($ruleId, $value, $origin = null)
	{
		$address = $this->helper->order->getOrderAddress($this->order);
		$address = new Registry($address);

		return $this->helper->shopRule->matchSlabForAddress($ruleId, $value, $address, $origin);
	}

	/**
	 * Method to setup the item and cart wise prices
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setupPrices()
	{
		$this->itemTotal = new Registry;
		$this->itemTotal->set('basic', 0);
		$this->itemTotal->set('tax_amount', 0);
		$this->itemTotal->set('discount_amount', 0);
		$this->itemTotal->set('sub_total', 0);

		$oItems = $this->order->get('items');

		foreach ($oItems as $oItem)
		{
			$quantity       = $oItem->quantity;
			$basic          = $this->itemTotal->get('basic', 0) + ($quantity * $oItem->basic_price);
			$taxAmount      = $this->itemTotal->get('tax_amount', 0) + ($quantity * $oItem->tax_amount);
			$discountAmount = $this->itemTotal->get('discount_amount', 0) + ($quantity * $oItem->discount_amount);

			$this->itemTotal->set('basic', $basic);
			$this->itemTotal->set('tax_amount', $taxAmount);
			$this->itemTotal->set('discount_amount', $discountAmount);
		}

		$subtotal = $this->itemTotal->get('sub_total', 0) + max(0, $basic + $taxAmount - $discountAmount);
		$this->itemTotal->set('sub_total', $subtotal);

		$this->cartTotal = new Registry;
		$this->cartTotal->set('basic', $this->itemTotal->get('sub_total'));
		$this->cartTotal->set('tax_amount', 0);
		$this->cartTotal->set('discount_amount', 0);
		$this->cartTotal->set('sub_total', 0);
	}

	/**
	 * Method to recalculate the shoprules
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function recalculateShopRules()
	{
		$shoprules      = $this->order->get('shoprules');
		$shopruleValues = array();
		$sellers        = $this->helper->order->getSellers($this->order->get('id'), null, 'seller_uid');

		foreach ($shoprules as $shoprule)
		{
			if ($shoprule->seller_uid > 0)
			{
				if (!isset($sellers[$shoprule->seller_uid]))
				{
					continue;
				}
			}

			$value = $this->applyShopRule($shoprule);

			if ($value->type === 'tax')
			{
				$this->cartTotal->set('tax_amount', $this->cartTotal->get('tax_amount', 0) + $value->change);
			}
			elseif ($value->type === 'discount')
			{
				$this->cartTotal->set('discount_amount', $this->cartTotal->get('discount_amount', 0) - $value->change);
			}

			$shopruleValues[] = $value;
		}

		$subtotal = $this->itemTotal->get('sub_total', 0) + $this->cartTotal->get('tax_amount', 0) - $this->cartTotal->get('discount_amount', 0);

		$this->cartTotal->set('sub_total', $subtotal);

		return $shopruleValues;
	}
}
