<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Builder\Adapter\Product;

use Exception;
use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Sellacious\Barcode\BarcodeHelper;
use Sellacious\Cache\Builder\AbstractCacheBuilder;
use Sellacious\Cache\Builder\Adapter\AbstractCacheAdapter;
use Sellacious\Config\ConfigHelper;
use stdClass;

class BarcodeAdapter extends AbstractCacheAdapter
{
	static $pCols = array();

	static $vCols = array();

	static $psxCols = array();

	static $vsxCols = array();

	/**
	 * The flag to indicate whether preloaded
	 *
	 * @var   bool
	 *
	 * @since   2.4.0
	 */
	protected static $preloaded = false;

	/**
	 * Contains total barcodes cached up in the memory for each product respectively
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	protected static $cachedForProduct = array();

	/**
	 * The preloaded data storage
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static $product_cache = array();

	/**
	 * The preloaded data storage
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static $variant_cache = array();

	/**
	 * The preloaded data storage
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static $psx_cache = array();

	/**
	 * The preloaded data storage
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static $vsx_cache = array();

	/**
	 * Get the list of cache columns
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public static function getColumns()
	{
		static $columns = null;

		if ($columns === null)
		{
			$columns = array();
			$fields  = static::getUsedFields();
			$config  = ConfigHelper::getInstance('com_sellacious');
			$mv      = $config->get('multi_variant');

			foreach ($fields as $name => $label)
			{
				if ($name === 'product_barcode')
				{
					$columns['product_barcode'] = 'string';

					static::$pCols['product_barcode'] = 'barcode';
				}
				elseif ($name === 'seller_barcode')
				{
					$columns['product_seller_barcode'] = 'string';

					static::$psxCols['product_seller_barcode'] = 'barcode';
				}
				else
				{
					$columns['product_' . $name] = 'string';

					static::$pCols['product_' . $name] = $name;
				}

				if ($mv)
				{
					if ($name === 'product_barcode')
					{
						$columns['variant_barcode'] = 'string';

						static::$vCols['variant_barcode'] = 'barcode';
					}
					elseif ($name === 'seller_barcode')
					{
						$columns['variant_seller_barcode'] = 'string';

						static::$vsxCols['variant_seller_barcode'] = 'barcode';
					}
					else
					{
						$columns['variant_' . $name] = 'string';

						static::$vCols['variant_' . $name] = $name;
					}
				}
			}
		}

		return $columns;
	}

	/**
	 * Get the cache record properties
	 *
	 * @param   int  $productId
	 * @param   int  $variantId
	 * @param   int  $sellerUid
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	public static function getRecord($productId = 0, $variantId = 0, $sellerUid = 0)
	{
		// Preload for product, if applicable
		if (!static::$preloaded && $productId > 0)
		{
			static::preloadForProduct($productId);
		}

		return static::getCached($productId, $variantId, $sellerUid);
	}

	/**
	 * Method to set barcodes to the product object
	 *
	 * @param   Registry  $product  The product object
	 *
	 * @since   2.4.0
	 */
	public static function setValues(Registry $product)
	{
		$t = microtime(true);

		// Need to call this to populate $load* static fields
		static::getColumns();

		$productId = (int) $product->get('product_id');
		$variantId = (int) $product->get('variant_id');
		$sellerUid = (int) $product->get('seller_uid');

		// Preload and check that if there's no barcodes at all for this product (product + variants), then exit early
		static::preloadForProduct($productId);

		if (isset(static::$cachedForProduct[$productId]) && !static::$cachedForProduct[$productId])
		{
			AbstractCacheBuilder::addTimeTaken(basename(str_replace('\\', '/', __CLASS__)), microtime(true) - $t);

			return;
		}

		if ($productId && static::$pCols && ($record = static::getRecord($productId)))
		{
			foreach (static::$pCols as $col => $prop)
			{
				if (isset($record->$prop))
				{
					$product->set($col, $record->$prop);
				}
			}
		}

		$variantBarcode = static::getRecord($productId, $variantId);

		if (!$variantBarcode)
		{
			$variantBarcode = static::getRecord(0, $variantId);
		}

		if ($variantId && static::$vCols && $variantBarcode)
		{
			foreach (static::$vCols as $col => $prop)
			{
				if (isset($variantBarcode->$prop))
				{
					$product->set($col, $variantBarcode->$prop);
				}
			}
		}

		if ($productId && $sellerUid && static::$psxCols && ($record = static::getRecord($productId, 0, $sellerUid)))
		{
			foreach (static::$psxCols as $col => $prop)
			{
				if (isset($record->$prop))
				{
					$product->set($col, $record->$prop);
				}
			}
		}

		$variantBarcode = static::getRecord($productId, $variantId, $sellerUid);

		if (!$variantBarcode)
		{
			$variantBarcode = static::getRecord(0, $variantId, $sellerUid);
		}

		if ($variantId && $sellerUid && static::$vsxCols && $variantBarcode)
		{
			foreach (static::$vsxCols as $col => $prop)
			{
				if (isset($variantBarcode->$prop))
				{
					$product->set($col, $variantBarcode->$prop);
				}
			}
		}

		AbstractCacheBuilder::addTimeTaken(basename(str_replace('\\', '/', __CLASS__)), microtime(true) - $t);
	}

	/**
	 * Preload all possible values from the database for quick batch processing
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function preload()
	{
		$p_cache   = array();
		$v_cache   = array();
		$psx_cache = array();
		$vsx_cache = array();

		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		$query->select('*')->from($db->quoteName('#__sellacious_pvs_barcodes'));

		$iterator = $db->setQuery($query)->getIterator();

		foreach ($iterator as $i => $obj)
		{
			static::fixType($obj);

			if ($obj->variant_id)
			{
				if ($obj->seller_uid)
				{
					$vsx_cache[$obj->variant_id][$obj->seller_uid] = $obj;
				}
				else
				{
					$v_cache[$obj->variant_id] = $obj;
				}
			}
			elseif ($obj->product_id)
			{
				if ($obj->seller_uid)
				{
					$psx_cache[$obj->product_id][$obj->seller_uid] = $obj;
				}
				else
				{
					$p_cache[$obj->product_id] = $obj;
				}
			}
		}

		static::$product_cache = $p_cache;
		static::$variant_cache = $v_cache;
		static::$psx_cache     = $psx_cache;
		static::$vsx_cache     = $vsx_cache;

		static::$preloaded = true;
	}

	/**
	 * Preload barcodes for a product and its variants and store in memory
	 *
	 * @param   int  $productId  Main product id
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function preloadForProduct($productId)
	{
		if (isset(static::$cachedForProduct[$productId]))
		{
			return;
		}

		$db    = Factory::getDbo();
		$query = $db->getQuery(true);

		// Store all barcodes of the product and its variants in cached data
		$query->select('a.*')
			->from($db->quoteName('#__sellacious_pvs_barcodes', 'a'))
			->join('left', $db->qn('#__sellacious_variants', 'v') . ' ON v.id = a.variant_id')
			->where('a.product_id = ' . (int) $productId . ' OR v.product_id = ' . (int) $productId);

		$iterator = $db->setQuery($query)->getIterator();
		$total    = 0;

		foreach ($iterator as $obj)
		{
			static::fixType($obj);

			if ($obj->variant_id)
			{
				if ($obj->seller_uid)
				{
					static::$vsx_cache[$obj->variant_id][$obj->seller_uid] = $obj;
				}
				else
				{
					static::$variant_cache[$obj->variant_id] = $obj;
				}
			}
			elseif ($obj->product_id)
			{
				if ($obj->seller_uid)
				{
					static::$psx_cache[$obj->product_id][$obj->seller_uid] = $obj;
				}
				else
				{
					static::$product_cache[$obj->product_id] = $obj;
				}
			}

			$total++;
		}

		static::$cachedForProduct[$productId] = $total;
	}

	/**
	 * Clear barcodes of the product and its variants from the memory
	 *
	 * @param   integer     $productId  Product Id
	 * @param   Registry[]  $variants   List of variants of the product
	 *
	 * @return  void
	 *
	 * @since  2.4.0
	 */
	public static function clearMemory($productId, $variants)
	{
		unset(static::$product_cache[$productId]);
		unset(static::$psx_cache[$productId]);

		foreach ($variants as $variant)
		{
			$variantId = $variant->get('variant_id');

			unset(static::$variant_cache[$variantId]);
			unset(static::$vsx_cache[$variantId]);
		}

		unset(static::$cachedForProduct[$productId]);
	}

	/**
	 * Convert the data type of the columns which are not explicitly definitive
	 *
	 * @param   stdClass  $obj
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected static function fixType($obj)
	{
		$obj->product_id = (int) $obj->product_id;
		$obj->seller_uid = (int) $obj->seller_uid;
		$obj->variant_id = (int) $obj->variant_id;

		return $obj;
	}

	/**
	 * Method to get all enabled barcode fields.
	 * Not using direct method to have cached result locally.
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	protected static function getUsedFields()
	{
		static $fields;

		if ($fields === null)
		{
			$fields = BarcodeHelper::getUsedFields();
		}

		return $fields;
	}

	/**
	 * Get barcode values from cached store
	 *
	 * @param   int  $productId
	 * @param   int  $variantId
	 * @param   int  $sellerUid
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected static function getCached($productId, $variantId, $sellerUid)
	{
		if ($variantId)
		{
			if ($sellerUid)
			{
				return isset(static::$vsx_cache[$variantId][$sellerUid]) ? static::$vsx_cache[$variantId][$sellerUid] : null;
			}
			else
			{
				return isset(static::$variant_cache[$variantId]) ? static::$variant_cache[$variantId] : null;
			}
		}

		if ($productId)
		{
			if ($sellerUid)
			{
				return isset(static::$psx_cache[$productId][$sellerUid]) ? static::$psx_cache[$productId][$sellerUid] : null;
			}
			else
			{
				return isset(static::$product_cache[$productId]) ? static::$product_cache[$productId] : null;
			}
		}

		return null;
	}
}
