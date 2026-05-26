<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Database\Query;

use JDatabaseQuery;
use JText;
use Sellacious\Cache\Exception\CacheStorageNotInitializedException;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Database\Table\Sort\TableSort;
use stdClass;

defined('_JEXEC') or die;

/**
 * @package   Sellacious\Database
 *
 * @since     2.4.0
 */
trait QueryBuilderTrait
{
	/**
	 * The base raw query object to support direct access to the raw query builder
	 *
	 * @var  JDatabaseQuery
	 *
	 * @since   2.4.0
	 */
	protected $query;

	/**
	 * Flag to indicate whether to fetch distinct rows
	 *
	 * @var  boolean
	 *
	 * @since   2.4.0
	 */
	protected $distinct = false;

	/**
	 * Flag to indicate whether some filter is known to cause zero results.
	 * This is to improve performance by skipping query.
	 *
	 * @var  boolean
	 *
	 * @since   2.4.0
	 */
	protected $fallacy = false;

	/**
	 * Custom table name for query
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $from;

	/**
	 * Filters for the query loader
	 *
	 * @var  SelectField[]
	 *
	 * @since   2.4.0
	 */
	protected $selects = array();

	/**
	 * Filters for the query loader
	 *
	 * @var  FilterSet
	 *
	 * @since   2.4.0
	 */
	protected $filters;

	/**
	 * Sort orders for the query loader
	 *
	 * @var  TableSort[]
	 *
	 * @since   2.4.0
	 */
	protected $sortOrders = array();

	/**
	 * Group by for the query loader
	 *
	 * @var  string[]
	 *
	 * @since   2.4.0
	 */
	protected $groupBy = array();

	/**
	 * Joins to the tables
	 *
	 * @var  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected $joins;

	/**
	 * Append a custom source table name to the query
	 *
	 * @param   string  $tableName  The name of table for which query will be applied
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setFrom($tableName)
	{
		$this->from = $tableName;
	}

	/**
	 * Append a filter to the filters instance
	 *
	 * @param   SelectField|SelectField[]  $fields  The list of all select fields
	 * @param   bool                       $clear   Whether to clear previously selected fields on query
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addSelect($fields, $clear = false)
	{
		if ($clear)
		{
			$this->selects = array();
		}

		if (is_array($fields))
		{
			$this->selects = array_merge($this->selects, $fields);
		}
		else
		{
			$this->selects[] = $fields;
		}
	}

	/**
	 * Append a filter to the filters instance
	 *
	 * @param   AbstractFilter  $filter  The filter to add
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addFilter(AbstractFilter $filter)
	{
		$this->getFilters()->addElement($filter);
	}

	/**
	 * Append a join to the query instance
	 *
	 * @param   string  $type       The type of join
	 * @param   string  $table      The table with which current queried table will be joined
	 * @param   string  $alias      The alias name
	 * @param   string  $condition  The condition on which join will be performed
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addJoin($type, $table, $alias, $condition)
	{
		$this->joins[] = (object) array('type' => $type, 'table' => $table, 'alias' => $alias, 'condition' => $condition);
	}

	/**
	 * Append a group to the query instance
	 *
	 * @param   string|string[]  $cols  The list of all columns
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addGroupBy($cols)
	{
		if (is_array($cols))
		{
			$this->groupBy = array_merge($this->groupBy, (array) $cols);
		}
		else
		{
			$this->groupBy[] = $cols;
		}
	}

	/**
	 * Append a sort order field to the instance
	 *
	 * @param   TableSort $sort   The TableSort object
	 * @param   bool      $clear  Whether to clear previous sortings
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function addSort(TableSort $sort, $clear = false)
	{
		if ($clear)
		{
			$this->sortOrders = array();
		}

		$this->sortOrders[] = $sort;
	}

	/**
	 * Set distinct result in output
	 *
	 * @param   bool  $distinct  Only boolean will be considered, others will be fallback to previous values
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function distinct($distinct = null)
	{
		if (is_bool($distinct))
		{
			$this->distinct = $distinct;
		}

		return $this->distinct;
	}

	/**
	 * Set fallacy flag ON, this disabled all filters and forces any query to have no match
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function fallacy()
	{
		$this->fallacy = true;
	}

	/**
	 * Filter on given value using said operator for comparison
	 *
	 * @param   string        $col    Database column name
	 * @param   string|mixed  $value  Value to match
	 * @param   string        $op     Comparison operator
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function filterValue($col, $value, $op = '=')
	{
		if ($op === 'IN' || is_array($value))
		{
			$this->addFilter(new FilterElement('in', $col, (array) $value));
		}
		elseif ($op === 'LIKE')
		{
			$this->addFilter(new FilterElement('str_contains', $col, $value));
		}
		else
		{
			$this->addFilter(new FilterElement(strtolower($op), $col, $value));
		}
	}

	/**
	 * Filter on given value in a json column using said operator for comparison
	 *
	 * @param   string  $col    Database column name
	 * @param   string  $key    JSON field to lookup for
	 * @param   string  $value  Value to match
	 * @param   string  $op     Comparison operator
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function filterJsonValue($col, $key, $value, $op = '=')
	{
		if ($op === 'IN' || is_array($value))
		{
			$this->addFilter(new FilterElement('in', $this->getKey($col, $key), (array) $value));
		}
		elseif ($op === 'LIKE')
		{
			$this->addFilter(new FilterElement('str_contains', $this->getKey($col, $key), $value));
		}
		else
		{
			$this->addFilter(new FilterElement(strtolower($op), $this->getKey($col, $key), $value));
		}
	}

	/**
	 * Filter matching the given value is a value or a key (as indicated with {$matchKey}) in a json array
	 *
	 * @param   string  $col    Database column name
	 * @param   string  $key    JSON field to lookup for
	 * @param   string  $value  Value to match
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function filterInJsonArray($col, $key, $value)
	{
		$this->addFilter(new FilterElement('set_contains', $this->getKey($col, $key), $value));
	}

	/**
	 * Filter matching the given values is a value or a key (as indicated with {$matchKey}) in a json array
	 *
	 * @param   string    $col     Database column name
	 * @param   string    $key     JSON field to lookup for
	 * @param   string[]  $values  Value to match
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function filterIntersectJsonArray($col, $key, $values)
	{
		$count = count($values);

		if ($count == 0)
		{
			$this->fallacy();
		}
		elseif ($count == 1)
		{
			$this->addFilter(new FilterElement('set_contains', $this->getKey($col, $key), reset($values)));
		}
		else
		{
			$or = new FilterSet('or');

			foreach ($values as $value)
			{
				$or->addElement(new FilterElement('set_contains', $this->getKey($col, $key), $value));
			}

			$this->addFilter($or);
		}
	}

	/**
	 * Filter matching the given values is a value or a key (as indicated with {$matchKey}) in a json array
	 *
	 * @param   string    $col     Database column name
	 * @param   string    $key     JSON field to lookup for
	 * @param   string[]  $values  Value to match
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function filterIntersectJsonKey($col, $key, $values)
	{
		$count = count($values);

		if ($count === 0)
		{
			$this->fallacy();
		}
		elseif ($count === 1)
		{
			$this->addFilter(new FilterElement('prop_exists', $this->getKey($col, $key), reset($values)));
		}
		else
		{
			$or = new FilterSet('or');

			foreach ($values as $value)
			{
				$or->addElement(new FilterElement('prop_exists', $this->getKey($col, $key), $value));
			}

			$this->addFilter($or);
		}
	}

	/**
	 * Filter matching the given value is a value or a key (as indicated with {$matchKey}) in a json array
	 *
	 * @param   string  $col    Database column name
	 * @param   string  $key    JSON field to lookup for
	 * @param   string  $value  Value to match
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function filterInJsonKey($col, $key, $value)
	{
		$this->addFilter(new FilterElement('prop_exists', $this->getKey($col, $key), $value));
	}

	/**
	 * Get the column index to lookup for
	 *
	 * @param   string  $col  The column name to lookup
	 * @param   string  $key  If used then it will be searched on columns data
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getKey($col, $key)
	{
		return $key ? $col . '.' . $key : $col;
	}

	/**
	 * Get the list of select columns
	 *
	 * @return  SelectField[]
	 *
	 * @since   2.4.0
	 */
	public function getSelects()
	{
		return $this->selects;
	}

	/**
	 * Get the list of select columns
	 *
	 * @return  JDatabaseQuery
	 *
	 * @throws  CacheStorageNotInitializedException
	 *
	 * @since   2.4.0
	 */
	public function getQuery()
	{
		if (!$this->query)
		{
			if (!$this->store)
			{
				throw new CacheStorageNotInitializedException(JText::sprintf('COM_SELLACIOUS_ERROR_CACHE_STORAGE_NOT_INITIALIZED'));
			}

			$this->query = $this->store->getNewQuery();
		}

		return $this->query;
	}

	/**
	 * Get custom table name (if any for FROM clause)
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getFrom()
	{
		return $this->from;
	}

	/**
	 * Get list of filters
	 *
	 * @return  FilterSet
	 *
	 * @since   2.4.0
	 */
	public function getFilters()
	{
		if (!$this->filters)
		{
			$this->filters = new FilterSet('and');
		}

		return $this->filters;
	}

	/**
	 * Get list of sorting options
	 *
	 * @return  TableSort[]
	 *
	 * @since   2.4.0
	 */
	public function getSortOrders()
	{
		return $this->sortOrders;
	}

	/**
	 * Get group by options
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public function getGroupBy()
	{
		return $this->groupBy;
	}

	/**
	 * Get joins options
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public function getJoins()
	{
		return $this->joins;
	}
}
