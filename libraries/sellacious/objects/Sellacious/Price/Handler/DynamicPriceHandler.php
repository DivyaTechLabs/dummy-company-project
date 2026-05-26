<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Price\Handler;

use Exception;
use JFactory;
use JLog;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Product;
use SellaciousHelper;
use SellaciousTable;
use stdClass;

defined('_JEXEC') or die;

/**
 * Handler class for dynamic pricing
 *
 * @since   2.4.0
 */
class DynamicPriceHandler extends AbstractPriceHandler
{
	protected static $cache = array();

	/**
	 * Get the product price for given quantity and client id
	 *
	 * @param   int  $productId     The product id
	 * @param   int  $variantId     The variant id
	 * @param   int  $sellerUid     The seller user id
	 * @param   int  $quantity      The product quantity
	 * @param   int  $client_catid  The client category id
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getProductPrices($productId, $variantId, $sellerUid, $quantity = null, $client_catid = null)
	{
		$language = JFactory::getLanguage()->getTag();
		$now      = JFactory::getDate()->format('Y-m-d');
		$db       = JFactory::getDbo();
		$nullDt   = $db->getNullDate();
		$query    = $db->getQuery(true);

		$query->select('a.seller_uid, a.id AS price_id, a.cost_price, a.margin, a.margin_type')
		      ->select('a.list_price, a.calculated_price, a.ovr_price, a.product_price, a.is_fallback')
		      ->select('a.qty_min, a.qty_max, a.sdate, a.edate')
		      ->from($db->qn('#__sellacious_product_prices', 'a'))
		      ->where('a.product_id = ' . (int) $productId);

		if ($sellerUid)
		{
			$query->where('a.seller_uid = ' . (int) $sellerUid);
		}

		$query->where(sprintf('(((a.sdate <= %1$s OR a.sdate = %2$s) AND (a.edate >= %1$s OR a.edate = %2$s)) OR a.is_fallback = 1)', $db->q($now), $db->q($nullDt)));
		$query->where('a.state = 1');

		if ($quantity)
		{
			$query->where(sprintf('(a.qty_min <= %d OR a.qty_min = 0)', $quantity));
			$query->where(sprintf('(a.qty_max >= %d OR a.qty_max = 0)', $quantity));
		}

		$query->select('pcx.cat_id AS client_catid')
		      ->select('cc.title AS client_category')
		      ->join('LEFT', $db->qn('#__sellacious_productprices_clientcategory_xref', 'pcx') . ' ON pcx.product_price_id = a.id')
		      ->join('LEFT', $db->qn('#__sellacious_categories', 'cc') . ' ON cc.id = pcx.cat_id');

		/**
		 * If specified, the client category must match.
		 * If a price rule is set for no category (i.e. - implicitly all categories) we must take it too.
		 */
		if ($client_catid)
		{
			$query->where(sprintf('COALESCE(pcx.cat_id, 0) IN (%d, 0)', $client_catid));
		}
		else
		{
			$query->where(sprintf('COALESCE(pcx.cat_id, 0) = 0'));
		}

		$helper = SellaciousHelper::getInstance();
		$prices = $db->setQuery($query)->loadObjectList();

		if (!count($prices))
		{
			$default                = new stdClass;
			$default->seller_uid    = $sellerUid;
			$default->product_price = 0;
			$default->list_price    = 0;
			$default->qty_min       = 1;
			$default->qty_max       = null;

			if ($client_catid)
			{
				$clientCat                = $helper->category->loadObject(['id' => $client_catid]);
				$default->client_catid    = $client_catid;
				$default->client_category = $clientCat->title;
			}
			else
			{
				$default->client_catid    = 0;
				$default->client_category = null;
			}

			$prices = [$default];
		}

		list($markup, $percent) = $helper->client->getCategoryMarkup($client_catid);

		foreach ($prices as $iPrice)
		{
			$varPrice = null;

			if ($variantId)
			{
				$query = $db->getQuery(true);

				$query->select('vs.price_mod, vs.price_mod_perc')
				      ->from($db->qn('#__sellacious_variant_sellers', 'vs'))
				      ->where('vs.variant_id = ' . (int) $variantId)
				      ->where('vs.seller_uid = ' . (int) $iPrice->seller_uid)
					  ->where('vs.state IN (0, 1)');

				$varPrice = $db->setQuery($query)->loadObject();
			}

			if (empty($varPrice))
			{
				$varPrice = (object) array('price_mod' => 0, 'price_mod_perc' => 0);
			}

			// Todo: Verify if we need to convert seller currency before sorting @Mar 02, 2017@
			$iPrice->product_id     = $productId;
			$iPrice->variant_id     = $variantId;
			$iPrice->price_mod      = $varPrice->price_mod;
			$iPrice->price_mod_perc = $varPrice->price_mod_perc;
			$iPrice->variant_price  = $varPrice->price_mod_perc ? $iPrice->product_price * $varPrice->price_mod / 100.0 : $varPrice->price_mod;

			// Apply client category markup
			$totalAmount = $iPrice->product_price + $iPrice->variant_price;
			$totalAmount = $percent ? $totalAmount * (1 + $markup / 100.0) : $totalAmount + $markup;

			$product             = new stdClass;
			$product->product_id = $productId;
			$product->variant_id = $variantId;
			$product->seller_uid = $sellerUid;

			$totalAmount = $helper->product->generateRandomPriceIfZero($totalAmount, $product);

			$iPrice->sales_price     = $totalAmount;
			$iPrice->basic_price     = $totalAmount;
			$iPrice->no_price        = abs($totalAmount) < CURRENCY_PRECISION;
			$iPrice->tax_amount      = 0.00;
			$iPrice->discount_amount = 0.00;

			$helper->translation->translateValue($iPrice->client_catid, 'sellacious_categories', 'title', $iPrice->client_category, $language);
		}

		$prices = ArrayHelper::sortObjects($prices, array('no_price', 'is_fallback', 'sales_price'));
		$items  = array();

		foreach ($prices as $price)
		{
			$hashKey = array(
				intval($price->qty_min),
				intval($price->qty_max),
				intval($price->client_catid),
			);
			$hash    = serialize($hashKey);

			if (!isset($items[$hash]))
			{
				$items[$hash] = $price;
			}
		}

		return $items;
	}

	/**
	 * Get the minimum value of a column in Product prices
	 *
	 * @param   string  $name          Name of the column whose minimum value to be found
	 * @param   int     $productId     The product id
	 * @param   int     $variantId     The variant id
	 * @param   int     $sellerUid     The seller user id
	 * @param   int     $quantity      The product quantity
	 * @param   int     $client_catid  The client category id
	 *
	 * @return  int|float
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getMinValueFromPrices($name, $productId, $variantId, $sellerUid, $quantity = null, $client_catid = null)
	{
		$config    = ConfigHelper::getInstance('com_sellacious');
		$useQtyMin = $config->get('dynamic_prices_use_qty_min', false);

		// Whether to use least min qty from dynamic prices or not
		if ($name == 'qty_min' && !$useQtyMin)
		{
			return null;
		}

		return parent::getMinValueFromPrices($name, $productId, $variantId, $sellerUid, $quantity, $client_catid);
	}

	/**
	 * Get the price records for given product-variant-seller that will be stored in the cache.
	 * The original prices without shoprules should be stored aside as well, it will be used in {@see  processCacheProduct()}
	 * Must also set: `list_price`, `basic_price`, `sales_price` properties. These will be used for sorting and filtering.
	 *
	 * @param   int         $productId  Product id
	 * @param   Registry[]  $items      The registry object with all attributes populated for cache record
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setPricesForCache($productId, array &$items)
	{
		$helper          = SellaciousHelper::getInstance();
		$config          = ConfigHelper::getInstance('com_sellacious');
		$useQtyMin       = $config->getBool('dynamic_prices_use_qty_min', false);
		$hidePublicPrice = $config->getBool('hide_public_price_from_user', true);

		foreach ($items as $item)
		{
			if ($item->get('pricing_type') === $this->getName())
			{
				$this->processPricesForCache($item);

				$advPrices = $item->get('advance_prices');
				$b         = abs($item->get('sales_price')) >= CURRENCY_PRECISION || (is_array($advPrices) && count($advPrices));

				$item->set('price_valid', $b ? 1 : 0);

				$minQty = $helper->core->getArrayMinValue((array) $advPrices, 'qty_min');

				$item->set('show_buy_now', $b > 0 || $minQty < 2 ? 1 : 0);

				if ($useQtyMin)
				{
					$minQty = $helper->core->getArrayMinValue((array) $advPrices, 'qty_min');

					if ($minQty && $item->get('quantity_min') < 1)
					{
						$item->set('quantity_min', $minQty);
					}
				}

				$clientPrices  = array();
				$clientMinQtys = array();

				foreach ((array) $advPrices as $price)
				{
					$cat        = $price->client_catid ?? 0;
					$categories = explode(',', $cat);

					foreach ($categories as $category)
					{
						if (isset($clientPrices[$category]))
						{
							$clientPrices[$category][] = $price;
						}
						else
						{
							$clientPrices[$category] = array($price);
						}
					}
				}

				$publicPrices = null;

				if (isset($clientPrices[0]))
				{
					$publicPrices = $clientPrices[0];

					// If public prices will be hidden from users, then only include fallback price
					if ($hidePublicPrice)
					{
						$publicPrices = array_values(array_filter($publicPrices, fn($price) => (int) $price->is_fallback === 1));
					}
				}

				foreach ($clientPrices as $clientId => $prices)
				{
					if (isset($publicPrices))
					{
						$prices = array_merge($prices, $publicPrices);
					}

					if ($useQtyMin)
					{
						$minQty = $helper->core->getArrayMinValue((array) $prices, 'qty_min');

						if ($minQty && $item->get('quantity_min') < 1)
						{
							$clientMinQtys[$clientId] = $minQty;
						}
					}

					$clientPrices[$clientId] = $prices;
				}

				$item->set('clients_quantity_min', $clientMinQtys);
				$item->set('clients_advance_prices', $clientPrices);
			}
		}
	}

	/**
	 * Get the price records for given product-variant-seller
	 *
	 * @param   Registry  $item  The registry object with all attributes populated for cache record
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function processPricesForCache(Registry $item)
	{
		$productId = $item->get('product_id');
		$sellerUid = $item->get('seller_uid');

		if (static::$cache)
		{
			// Use preloaded
			if (!isset(static::$cache[$productId][$sellerUid]))
			{
				return;
			}

			$prices = static::$cache[$productId][$sellerUid];
		}
		else
		{
			// Use direct query
			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);
			$now   = $db->q(JFactory::getDate()->toSql());
			$ndt   = $db->q($db->getNullDate());

			$query->select('a.id AS price_id, a.product_id, a.seller_uid, a.cost_price, a.margin, a.margin_type')
				->select('a.list_price, a.calculated_price, a.is_fallback, a.ovr_price, a.product_price')
				->select('a.qty_min, a.qty_max, a.sdate, a.edate');

			$query->select('GROUP_CONCAT(cx.cat_id) AS client_catid');

			$query->from($db->qn('#__sellacious_product_prices', 'a'));
			$query->join('left', $db->qn('#__sellacious_productprices_clientcategory_xref', 'cx') . ' ON cx.product_price_id = a.id');

			$query->where('a.state = 1')
				->where('a.product_id = ' . (int) $productId)
				->where('a.seller_uid = ' . (int) $sellerUid)
				->where(sprintf('(((a.sdate <= %1$s OR a.sdate = %2$s) AND (a.edate >= %1$s OR a.edate = %2$s)) OR a.is_fallback = 1)', $now, $ndt));

			$query->group('a.id');

			$prices = $db->setQuery($query)->loadObjectList();

			if (!count($prices))
			{
				$default                = new stdClass;
				$default->seller_uid    = $sellerUid;
				$default->product_price = 0;
				$default->list_price    = 0;
				$default->is_fallback   = 0;
				$default->qty_min       = 1;
				$default->qty_max       = null;

				$prices = [$default];
			}
		}

		$variantId = $item->get('variant_id');

		foreach ($prices as $price)
		{
			if ($variantId && $item->get('variant_price_mod') >= 0.0001)
			{
				$mod = $item->get('variant_price_mod');

				$price->variant_price = $item->get('variant_price_mod_perc') ? $price->product_price * $mod / 100 : $mod;
				$price->basic_price   = $price->product_price + $price->variant_price;
			}
			else
			{
				$price->variant_price = 0;
				$price->basic_price   = $price->product_price;
			}

			/*
			try
			{
				$pwr = clone $price;

				$pwr->variant_id    = $variantId;
				$pwr->variant_price = $vPrice;
				$pwr->basic_price   = $sPrice;
				$pwr->no_price      = abs($sPrice) < CURRENCY_PRECISION;
				$pwr->sales_price   = $sPrice;

				$helper = SellaciousHelper::getInstance();
				$helper->shopRule->toProduct($price, false, true);
			}
			catch (Exception $e)
			{
				// Ignore for now
				JLog::add($e->getMessage(), JLog::WARNING);
			}
			*/

			if ($price->is_fallback)
			{
				$item->set('list_price', (float) $price->list_price);
				$item->set('product_price', (float) $price->product_price);
				$item->set('variant_price', (float) $price->variant_price);
				$item->set('basic_price', (float) $price->basic_price);
				$item->set('sales_price', (float) $price->basic_price);
			}
		}

		$item->set('advance_prices', $prices);
	}

	/**
	 * Process the prices records after its loaded from cache. Should write the result to `prices` property.
	 * The source data should be already present in the cached record {@see  setPricesForCache()}.
	 *
	 * @param   stdClass  $item  The product record loaded from cache
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function processCacheProduct($item)
	{
		try
		{
			$helper     = SellaciousHelper::getInstance();
			$user       = JFactory::getUser();
			$config     = ConfigHelper::getInstance('com_sellacious');
			$catid      = $helper->client->getCategory(null, false);
			$c_currency = $helper->currency->current('code_3');
			$s_currency = $helper->currency->forSeller($item->seller_uid, 'code_3');
			$prices     = array();

			$hidePublicPrice      = $user->id && $config->get('hide_public_price_from_user', true);
			$item->advance_prices = json_decode($item->advance_prices) ?: array();

			foreach ($item->advance_prices as $k => &$price)
			{
				$cids = isset($price->client_catid) ? explode(',', $price->client_catid) : array();

				// Skip prices not applicable for current user category
				if (!$price->is_fallback && ($hidePublicPrice || $cids) && !in_array($catid, $cids))
				{
					continue;
				}

				$price->product_id = $item->product_id;
				$price->variant_id = $item->variant_id;

				try
				{
					$helper->shopRule->toProduct($price, false, true);
				}
				catch (Exception $e)
				{
					// Ignore for now, and let continue processing without shoprule

					JLog::add($e->getMessage(), JLog::WARNING);
				}

				$prices[] = $price;
			}

			if ($prices)
			{
				$prices = ArrayHelper::sortObjects($prices, array('is_fallback', 'sales_price'));
				$price  = reset($prices);

				$helper             = SellaciousHelper::getInstance();
				$price->sales_price = $helper->product->generateRandomPriceIfZero($price->sales_price, $item);

				$item->list_price  = $price->list_price;
				$item->sales_price = $price->sales_price;

				$item->display_list_price  = $helper->currency->display($price->list_price_final, $item->seller_currency, '');
				$item->display_price       = $helper->currency->display($item->sales_price, $item->seller_currency, '');
				$item->price_range         = $helper->currency->display($item->range_min_price, $s_currency, $c_currency, true);
				$rangeMaxPrice             = $helper->currency->display($item->range_max_price, $s_currency, $c_currency, true);

				if ($item->range_max_price &&  $item->range_max_price > $item->range_min_price)
				{
					$item->price_range = $item->price_range . ' - ' . $rangeMaxPrice;
				}
			}

			$item->prices = $prices;
		}
		catch (Exception $e)
		{
		}
	}

	/**
	 * Check whether the product price is valid according to this handler.
	 *
	 * @param   int  $productId  Product id
	 * @param   int  $variantId  Variant id
	 * @param   int  $sellerUid  Seller user id
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function isValidPrice($productId, $variantId, $sellerUid)
	{
		try
		{
			$me      = JFactory::getUser();
			$helper  = SellaciousHelper::getInstance();
			$product = new Product($productId, $variantId);
			$catId   = $helper->client->getCategory($me->id, false);
			$price   = $product->getPrice($sellerUid, 1, $catId);

			return $price->sales_price >= CURRENCY_PRECISION;
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Preload all the prices records to be used in full cache rebuild.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function preloadForCache()
	{
		if (static::$cache)
		{
			return;
		}

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);
		$now   = $db->q(JFactory::getDate()->toSql());
		$ndt   = $db->q($db->getNullDate());

		$query->select('a.id AS price_id, a.product_id, a.seller_uid, a.cost_price, a.margin, a.margin_type')
			->select('a.list_price, a.calculated_price, a.is_fallback, a.ovr_price, a.product_price')
			->select('a.qty_min, a.qty_max, a.sdate, a.edate');

		$query->select('GROUP_CONCAT(cx.cat_id) AS client_catid');

		$query->from($db->qn('#__sellacious_product_prices', 'a'));
		$query->join('left', $db->qn('#__sellacious_productprices_clientcategory_xref', 'cx') . ' ON cx.product_price_id = a.id');

		$query->where('a.state = 1')
			->where(sprintf('(((a.sdate <= %1$s OR a.sdate = %2$s) AND (a.edate >= %1$s OR a.edate = %2$s)) OR a.is_fallback = 1)', $now, $ndt));

		$query->group('a.id');

		$iterator = $db->setQuery($query)->getIterator();

		$cache = array();

		foreach ($iterator as $price)
		{
			$cache[$price->product_id][$price->seller_uid][$price->price_id] = $price;
		}

		static::$cache = $cache;
	}

	/**
	 * Method to populate form data the product edit form
	 *
	 * @param   mixed  $data       The submitted product form data
	 * @param   int    $productId  The product id
	 * @param   int    $sellerUid  The seller user id
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function processFormData(&$data, $productId, $sellerUid)
	{
		if (empty($data->prices) && $productId)
		{
			$fallback_price = $this->getFormData($productId, $sellerUid, true);
			$product_prices = $this->getFormData($productId, $sellerUid, false);

			$data->prices           = new stdClass;
			$data->prices->fallback = reset($fallback_price);
			$data->prices->product  = $product_prices;

			try
			{
				$helper = SellaciousHelper::getInstance();
				$config = ConfigHelper::getInstance('com_sellacious');

				if ($config->get('multi_variant'))
				{
					$filter = array(
						'list.select' => 's.*',
						'list.join'   => array(
							array('left', '#__sellacious_variant_sellers AS s ON s.variant_id = a.id AND s.state IN (0, 1)'),
						),
						'list.where'  => array(
							'a.product_id = ' . (int) $productId,
							's.seller_uid = ' . (int) $sellerUid,
						),
					);

					$data->prices->variants = $helper->variant->loadObjectList($filter);
				}
			}
			catch (Exception $e)
			{
				// Ignore
			}

		}
	}

	/**
	 * Get all price variations for a combination of a product and a seller
	 *
	 * @param   int   $productId  Product Id in concern
	 * @param   int   $sellerUid  Selected seller
	 * @param   bool  $fallback   Load the fallback price for selected product & seller
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function getFormData($productId, $sellerUid, $fallback = false)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);
		$table = SellaciousTable::getInstance('ProductPrices');

		$query->select('a.*')
			->from($db->qn($table->getTableName(), 'a'))
			->where('a.product_id = ' . $db->q($productId))
			->where('a.seller_uid = ' . $db->q($sellerUid))
			->where('a.is_fallback = ' . $db->q($fallback ? 1 : 0))
			->select('GROUP_CONCAT(cat_id) AS cat_id')
			->join('left', $db->qn('#__sellacious_productprices_clientcategory_xref', 'ccx') . ' ON ccx.product_price_id = a.id')
			->group('a.id');

		$db->setQuery($query);

		$prices = $db->loadObjectList();

		if ($prices)
		{
			foreach ($prices as $price)
			{
				$price->cat_id = explode(',', $price->cat_id);
			}
		}

		return (array) $prices;
	}

	/**
	 * Method to save the product prices
	 *
	 * @param   int       $productId  The product id
	 * @param   int       $sellerUid  The seller user id
	 * @param   Registry  $registry   The submitted product form data
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function saveProduct($productId, $sellerUid, Registry $registry)
	{
		$fallback = $registry->get('prices.fallback');
		$prices   = $registry->get('prices.product');
		$prices   = is_object($prices) ? ArrayHelper::fromObject($prices) : ($prices ? $prices : array());

		if ($fallback)
		{
			$fallback = ArrayHelper::fromObject($fallback);

			$fallback['is_fallback'] = 1;

			$prices[] = $fallback;
		}

		if (count($prices))
		{
			$this->setPrices($productId, $sellerUid, $prices);
		}

		$var_seller_specs = (array) $registry->get('prices.variants');

		foreach ($var_seller_specs as $var_seller_spec)
		{
			if ($variant_id = $var_seller_spec->variant_id)
			{
				$helper = SellaciousHelper::getInstance();

				$helper->variant->setSellerAttributes($variant_id, $sellerUid, (array) $var_seller_spec);
			}
		}
	}

	/**
	 * Add price slots for a given product and a seller
	 *
	 * @param   int    $product_id
	 * @param   int    $seller_uid
	 * @param   mixed  $prices
	 *
	 * @return  array  The prices array with updated record ids
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setPrices($product_id, $seller_uid, $prices)
	{
		$return = array();

		$pks   = array();
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$cat_map_remove = array();

		foreach ($prices as $price)
		{
			// Save price info
			$price['product_id']  = $product_id;
			$price['seller_uid']  = $seller_uid;
			$price['margin_type'] = isset($price['margin_type']) ? $price['margin_type'] : 0;
			$price['state']       = 1;

			$table = SellaciousTable::getInstance('ProductPrices');

			$table->save($price);

			$pp_id = $table->get('id');
			$pks[] = $pp_id;

			// Save client category map
			$client_cats = empty($price['cat_id']) ? array() : (array) $price['cat_id'];

			// Set remaining client category mappings for removal
			if (count($client_cats))
			{
				foreach ($client_cats as $cat_id)
				{
					$xref = array('product_price_id' => $pp_id, 'cat_id' => $cat_id);

					$catTable = SellaciousTable::getInstance('ProductPricesClientCategoryXref');
					$catTable->load($xref);
					$catTable->save($xref);
				}

				$cond = sprintf('(product_price_id = %d AND cat_id NOT IN (%s))', $pp_id, implode(', ', $db->q($client_cats)));
			}
			else
			{
				$cond = 'product_price_id = ' . (int) $pp_id;
			}

			$cat_map_remove[] = $cond;

			$price['id'] = $pp_id;

			$return[] = $price;
		}

		// Remove remaining price records, they are marked deleted by the user.
		$query->clear()
			->delete('#__sellacious_product_prices')
			->where('product_id = ' . $db->q($product_id))
			->where('seller_uid = ' . $db->q($seller_uid));

		if (count($pks))
		{
			$query->where('id NOT IN (' . implode(',', $db->q($pks)) . ')');
		}

		$db->setQuery($query);
		$db->execute();

		// Remove expired client category mappings
		$cat_map_remove[] = 'product_price_id NOT IN (SELECT id FROM #__sellacious_product_prices)';

		$query->clear()
			->delete($db->qn('#__sellacious_productprices_clientcategory_xref'))
			->where($cat_map_remove, 'OR');

		$db->setQuery($query);
		$db->execute();

		return $return;
	}

	/**
	 * Get the full layout name for a given sub-path
	 *
	 * @param   string  $layout  The layout file sub-path
	 * @param   string  $client  The active cms application name for the layout
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getLayout($layout, $client = null)
	{
		if (!$client)
		{
			try
			{
				$app    = JFactory::getApplication();
				$client = $app->getName();
			}
			catch (Exception $e)
			{
				$client = 'site';
			}
		}

		return sprintf('sellacious.pricing-type.%s.%s.%s', 'basic', $client, $layout);
	}
}
