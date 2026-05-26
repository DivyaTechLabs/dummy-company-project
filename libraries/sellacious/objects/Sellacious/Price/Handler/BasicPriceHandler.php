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
use JDatabaseQuery;
use JFactory;
use JLog;
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use SellaciousHelper;
use stdClass;

defined('_JEXEC') or die;

/**
 * Handler class for basic pricing
 *
 * @since   2.4.0
 */
class BasicPriceHandler extends AbstractPriceHandler
{
	/**
	 * The cache storage
	 *
	 * @var  array
	 *
	 * @since   2.4.0
	 */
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
		$db     = JFactory::getDbo();
		$helper = SellaciousHelper::getInstance();
		$query  = $this->getQuery((int) $productId, $sellerUid ?: null);
		$prices = $db->setQuery($query)->loadObjectList();

		if (!count($prices))
		{
			$default                = new stdClass;
			$default->seller_uid    = $sellerUid;
			$default->product_price = 0;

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

		foreach ($prices as $price)
		{
			$price->price_mod      = 0;
			$price->price_mod_perc = 0;
			$price->variant_price  = 0;

			if ($variantId)
			{
				$query = $db->getQuery(true);

				$query->select('vs.price_mod, vs.price_mod_perc')
					->from($db->qn('#__sellacious_variant_sellers', 'vs'))
					->where('vs.variant_id = ' . (int) $variantId)
					->where('vs.seller_uid = ' . (int) $price->seller_uid)
					->where('vs.state IN (0, 1)');

				$varPrice = $db->setQuery($query)->loadObject();

				if ($varPrice)
				{
					$price->price_mod      = $varPrice->price_mod;
					$price->price_mod_perc = $varPrice->price_mod_perc;
					$price->variant_price  = $varPrice->price_mod_perc ? $price->product_price * $varPrice->price_mod / 100.0 : $varPrice->price_mod;
				}
			}

			$amount = $price->product_price + $price->variant_price;
			$amount = $percent ? $amount * (1 + $markup / 100.0) : $amount + $markup;

			$product             = new stdClass;
			$product->product_id = $productId;
			$product->variant_id = $variantId;
			$product->seller_uid = $sellerUid;

			$amount = $helper->product->generateRandomPriceIfZero($amount, $product);

			$price->product_id      = $productId;
			$price->variant_id      = $variantId;
			$price->sales_price     = $amount;
			$price->basic_price     = $amount;
			$price->no_price        = abs($amount) < CURRENCY_PRECISION;
			$price->tax_amount      = 0.00;
			$price->discount_amount = 0.00;
		}

		return $prices;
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
		foreach ($items as $item)
		{
			if ($item->get('pricing_type') === $this->getName())
			{
				$this->processPricesForCache($item);

				$b = abs($item->get('sales_price')) >= CURRENCY_PRECISION;

				$item->set('price_valid', $b ? 1 : 0);
				$item->set('show_buy_now', $b ? 1 : 0);
			}
		}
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
		$price = new stdClass;

		$price->product_id    = &$item->product_id;
		$price->variant_id    = &$item->variant_id;
		$price->seller_uid    = &$item->seller_uid;
		$price->list_price    = &$item->list_price;
		$price->product_price = &$item->product_price;
		$price->variant_price = &$item->variant_price;
		$price->basic_price   = &$item->basic_price;
		$price->sales_price   = &$item->sales_price;

		$helper             = SellaciousHelper::getInstance();
		$price->basic_price = $helper->product->generateRandomPriceIfZero($item->basic_price, $item);

		try
		{
			$helper = SellaciousHelper::getInstance();

			try
			{
				$helper->shopRule->toProduct($price, false, true);
			}
			catch (Exception $e)
			{
				// Ignore for now, and let continue processing without shoprule

				JLog::add($e->getMessage(), JLog::WARNING);
			}

			$listPrice  = $helper->currency->display($price->list_price_final, $item->seller_currency, '');
			$salesPrice = $helper->currency->display($price->sales_price, $item->seller_currency, '');

			$item->display_list_price = $listPrice;
			$item->display_price      = $salesPrice;

			$price->display_list_price = $listPrice;
			$price->display_price      = $salesPrice;

			$item->prices = array($price);
		}
		catch (Exception $e)
		{
			// Ignore, not happening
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
			$prices = $this->getProductPrices($productId, $variantId, $sellerUid, null, null);
			$price  = reset($prices);

			return $price && $price->sales_price >= CURRENCY_PRECISION;
		}
		catch (Exception $e)
		{
			return false;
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
		$productId = (int) $item->get('product_id');
		$sellerUid = (int) $item->get('seller_uid');

		if (static::$cache)
		{
			// Use preloaded
			if (!isset(static::$cache[$productId][$sellerUid]))
			{
				return;
			}

			$price = static::$cache[$productId][$sellerUid];
		}
		else
		{
			// Use direct query
			$price = $this->getPrice($productId, $sellerUid);

			if (!$price)
			{
				$price                = new stdClass;
				$price->seller_uid    = $sellerUid;
				$price->product_price = 0;
				$price->list_price    = 0;
			}
		}

		$variantId = $item->get('variant_id');
		$mod       = $item->get('variant_price_mod');

		if ($variantId && abs($mod) >= 0.0001)
		{
			$price->variant_price = $item->get('variant_price_mod_perc') ? $price->product_price * $mod / 100 : $mod;
			$price->basic_price   = $price->product_price + $price->variant_price;
		}
		else
		{
			$price->variant_price = 0;
			$price->basic_price   = $price->product_price;
		}

		$item->set('list_price', (float) $price->list_price);
		$item->set('product_price', (float) $price->product_price);
		$item->set('variant_price', (float) $price->variant_price);
		$item->set('basic_price', (float) $price->basic_price);
		$item->set('sales_price', (float) $price->basic_price);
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
		$query = $this->getQuery();

		$iterator = $db->setQuery($query)->getIterator();

		$cache = array();

		foreach ($iterator as $price)
		{
			$cache[$price->product_id][$price->seller_uid] = $price;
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
			$price    = $this->getPrice($productId, $sellerUid);
			$variants = $this->getVariantPrices($productId, $sellerUid);

			$data->prices = (object) array('fallback' => $price, 'variants' => $variants);
		}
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
		$db  = JFactory::getDbo();
		$obj = new stdClass;

		$obj->product_id       = $productId;
		$obj->seller_uid       = $sellerUid;
		$obj->cost_price       = (float) $registry->get('prices.fallback.cost_price');
		$obj->margin           = (float) $registry->get('prices.fallback.margin');
		$obj->margin_type      = (float) $registry->get('prices.fallback.margin_type');
		$obj->list_price       = (float) $registry->get('prices.fallback.list_price');
		$obj->calculated_price = (float) $registry->get('prices.fallback.calculated_price');
		$obj->ovr_price        = (float) $registry->get('prices.fallback.ovr_price');
		$obj->product_price    = $obj->ovr_price >= CURRENCY_PRECISION ? $obj->ovr_price : $obj->calculated_price;

		$db->updateObject('#__sellacious_product_sellers', $obj, array('product_id', 'seller_uid'));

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
	 * Get the price for given product and seller
	 *
	 * @param   int  $productId
	 * @param   int  $sellerUid
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function getPrice($productId = null, $sellerUid = null)
	{
		$db    = JFactory::getDbo();
		$query = $this->getQuery($productId, $sellerUid);

		return $db->setQuery($query)->loadObject();
	}

	/**
	 * Get the base query for price lookup
	 *
	 * @param   int  $productId
	 * @param   int  $sellerUid
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.0
	 */
	protected function getQuery($productId = null, $sellerUid = null)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.product_id, a.seller_uid')
			->select('a.list_price, a.cost_price, a.margin, a.margin_type, a.calculated_price, a.ovr_price, a.product_price');

		$query->from($db->qn('#__sellacious_product_sellers', 'a'));

		$query->where('a.state = 1');

		if (isset($productId))
		{
			$query->where('a.product_id = ' . (int) $productId);
		}

		if (isset($sellerUid))
		{
			$query->where('a.seller_uid = ' . (int) $sellerUid);
		}

		return $query;
	}

	/**
	 * Get prices for all variants of given product and seller  int
	 *
	 * @param   int  $productId
	 * @param   int  $sellerUid
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function getVariantPrices($productId, $sellerUid)
	{
		try
		{
			$config = ConfigHelper::getInstance('com_sellacious');

			if ($config->get('multi_variant'))
			{
				$db    = JFactory::getDbo();
				$query = $db->getQuery(true);

				$query->from($db->qn('#__sellacious_variants', 'a'))
					->where('a.product_id = ' . (int) $productId);

				$query->select('s.*')
					->join('inner', $db->qn('#__sellacious_variant_sellers', 's') . ' ON s.variant_id = a.id AND s.seller_uid = ' . (int) $sellerUid . ' AND s.state IN (0, 1)');

				return (array) $db->setQuery($query)->loadObjectList();
			}
		}
		catch (Exception $e)
		{

		}

		return array();
	}
}
