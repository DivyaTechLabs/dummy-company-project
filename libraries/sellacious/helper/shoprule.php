<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Shipping\ShippingQuote;
use Sellacious\Shoprule\ShopruleHandler;

/**
 * Sellacious helper.
 *
 * @since   1.0.0
 */
class SellaciousHelperShoprule extends SellaciousHelperBase
{
	const SUM_FOR_CART = 1;

	const SUM_FOR_ITEM = 2;

	const SUM_FOR_SHIPPING = 3;

	/**
	 * @var    ShopruleHandler[]
	 *
	 * @since   1.7.0
	 */
	protected $defaultHandlers = array();

	/**
	 * @var    ShopruleHandler[]
	 *
	 * @since   1.7.0
	 */
	protected $handlers = array();

	/**
	 * Get Shoprule types
	 *
	 * @return  string[]
	 *
	 * @since   1.0.0
	 */
	public function getTypes()
	{
		$types = array(
			'tax'      => JText::_('COM_SELLACIOUS_SHOPRULE_TYPE_TAX'),
			'discount' => JText::_('COM_SELLACIOUS_SHOPRULE_TYPE_DISCOUNT'),
		);

		return $types;
	}

	/**
	 * Get all active handlers from sellacious shop rule plugins
	 *
	 * @param   bool  $skipDefault  Whether to skip the default options and return only the API methods (from plugins)
	 *
	 * @return  ShopruleHandler[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function getHandlers($skipDefault = false)
	{
		if (!$this->defaultHandlers)
		{
			$this->defaultHandlers = array();

			$this->defaultHandlers['slabs.quantity'] = new ShopruleHandler('slabs.quantity', 'COM_SELLACIOUS_SHOPRULE_METHOD_QUANTITY_SLAB');
			$this->defaultHandlers['slabs.price']    = new ShopruleHandler('slabs.price', 'COM_SELLACIOUS_SHOPRULE_METHOD_PRICE_SLAB');
		}

		if (!$this->handlers)
		{
			$handlers   = array();
			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onCollectHandlers', array('com_sellacious.shoprule', &$handlers));

			foreach ($handlers as $name => $handler)
			{
				if ($handler instanceof ShopruleHandler)
				{
					$this->handlers[$handler->name] = $handler;
				}
				elseif (is_string($handler))
				{
					// B/C for the old plugins where only rates api were supported
					$this->handlers[$name] = new ShopruleHandler($name, $handler);
				}
			}

			$this->handlers = ArrayHelper::sortObjects($this->handlers, 'title');
		}

		return $skipDefault ? $this->handlers : array_merge($this->defaultHandlers, $this->handlers);
	}

	/**
	 * Get a list of all available shop rules
	 *
	 * @return  Registry[]
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function getRules()
	{
		$nullDate = JFactory::getDbo()->getNullDate();
		$nowDate  = JFactory::getDate()->format('Y-m-d');

		$rules   = array();
		$filters = array(
			'list.select'    => 'a.id, a.seller_uid, a.title, a.parent_id, a.level, a.type, a.method_name, a.sum_method, a.params, a.amount, a.apply_rule_on_price_display, a.apply_rule_on_list_price, a.apply_on_all_products',
			'list.where'     => array(
				'a.state = 1',
				'a.level > 0',
				'(a.publish_up   = ' . $this->db->q($nullDate) . ' OR a.publish_up   <= ' . $this->db->q($nowDate) . ')',
				'(a.publish_down = ' . $this->db->q($nullDate) . ' OR a.publish_down >= ' . $this->db->q($nowDate) . ')',
			),
			'list.order'     => 'a.lft ASC',
		);
		$items   = $this->loadObjectList($filters);

		if (is_array($items))
		{
			foreach ($items as $item)
			{
				$this->helper->translation->translateRecord($item, 'sellacious_shoprule');

				$item->params  = json_decode($item->params);
				$item->percent = substr($item->amount, -1) == '%';

				if ($item->percent)
				{
					$item->amount = rtrim($item->amount, '%');
				}

				$rules[] = new Registry($item);
			}
		}

		return $rules;
	}

	/**
	 * Apply shop rules to a given product. This modifies the price object that is passed to it to update sales_price.
	 * An array of rules will be returned with all rules applied subsequently in order and accordance with
	 * the respective attributes.
	 *
	 * @param   stdClass  &$item       Product item object for the selected product/variant containing all price values
	 *                                 ** This object will be modified to reflect tax, discount & sales_price changes.
	 * @param   bool      $use_cart    Whether this item is added to cart or from store only
	 * @param   bool      $check_sync  If rules are applied for synchronizing product/pricing cache for price display
	 *                                 ** For Calculation method : Individual Product
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function toProduct($item, $use_cart = false, $check_sync = false)
	{
		// Following keys are usually available in the $item object
		// id = price_id, ~product_id, variant_id, seller_uid~, margin_type, margin, cost_price,
		// list_price, calculated_price, ovr_price, product_price, variant_price, basic_price,
		// sales_price, is_fallback, client_catid

		$full_stack = array();
		$shoprules  = array();
		$rules      = $this->getRules();

		// Initialize and reset some values
		$nett_tax                 = 0.0;
		$nett_discount            = 0.0;
		$nett_list_price_tax      = 0.0;
		$nett_list_price_discount = 0.0;

		$s_currency = $this->helper->currency->forSeller($item->seller_uid, 'code_3');
		$g_currency = $this->helper->currency->getGlobal('code_3');

		$dispatcher = $this->helper->core->loadPlugins();
		$origin     = $this->helper->shipping->getShipOrigin($item->seller_uid);

		// Rules are sorted in ancestor order therefore we can trust that parents are always processed first.
		foreach ($rules as $rule)
		{
			$rule_id           = $rule->get('id');
			$parent_id         = $rule->get('parent_id');
			$method_name       = $rule->get('method_name');
			$slab_address_type = $rule->extract('params.geolocation')->get('address_type');

			if ($method_name != '*')
			{
				$handlers = $this->helper->shopRule->getHandlers();
				$handler  = ArrayHelper::getValue($handlers, $method_name);

				if ($handler instanceof ShopruleHandler)
				{
					if ($handler->name == 'slabs.quantity')
					{
						$slabValue = isset($item->quantity) ? $item->quantity : 1;
						$slab      = $this->matchSlab($rule_id, $slabValue, $origin, $slab_address_type);

						if ($slab)
						{
							$rule->set('percent', $slab->unit == '%');
							$rule->set('amount', $slab->price);
						}
						else
						{
							continue;
						}
					}
					elseif ($handler->name == 'slabs.price')
					{
						$slabValue = $item->basic_price;
						$slab      = $this->matchSlab($rule_id, $slabValue, $origin, $slab_address_type);

						if ($slab)
						{
							$rule->set('percent', $slab->unit == '%');
							$rule->set('amount', $slab->price);
						}
						else
						{
							continue;
						}
					}
				}
			}

			// Rule is in shop's currency, but other values are in seller's currency! Handle this
			if (!$rule->get('percent'))
			{
				$amount = $this->helper->currency->convert($rule->get('amount'), $g_currency, $s_currency, 5);
				$rule->set('amount', $amount);
			}

			if ($parent_id == 1)
			{
				// Todo: Tax on shipping should be considered here if useCart = true
				$base = $item->basic_price;
				$list = $item->list_price;
			}
			elseif (array_key_exists($parent_id, $full_stack))
			{
				$parent = ArrayHelper::getValue($full_stack, $parent_id);
				$base   = $parent->get('rule.output');
				$list   = $parent->get('rule.list_output');
			}
			else
			{
				$base = null;
				$list = null;
			}

			if (isset($base))
			{
				$rule->set('rule.inclusive', true);
				$rule->set('rule.input', $base);
				$rule->set('rule.change', 0);
				$rule->set('rule.output', $base);
				$rule->set('rule.list_input', $list);
				$rule->set('rule.list_change', 0);
				$rule->set('rule.list_output', $list);

				// We are setting cart shoprules in-effective here
				if ($rule->get('sum_method') == SellaciousHelperShoprule::SUM_FOR_ITEM)
				{
					try
					{
						$plugin_args = array('com_sellacious.shoprule.product', &$rule, $item, $use_cart);
						$responses   = $dispatcher->trigger('onValidateProductShoprule', $plugin_args);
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

							$value->inclusive   = $rule->get('rule.inclusive');
							$value->input       = $rule->get('rule.input');
							$value->change      = $rule->get('rule.change');
							$value->output      = $rule->get('rule.output');
							$value->list_input  = $rule->get('rule.list_input');
							$value->list_change = $rule->get('rule.list_change');
							$value->list_output = $rule->get('rule.list_output');

							$shoprules[] = $value;
						}
					}
				}

				$full_stack[$rule_id] = $rule;
			}
		}

		$dispatcher->trigger('onAfterProductShoprules', array('com_sellacious.cart', $item, &$shoprules));

		foreach ($shoprules as $shoprule)
		{
			if ($check_sync && $shoprule->sum_method == 2 && !$shoprule->apply_rule_on_price_display)
			{
				continue;
			}

			if ($shoprule->type == 'tax')
			{
				$nett_tax += $shoprule->change;

				if ($shoprule->apply_rule_on_list_price && $check_sync && $shoprule->sum_method == 2)
				{
					$nett_list_price_tax += $shoprule->list_change;
				}
			}
			elseif ($shoprule->type == 'discount')
			{
				$nett_discount -= $shoprule->change;

				if ($shoprule->apply_rule_on_list_price && $check_sync && $shoprule->sum_method == 2)
				{
					$nett_list_price_discount -= $shoprule->list_change;
				}
			}
		}

		$item->tax_amount       = $nett_tax;
		$item->discount_amount  = $nett_discount;
		$item->sales_price      = max(0, (float) $item->basic_price + $nett_tax - $nett_discount);
		$item->list_price_final = max(0, (float) $item->list_price + $nett_list_price_tax - $nett_list_price_discount);

		return $shoprules;
	}

	/**
	 * Apply shop rules to the given cart. This modifies the price object that is passed to it to update sales_price.
	 * An array of rules will be returned with all rules applied subsequently in order and accordance with
	 * the respective attributes.
	 *
	 * @param   Registry         $totals  Totals calculated from cart without including cart shop rules already.
	 *                                    ** This object will be modified to reflect tax, discount & sales_price changes.
	 * @param   Sellacious\Cart  $cart    The shopping cart object to be processed
	 *
	 * @return  stdClass[]
	 * @throws  Exception
	 * @see     SellaciousCart::getTotals()
	 *
	 * @since   1.0.0
	 */
	public function toCart($totals, $cart)
	{
		$full_stack = array();
		$values     = array();
		$rules      = $this->getRules();

		// Initialize and reset some values
		$nett_tax      = 0.0;
		$nett_discount = 0.0;

		$dispatcher = $this->helper->core->loadPlugins();
		$origin     = $this->helper->shipping->getShipOrigin();

		// Rules are sorted in ancestor order therefore we can trust that parent are always processed first.
		foreach ($rules as $rule)
		{
			$rule_id           = $rule->get('id');
			$parent_id         = $rule->get('parent_id');
			$method_name       = $rule->get('method_name');
			$slab_address_type = $rule->extract('params.geolocation')->get('address_type');

			if ($method_name != '*')
			{
				$handlers = $this->helper->shopRule->getHandlers();
				$handler  = ArrayHelper::getValue($handlers, $rule->get('method_name'));

				if ($handler instanceof ShopruleHandler)
				{
					if ($handler->name == 'slabs.quantity')
					{
						$slabValue = 0;
						$items     = $cart->getItems();

						foreach ($items as $item)
						{
							if ($rule->get('seller_uid') > 0 && $item->getProperty('seller_uid') != $rule->get('seller_uid'))
							{
								continue;
							}

							$slabValue += $item->getQuantity();
						}

						$slab = $this->matchSlab($rule_id, $slabValue, $origin, $slab_address_type);

						if ($slab)
						{
							$rule->set('percent', $slab->unit == '%');
							$rule->set('amount', $slab->price);
						}
						else
						{
							continue;
						}
					}
					elseif ($handler->name == 'slabs.price')
					{
						if ($rule->get('seller_uid') > 0)
						{
							$slabValue = 0;
							$items     = $cart->getItems();

							foreach ($items as $item)
							{
								if ($item->getProperty('seller_uid') == $rule->get('seller_uid'))
								{
									$slabValue += $item->getPrice()->sub_total;
								}
							}
						}
						else
						{
							$slabValue = $totals->get('cart.sub_total');
						}

						$slab = $this->matchSlab($rule_id, $slabValue, $origin, $slab_address_type);

						if ($slab)
						{
							$rule->set('percent', $slab->unit == '%');
							$rule->set('amount', $slab->price);
						}
						else
						{
							continue;
						}
					}
				}
			}

			if ($parent_id == 1)
			{
				if ($rule->get('seller_uid') > 0)
				{
					$base  = 0;
					$items = $cart->getItems();

					foreach ($items as $item)
					{
						if ($item->getProperty('seller_uid') == $rule->get('seller_uid'))
						{
							$base += $item->getPrice()->sub_total;
						}
					}
				}
				else
				{
					$base = $totals->get('items.sub_total');
				}

				$config = ConfigHelper::getInstance('com_sellacious');

				if ($config->get('tax_on_shipping'))
				{
					// NOTE: This also allows 'discounts' on shipping
					$base += $totals->get('cart.shipping');
				}
			}
			elseif (array_key_exists($parent_id, $full_stack))
			{
				$parent = ArrayHelper::getValue($full_stack, $parent_id);
				$base   = $parent->get('rule.output');
			}
			else
			{
				$base = null;
			}

			if (isset($base) && $base > 0)
			{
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
						$plugin_args = array('com_sellacious.shoprule.cart', &$rule, $cart);
						$responses   = $dispatcher->trigger('onValidateCartShoprule', $plugin_args);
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

							$values[] = $value;
						}
					}
				}

				$full_stack[$rule_id] = $rule;
			}
		}

		$dispatcher->trigger('onAfterCartShoprules', array('com_sellacious.cart', &$values));

		foreach ($values as $value)
		{
			if ($value->type == 'tax')
			{
				$nett_tax += $value->change;
			}
			elseif ($value->type == 'discount')
			{
				$nett_discount -= $value->change;
			}
		}

		$totals->set('cart.tax_amount', $nett_tax);
		$totals->set('cart.discount_amount', $nett_discount);
		$totals->set('cart.sub_total', max(0, $totals->get('cart.sub_total') + $nett_tax - $nett_discount));

		return $values;
	}

	/**
	 * Apply shoprules to Shipping
	 *
	 * @param   ShippingQuote  $shipping       The shipping object to be processed
	 * @param   int            $quantity       The total quantity of all items in shipping
	 * @param   float          $purchaseValue  The purchase value of all items in shipping
	 *
	 * @return  array
	 *
	 * @throws  \Exception
	 *
	 * @since   1.7.1
	 */
	public function toShipping($shipping, $quantity = 0, $purchaseValue = 0)
	{
		$full_stack = array();
		$values     = array();
		$rules      = $this->getRules();

		// Initialize and reset some values
		$nett_tax      = 0.0;
		$nett_discount = 0.0;

		$dispatcher = $this->helper->core->loadPlugins();
		$origin     = $this->helper->shipping->getShipOrigin();

		// Rules are sorted in ancestor order therefore we can trust that parents are always processed first.
		foreach ($rules as $rule)
		{
			$rule_id           = $rule->get('id');
			$parent_id         = $rule->get('parent_id');
			$method_name       = $rule->get('method_name');
			$slab_address_type = $rule->extract('params.geolocation')->get('address_type');

			if ($method_name != '*' && $quantity > 0 && $purchaseValue > 0)
			{
				$handlers = $this->helper->shopRule->getHandlers();
				$handler  = ArrayHelper::getValue($handlers, $rule->get('method_name'));

				if ($handler instanceof ShopruleHandler)
				{
					if ($handler->name == 'slabs.quantity')
					{
						$slab = $this->matchSlab($rule_id, $quantity, $origin, $slab_address_type);

						if ($slab)
						{
							$rule->set('percent', $slab->unit == '%');
							$rule->set('amount', $slab->price);
						}
						else
						{
							continue;
						}
					}
					elseif ($handler->name == 'slabs.price')
					{
						$slab = $this->matchSlab($rule_id, $purchaseValue, $origin, $slab_address_type);

						if ($slab)
						{
							$rule->set('percent', $slab->unit == '%');
							$rule->set('amount', $slab->price);
						}
						else
						{
							continue;
						}
					}
				}
			}

			if ($parent_id == 1)
			{
				$base = $shipping->total;
			}
			elseif (array_key_exists($parent_id, $full_stack))
			{
				$parent = ArrayHelper::getValue($full_stack, $parent_id);
				$base   = $parent->get('rule.output');
			}
			else
			{
				$base = null;
			}

			if (isset($base))
			{
				$rule->set('rule.inclusive', true);
				$rule->set('rule.input', $base);
				$rule->set('rule.change', 0);
				$rule->set('rule.output', $base);

				// We are setting cart shoprules in-effective here
				if ($rule->get('sum_method') == SellaciousHelperShoprule::SUM_FOR_SHIPPING)
				{
					try
					{
						$plugin_args = array('com_sellacious.shoprule.shipment', &$rule, $shipping);
						$responses   = $dispatcher->trigger('onValidateShipmentShoprule', $plugin_args);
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

							$values[] = $value;
						}
					}
				}

				$full_stack[$rule_id] = $rule;
			}
		}

		$dispatcher->trigger('onAfterShipmentShoprules', array('com_sellacious.cart', $shipping, &$values));

		foreach ($values as $value)
		{
			if ($value->type == 'tax')
			{
				$nett_tax += $value->change;
			}
			elseif ($value->type == 'discount')
			{
				$nett_discount -= $value->change;
			}
		}

		$shipping->tax_amount      = $nett_tax;
		$shipping->discount_amount = $nett_discount;
		$shipping->sub_total       = max(0, $shipping->total + $nett_tax - $nett_discount);

		return $values;
	}

	/**
	 * Handle the plugin responses and does the calculations as needed to modify the price
	 *
	 * @param   Registry  $rule  The shoprule object with all filters
	 *
	 * @return  bool
	 *
	 * @since   1.0.0
	 */
	protected function calculate($rule)
	{
		// Any plugin not able to decide should simply set it false. *NEVER* set it to true, leave as is instead.
		if ($rule->get('rule.inclusive'))
		{
			// Plugin may have changed these parameters; we must use updated values.
			$type        = $rule->get('type');
			$base        = $rule->get('rule.input');
			$amount      = $rule->get('amount');
			$change      = $rule->get('percent') ? abs($base * $amount) / 100 : abs($amount);
			$list        = $rule->get('rule.list_input');
			$list_change = $rule->get('percent') ? abs($list * $amount) / 100 : abs($amount);

			if ($type == 'tax')
			{
				$rule->set('rule.change', $change);
				$rule->set('rule.output', $base + $change);
				$rule->set('rule.list_change', $list_change);
				$rule->set('rule.list_output', $list + $list_change);
			}
			elseif ($type == 'discount')
			{
				$rule->set('rule.change', -$change);
				$rule->set('rule.list_change', -$list_change);

				// Do not set min=0 here, we should not push (-)ve to 0 at every step rather at final result only.
				$rule->set('rule.output', $base - $change);
				$rule->set('rule.list_output', $list - $list_change);
			}
		}

		return true;
	}

	/**
	 * Get the filter values for the products based on the selected discount
	 *
	 * @param   int  $discountId  Selected Discount id
	 *
	 * @return  array
	 *
	 * @since   1.6.0
	 *
	 * @deprecated   Update this to use pricing-type and mention where it is used. Otherwise this will be removed
	 */
	public function getDiscountFilter($discountId)
	{
		$shopRule = $this->helper->shopRule->loadObject(array('id' => $discountId));
		$params   = new Registry($shopRule->params);
		$where    = array();

		if ($params->get('product'))
		{
			$prIds = (array) $params->get('product.products');

			if ($prIds)
			{
				$where[] = 'a.product_id IN (' . implode(',', $prIds) . ')';
			}

			$mfrIds = (array) $params->get('product.manufacturer');

			if ($mfrIds)
			{
				$where[] = 'a.manufacturer_id IN (' . implode(',', $mfrIds) . ')';
			}

			$catIds = (array) $params->get('product.categories');

			if ($catIds)
			{
				$where[] = 'a.category_ids IN (' . implode(',', $catIds) . ')';
			}

			if ($params->get('amountfilter.min_amount') > CURRENCY_PRECISION)
			{
				$where[] = 'a.product_price >= ' . $params->get('amountfilter.min_amount');
			}

			if ($params->get('amountfilter.max_amount') > CURRENCY_PRECISION)
			{
				$where[] = 'a.product_price <= ' . $params->get('amountfilter.max_amount');
			}
		}

		return $where;
	}

	/**
	 * Remove any existing slabs from the database for the given shop rule
	 *
	 * @param   int  $ruleId  The rule id
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function clearSlabs($ruleId)
	{
		$query = $this->db->getQuery(true);
		$query->delete('#__sellacious_shoprule_slabs')->where('rule_id = ' . (int) $ruleId);

		$this->db->setQuery($query)->execute();

		return true;
	}


	/**
	 * Add a new slabs to the given shop rule
	 *
	 * @param   int       $ruleId  The rule id
	 * @param   stdClass  $slab    The slab object
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function addSlab($ruleId, $slab)
	{
		$slab->rule_id = $ruleId;

		return $this->db->insertObject('#__sellacious_shoprule_slabs', $slab);
	}

	/**
	 * Get a list of all slabs for the given shop rule
	 *
	 * @param   int  $ruleId  The rule id
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function getSlabs($ruleId)
	{
		$query = $this->db->getQuery(true);
		$query->select('*')->from('#__sellacious_shoprule_slabs')->where('rule_id = ' . (int) $ruleId);

		return (array) $this->db->setQuery($query)->loadObjectList();
	}

	/**
	 * Method to find a suitable slab for the given cart item(s) shop rule
	 *
	 * @param   int       $ruleId
	 * @param   int       $value
	 * @param   Registry  $origin
	 * @param   string    $address_type
	 *
	 * @return  stdClass|false
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function matchSlab($ruleId, $value, $origin = null, $address_type = 'billing')
	{
		$cart     = $this->helper->cart->getCart();
		$billTo   = $cart->getBillTo(true);
		$shipTo   = $cart->getShipTo(true);
		$billSlab = $this->matchSlabForAddress($ruleId, $value, $billTo, $origin);
		$shipSlab = $this->matchSlabForAddress($ruleId, $value, $shipTo, $origin);

		if (($address_type == 'both') && $shipSlab && $billSlab)
		{
			return $billSlab;
		}

		if (($address_type == 'billing') || ($address_type == 'any' && $billSlab))
		{
			return $billSlab;
		}

		if (($address_type == 'shipping') || ($address_type == 'any' && $shipSlab))
		{
			return $shipSlab;
		}

		return false;
	}

	/**
	 * Method to find a suitable slab for the given cart item(s) shop rule and address
	 *
	 * @param   int       $ruleId
	 * @param   int       $value
	 * @param   Registry  $address
	 * @param   Registry  $origin
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function matchSlabForAddress($ruleId, $value, $address, $origin = null)
	{
		$query = $this->db->getQuery(true);
		$query->select('a.*')->from($this->db->qn('#__sellacious_shoprule_slabs', 'a'))->where('rule_id = ' . (int) $ruleId);

		// If country filter set, it must match
		$country = $address->get('country');
		$country = !empty($country) ? $country : 0;
		$query->where('CASE WHEN a.country > 0 THEN a.country = ' . $this->db->q($country) . ' ELSE TRUE END');

		// If state filter set, it must match
		$state = $address->get('state_loc');
		$state = !empty($state) ? $state : 0;
		$query->where('CASE WHEN a.state > 0 THEN (a.country = 0 OR a.country = ' . $this->db->q($country) . ') AND a.state = ' . $this->db->q($state) . ' ELSE TRUE END');

		// If zip filter set, it must match;
		$zip = $address->get('zip') ?: 0;

		// Special zip code match condition for US postal codes
		$matchChars = $country > 0 ? $this->helper->location->getZipCharsToMatch($country) : 0;

		if ($matchChars > 0)
		{
			// Match characters to given length or exact match
			$zipCond = ' AND (a.zip = ' . $this->db->q($zip) . ' OR ' . $this->db->q(substr($zip, 0, (int) $matchChars - 1)) . ' = a.zip)';
		}
		else
		{
			$zipCond = ' AND (a.zip = ' . $this->db->q($zip) . ')';
		}

		$query->where('CASE WHEN a.zip <> "" THEN (a.country = 0 OR a.country = ' . $this->db->q($country) . ') AND (a.state = 0 OR a.state = ' . $this->db->q($state) . ')' . $zipCond . ' ELSE TRUE END');

		if (array_filter($origin->toArray()))
		{
			// If origin country is set, it must match
			$o_country = $origin->get('country');
			$o_country = !empty($o_country) ? $o_country : 0;
			$query->where('CASE WHEN a.origin_country > 0 THEN a.origin_country = ' . $this->db->q($o_country) . ' ELSE TRUE END');

			// If origin state is set, it must match
			$o_state = $origin->get('state');
			$o_state = !empty($o_state) ? $o_state : 0;
			$query->where('CASE WHEN a.origin_state > 0 THEN (a.origin_country = 0 OR a.origin_country = ' . $this->db->q($o_country) . ') AND a.origin_state = ' . $this->db->q($o_state) . ' ELSE TRUE END');

			// If origin zip is set, it must match
			$o_zip = $origin->get('zip');
			$o_zip = $this->helper->location->getIdByName($o_zip, 'zip', $o_state);
			$o_zip = !empty($o_zip) ? $o_zip : 0;
			$query->where('CASE WHEN a.origin_zip <> "" THEN (a.origin_country = 0 OR a.origin_country = ' . $this->db->q($o_country) . ') AND (a.origin_state = 0 OR a.origin_state = ' . $this->db->q($o_state) . ') AND a.origin_zip = ' . $this->db->q($o_zip) . ' ELSE TRUE END');
		}

		// Min is min limit
		$query->where('CASE WHEN a.min > 0 THEN ' . $value . ' >= a.min ELSE TRUE END');

		// Max is max limit
		$query->where('CASE WHEN a.max > 0 THEN ' . $value . ' <= a.max ELSE TRUE END');

		// Since rows with 0 in address fields are also selected, sorting by the address values will bring the rows with matching fields at the top of the list
		$query->order('a.zip DESC, a.origin_zip DESC, a.state DESC,  a.origin_state DESC, a.country DESC, a.origin_country DESC, a.min DESC, a.max DESC,  a.price ASC');

		$this->db->setQuery($query, 0, 1);

		$match = $this->db->loadObject();

		return $match;
	}
}
