<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Builder\Adapter\Product;

use Exception;
use JDatabaseQuery;
use Joomla\CMS\Factory;
use Sellacious\Cache\Builder\AbstractCacheBuilder;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Sort\TableSort;
use stdClass;

/**
 * Adaptor to include all product related cache fields
 *
 * @package Sellacious\Cache
 *
 * @since   2.4.0
 */
class ProductAdapter
{
	/**
	 * The flag to indicate whether preloaded
	 *
	 * @var     boolean
	 *
	 * @since   2.4.0
	 */
	protected static $preloaded = false;

	/**
	 * The preloaded data storage
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static $cache;

	/**
	 * Get the list of cache columns
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getColumns()
	{
		static $columns;

		if (!$columns)
		{
			$columns = array(
				'product_id'          => 'int',
				'product_title'       => 'string',
				'product_alias'       => 'string',
				'product_type'        => 'string',
				'local_sku'           => 'string',
				'marketplace_sku'     => 'string',
				'manufacturer_sku'    => 'string',
				'manufacturer_id'     => 'int',
				'product_features'    => 'string',
				'product_introtext'   => 'string',
				'product_description' => 'string',
				'product_active'      => 'int',
				'product_ordering'    => 'int',
				'metakey'             => 'string',
				'metadesc'            => 'string',
				'primary_video_url'   => 'string',
				'tags'                => 'string',
				'owner_uid'           => 'int',
				'owner_name'          => 'string',
				'language'            => 'string',
				'listing_purchased'   => 'date',
				'listing_start'       => 'date',
				'listing_end'         => 'date',
				'product_created'     => 'date',
				'product_modified'    => 'date',
			);

			$config = ConfigHelper::getInstance('com_sellacious');

			if (!$config->get('multi_seller'))
			{
				$columns['product_sku'] = 'string';
			}
		}

		return $columns;
	}

	/**
	 * Get the cache record properties
	 *
	 * @param   int  $productId  The productId whose details to be retrieved
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getRecord($productId)
	{
		if (static::$preloaded)
		{
			return static::$cache[$productId] ?? null;
		}
		else
		{
			$t = microtime(true);

			$db    = Factory::getDbo();
			$query = static::getQuery();

			$query->where('a.id = ' . (int) $productId);

			$item = $db->setQuery($query)->loadObject();

			if ($item)
			{
				static::fixType($item);
			}

			AbstractCacheBuilder::addTimeTaken(basename(str_replace('\\', '/', __CLASS__)), microtime(true) - $t);

			return $item;
		}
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
		$db    = Factory::getDbo();
		$query = static::getQuery();
		$cache = array();

		$iterator = $db->setQuery($query)->getIterator();

		foreach ($iterator as $obj)
		{
			static::fixType($obj);

			$cache[$obj->product_id] = $obj;
		}

		static::$cache     = $cache;
		static::$preloaded = true;
	}

	/**
	 * Get the database query for this adapter
	 *
	 * @return  JDatabaseQuery
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected static function getQuery()
	{
		static $query;

		if (!$query)
		{
			$columns = array(
				'product_id'          => 'a.id',
				'product_title'       => 'a.title',
				'product_alias'       => 'a.alias',
				'product_type'        => 'a.type',
				'local_sku'           => 'a.local_sku',
				'marketplace_sku'     => 'a.marketplace_sku',
				'manufacturer_sku'    => 'a.manufacturer_sku',
				'manufacturer_id'     => 'a.manufacturer_id',
				'product_features'    => 'a.features',
				'product_introtext'   => 'a.introtext',
				'product_description' => 'a.description',
				'product_active'      => 'a.state',
				'product_ordering'    => 'a.ordering',
				'metakey'             => 'a.metakey',
				'metadesc'            => 'a.metadesc',
				'primary_video_url'   => 'a.primary_video_url',
				'tags'                => 'a.tags',
				'owner_uid'           => 'a.owned_by',
				'owner_name'          => 'ow.name',
				'language'            => 'a.language',
				'listing_purchased'   => 'a.created',
				'listing_start'       => 'a.created',
				'listing_end'         => 'a.created',
				'product_created'     => 'a.created',
				'product_modified'    => 'a.modified',
			);

			$config = ConfigHelper::getInstance('com_sellacious');

			if (!$config->get('multi_seller'))
			{
				$columns['product_sku'] = 'a.local_sku';
			}

			$db    = Factory::getDbo();
			$query = $db->getQuery(true);

			$query->select($db->quoteName(array_values($columns), array_keys($columns)));

			$query->from($db->quoteName('#__sellacious_products', 'a'));

			$query->join('left', '#__users ow ON ow.id = a.owned_by');
		}

		return clone $query;
	}

	/**
	 * Convert the data type of the columns which are not explicitly definitive
	 *
	 * @param   stdClass  $obj  The object which contains all cache columns
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected static function fixType($obj)
	{
		$obj->product_id       = (int) $obj->product_id;
		$obj->manufacturer_id  = (int) $obj->manufacturer_id;
		$obj->product_active   = (int) $obj->product_active;
		$obj->product_ordering = (int) $obj->product_ordering;
		$obj->owner_uid        = (int) $obj->owner_uid;
		$obj->product_features = json_decode($obj->product_features);

		return $obj;
	}

	/**
	 * Get list of all sortable columns and how it will be sorted
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public static function getSortableColumns()
	{
		return array(
			'sort_newest' => array(
				new TableSort('is_special', TableSort::SORT_DESC),
				new TableSort('no_stock', TableSort::SORT_ASC),
				new TableSort('listing_start', TableSort::SORT_DESC),
				new TableSort('is_visible', TableSort::SORT_DESC),
			),
			'sort_order_max' => array(
				new TableSort('is_special', TableSort::SORT_DESC),
				new TableSort('no_stock', TableSort::SORT_ASC),
				new TableSort('order_units', TableSort::SORT_DESC),
				new TableSort('is_visible', TableSort::SORT_DESC),
			),
			'sort_rating_max' => array(
				new TableSort('is_special', TableSort::SORT_DESC),
				new TableSort('no_stock', TableSort::SORT_ASC),
				new TableSort('product_rating', TableSort::SORT_DESC),
				new TableSort('is_visible', TableSort::SORT_DESC),
			),
			'sort_price_min' => array(
				new TableSort('is_special', TableSort::SORT_DESC),
				new TableSort('no_stock', TableSort::SORT_ASC),
				new TableSort('sales_price_fx', TableSort::SORT_ASC),
				new TableSort('is_visible', TableSort::SORT_DESC),
			),
			'sort_price_max' => array(
				new TableSort('is_special', TableSort::SORT_DESC),
				new TableSort('no_stock', TableSort::SORT_ASC),
				new TableSort('sales_price_fx', TableSort::SORT_DESC),
				new TableSort('is_visible', TableSort::SORT_DESC),
			),
			'sort_product_introtext' => array(
				new TableSort('is_special', TableSort::SORT_DESC),
				new TableSort('no_stock', TableSort::SORT_ASC),
				new TableSort('product_introtext', TableSort::SORT_ASC),
				new TableSort('is_visible', TableSort::SORT_DESC),
			)
		);
	}
}
