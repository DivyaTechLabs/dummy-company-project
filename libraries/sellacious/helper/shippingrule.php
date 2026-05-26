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
use Joomla\CMS\Form\Form;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Cart;
use Sellacious\Cart\Item;
use Sellacious\Config\ConfigHelper;
use Sellacious\Shipping\ShippingHandler;
use Sellacious\Shipping\ShippingQuote;
use Sellacious\UOM\UnitCompat;
use Sellacious\UOM\UnitHelper;
use PhpUnitConversion\Map;
use PhpUnitConversion\UnitType;

defined('_JEXEC') or die;

/**
 * Sellacious product option helper
 *
 * @since  3.0
 */
class SellaciousHelperShippingRule extends SellaciousHelperBase
{
	/**
	 * Get all active handlers from sellacious shipment plugins
	 *
	 * @return  ShippingHandler[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.4
	 *
	 * @deprecated   Use shipping helper
	 */
	public function getHandlers()
	{
		return $this->helper->shipping->getHandlers();
	}

	/**
	 * Check the shipping method for the item
	 *
	 * @param   stdClass   $rule   The shipping rule to test
	 * @param   Cart\Item  $cItem  The product item for the shipping rate quote
	 *
	 * @return  bool
	 *
	 * @since   1.4.4
	 */
	public function checkRule($rule, $cItem)
	{
		// If shipped by shop, the seller specific rules are ineffective
		$config = ConfigHelper::getInstance('com_sellacious');

		if ($rule->owned_by && $config->get('shipped_by') == 'shop')
		{
			return false;
		}

		try
		{
			$item = (object) $cItem->getAttributes();

			$item->quantity = $cItem->getQuantity();

			$registry   = new Registry($rule);
			$dispatcher = $this->helper->core->loadPlugins('sellaciousrules');
			$pluginArgs = array('com_sellacious.shippingrule.product', &$registry, $item, $useCart = true);
			$responses  = $dispatcher->trigger('onValidateProductShippingrule', $pluginArgs);
		}
		catch (Exception $e)
		{
			// Todo: decide how to handle this here
			$responses = array();
		}

		// Rule is valid if there are no filters OR none of the filters disallow…
		$valid = count($responses) == 0 || !in_array(false, $responses, true);

		return $valid;
	}

	/**
	 * Check the shipping method for the  cart
	 *
	 * @param   stdClass  $rule  The shipping rule to test
	 * @param   Cart      $cart  The Cart object
	 *
	 * @return  bool
	 *
	 * @since   1.5.2
	 */
	public function checkCartRule($rule, $cart)
	{
		// See if the seller specific rules are ineffective
		if ($rule->owned_by)
		{
			// If shipped by shop
			$config = ConfigHelper::getInstance('com_sellacious');

			if ($config->get('shipped_by') == 'shop')
			{
				return false;
			}

			$itemisedShipping = $config->get('itemised_shipping', 1);

			// If shipped by seller and its cart level rule and cart has items of other sellers than the rule owner
			if (!$itemisedShipping && count(array_diff($cart->getSellerIds(), array($rule->owned_by))))
			{
				return false;
			}
		}

		try
		{
			$registry   = new Registry($rule);
			$dispatcher = $this->helper->core->loadPlugins('sellaciousrules');
			$pluginArgs = array('com_sellacious.shippingrule.cart', &$registry, $cart);
			$responses  = $dispatcher->trigger('onValidateCartShippingrule', $pluginArgs);
		}
		catch (Exception $e)
		{
			// Todo: decide how to handle this here
			$responses = array();
		}

		// Rule is valid if there are no filters OR none of the filters disallow...
		$valid = count($responses) == 0 || !in_array(false, $responses, true);

		return $valid;
	}

	/**
	 * Apply the selected shipping rule to the items with given shipment origin and destination.
	 * All items will be considered as a single shipment package and quotes will be estimated for the entire set.
	 * To get the quotes for each individual item pass each of them in separate calls to this method.
	 *
	 * @param   stdClass         $rule       The shipping rule to be applied
	 * @param   Item[]           $items      The product items to be applied to rule to
	 * @param   Registry         $origin     The shipment origin location that will be used if the API needs it to evaluate rates.
	 * @param   Registry         $ship       The shipment destination location that will be used if the API needs it to evaluate rates.
	 * @param   ShippingQuote[]  $quotes     The return value will be pushed into this array by reference
	 * @param   int              $sellerUid  Seller user id (Provided when quote is for a seller)
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.2
	 */
	public function getQuotes($rule, $items, $origin, $ship, &$quotes, $sellerUid = null)
	{
		$dispatcher = $this->helper->core->loadPlugins();
		$rQuotes    = array();

		// The basic rule is an internal type
		if ($rule->method_name === '*')
		{
			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onMatchRuleSlab', array('com_sellacious.rule', &$rule, $rule));

			$quantity = 0;

			foreach ($items as $item)
			{
				$quantity += $item->getQuantity();
			}

			$quote = (object) array('amount' => $rule->amount, 'amount2' => $rule->amount_additional);

			if (isset($quote->amount2) && $quantity > 1)
			{
				$quote->total = $rule->amount + $rule->amount_additional * ($quantity - 1);
			}
			else
			{
				$quote->total = $rule->amount * $quantity;
			}

			$rQuotes[] = $quote;
		}
		else
		{
			$handlers = $this->helper->shipping->getHandlers();
			$handler  = ArrayHelper::getValue($handlers, $rule->method_name);

			if ($handler instanceof ShippingHandler)
			{
				if ($handler->name === 'slabs.quantity')
				{
					$value = 0;

					foreach ($items as $item)
					{
						$value += $item->getQuantity();
					}

					$slab = $this->matchSlab($rule, $value, $origin);

					if ($slab)
					{
						$rQuotes[] = (object) array(
							'amount' => $slab->price,
							'total'  => $slab->price * (empty($slab->u) ? 1 : $value),
						);
					}
				}
				elseif ($handler->name === 'slabs.weight')
				{
					$value  = 0;
					$params = new Registry($rule->params);
					$wtUnit = $params->get('weight_unit');
					$uClass = is_numeric($wtUnit) ? UnitCompat::unit($wtUnit, UnitType::MASS) : Map::getUnitClass($wtUnit, UnitType::MASS);

					if ($uClass && class_exists($uClass))
					{
						foreach ($items as $item)
						{
							$productId  = $item->getProperty('product_id');
							$variantId  = $item->getProperty('variant_id');
							$iSellerUid = $item->getProperty('seller_uid');

							// Calculate weight and convert to the configured unit for rule
							$dim = $this->helper->product->getShippingDimensions($productId, $variantId, $iSellerUid);

							if ($dim->weight)
							{
								$wt = UnitHelper::parse($dim->weight, UnitType::MASS)->to($uClass)->getValue();

								$value  += $wt * $item->getQuantity();
							}
						}

						$slab = $this->matchSlab($rule, $value, $origin);

						if ($slab)
						{
							$rQuotes[] = (object) array(
								'amount' => $slab->price,
								'total'  => $slab->price,
							);
						}
					}
				}
				elseif ($handler->name === 'slabs.price')
				{
					$value = 0;

					foreach ($items as $item)
					{
						$value += $item->getRawPrice('sales_price', true) * $item->getQuantity();
					}

					$slab = $this->matchSlab($rule, $value, $origin);

					if ($slab)
					{
						$rQuotes[] = (object) array(
							'amount' => $slab->price,
							'total'  => $slab->price,
						);
					}
				}
				elseif ($handler->rateQuoteSupported)
				{
					try
					{
						$objects = array();

						foreach ($items as $item)
						{
							$o           = (object) $item->getAttributes();
							$o->quantity = $item->getQuantity();

							$objects[] = $o;
						}

						$dispatcher->trigger('onRequestFreightQuote', array('com_sellacious.shipment', $rule, $objects, $origin, $ship, &$rQuotes));
					}
					catch (Exception $e)
					{
						// Feedback the received exception somehow.
					}
				}
			}
		}

		foreach ($rQuotes as $quote)
		{
			$quotation = $this->createQuote($rule, $quote, $sellerUid);

			$quotes[$quotation->id] = $quotation;
		}

		return $quotes;
	}

	/**
	 * Create a quote object from given standard object returned by the plugin
	 *
	 * @param   stdClass                $rule       The shipping rule object
	 * @param   ShippingQuote|stdClass  $quote      The object received as plugin response
	 * @param   int                     $sellerUid  Seller user id
	 *
	 * @return  ShippingQuote
	 *
	 * @since   1.5.2
	 */
	protected function createQuote($rule, $quote, $sellerUid = null)
	{
		if ($quote instanceof ShippingQuote)
		{
			return $quote;
		}

		$identity = 'quote___' . $rule->id . (isset($quote->service) ? '___' . $quote->service : '');
		$identity = strtolower($identity);
		$qObj     = new ShippingQuote($identity);

		$filters = array('list.select' => 'a.title', 'list.where' => array('a.user_id = ' . (int) $sellerUid));

		$config = ConfigHelper::getInstance('com_sellacious');

		$creditTo       = $config->get('shipping_credit_to', 'seller');
		$creditToGlobal = $config->get('shipping_use_global_credit_to');
		$creditAmountTo = $rule->credit_to && !$creditToGlobal ? $rule->credit_to : $creditTo;

		$precision = (int) $this->helper->currency->forSeller((int) $sellerUid, 'decimal_places');
		$precision = $precision ?: 2;

		$qObj->id             = $identity;
		$qObj->ruleId         = $rule->id;
		$qObj->ruleTitle      = $rule->title;
		$qObj->ruleHandler    = $rule->method_name;
		$qObj->ruleOwner      = $rule->owned_by;
		$qObj->sellerUid      = $sellerUid;
		$qObj->sellerName     = $sellerUid ? $this->helper->seller->loadResult($filters) : null;
		$qObj->label          = isset($quote->label) ? $quote->label : null;
		$qObj->service        = isset($quote->service) ? $quote->service : null;
		$qObj->serviceName    = isset($quote->serviceName) ? $quote->serviceName : null;
		$qObj->serviceCode    = isset($quote->serviceCode) ? $quote->serviceCode : null;
		$qObj->tbd            = isset($quote->tbd) ? $quote->tbd : false;
		$qObj->free           = isset($quote->free) ? $quote->free : round($quote->amount, $precision) < CURRENCY_PRECISION;
		$qObj->amount         = round($quote->amount, $precision);
		$qObj->amount2        = isset($quote->amount2) ? round($quote->amount2, $precision) : 0.00;
		$qObj->total          = isset($quote->total) ? round($quote->total, $precision) : round($quote->amount, $precision);
		$qObj->deliveryDate   = isset($quote->deliveryDate) ? $quote->deliveryDate : null;
		$qObj->transitTime    = isset($quote->transitTime) ? $quote->transitTime : null;
		$qObj->note           = isset($quote->note) ? $quote->note : null;
		$qObj->creditAmountTo = $creditAmountTo;

		foreach ($rule->config as $param => $value)
		{
			$qObj->setConfigParam($param, $value);
		}

		return $qObj;
	}

	/**
	 * Get a shipping method form from plugins and/or custom defined fields in rule
	 *
	 * @param   int     $ruleId       Method id for which to load the form
	 * @param   string  $formControl  Form control name
	 * @param   string  $service      Any specific service to load the form for (unused)
	 * @param   mixed   $data         Form data
	 * @param   string  $itemUid      Product code
	 * @param   string  $filledBy     Form filled by
	 *
	 * @return  Form
	 *
	 * @since   1.4.4
	 */
	public function getForm($ruleId, $formControl, $service = null, $data = null, $itemUid = null, $filledBy = 'customer')
	{
		$form = null;
		$rule = $this->getItem($ruleId);

		if ($rule->id)
		{
			// Create skeleton form
			$formName = 'com_sellacious.cart.shippingform.' . md5(serialize(func_get_args()));
			$form     = JForm::getInstance($formName, '<form> </form>', array('control' => $formControl));

			// Append the custom defined fields in the rule to the form
			$params = new Registry($rule->params);
			$fields = $filledBy == 'customer' ? $params->get('form_fields') : $params->get('form_fields_shipper');
			$fields = is_string($fields) ? explode(',', $fields) : (array) $fields;

			$globalFields = $this->helper->field->loadObjectList(['list.where'  => 'a.context = "shippingmethod" AND a.global = 1']);

			if ($globalFields)
			{
				foreach ($globalFields as $globalField)
				{
					$params = new Registry($globalField->params);

					if ($params->get('filled_by', 'customer') == $filledBy)
					{
						array_unshift($fields, $globalField->id);
					}
				}
			}

			$fields  = $this->helper->field->getListWithGroup($fields);
			$formXml = $this->helper->field->createFormXml($fields, 'shipment', 'shipmentform');

			$form->load($formXml->asXML());

			// Load form (if any) from the shipment method plugin
			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onLoadShippingForm', array('com_sellacious.cart.shippingform', $form, $rule, $service, $data, $itemUid));
		}

		return $form;
	}

	/**
	 * Extract shipping slabs from a given CSV
	 *
	 * @param   string    $file           The source csv file
	 * @param   array     $columns        Array of column names to search in the csv
	 * @param   bool|int  $roundToDigits  Round values to a number of digits
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.3
	 */
	public function csvToSlabs($file, $columns = array(), $roundToDigits = false)
	{
		$rows     = array();
		$rateCol  = ArrayHelper::getValue($columns, 'rate', 'shipping');
		$config   = ConfigHelper::getInstance('com_sellacious');
		$locField = $config->get('csv_import_location_field', 'iso_code');

		if ($fp = fopen($file, 'rb'))
		{
			$cols = fgetcsv($fp);
			$cols = array_map('strtolower', $cols);

			$hasMin           = in_array('min', $cols);
			$hasMax           = in_array('max', $cols);
			$hasOriginCountry = in_array('origin_country', $cols);
			$hasOriginState   = in_array('origin_state', $cols);
			$hasOriginZip     = in_array('origin_zip', $cols);
			$hasCountry       = in_array('delivery_country', $cols);
			$hasState         = in_array('delivery_state', $cols);
			$hasZip           = in_array('delivery_zip', $cols);
			$hasRate          = in_array($rateCol, $cols);
			$hasU             = in_array('per_unit', $cols);
			$hasUnit          = in_array('unit', $cols);

			if (!$hasMin && !$hasMax)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_SLABS_CSV_MISSING_MIN_MAX'));
			}

			if (!$hasRate)
			{
				throw new Exception(JText::sprintf('COM_SELLACIOUS_SLABS_CSV_MISSING_RATE', ucfirst($rateCol)));
			}

			$index = 0;

			while ($row = fgetcsv($fp))
			{
				$prev = isset($rows[$index - 1]);

				if (count($cols) == count($row))
				{
					$row     = array_combine($cols, $row);
					$current = array('min' => null, 'max' => null);

					if ($hasMin)
					{
						$current['min'] = $roundToDigits !== false ? round($row['min'], $roundToDigits) : $row['min'];
					}

					if ($hasMax)
					{
						$current['max'] = $roundToDigits !== false ? round($row['max'], $roundToDigits) : $row['max'];
					}

					if ($hasOriginCountry && $row['origin_country'] != '*' && $row['origin_country'] != '')
					{
						$current['origin_country'] = $this->helper->location->getIdByValue($row['origin_country'], 'country', $locField);
					}

					if ($hasCountry && $row['delivery_country'] != '*' && $row['delivery_country'] != '')
					{
						$current['country'] = $this->helper->location->getIdByValue($row['delivery_country'], 'country', $locField);
					}

					if ($hasOriginState && $row['origin_state'] != '*' && $row['origin_state'] != '')
					{
						$pid = empty($current['origin_country']) ? null : $current['origin_country'];

						$current['origin_state'] = $this->helper->location->getIdByValue($row['origin_state'], 'state', $locField, $pid);
					}

					if ($hasState && $row['delivery_state'] != '*' && $row['delivery_state'] != '')
					{
						$pid = empty($current['country']) ? null : $current['country'];

						$current['state'] = $this->helper->location->getIdByValue($row['delivery_state'], 'state', $locField, $pid);
					}

					// Special characters not allowed for zips
					$originZip = preg_replace('/[^A-Za-z0-9*\s]/', '', $row['origin_zip']);
					$originZip = trim($originZip, ' ');

					if ($hasOriginZip && $originZip != '*' && $originZip != '')
					{
						$current['origin_zip'] = $originZip;
					}

					$deliveryZip = preg_replace('/[^A-Za-z0-9*\s]/', '', $row['delivery_zip']);
					$deliveryZip = trim($deliveryZip, ' ');

					if ($hasZip && $deliveryZip != '*' && $deliveryZip != '')
					{
						$current['zip'] = $deliveryZip;
					}

					$current['price'] = $row[$rateCol];

					if ($hasU)
					{
						$current['u'] = $row['per_unit'];
					}

					if ($hasUnit)
					{
						$current['unit'] = $row['unit'];
					}

					$rows[$index] = $current;
				}

				$index++;
			}
		}

		return $rows;
	}

	/**
	 * Remove any existing shipping slabs from the database for the given shipping rule
	 *
	 * @param   int  $ruleId  The rule id
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.3
	 */
	public function clearSlabs($ruleId)
	{
		$query = $this->db->getQuery(true);
		$query->delete('#__sellacious_shippingrule_slabs')->where('rule_id = ' . (int) $ruleId);

		$this->db->setQuery($query)->execute();

		return true;
	}

	/**
	 * Add a new shipping slabs to the given shipping rule
	 *
	 * @param   int       $ruleId  The rule id
	 * @param   stdClass  $slab    The slab object
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.3
	 */
	public function addSlab($ruleId, $slab)
	{
		$slab->rule_id = $ruleId;

		return $this->db->insertObject('#__sellacious_shippingrule_slabs', $slab);
	}

	/**
	 * Get a list of all shipping slabs for the given shipping rule
	 *
	 * @param   int  $ruleId  The rule id
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.3
	 */
	public function getSlabs($ruleId)
	{
		$query = $this->db->getQuery(true);
		$query->select('*')->from('#__sellacious_shippingrule_slabs')->where('rule_id = ' . (int) $ruleId);

		return (array) $this->db->setQuery($query)->loadObjectList();
	}


	/**
	 * Method to get shipping rules for product
	 *
	 * @param   int  $productId  The product id
	 * @param   int  $sellerUid  The seller user id
	 *
	 * @return  array
	 *
	 * @throws  \Exception
	 *
	 * @since   1.7.0
	 */
	public function getShippingRules($productId, $sellerUid)
	{
		$shippingRules = array();

		if (empty($productId))
		{
			return $shippingRules;
		}

		$rules = $this->helper->shippingRule->loadObjectList(array('list.where' => array('a.state = 1', 'a.apply_on_all_products = 0')));

		foreach ($rules as $rule)
		{
			$params  = new Registry($rule->params);
			$product = $params->get('product');

			if (isset($product->products))
			{
				// For backward compatibility, when selected products for shipping rule were saved in params
				$filterProducts = array_filter(explode(',', $product->products));
			}
			else
			{
				// Fetching selected products for the shipping rule
				$filterProducts = $this->helper->product->getRuleProducts((int) $rule->id, 'shippingrule', 0, 'product_id');
			}

			foreach ($filterProducts as $filterProduct)
			{
				if (is_numeric($productId) && $productId == $filterProduct)
				{
					$shippingRules[] = $rule->id;
					break;
				}
				elseif ($this->helper->product->parseCode($filterProduct, $p_id, $v_id, $s_uid) && $p_id == $productId && $s_uid == $sellerUid)
				{
					$shippingRules[] = $rule->id;
					break;
				}
			}
		}

		return $shippingRules;
	}

	/**
	 * Method to save shipping rules for product
	 *
	 * @param   array  $rules      Array of rule ids
	 * @param   int    $productId  The product id
	 * @param   int    $sellerUid  The seller user id
	 *
	 * @throws  \Exception
	 *
	 * @since   1.7.0
	 */
	public function saveShippingRules($rules, $productId, $sellerUid)
	{
		$rules         = (array) $rules;
		$shippingRules = $this->getShippingRules($productId, $sellerUid);
		$removedRules  = array_values(array_diff($shippingRules, $rules));
		$code          = $this->helper->product->getCode($productId, 0, $sellerUid);

		foreach ($rules as $rule)
		{
			$table = JTable::getInstance('ShippingRule', 'SellaciousTable');
			$table->load($rule);

			$products         = array($code);
			$existingProducts = $this->helper->product->getRuleProducts($rule, 'shippingrule', 0, 'product_id');
			$products         = array_unique(array_merge($products, $existingProducts));

			$params   = new Registry($table->get('params'));
			$product  = $params->get('product');

			// For backward compatibility, when selected products of shipping rule were saved in params
			if (isset($product->products))
			{
				// Remove selected products from shipping rule params, as we're saving in separate table from now on
				unset($product->products);

				$products = array_unique(array_merge($products, array_filter(explode(',', $product->products))));

				$table->save(array('params' => $params->toString()));
			}

			$this->helper->product->setRuleProducts($rule, 'shippingrule', $products);
		}

		foreach ($removedRules as $rule)
		{
			$products = array($code, $productId);

			$this->helper->product->delRuleProducts($rule, $products, 0, 'shippingrule');
		}
	}

	/**
	 * Method to find a suitable slab for the given cart item(s) shipment quote
	 *
	 * @param   \stdClass  $rule
	 * @param   int        $value
	 * @param   Registry   $origin
	 *
	 * @return  \stdClass
	 *
	 * @throws  \Exception
	 *
	 * @since   2.4.0
	 */
	public function matchSlab($rule, $value, $origin = null)
	{
		$cart    = $this->helper->cart->getCart();
		$address = $cart->getShipTo(true);

		return $this->matchSlabForAddress($rule, $value, $address, $origin);
	}


	/**
	 * Method to find a suitable slab for the given rule
	 *
	 * @param   stdClass  $rule     The shipping rule
	 * @param   int       $value    The value of the column to match
	 * @param   Registry  $address  The shipping address
	 * @param   Registry  $origin   The shipping origin
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function matchSlabForAddress($rule, $value, $address, $origin = null)
	{
		$ruleId  = $rule->id;

		$query = $this->db->getQuery(true);
		$query->select('a.*')->from($this->db->qn('#__sellacious_shippingrule_slabs', 'a'))->where('rule_id = ' . (int) $ruleId);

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

		// Backward compatibility for slabs which have already saved zip ids instead of raw data
		$zipId = $this->helper->location->getIdByName($address->get('zip'), 'zip');

		// Special zip code match condition for US postal codes
		$matchChars = $country > 0 ? $this->helper->location->getZipCharsToMatch($country) : 0;

		if ($matchChars > 0)
		{
			// Match characters to given length or exact match
			$zipCond = ' AND (a.zip = ' . $this->db->q($zip) . ' OR a.zip = ' . $this->db->q($zipId) . ' OR ' . $this->db->q(substr($zip, 0, (int) $matchChars - 1)) . ' = a.zip)';
		}
		else
		{
			$zipCond = ' AND (a.zip = ' . $this->db->q($zip) . ' OR  a.zip = ' . $this->db->q($zipId) . ')';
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

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onMatchRuleSlab', array('com_sellacious.rule', &$match, $rule));

		return $match;
	}

	/**
	 * Apply the given shipping rule to the list of items.
	 *
	 * @param   stdClass  $rule     The shipping rule to be applied
	 * @param   array     $items    The list of items
	 * @param   Registry  $address  The shipping address
	 * @param   Registry  $origin   The shipping origin
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function applyShippingRule($rule, $items, $address, $origin)
	{
		$dispatcher    = $this->helper->core->loadPlugins();
		$quote         = new stdClass();
		$quote->amount = 0;
		$quote->total  = 0;


		// The basic rule is an internal type
		if ($rule->method_name === '*')
		{
			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onMatchRuleSlab', array('com_sellacious.rule', &$rule, $rule));

			$quantity = 0;

			foreach ($items as $item)
			{
				$quantity += $item->quantity;
			}

			$quote = (object) array('amount' => $rule->amount, 'amount2' => $rule->amount_additional);

			if (isset($quote->amount2) && $quantity > 1)
			{
				$quote->total = $rule->amount + $rule->amount_additional * ($quantity - 1);
			}
			else
			{
				$quote->total = $rule->amount * $quantity;
			}
		}
		else
		{
			$handlers = $this->helper->shipping->getHandlers();
			$handler  = ArrayHelper::getValue($handlers, $rule->method_name);

			if ($handler instanceof ShippingHandler)
			{
				if ($handler->name === 'slabs.quantity')
				{
					$quote = $this->handleQuantitySlab($rule, $items, $address, $origin);
				}
				elseif ($handler->name === 'slabs.weight')
				{
					$quote = $this->handleWeightSlab($rule, $items, $address, $origin);
				}
				elseif ($handler->name === 'slabs.price')
				{
					$quote = $this->handlePriceSlab($rule, $items, $address, $origin);
				}
				elseif ($handler->rateQuoteSupported)
				{
					$quote = $this->handleFreightQuote($rule, $items, $address, $origin);
				}
			}
		}

		return $quote;
	}

	/**
	 * Method to get quote from quantity slabs
	 *
	 * @param   array     $items    The list of items
	 * @param   stdClass  $rule     The shipping rule
	 * @param   Registry  $address  The shipping address
	 * @param   Registry  $origin   The shipping origin
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function handleQuantitySlab($rule, $items, $address, $origin)
	{
		$quote         = new stdClass();
		$quote->amount = 0;
		$quote->total  = 0;
		$value         = 0;

		foreach ($items as $item)
		{
			$value += $item->quantity;
		}

		$slab = $this->helper->shippingRule->matchSlabForAddress($rule, $value, $address, $origin);

		if ($slab)
		{
			$quote->amount = $slab->price;
			$quote->total  = $slab->price * (empty($slab->u) ? 1 : $value);
		}

		return $quote;
	}

	/**
	 * Method to get quote from weight slabs
	 *
	 * @param   stdClass  $rule     The shipping rule
	 * @param   array     $items    The list of items
	 * @param   Registry  $address  The shipping address
	 * @param   Registry  $origin   The shipping origin
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function handleWeightSlab($rule, $items, $address, $origin)
	{
		$quote          = new stdClass();
		$quote->amount = 0;
		$quote->total  = 0;
		$value         = 0;
		$params        = new Registry($rule->params);
		$wtUnit        = $params->get('weight_unit');
		$uClass        = is_numeric($wtUnit) ? UnitCompat::unit($wtUnit, UnitType::MASS) : Map::getUnitClass($wtUnit, UnitType::MASS);

		if ($uClass && class_exists($uClass))
		{
			foreach ($items as $item)
			{
				$productId  = $item->product_id;
				$variantId  = $item->variant_id;
				$iSellerUid = $item->seller_uid;

				// Calculate weight and convert to the configured unit for rule
				$dim = $this->helper->product->getShippingDimensions($productId, $variantId, $iSellerUid);

				if ($dim->weight)
				{
					$wt = UnitHelper::parse($dim->weight, UnitType::MASS)->to($uClass)->getValue();

					$value += $wt * $item->quantity;
				}
			}

			$slab = $this->helper->shippingRule->matchSlabForAddress($rule, $value, $address, $origin);

			if ($slab)
			{
				$quote->amount = $slab->price;
				$quote->total  = $slab->price;
			}
		}

		return $quote;
	}

	/**
	 * Method to get quote from price slabs
	 *
	 * @param   stdClass  $rule     The shipping rule
	 * @param   array     $items    The list of items
	 * @param   Registry  $address  The shipping address
	 * @param   Registry  $origin   The shipping origin
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function handlePriceSlab($rule, $items, $address, $origin)
	{
		$quote         = new stdClass();
		$quote->amount = 0;
		$quote->total  = 0;
		$value         = 0;

		foreach ($items as $item)
		{
			$value += $item->sales_price * $item->quantity;
		}

		$slab = $this->helper->shippingRule->matchSlabForAddress($rule, $value, $address, $origin);

		if ($slab)
		{
			$quote->amount = $slab->price;
			$quote->total  = $slab->price;
		}

		return $quote;
	}

	/**
	 * Method to get quote from price slabs
	 *
	 * @param   stdClass  $rule     The shipping rule
	 * @param   array     $items    The list of items
	 * @param   Registry  $address  The shipping address
	 * @param   Registry  $origin   The shipping origin
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	public function handleFreightQuote($rule, $items, $address, $origin)
	{
		$quote         = new stdClass();
		$quote->amount = 0;
		$quote->total  = 0;

		try
		{
			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onMatchRuleSlab', array('com_sellacious.rule', &$rule, $rule));

			$objects = array();

			foreach ($items as $item)
			{
				$o           = (object) $item->getAttributes();
				$o->quantity = $item->quantity();

				$objects[] = $o;
			}

			$shipTo = $this->helper->order->getOrderAddress($this->order);
			$rQuotes = array($quote);

			$dispatcher->trigger('onRequestFreightQuote', array('com_sellacious.shipment', $rule, $objects, $origin, $shipTo, &$rQuotes));

			$quote = $rQuotes[0];
		}
		catch (Exception $e)
		{
		}

		return $quote;
	}

}
