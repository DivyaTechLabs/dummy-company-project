<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Record;

defined('_JEXEC') or die;

use JFactory;
use Sellacious\Event\EventHelper;
use stdClass;

/**
 * @package   Sellacious\Cache
 *
 * @since   2.5.4
 */
class FieldCacheRecord
{
	/**
	 * The table columns for this record type
	 *
	 * @var  string[]
	 *
	 * @since   2.5.4
	 */
	protected static array $columns = [];

	/**
	 * Get the column names for the cache table
	 *
	 * @return  string[]
	 *
	 * @since   2.5.4
	 */
	public static function getColumns()
	{
		if (!static::$columns)
		{
			$columns = [
				'category_id' => 'int',
				'choices'     => 'string',
			];

			$arguments = ['context' => 'com_sellacious.cache', 'name' => 'fields', 'columns' => &$columns];

			$event = EventHelper::trigger('onFetchCacheColumns', $arguments);

			static::$columns = $event->getArgument('columns') ?: $columns;
		}

		return static::$columns;
	}

	/**
	 * Get the field choices record for a product category
	 *
	 * @param   int  $categoryId
	 *
	 * @return  stdClass
	 *
	 * @since   2.5.4
	 */
	public static function getRecord($categoryId)
	{
		$record = new stdClass;

		$record->category_id = $categoryId;
		$record->choices     = static::getOptions($categoryId);

		return $record;
	}

	/**
	 * Get all the choices/options for the category
	 *
	 * @param   int  $categoryId
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.5.4
	 */
	public static function getOptions(int $categoryId): array
	{
		$options = [];
		$choices = static::productChoices($categoryId) + static::variantChoices($categoryId);

		foreach ($choices as $choice)
		{
			$options[$choice->fid][] = (string) $choice->value;
		}

		foreach ($options as $fid => $option)
		{
			$options[$fid] = array_unique($option);

			sort($options[$fid]);
		}

		return $options;
	}

	/**
	 * Get a list for product attributes
	 *
	 * @param   int  $categoryId
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.5.4
	 */
	protected static function productChoices(int $categoryId): array
	{
		$db     = JFactory::getDbo();
		$select = $db->getQuery(true);

		$select->select($db->qn(['a.field_id', 'a.field_value'], ['fid', 'value']))
			->from($db->qn('#__sellacious_field_values', 'a'))
			->where('a.table_name = ' . $db->q('products'))
			->where('a.is_json = 0');

		$select->innerJoin($db->qn('#__sellacious_products', 'p') . ' ON p.id = a.record_id AND p.state = 1')
			->innerJoin($db->qn('#__sellacious_product_categories', 'b') . ' ON b.product_id = a.record_id')
			->innerJoin($db->qn('#__sellacious_categories', 'c') . ' ON c.id = b.category_id AND c.state = 1')
			->where('c.id = ' . $categoryId);

		return (array) $db->setQuery($select)->loadObjectList();
	}

	/**
	 * Get a list for variant attributes
	 *
	 * @param   int  $categoryId
	 *
	 * @return  array
	 *
	 * @since   2.5.4
	 */
	protected static function variantChoices(int $categoryId): array
	{
		$db     = JFactory::getDbo();
		$select = $db->getQuery(true);

		$select->select($db->qn(['a.field_id', 'a.field_value'], ['fid', 'value']))
			->from($db->qn('#__sellacious_field_values', 'a'))
			->where('a.table_name = ' . $db->q('variants'))
			->where('a.is_json = 0');

		$select->innerJoin($db->qn('#__sellacious_variants', 'v') . ' ON v.id = a.record_id AND v.state = 1')
			->innerJoin($db->qn('#__sellacious_products', 'p') . ' ON p.id = v.product_id AND p.state = 1')
			->innerJoin($db->qn('#__sellacious_product_categories', 'b') . ' ON b.product_id = v.product_id')
			->innerJoin($db->qn('#__sellacious_categories', 'c') . ' ON c.id = b.category_id AND c.state = 1')
			->where('c.id = ' . $categoryId);

		return (array) $db->setQuery($select)->loadObjectList();
	}

	/**
	 * Get the column names for the cache table indexes, first element bool(true) for unique index
	 *
	 * @return  array
	 *
	 * @since   2.5.4
	 */
	public static function getIndexes()
	{
		return [
			['category_id'],
		];
	}
}
