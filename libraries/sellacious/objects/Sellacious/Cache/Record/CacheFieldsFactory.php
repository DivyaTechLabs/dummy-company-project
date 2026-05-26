<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Record;

defined('_JEXEC') or die;

/**
 * @package   Sellacious\Cache
 *
 * @since     2.4.0
 */
class CacheFieldsFactory
{
	/**
	 * @var array
	 *
	 * @since  2.4.1
	 */
	protected static array $genericColumns = [];

	/**
	 * @var array
	 *
	 * @since  2.4.1
	 */
	protected static array $genericSortColumns = [];

	/**
	 * @var array
	 *
	 * @since  2.4.0
	 */
	protected static array $categorizedColumns = [0 => []];

	/**
	 * @var array
	 *
	 * @since  2.4.0
	 */
	protected static array $categorizedSortColumns = [0 => []];

	/**
	 * Add a standard column that is not specific to any category
	 *
	 * @param   string  $name  The name of the column to add
	 * @param   string  $type  The type of column that is being added
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public static function addGenericColumn($name, $type = null)
	{
		static::$genericColumns[$name] = $type;
	}

	/**
	 * Add a sort column that is not specific to any category
	 *
	 * @param   string  $name       The name of the column to include
	 * @param   array   $orderings  The orderings that will be applied while caching
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public static function addGenericSortableColumn($name, array $orderings)
	{
		static::$genericColumns[$name]     = 'int';
		static::$genericSortColumns[$name] = $orderings;
	}

	/**
	 * Add a standard category specific column
	 *
	 * @param   string  $name   The name of the column to add
	 * @param   string  $type   The type of column that is being added
	 * @param   int     $catId  Omit for all categories
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function addCategorizedColumn($name, $type = null, $catId = null)
	{
		// We are storing global fields on 0 index
		$catId = $catId ?: 0;

		static::$categorizedColumns[$catId][$name] = $type;
	}

	/**
	 * Add a category specific sort column
	 *
	 * @param   string  $name       The name of the column to include
	 * @param   array   $orderings  The orderings that will be applied while caching
	 * @param   int     $catId      Omit for all categories
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function addCategorizedSortableColumn($name, array $orderings, $catId = null)
	{
		// We are storing global fields on 0 index
		$catId = $catId ?: 0;

		static::$categorizedColumns[$catId][$name]     = 'int';
		static::$categorizedSortColumns[$catId][$name] = $orderings;
	}

	/**
	 * Get list of all columns (both standard and sort columns) that are not specific to any category
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public static function getGenericColumns()
	{
		return static::$genericColumns;
	}

	/**
	 * Get list of sort columns that are not specific to any category
	 *
	 * @param   bool  $typeOnly  Whether to include sorting keys or the field type
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public static function getGenericSortColumns($typeOnly = false)
	{
		$columns = static::$genericSortColumns;

		return $typeOnly ? array_fill_keys(array_keys($columns), 'int') : $columns;
	}

	/**
	 * Get list of all columns (both standard and sort columns) specific to the given category
	 *
	 * @param   int  $catId  Omit for all categories
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public static function getCategorizedColumns($catId = null)
	{
		return static::extractCategorizedColumns($catId);
	}

	/**
	 * Get list of sort columns specific to the given category
	 *
	 * @param   int   $catId     Omit for all categories
	 * @param   bool  $typeOnly  Whether to include sorting keys or the field type
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public static function getCategorizedSortColumns($catId = null, $typeOnly = false)
	{
		$columns = static::extractCategorizedColumns($catId, true);

		return $typeOnly ? array_fill_keys(array_keys($columns), 'int') : $columns;
	}

	/**
	 * Get list of all columns (both standard and sort columns) for a given category including the generic ones
	 *
	 * @param   int  $catId  Omit for all categories
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public static function getColumns($catId = null)
	{
		return array_replace(static::getGenericColumns(), static::getCategorizedColumns($catId));
	}

	/**
	 * Get list of sort columns for a given category including the generic ones
	 *
	 * @param   int   $catId     Omit for all categories
	 * @param   bool  $typeOnly  Whether to include sorting keys or the field type
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public static function getSortColumns($catId = null, $typeOnly = false)
	{
		$gColumns = static::getGenericSortColumns($typeOnly);
		$cColumns = static::getCategorizedSortColumns($catId, $typeOnly);

		return array_replace($gColumns, $cColumns);
	}

	/**
	 * If column is a sort column or not
	 *
	 * @param   string  $column  The column to check
	 * @param   int     $catId   Omit for all categories
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	public static function isSortColumn($column, $catId = null)
	{
		$sortColumns = static::getSortColumns($catId);

		return isset($sortColumns[$column]);
	}

	/**
	 * Extract list of columns for given category from the given set
	 *
	 * @param   int   $catId
	 * @param   bool  $onlySortType
	 *
	 * @return  array
	 *
	 * @since   2.5.4
	 */
	protected static function extractCategorizedColumns($catId = null, $onlySortType = false)
	{
		$sets = $onlySortType ? static::$categorizedSortColumns : static::$categorizedColumns;

		if ($catId)
		{
			$sets = [$sets[0], $sets[$catId] ?? []];
		}

		return array_replace(...$sets);
	}
}
