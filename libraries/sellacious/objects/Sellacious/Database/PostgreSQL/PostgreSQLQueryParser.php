<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Database\PostgreSQL;

use Exception;
use JFactory;
use Sellacious\Cache\Storage\PostgreSQL\PostgreSQLCacheStorageRead;
use Sellacious\Database\MySQL\MySQLQueryParser;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Sort\TableSort;

defined('_JEXEC') or die;

/**
 * @package  Sellacious\Database\MySQL
 *
 * @since    2.4.0
 */
class PostgreSQLQueryParser extends MySQLQueryParser
{

	/**
	 * Parse the filter elements into where condition string
	 *
	 * @param   AbstractFilter  $filter  The filter element
	 *
	 * @return  string|null
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	public static function filter(AbstractFilter $filter): ?string
	{
		if ($filter instanceof FilterElement)
		{
			$operator = $filter->getType();

			if ($operator === 'set_not_contains')
			{
				return static::setNotContains($filter->getCol(), $filter->getValues());
			}
		}

		return parent::filter($filter);
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   string           $column  The column in which to check
	 * @param   string|string[]  $values  The list of all values to compare
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function setContains($column, $values)
	{
		$values = (array) $values;

		if (count($values) === 0)
		{
			return null;
		}

		$db  = PostgreSQLCacheStorageRead::getDbo();

		if (strpos($column, '.'))
		{
			list($col, $key) = explode('.', $column, 2);
		}
		else
		{
			$col = $column;
			$key = null;
		}

		$cmp = array();

		foreach ($values as $value)
		{
			if (is_string($value))
			{
				$value = json_encode($value);
			}

			if ($key)
			{
				$cmp[] = sprintf('(%s ::jsonb ? %s) AND ((%s ::jsonb -> %s)::jsonb @> %s)', $col, $db->q($key), $col, $db->q($key), $db->q($value));
			}
			else
			{
				$cmp[] = sprintf('%s ::jsonb @> %s', $col, $db->q($value));
			}
		}

		return 'CASE WHEN ' . $col . ' != \'\' AND ' . $col . ' ::json IS NOT NULL THEN ' . implode(' AND ', $cmp) . ' ELSE FALSE END';
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   string           $column  The column in which to check
	 * @param   string|string[]  $values  The list of all values to compare
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.6.2
	 */
	protected static function setNotContains(string $column, $values): ?string
	{
		$values = (array) $values;

		if (count($values) === 0)
		{
			return null;
		}

		$db  = PostgreSQLCacheStorageRead::getDbo();
		$cmp = array();

		foreach ($values as $value)
		{
			if (is_string($value))
			{
				$value = json_encode($value);
			}

			$cmp[] = sprintf('NOT (%s ::jsonb @> %s)', $column, $db->q($value));
		}

		return 'CASE WHEN ' . $column . ' != \'\' AND ' . $column . ' ::json IS NOT NULL THEN ' . implode(' AND ', $cmp) . ' ELSE FALSE END';
	}

	/**
	 * Parse the select elements
	 *
	 * @param   SelectField[]  $selects  The select elements
	 *
	 * @return  string[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function select(array $selects)
	{
		$cols = array();

		foreach ($selects as $select)
		{
			$jsonCol = explode('.', $select->col);
			$col     = isset($jsonCol[1]) ? sprintf('(%s::jsonb ->> %s)::%s', '"' . $jsonCol[0] . '"', "'" . $jsonCol[1] . "'", static::getCastType($select->cast)) : $select->col;

			if ($select->function)
			{
				// GROUP_CONCAT function is not supported on postgresql rather we have alternative of same
				if ($select->function === 'GROUP_CONCAT')
				{
					if ($select->partition)
					{
						$col = sprintf("%s(%s::character varying, ',') OVER (PARTITION BY %s)", 'STRING_AGG', $col, $select->partition);
					}
					else
					{
						$col = sprintf('%s(%s::character varying, \',\')', 'STRING_AGG', $col);
					}
				}
				else
				{
					if ($select->partition)
					{
						$col = sprintf("%s(%s) OVER (PARTITION BY %s)", $select->function, $col, $select->partition);
					}
					else
					{
						$col = sprintf('%s(%s)', $select->function, $col);
					}
				}
			}

			if ($select->alias)
			{
				$col = sprintf('%s AS %s', $col, $select->alias);
			}

			$cols[] = $col;
		}

		return $cols;
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   string           $column  The column in which to search for
	 * @param   string|string[]  $values  The list of values to match for
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function in($column, $values)
	{
		$db = JFactory::getDbo();

		return $values ? $column . ' in (' . implode(',', $db->q((array) $values)) . ')' : 'FALSE';
	}

	/**
	 * Generate ordering clause
	 *
	 * @param   TableSort[]  $sortBy
	 *
	 * @return  string[]
	 *
	 * @since   2.4.5
	 */
	public static function ordering(array $sortBy)
	{
		$orders = array();

		foreach ($sortBy as $sort)
		{
			if ($sort->getCast())
			{
				$cast = static::getCastType($sort->getCast());

				if ($sort->getJsonColumn())
				{
					$orders[] = sprintf('(%s::jsonb ->> %s)::%s %s', '"' . $sort->getJsonColumn() . '"', "'" . $sort->getCol() . "'", $cast, $sort->getDir() === 1 ? 'ASC' : 'DESC');
				}
				else
				{
					$orders[] = sprintf('%s::%s %s', $sort->getCol(), $cast, $sort->getDir() === 1 ? 'ASC' : 'DESC');
				}
			}
			else
			{
				if ($sort->getJsonColumn())
				{
					$orders[] = sprintf('(%s::jsonb ->> %s) %s', '"' . $sort->getJsonColumn() . '"', "'" . $sort->getCol() . "'", $sort->getDir() === 1 ? 'ASC' : 'DESC');
				}
				else
				{
					$orders[] = sprintf('%s %s', $sort->getCol(), $sort->getDir() === 1 ? 'ASC' : 'DESC');
				}
			}
		}

		return $orders;
	}

	/**
	 * Get type specific to postgresql for native types
	 *
	 * @param   string  $type  The native SQL type
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	protected static function getCastType($type)
	{
		switch($type)
		{
			case 'int':
				return 'int';
			case 'number':
			case 'float':
			case 'double':
				return 'double precision';

			default:
				return 'text';
		}
	}
}
