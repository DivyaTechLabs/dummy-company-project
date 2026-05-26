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
use JFactory;
use Joomla\CMS\Factory;
use Sellacious\Cache\Builder\AbstractCacheBuilder;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Record\CacheFieldsFactory;
use Sellacious\Database\Table\Sort\TableSort;
use Sellacious\Utilities\Timer;
use stdClass;
use Sellacious\Config\ConfigHelper;

/**
 * It is responsible for collecting all attributes for product cache tables
 *
 * @since   2.4.0
 */
class SpecificationAdapter
{
	/**
	 * The flag to indicate whether preloaded
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected static bool $preloaded = false;

	/**
	 * The preloaded data storage
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static array $cache = [];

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
		static $columns = null;

		if ($columns === null)
		{
			$columns = array();
			$fields  = static::getFields();

			if ($fields)
			{
				foreach ($fields as $id => $field)
				{
					$key = sprintf('f%d', $id);

					$columns[$key] = $field->type == 'number' ? 'float' : null;

					if ($field->type == 'number')
					{
						// Range columns for number field
						$columns[$key . '__min']          = 'float';
						$columns[$key . '__max']          = 'float';
						$columns[$key . '__display_json'] = 'string';
					}
				}
			}
		}

		return $columns;
	}

	/**
	 * Add list of all columns to cache fields factory for category wise cache table
	 *
	 * @return   void
	 *
	 * @since    2.4.0
	 */
	public static function registerSpecificationFields()
	{
		CacheFieldsFactory::addGenericColumn('specifications', 'string');

		static::registerFilterableFields();
		static::registerSortableFields();
	}

	/**
	 * Add list of all filterable columns to cache fields factory for category wise cache table
	 *
	 * @return   void
	 *
	 * @since    2.4.1
	 */
	private static function registerFilterableFields()
	{
		$fields = static::getFields(true);

		if ($fields)
		{
			foreach ($fields as $field)
			{
				if ($field->global)
				{
					static::registerFilterableField($field);
				}
				else
				{
					foreach ($field->category_ids as $categoryId => $filterable)
					{
						static::registerFilterableField($field, $categoryId);
					}
				}
			}
		}
	}

	/**
	 * Add single field columns to cache fields factory for category wise cache table
	 *
	 * @param   stdClass  $field       The field to add in cache field factory
	 * @param   int       $categoryId  The category for which to add field columns.
	 *                                 If not passed it will be added as global columns to include in all tables
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	private static function registerFilterableField($field, $categoryId = null)
	{
		$key = sprintf('f%d', $field->id);

		CacheFieldsFactory::addCategorizedColumn($key, $field->type == 'number' ? 'float' : null, $categoryId);

		if ($field->type == 'number')
		{
			CacheFieldsFactory::addCategorizedColumn($key . '__min', 'float', $categoryId);
			CacheFieldsFactory::addCategorizedColumn($key . '__max', 'float', $categoryId);
			CacheFieldsFactory::addCategorizedColumn($key . '__display_json', 'string', $categoryId);
		}
	}

	/**
	 * Add list of all sortable columns to cache fields factory for category wise cache table
	 *
	 * @return   void
	 *
	 * @since    2.4.1
	 */
	private static function registerSortableFields()
	{
		$fields = static::getSortableFields();

		if ($fields)
		{
			foreach ($fields as $field)
			{
				$key = sprintf('f%d', $field->id);

				if ($field->global)
				{
					CacheFieldsFactory::addCategorizedSortableColumn(
						'sort_' . $key,
						array(
							new TableSort('is_special', TableSort::SORT_DESC),
							new TableSort('no_stock', TableSort::SORT_ASC),
							new TableSort($key, TableSort::SORT_ASC, 'specifications', $field->type),
							new TableSort('is_visible', TableSort::SORT_DESC),
						)
					);
				}
				else
				{
					foreach ($field->category_ids as $categoryId => $filterable)
					{
						CacheFieldsFactory::addCategorizedSortableColumn(
							'sort_' . $key,
							array(
								new TableSort('is_special', TableSort::SORT_DESC),
								new TableSort('no_stock', TableSort::SORT_ASC),
								new TableSort($key, TableSort::SORT_ASC, 'specifications', $field->type),
								new TableSort('is_visible', TableSort::SORT_DESC),
							),
							$categoryId
						);
					}
				}
			}
		}
	}

	/**
	 * Method to get the list of sortable specification fields
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	private static function getSortableFields()
	{
		static $pks;

		if (!isset($pks))
		{
			$db    = JFactory::getDbo();
			$query = static::getQuery();

			$sortCond = '((cf.sortable IS NULL AND f.sortable = 1) OR cf.sortable = 1)';

			$query->where($sortCond);

			$fields = (array) $db->setQuery($query)->loadObjectList();

			$pks = static::pluckCommonFieldsWithAssociatedCategories($fields);
		}

		return $pks;
	}

	/**
	 * Get response object of fields containing all associated and inherited categories
	 *
	 * @param   array  $fields
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	private static function pluckCommonFieldsWithAssociatedCategories($fields)
	{
		if (!$fields)
		{
			return array();
		}

		$pks = array();

		foreach ($fields as $field)
		{
			if (!isset($pks[$field->id]))
			{
				$pks[$field->id]               = $field;
				$pks[$field->id]->category_ids = array();
			}

			if (!$field->global && isset($field->category_id))
			{
				foreach ([$field->category_id, $field->direct_category_ids, $field->inherited_category_ids] as $categoryId)
				{
					if ($categoryId && !in_array($categoryId, $pks[$field->id]->category_ids))
					{
						$pks[$field->id]->category_ids[$categoryId] = isset($field->filterable_in_category) && $field->filterable_in_category != '' ? $field->filterable_in_category : $field->filterable;
					}
				}
			}
		}

		return $pks;
	}

	/**
	 * Get the cache record properties
	 *
	 * @param   int  $productId  The product id
	 * @param   int  $variantId  The variant id for which we are fetching record, if 0 then we fetch main product
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public static function getRecord($productId, $variantId = 0)
	{
		$t = microtime(true);

		if (!static::getFields())
		{
			return ['specifications' => '{}'];
		}

		if (static::$preloaded)
		{
			$values = static::getSpecifications($productId, $variantId);
		}
		else
		{
			$values = static::fetchSpecifications($productId, $variantId);
		}

		AbstractCacheBuilder::addTimeTaken(basename(str_replace('\\', '/', __CLASS__)), microtime(true) - $t);

		return $values;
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
		$fields = static::getFields();
		$pks    = array_keys($fields);
		$cache  = array();

		if ($pks)
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true);

			$query->select('a.table_name, a.record_id, a.field_id, a.field_value, a.is_json')
				->from($db->qn('#__sellacious_field_values', 'a'))
				->where("(a.table_name = 'products' OR a.table_name = 'variants')")
				->where('a.field_id IN (' . implode(',', $pks) . ')');

			$iterator = $db->setQuery($query)->getIterator();

			foreach ($iterator as $obj)
			{
				$value = $obj->is_json ? json_decode($obj->field_value) : $obj->field_value;

				$cache[$obj->table_name][$obj->record_id]['f' . $obj->field_id] = $value;
			}
		}

		static::$cache     = $cache;
		static::$preloaded = true;
	}

	/**
	 * Method to get the specifications for the given product/variant from preloaded data
	 *
	 * @param   int  $productId  Product id to query for
	 * @param   int  $variantId  Variant id to query for
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected static function getSpecifications($productId, $variantId = 0)
	{
		if ($variantId)
		{
			$values = static::$cache['variants'][$variantId] ?? [];
		}
		else
		{
			$values = static::$cache['products'][$productId] ?? [];
		}

		return $values;
	}

	/**
	 * Method to get the specifications for the given product/variant from database
	 *
	 * @param   int  $productId  Product id to query for
	 * @param   int  $variantId  Variant id to query for
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected static function fetchSpecifications($productId, $variantId = 0)
	{
		$config           = ConfigHelper::getInstance('com_sellacious');
		$showVariantSpecs = $config->get('show_variant_specifications', true);
		$fields           = static::getFields();
		$db               = Factory::getDbo();
		$query            = $db->getQuery(true);

		$query->select("GROUP_CONCAT(DISTINCT cf.scope ORDER BY cf.scope) as scope, CONCAT('f', a.field_id) AS fid, a.field_id, a.field_value AS val, a.is_json, f.global")
			->join('left', '#__sellacious_fields AS f ON a.field_id = f.id')
			->join('left', '#__sellacious_category_fields AS cf ON a.field_id = cf.field_id')
			->from($db->qn('#__sellacious_field_values', 'a'))
			->where('a.field_id IN (' . implode(',', array_keys($fields)) . ')')
			->group('a.field_id');

		if (!$variantId)
		{
			$query->where('table_name = ' . $db->q('products'));
			$query->where('record_id = ' . (int) $productId);
		}
		else
		{
			$query->where('table_name = ' . $db->q('variants'));
			$query->where('record_id = ' . (int) $variantId);
		}

		$iterator = $db->setQuery($query)->getIterator();
		$values   = array();

		foreach ($iterator as $obj)
		{
			// When both scopes available(Eg: core, variant or variant), prioritize variant as its larger
			if ($obj->scope !== 'core')
			{
				$obj->scope = 'variant';
			}

			if ($obj->scope == 'core' || $obj->global == '1' || ($variantId || $showVariantSpecs))
			{
				$value = $obj->is_json ? @json_decode($obj->val) : $obj->val;

				if (isset($fields[$obj->field_id]))
				{
					$values[$obj->fid] = $value;
				}
			}
		}

		foreach ($fields as $field)
		{
			if (!isset($values['f' . $field->id]))
			{
				$params = json_decode($field->params, true);

				if (!empty($params['default']))
				{
					$values['f' . $field->id] = $params['default'];
				}
			}
		}

		static::fixNumberTypeFields($fields, $values, $productId, $variantId);

		// As empty json causes [] to be inserted which can't be identified as json on postgresql
		// Preserving both json and actual key/values to access individual columns on update/rebuild query for "category-wise table"
		$values['specifications'] = count($values) ? json_encode($values) : '{}';

		return $values;
	}

	/**
	 * Fix number type attributes and set default value for missing ones
	 *
	 * @param   array  $fields
	 * @param   array  $values
	 * @param   int    $productId
	 * @param   int    $variantId
	 *
	 * @since   2.4.1
	 */
	protected static function fixNumberTypeFields($fields, &$values, $productId, $variantId = 0)
	{
		$timer = CacheHelper::getTimer();

		// For numeric fields, set 0 as default value if no value is found
		foreach ($fields as $fieldId => $field)
		{
			if ($field->type == 'number')
			{
				$key = sprintf('f%d', $fieldId);

				if (!isset($values[$key]))
				{
					continue;
				}
				else
				{
					if (!is_numeric($values[$key]))
					{
						$values[$key] = 0;
						$message      = sprintf(
							'%s (%s) is skipped for product with id %s due to non numeric value',
							$field->title, $fieldId, $productId
						);

						if ($variantId > 0)
						{
							$message = sprintf(
								'%s (%s) is skipped for variant with id %s, productId %s due to non numeric value',
								$field->title, $fieldId, $variantId, $productId
							);
						}

						if ($timer instanceof Timer)
						{
							$timer->enqueueMessage($message);
						}
					}
				}
			}
		}

		return $values;
	}

	/**
	 * Method to get the list of filterable specification fields of number type
	 *
	 * @param   int  $onlyIds  Whether to fetch entire object or only ids
	 *
	 * @return  stdClass[]|int[]
	 *
	 * @since   2.4.0
	 */
	public static function getNumberFields($onlyIds = true)
	{
		static $numFields;

		if (!isset($numFields))
		{
			$numFields = static::pluckNumberFields(static::getFields());

			if ($onlyIds)
			{
				return array_keys($numFields);
			}
		}

		return $numFields;
	}

	/**
	 * Method to filter number type specification fields from given list
	 *
	 * @param   array  $fields
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	private static function pluckNumberFields($fields)
	{
		return $fields ? array_filter(
			$fields,
			function ($field)
			{
				return $field->type == 'number';
			}
		) : array();
	}

	/**
	 * Method to get the list of filterable specification fields
	 *
	 * @param   bool  $filterable  When true returns only filterable fields
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected static function getFields($filterable = false)
	{
		static $pks;

		if (!isset($pks[$filterable]))
		{
			$db    = JFactory::getDbo();
			$query = static::getQuery();

			if ($filterable)
			{
				$filterCond = '((cf.filterable IS NULL AND f.filterable = 1) OR cf.filterable = 1)';

				$query->where($filterCond);
			}

			$fields = (array) $db->setQuery($query)->loadObjectList();

			$pks[$filterable] = static::pluckCommonFieldsWithAssociatedCategories($fields);
		}

		return $pks[$filterable];
	}

	/**
	 * Get the query for loading fields list
	 *
	 * @return  \JDatabaseQuery|string
	 *
	 * @since   2.5.4
	 */
	public static function getQuery()
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select(
			[
				'f.id',
				'f.type',
				'f.params',
				'f.title',
				'f.global',
				'cf.category_id',
				'c.id as direct_category_ids',
				'child.id as inherited_category_ids',
				'cf.filterable as filterable_in_category',
				'f.filterable as filterable',
			]
		)
			->from($db->qn('#__sellacious_fields', 'f'))
			->join('left', $db->qn('#__sellacious_category_fields', 'cf') . ' ON cf.field_id = f.id')
			->join('left', $db->qn('#__sellacious_categories', 'c') . ' ON c.parent_id = cf.category_id')
			->join('left', $db->qn('#__sellacious_categories', 'child') . ' ON child.parent_id = c.id')
			->where('f.context = ' . $db->q('product'))
			->where('f.type != ' . $db->q('fieldgroup'))
			->where('f.state = 1');

		return $query;
	}
}
