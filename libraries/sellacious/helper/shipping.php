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
use Sellacious\Cart\Item;
use Sellacious\Config\ConfigHelper;
use Sellacious\Shipping\ShippingHandler;
use Sellacious\Shipping\ShippingQuote;

/**
 * Sellacious product option helper
 *
 * @since   1.2.0
 */
class SellaciousHelperShipping extends SellaciousHelperBase
{
	const SHIPPING_SELECTION_CART    = 0;
	const SHIPPING_SELECTION_PRODUCT = 1;
	const SHIPPING_SELECTION_SELLER  = 2;

	/**
	 * @var   bool
	 *
	 * This helper has no native table associated
	 *
	 * @since   1.2.0
	 */
	protected $hasTable = false;

	/**
	 * @var    ShippingHandler[]
	 *
	 * @since   1.5.2
	 */
	protected $defaultHandlers = array();

	/**
	 * @var    ShippingHandler[]
	 *
	 * @since   1.5.2
	 */
	protected $handlers = array();

	/**
	 * Get all active handlers from sellacious shipment plugins
	 *
	 * @param   bool  $skipDefault  Whether to skip the default options and return only the API methods (from plugins)
	 *
	 * @return  ShippingHandler[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.2
	 */
	public function getHandlers($skipDefault = false)
	{
		if (!$this->defaultHandlers)
		{
			$this->defaultHandlers = array();

			$this->defaultHandlers['slabs.weight']   = new ShippingHandler('slabs.weight', 'COM_SELLACIOUS_SHIPPINGRULE_METHOD_WEIGHT_SLAB', false);
			$this->defaultHandlers['slabs.quantity'] = new ShippingHandler('slabs.quantity', 'COM_SELLACIOUS_SHIPPINGRULE_METHOD_QUANTITY_SLAB', false);
			$this->defaultHandlers['slabs.price']    = new ShippingHandler('slabs.price', 'COM_SELLACIOUS_SHIPPINGRULE_METHOD_PRICE_SLAB', false);
		}

		if (!$this->handlers)
		{
			$handlers   = array();
			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onCollectHandlers', array('com_sellacious.shipment', &$handlers));

			foreach ($handlers as $name => $handler)
			{
				if ($handler instanceof ShippingHandler)
				{
					$handlers[$handler->name] = $handler;
				}
				elseif (is_string($handler))
				{
					// B/C for the old plugins where only rates api were supported
					$handlers[$name] = new ShippingHandler($name, $handler, true);
				}
			}

			$handlers = ArrayHelper::sortObjects($handlers, 'title');

			foreach ($handlers as $handler)
			{
				$this->handlers[$handler->name] = $handler;
			}
		}

		return $skipDefault ? $this->handlers : array_merge($this->defaultHandlers, $this->handlers);
	}

	/**
	 * Get the full postal address of the shipment origin location for the courier service pickup
	 *
	 * @param   ?int  $sellerUid  The seller for whom to fetch the ship origin. If global is set to ship by shop then this will be ignored.
	 *
	 * @return  Registry
	 *
	 * @since   1.2.0
	 */
	public function getShipOrigin($sellerUid = null)
	{
		$config    = ConfigHelper::getInstance('com_sellacious');
		$shippedBy = $config->get('shipped_by');
		$address   = new stdClass;

		if ($shippedBy == 'shop' || $sellerUid === null)
		{
			$lines = array(
				$config->get('shipping_address_line1'),
				$config->get('shipping_address_line2'),
				$config->get('shipping_address_line3'),
			);

			$address->address  = implode("\n", array_filter($lines, 'trim'));
			$address->country  = $config->get('shipping_country');
			$address->state    = $config->get('shipping_state');
			$address->district = $config->get('shipping_district');
			$address->zip      = $config->get('shipping_zip');
		}
		else
		{
			$seller = $this->helper->seller->loadObject(array('user_id' => $sellerUid));

			if ($seller)
			{
				$lines = array(
					$seller->ship_origin_address_line1,
					$seller->ship_origin_address_line2,
					$seller->ship_origin_address_line3,
				);

				$address->address  = implode("\n", array_filter($lines, 'trim'));
				$address->country  = $seller->ship_origin_country;
				$address->state    = $seller->ship_origin_state;
				$address->district = $seller->ship_origin_district;
				$address->zip      = $seller->ship_origin_zip;
			}
		}

		$registry = new Registry($address);
		$filters  = array('list.select' => 'a.iso_code, a.title');

		$filters['id'] = (int) $registry->get('country');
		$country       = $this->helper->location->loadObject($filters);

		$filters['id'] = (int) $registry->get('state');
		$state         = $this->helper->location->loadObject($filters);

		$filters['id'] = (int) $registry->get('district');
		$district      = $this->helper->location->loadObject($filters);

		unset($filters['id']);

		$filters['title'] = $registry->get('zip');
		$zip              = $this->helper->location->loadObject($filters);

		$registry->set('country_code', isset($country->iso_code) ? $country->iso_code : '');
		$registry->set('country_title', isset($country->title) ? $country->title : '');
		$registry->set('state_code', isset($state->iso_code) ? $state->iso_code : '');
		$registry->set('state_title', isset($state->title) ? $state->title : '');
		$registry->set('district_title', isset($district->title) ? $district->title : '');
		$registry->set('zip', isset($zip->title) ? $zip->title : '');

		return $registry;
	}

	/**
	 * Method to get shipment quote for items in a rule
	 *
	 * @param   int              $ruleId     The id of the rule
	 * @param   Item\Internal[]  $ruleItems  Product Items of the rule
	 * @param   Registry         $origin     Shipment origin address
	 * @param   Registry         $ship       Shipping destination address
	 *
	 * @return  ShippingQuote
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getRuleItemQuote($ruleId, $ruleItems, $origin, $ship)
	{
		$quotes = array();
		$items  = array();
		$rule   = $this->helper->shippingRule->getItem($ruleId);

		/** @var Item\Internal $item */
		foreach ($ruleItems as $key => $item)
		{
			if ($this->helper->shippingRule->checkRule($rule, $item))
			{
				$items[] = $item;
			}
		}

		if (!empty($items))
		{
			$this->helper->shippingRule->getQuotes($rule, $items, $origin, $ship, $quotes);
		}

		$quotes = array_values($quotes);

		return !empty($quotes) ? $quotes[0] : null;
	}

	/**
	 * Get shipment quotes from the shipment api
	 *
	 * @param   Item      $item    The product item for the shipping rate quote
	 * @param   Registry  $origin  Shipment origin address
	 * @param   Registry  $ship    Shipping destination address
	 *
	 * @return  ShippingQuote[]
	 *
	 * @throws  \Exception
	 *
	 * @since   1.4.5
	 */
	public function getItemQuotes($item, $origin, $ship)
	{
		$quotes    = array();
		$filter    = array('state' => 1);
		$sellerUid = $item instanceof Item\Internal ? $item->getProperty('seller_uid') : 0;

		// If shipped by shop, the seller specific rules are ineffective
		$cfg = ConfigHelper::getInstance('com_sellacious');

		if ($cfg->get('shipped_by') == 'shop')
		{
			$filter['list.where'] = 'a.owned_by = 0';
		}

		$rules = $this->helper->shippingRule->loadObjectList($filter);

		foreach ($rules as $rule)
		{
			if ($rule->owned_by > 0 && $rule->owned_by != $sellerUid)
			{
				continue;
			}

			$this->helper->translation->translateRecord($rule, 'sellacious_shippingrule');
			$params       = new Registry($rule->params);
			$rule->params = $params->toArray();

			$config       = new Registry($rule->config);
			$rule->config = $config->toArray();

			// If the rule filter does not fulfill we cannot ship with this shipping rule
			if ($this->helper->shippingRule->checkRule($rule, $item))
			{
				$this->helper->shippingRule->getQuotes($rule, array($item), $origin, $ship, $quotes, $sellerUid);
			}
		}

		return $quotes;
	}

	/**
	 * Get shipment quotes from the shipment api
	 *
	 * @param   Item[]    $items           The product item for the shipping rate quote
	 * @param   Registry  $origin          Shipment origin address
	 * @param   Registry  $ship            Shipping destination address
	 * @param   int       $quoteSellerUid  Seller user id (Provided when quotes are for a seller)
	 *
	 * @return  ShippingQuote[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.4
	 */
	public function getItemsQuotes($items, $origin, $ship, $quoteSellerUid = null)
	{
		$quotes = array();
		$rules  = $this->helper->shippingRule->loadObjectList(array('state' => 1));
		$cart   = $this->helper->cart->getCart();
		$config = ConfigHelper::getInstance('com_sellacious');
		$batch  = $config->get('shipping_calculation_batch', 'cart');

		$shippedBy = $config->get('shipped_by');
		$collate   = array();

		foreach ($rules as $rule)
		{
			$this->helper->translation->translateRecord($rule, 'sellacious_shippingrule');

			$params       = new Registry($rule->params);
			$rule->params = $params->toArray();

			$registry     = new Registry($rule->config);
			$rule->config = $registry->toArray();
			$invalidItems = array();

			if ($quoteSellerUid)
			{
				$sellerFilter = $params->get('product.seller', '');
				$sellerFilter = strlen($sellerFilter) ? explode(',', $sellerFilter) : [];

				if (count($sellerFilter) > 0 && !in_array($quoteSellerUid, $sellerFilter))
				{
					continue;
				}
			}

			// If the rule filter does not fulfill for all items we cannot ship with this shipping rule
			if ($this->helper->shippingRule->checkCartRule($rule, $cart))
			{
				if ($batch == 'none')
				{
					$qBatch = array();

					// Use each item individually
					foreach ($items as $item)
					{
						$itemUid   = $item->getUid();
						$sellerUid = $item instanceof Item\Internal ? $item->getProperty('seller_uid') : 0;

						if ($rule->owned_by > 0 && $rule->owned_by != $sellerUid)
						{
							continue;
						}

						$qArray = array();

						$this->helper->shippingRule->getQuotes($rule, array($item), $origin, $ship, $qArray, $quoteSellerUid);

						// Collate
						foreach ($qArray as $single)
						{
							$collate[$single->id][$sellerUid][$itemUid] = $single;
						}

						$qBatch[] = $qArray;
					}

					$rQuotes = $this->simplifyQuotes($qBatch);
					$quotes  = array_merge($quotes, $rQuotes);
				}
				// If shipped by seller, we split cart on seller basic
				elseif ($batch == 'seller' || $shippedBy == 'seller')
				{
					$qBatch = array();
					$iBatch = array();

					// Group items by seller
					foreach ($items as $item)
					{
						$sellerUid = $item instanceof Item\Internal ? $item->getProperty('seller_uid') : 0;

						if ($rule->owned_by > 0 && $rule->owned_by != $sellerUid)
						{
							continue;
						}

						$iBatch[$sellerUid][] = $item;

						if (!$this->helper->shippingRule->checkRule($rule, $item))
						{
							$invalidItems[] = $item->getTitle();
						}
					}

					foreach ($iBatch as $sellerUid => $bItems)
					{
						$qArray = array();

						if (count($invalidItems) < count($items))
						{
							$this->helper->shippingRule->getQuotes($rule, $bItems, $origin, $ship, $qArray, $quoteSellerUid);
						}

						// Collate
						foreach ($qArray as $key => $single)
						{
							if ($single->ruleId == $rule->id && count($invalidItems) > 0)
							{
								$qArray[$key]->isInvalid    = true;
								$qArray[$key]->invalidItems = $invalidItems;
							}

							$collate[$single->id][$sellerUid][0] = $single;
						}

						$qBatch[$sellerUid] = $qArray;
					}

					$rQuotes = $this->simplifyQuotes($qBatch);
					$quotes  = array_merge($quotes, $rQuotes);
				}
				else
				{
					foreach ($items as $item)
					{
						if (!$this->helper->shippingRule->checkRule($rule, $item))
						{
							$invalidItems[] = $item->getTitle();
						}
					}

					if (count($invalidItems) < count($items))
					{
						// As usual, group everything together
						$this->helper->shippingRule->getQuotes($rule, $items, $origin, $ship, $quotes, $quoteSellerUid);
					}

					// Collate
					foreach ($quotes as $key => $single)
					{
						if ($single->ruleId == $rule->id && count($invalidItems) > 0)
						{
							$single->isInvalid    = true;
							$single->invalidItems = $invalidItems;
						}

						$collate[$single->id][0][0] = $single;
					}
				}
			}
		}

		// As of now we will just do this much, more improvements later
		$cart->setParam('shipping_quotes.collate', $collate);

		return $quotes;
	}

	/**
	 * Finds common quotes and totals the shipping cost for each item in the batch
	 *
	 * @param   ShippingQuote[][]  $batches  Batches of quotes which will be intersected to get final list of quotes.
	 *
	 * @return  ShippingQuote[]
	 *
	 * @since   1.5.2
	 */
	public function simplifyQuotes($batches)
	{
		/** @var  ShippingQuote[]  $quotes */
		$quotes = array();
		$qIds   = null;

		// Find the quotes which exist in all batches
		foreach ($batches as $bi => $bQuotes)
		{
			$bQs = array();

			foreach ($bQuotes as $bQuote)
			{
				$bQs[] = $bQuote->id;
			}

			$qIds = isset($qIds) ? array_intersect($qIds, $bQs) : $bQs;
		}

		if ($qIds)
		{
			// Merge quotes from same shipping-method from all batches into single quote
			foreach ($batches as $bi => $bQuotes)
			{
				foreach ($bQuotes as $bQuote)
				{
					$qid = $bQuote->id;

					if (in_array($qid, $qIds))
					{
						if (!isset($quotes[$qid]))
						{
							$quotes[$qid] = $bQuote;
						}
						else
						{
							try
							{
								$quotes[$qid]->merge($bQuote);
							}
							catch (Exception $e)
							{
								// Ignore, this would never happen here.
							}
						}
					}
				}
			}
		}

		return $quotes;
	}

	/**
	 * Return the TBD / undecided shipment value
	 *
	 * @param   int  $sellerUid
	 *
	 * @return  ShippingQuote
	 *
	 * @since   1.4.4
	 */
	public function tbd($sellerUid = null)
	{
		$quote = new ShippingQuote('_tbd_');

		return $quote->setupTbd($sellerUid);
	}

	/**
	 * Return the free shipment value
	 *
	 * @return  ShippingQuote
	 *
	 * @since   1.4.4
	 */
	public function free()
	{
		$quote = new ShippingQuote('_free_');

		return $quote->setupFree();
	}

	/**
	 * Return the flat shipment value
	 *
	 * @param   int    $quantity
	 * @param   float  $shipFee
	 * @param   int    $sellerUid
	 *
	 * @return  ShippingQuote
	 *
	 * @since   1.4.4
	 */
	public function flat($quantity, $shipFee, $sellerUid = null)
	{
		$quote = new ShippingQuote('_flat_');

		return $quote->setupFlat($shipFee * $quantity, $shipFee, $sellerUid);
	}

	/**
	 * Return the shipment cost based on lookup from the quotes
	 *
	 * @param   ShippingQuote[]  $quotes
	 * @param   string           $quoteId
	 *
	 * @return  ShippingQuote
	 *
	 * @since   1.4.4
	 */
	public function lookup($quotes, $quoteId)
	{
		if (trim($quoteId) && is_array($quotes) && isset($quotes[$quoteId]))
		{
			return $quotes[$quoteId];
		}

		return $this->tbd();
	}

	/**
	 * Return the selected Shipment quotes for seller
	 *
	 * @param   array  $sellerQuotes    Seller Shipment Quotes
	 * @param   array  $sellerQuoteIds  List of selected quotes
	 * @param   int[]  $sellerUids      List of seller user ids to verify the quotes
	 * @param   bool   $itemised        Whether quotes are itemised within seller or purely seller wise
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getSelectedSellerShipmentQuotes($sellerQuotes, $sellerQuoteIds, $sellerUids, $itemised = false)
	{
		$selectedQuotes = array();

		foreach ($sellerQuotes as $sellerId => $sQuotes)
		{
			$sellerUid = filter_var($sellerId, FILTER_SANITIZE_NUMBER_INT);

			if (!in_array($sellerUid, $sellerUids))
			{
				continue;
			}

			if ($itemised)
			{
				foreach ($sQuotes as $itemUid => $quotes)
				{
					$quotes = (array) $quotes;

					foreach ($quotes as $quoteId => $quote)
					{
						// Check if quote is matched
						if (isset($sellerQuoteIds[$sellerId]->$itemUid) && $sellerQuoteIds[$sellerId]->$itemUid == $quoteId)
						{
							$selectedQuotes[$sellerId][$itemUid] = $quote;
						}
					}

					if (!isset($selectedQuotes[$sellerId][$itemUid]))
					{
						$selectedQuotes[$sellerId][$itemUid] = $this->tbd($sellerUid);
					}
				}
			}
			else
			{
				$quotes = (array) $sQuotes;

				foreach ($quotes as $quoteId => $quote)
				{
					if (isset($sellerQuoteIds[$sellerId]) && !is_object($sellerQuoteIds[$sellerId]) && $sellerQuoteIds[$sellerId] == $quoteId)
					{
						$selectedQuotes[$sellerId] = $quote;
					}
				}

				if (!isset($selectedQuotes[$sellerId]))
				{
					$selectedQuotes[$sellerId] = $this->tbd($sellerId);
				}
			}
		}

		return $selectedQuotes;
	}

	/**
	 * Get shipment labels for the selected order
	 *
	 * @param   int  $orderId    Order id to be processed.
	 * @param   int  $sellerUid  The seller uid for whom to process the record
	 *
	 * @return  string
	 *
	 * @since   1.5.2
	 */
	public function getLabels($orderId, $sellerUid = null)
	{
		$order      = $this->helper->order->loadObject(array('id' => $orderId));
		$items      = $this->helper->order->getOrderItems($orderId, null, $sellerUid ? array('seller_uid' => $sellerUid) : array());
		$dispatcher = $this->helper->core->loadPlugins('sellaciousshipment');
		$labels     = array();
		$file       = null;

		$dispatcher->trigger('onFetchShipmentLabel', array('com_sellacious.order', $order, $items, &$labels));

		if (count($labels) == 1)
		{
			$file = reset($labels);
		}
		elseif (count($labels) > 1)
		{
			$zip      = new ZipArchive;
			$filename = JFactory::getConfig()->get('tmp_path') . '/' . uniqid('labels_') . '.zip';

			if ($zip->open($filename, ZipArchive::CREATE) === true)
			{
				foreach ($labels as $label)
				{
					$zip->addFile($label, basename($label));
				}

				$zip->close();

				$file = $filename;
			}
		}

		return $file;
	}
}
