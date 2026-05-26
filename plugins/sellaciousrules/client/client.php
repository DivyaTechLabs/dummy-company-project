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
use Sellacious\Cart;
use Sellacious\Cart\Item;
use Sellacious\Shipping\ShippingQuote;

class plgSellaciousRulesClient extends SellaciousPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  3.1
	 */
	protected $autoloadLanguage = true;

	/**
	 * Adds additional fields to the sellacious rules editing form
	 *
	 * @param   JForm  $form  The form to be altered.
	 * @param   mixed  $data  The associated data for the form.
	 *
	 * @return  boolean
	 *
	 * @since   1.2.0
	 */
	public function onContentPrepareForm($form, $data)
	{
		if (!$form instanceof JForm)
		{
			$this->_subject->setError('JERROR_NOT_A_FORM');

			return false;
		}

		$name     = $form->getName();
		$registry = new Registry($data);

		// Check we are manipulating a valid form.
		if ($name == 'com_sellacious.shoprule' || $name == 'com_sellacious.coupon' || $name == 'com_sellacious.shippingrule')
		{
			$form->loadFile(__DIR__ . '/forms/client.xml', false);

			if ($registry->get('params.client.guest_setting', 0) == 2)
			{
				$form->setFieldAttribute('categories', 'readonly', true, 'params.client');
			}
		}
		elseif ($name == 'com_sellacious.paymentmethod')
		{
			$form->loadFile(__DIR__ . '/forms/paymentmethod.xml', false);
		}
		elseif ($name == 'com_sellacious.config')
		{
			// Inject plugin configuration into config form
			$form->loadFile(__DIR__ . '/' . $this->_name . '.xml', false, '//config');
		}

		return true;
	}

	/**
	 * Adds additional data to the sellacious form data
	 *
	 * @param   string  $context  The context identifier
	 * @param   array   $data     The associated data for the form.
	 *
	 * @return  bool
	 *
	 * @since   1.2.0
	 */
	public function onContentPrepareData($context, $data)
	{
		$plugin = sprintf("plg_%s_%s", $this->_type, $this->_name);

		if (is_object($data) && empty($data->$plugin))
		{
			if ($context == 'com_sellacious.config')
			{
				$data->$plugin = $this->params->toArray();
			}
		}

		return true;
	}

	/**
	 * Validates given shoprule against this filter
	 * Plugins are passed a reference to the shoprule registry object. They are free to manipulate it in any way.
	 *
	 * If a plugin cannot determine with the available data, the rules shall not be applied but shall be listed as
	 * possibility. This is identified as: $rule->set('rule.inclusive', false);
	 * Any plugin encountering similar state should simply make it false. It show however NEVER set this to true.
	 *
	 * If the decision was made based on internal logic already, then the plugin shall report whether to skip the
	 * rule or apply. This is identified by the return value of the plugin.
	 * Any plugin encountering similar state should simply return boolean true OR false.
	 *
	 * @param   string    $context   The context identifier: 'com_sellacious.shoprule.product'
	 * @param   Registry  $rule      Registry object for the shoprule to test against
	 * @param   stdClass  $item      The product item with Price data for the variant in question
	 * @param   bool      $use_cart  Whether to use cart attributes or ignore them
	 *
	 * @return  bool
	 *
	 * @since   1.2.0
	 */
	public function onValidateProductShoprule($context, Registry $rule, $item, $use_cart = null)
	{
		if ($context == 'com_sellacious.shoprule.product' && !empty($item->product_id))
		{
			$filter = $rule->extract('params.client');
			$me     = JFactory::getUser();

			if ($filter)
			{
				$guestSetting = $filter->get('guest_setting', 0);
				$categories   = (array) $filter->get('categories');

				if ($guestSetting == 2 && !$me->guest)
				{
					return false;
				}
				else
				{
					if ($me->guest)
					{
						return $guestSetting == 1 ? false: true;
					}

					if (count($categories))
					{
						$cid = $this->getClientCategory();

						if (!$cid)
						{
							$rule->set('rule.inclusive', false);
						}
						elseif (!in_array($cid, $categories))
						{
							return false;
						}
					}
				}
			}
		}

		return true;
	}

	/**
	 * Validates given shipment shoprule against this filter
	 * Plugins are passed a reference to the shoprule registry object. They are free to manipulate it in any way.
	 *
	 * If a plugin cannot determine with the available data, the rules shall not be applied but shall be listed as
	 * possibility. This is identified as: $rule->set('rule.inclusive', false);
	 * Any plugin encountering similar state should simply make it false. It show however NEVER set this to true.
	 *
	 * If the decision was made based on internal logic already, then the plugin shall report whether to skip the
	 * rule or apply. This is identified by the return value of the plugin.
	 * Any plugin encountering similar state should simply return boolean true OR false.
	 *
	 * @param   string         $context   The context identifier: 'com_sellacious.shoprule.product'
	 * @param   Registry       $rule      Registry object for the shoprule to test against
	 * @param   ShippingQuote  $shipment  The shipment object in question
	 *
	 * @return  bool
	 *
	 * @since   1.7.1
	 */
	public function onValidateShipmentShoprule($context, Registry $rule, $shipment)
	{
		if ($context == 'com_sellacious.shoprule.shipment' && !empty($shipment))
		{
			$filter = $rule->extract('params.client');

			if ($filter)
			{
				$categories = (array) $filter->get('categories');

				if (count($categories))
				{
					$cid = $this->getClientCategory();

					if (!$cid)
					{
						$rule->set('rule.inclusive', false);
					}
					elseif (!in_array($cid, $categories))
					{
						return false;
					}
				}
			}
		}

		return true;
	}

	/**
	 * Validates given shippingrule against this filter
	 *
	 * If the decision was made based on internal logic already, then the plugin shall report whether to skip the
	 * rule or apply. This is identified by the return value of the plugin.
	 * Any plugin encountering similar state should simply return boolean true OR false.
	 *
	 * @param   string    $context   The context identifier: 'com_sellacious.shippingrule.product'
	 * @param   Registry  $rule      Registry object for the shippingrule to test against
	 * @param   stdClass  $item      The product item with Price data for the variant in question
	 * @param   bool      $use_cart  Whether to use cart attributes or ignore them
	 *
	 * @return  bool
	 *
	 * @since   1.2.0
	 */
	public function onValidateProductShippingrule($context, Registry $rule, $item, $use_cart = null)
	{
		if ($context != 'com_sellacious.shippingrule.product' || empty($item->product_id))
		{
			return true;
		}

		$filter = $rule->extract('params.client');

		return $this->checkFilter($filter);
	}

	/**
	 * Validates given coupon against this filter.
	 * Plugins are passed a reference to the coupon and cart item objects. They are free to to the manipulation in any way.
	 *
	 * Plugin responses: true = apply
	 * If any of the plugins says FALSE - we'd not apply that coupon at all.
	 *
	 * @param   string    $context  The context identifier: 'com_sellacious.coupon'
	 * @param   Cart      $cart     The cart object
	 * @param   Item[]    $items    The cart items that are so far considered eligible, if this plugin determines
	 *                              that this item is not eligible this will remove it from the array
	 * @param   Registry  $coupon   The coupon object
	 *
	 * @return  bool
	 *
	 * @since   1.2.0
	 */
	public function onValidateCoupon($context, Cart $cart, &$items, &$coupon)
	{
		if ($context != 'com_sellacious.coupon')
		{
			return true;
		}

		$filter = $coupon->extract('params.client');

		return $this->checkFilter($filter);
	}

	/**
	 * Validates given coupon against this filter.
	 * Plugins are passed a reference to the coupon and order objects. They are free to to the manipulation in any way.
	 *
	 * Plugin responses: true = apply
	 * If any of the plugins says FALSE - we'd not apply that coupon at all.
	 *
	 * @param   string      $context  The context identifier: 'com_sellacious.order.coupon'
	 * @param   Registry    $order    The order object
	 * @param   stdClass[]  $items    The cart items that are so far considered eligible, if this plugin determines
	 *                                that this item is not eligible this will remove it from the array
	 * @param   Registry    $coupon     The coupon object
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function onValidateOrderCoupon($context, $order, &$items, &$coupon)
	{
		if ($context != 'com_sellacious.order.coupon')
		{
			return true;
		}

		$filter = $coupon->extract('params.client');

		return $this->checkFilter($filter, $order->get('customer_uid'));
	}

	/**
	 * Validates given shoprule against this filter.
	 * Plugins are passed a reference to the shoprule registry object. They are free to manipulate it in any way.
	 *
	 * Plugin responses: true = apply
	 * If any of the plugins says FALSE - we'd exclude that rule entirely.
	 * In all other case plugins should update the 'rule.inclusive' value to false = not decidable
	 *
	 * @param   string    $context  The context identifier: 'com_sellacious.shoprule.cart'
	 * @param   Registry  $rule     Registry object for the shoprule to test against
	 * @param   Cart      $cart     The cart object
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function onValidateCartShoprule($context, Registry $rule, Cart $cart)
	{
		if ($context != 'com_sellacious.shoprule.cart')
		{
			return true;
		}

		$filter = $rule->extract('params.client');

		return $this->checkFilter($filter);
	}

	/**
	 * Validates given shoprule against this filter.
	 * Plugins are passed a reference to the shoprule registry object. They are free to manipulate it in any way.
	 *
	 * Plugin responses: true = apply
	 * If any of the plugins says FALSE - we'd exclude that rule entirely.
	 * In all other case plugins should update the 'rule.inclusive' value to false = not decidable
	 *
	 * @param   string    $context  The context identifier: 'com_sellacious.shoprule.order'
	 * @param   Registry  $rule     Registry object for the shoprule to test against
	 * @param   Registry  $order    Registry object for order
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function onValidateOrderShoprule($context, Registry $rule, Registry $order)
	{
		if ($context != 'com_sellacious.shoprule.order')
		{
			return true;
		}

		$filter = $rule->extract('params.client');

		return $this->checkFilter($filter, $order->get('customer_uid'));
	}

	/**
	 * Validates given shippingrule against this filter.
	 *
	 * Plugin responses: true = apply
	 * If any of the plugins says FALSE - we'd exclude that rule entirely.
	 *
	 * @param   string    $context  The context identifier: 'com_sellacious.shoprule.cart'
	 * @param   Registry  $rule     Registry object for the shoprule to test against
	 * @param   Cart      $cart     The cart object
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function onValidateCartShippingrule($context, Registry $rule, Cart $cart)
	{
		if ($context != 'com_sellacious.shippingrule.cart')
		{
			return true;
		}

		$filter = $rule->extract('params.client');

		return $this->checkFilter($filter);
	}

	/**
	 * Validates given payment method against this filter.
	 * Plugins are passed a reference to the payment method registry object. They are free to manipulate it in any way.
	 *
	 * Plugin responses: true = apply
	 * If any of the plugins says FALSE - we'd exclude that method entirely.
	 * In all other case plugins should update the 'method.inclusive' value to false = not decidable
	 *
	 * @param   string    $context  The context identifier: 'com_sellacious.paymentmethod.cart' OR 'com_sellacious.paymentmethod.addfund'
	 * @param   Registry  $method   Registry object for the payment method to test against
	 * @param   int       $orderId  The order id/transaction id etc, whatever is relevant for the said context
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.0
	 */
	public function onBeforeLoadPaymentMethod($context, Registry $method, $orderId = 0)
	{
		if ($context == 'com_sellacious.paymentmethod.cart' && $orderId <= 0)
		{
			$helper = SellaciousHelper::getInstance();

			$cart       = $helper->cart->getCart();
			$users      = $method->get('params.client.users', '');
			$categories = $method->get('params.client.categories', []);

			if ($users)
			{
				$users = array_map('intval', explode(',', $users));

				if (!in_array($cart->getUser()->id, $users))
				{
					return false;
				}
			}

			if ($categories)
			{
				$cid = $this->getClientCategory($cart->getUser()->id);

				if (!$cid || !in_array($cid, $categories))
				{
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Validate against this filter rule
	 *
	 * @param   Registry  $filter  The filter criteria as selected for the current rule
	 * @param   int       $userId  The user to check for
	 *
	 * @return  bool
	 *
	 * @since   1.2.0
	 */
	protected function checkFilter($filter, $userId = null)
	{
		if (!$filter)
		{
			return true;
		}

		$me           = JFactory::getUser($userId);
		$guestSetting = $filter->get('guest_setting', 0);
		$categories   = (array) $filter->get('categories');

		if ($guestSetting == 2)
		{
			return ($me->guest > 0);
		}

		if ($guestSetting == 1 && $me->guest)
		{
			return false;
		}

		if (count($categories))
		{
			$cid = $this->getClientCategory($userId);

			if (!$cid || !in_array($cid, $categories))
			{
				return false;
			}
		}

		return true;
	}

	/**
	 * Get the client category id assigned to the current/selected user. Fallback to default category if not assigned.
	 *
	 * @param   int  $userId  The user to check for
	 *
	 * @return  int
	 *
	 * @since   1.5.0
	 */
	protected function getClientCategory($userId = null)
	{
		// May be we should take (optionally) user id from cart if $use_cart is true.
		$userId = $userId ?: JFactory::getUser()->id;
		$helper = SellaciousHelper::getInstance();
		$cid    = $helper->client->loadResult(array('list.select' => 'category_id', 'user_id' => $userId));

		if (!$cid)
		{
			$category = $helper->category->getDefault('client', 'a.id');
			$cid      = $category ? $category->id : 0;
		}

		return $cid;
	}
}
