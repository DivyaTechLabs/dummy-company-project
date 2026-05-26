<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Database\MySQL;

use Exception;
use JFactory;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Database\Table\Sort\TableSort;

defined('_JEXEC') or die;

/**
 * @package  Sellacious\Database\MySQL
 *
 * @since    2.4.0
 */
class MySQLQueryParser
{
	/**
	 * Parse the filter elements into where condition string
	 *
	 * @param   AbstractFilter  $filter  The filter element
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function filter(AbstractFilter $filter)
	{
		if ($filter instanceof FilterSet)
		{
			switch ($operator = $filter->getType())
			{
				case 'and':
				case 'or':
					return static::conjunct($filter->getElements(), $operator);
				case 'not':
					return static::not($filter->getElements());
			}
		}
		elseif ($filter instanceof FilterElement)
		{
			switch ($operator = $filter->getType())
			{
				case '=':
				case '!=':
				case '<':
				case '>':
				case '<=':
				case '>=':
					return static::compare($filter->getCol(), $filter->getValues(), $operator);

				case 'is':
					return static::is($filter->getCol(), $filter->getValues());

				case 'in':
					return static::in($filter->getCol(), $filter->getValues());

				case 'except':
					return static::except($filter->getCol(), $filter->getValues());

				case 'between':
					return static::between($filter->getCol(), $filter->getValues());

				case 'str_contains':
					return static::strContains($filter->getCol(), $filter->getValues());

				case 'set_contains':
					return static::setContains($filter->getCol(), $filter->getValues());

				default:
			}
		}

		return null;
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
			$col     = isset($jsonCol[1]) ? sprintf("JSON_UNQUOTE(JSON_EXTRACT(%s, '$.%s'))", $jsonCol[0], $jsonCol[1]) : $select->col;

			if ($select->function)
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

			if ($select->alias)
			{
				$col = sprintf('%s AS %s', $col, $select->alias);
			}

			$cols[] = $col;
		}

		return $cols;
	}

	/**
	 * Generate ordering clause
	 *
	 * @param   TableSort[]  $sortBy
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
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
					$orders[] = sprintf("CAST(JSON_UNQUOTE(JSON_EXTRACT(%s, '$.%s')) as %s) %s", $sort->getJsonColumn(), $sort->getCol(), $cast, $sort->getDir() === 1 ? 'ASC' : 'DESC');
				}
				else
				{
					$orders[] = sprintf('CAST(%s as %s) %s', $sort->getCol(), $cast, $sort->getDir() === 1 ? 'ASC' : 'DESC');
				}
			}
			else
			{
				if ($sort->getJsonColumn())
				{
					$orders[] = sprintf("JSON_UNQUOTE(JSON_EXTRACT(%s, '$.%s')) %s", $sort->getJsonColumn(), $sort->getCol(), $sort->getDir() === 1 ? 'ASC' : 'DESC');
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
	 * Generate filter condition fragment
	 *
	 * @param   string           $column
	 * @param   string|string[]  $values
	 * @param   string           $operator
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function compare($column, $values, $operator)
	{
		$db = JFactory::getDbo();

		return $column . ' ' . $operator . ' ' . $db->q($values);
	}

	/**
	 * Generate IS operator based filter condition fragment
	 *
	 * @param   string  $column
	 * @param   string  $values
	 *
	 * @return  string
	 *
	 * @since   2.5.0
	 */
	protected static function is($column, $values)
	{
		if ($values === true)
		{
			return $column . ' IS TRUE';
		}

		if ($values === false)
		{
			return $column . ' IS FALSE';
		}

		if ($values === null)
		{
			return $column . ' IS NULL';
		}

		return null;
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   string           $column
	 * @param   string|string[]  $values
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function in($column, $values)
	{
		$db = JFactory::getDbo();

		return $values ? $column . ' in (' . implode(',', $db->q((array) $values)) . ')' : '0';
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   string           $column
	 * @param   string|string[]  $values
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function except($column, $values)
	{
		$db = JFactory::getDbo();

		return $values ? $column . ' not in (' . implode(',', $db->q((array) $values)) . ')' : null;
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   string           $column
	 * @param   string|string[]  $values
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function between($column, $values)
	{
		$db = JFactory::getDbo();

		$values = (array) $values;

		if (count($values) !== 2)
		{
			return null;
		}

		list($min, $max) = $values;

		return '(' . $column . ' >= ' . $db->q($min) . ' and ' . $column . ' <= ' . $db->q($max) . ')';
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   string           $column
	 * @param   string|string[]  $values
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected static function strContains($column, $values)
	{
		$db = JFactory::getDbo();

		if (!is_array($values))
		{
			return $column . ' like ' . $db->q('%' . $db->escape($values, true) . '%', false);
		}
		elseif (count($values) === 1)
		{
			return $column . ' like ' . $db->q('%' . $db->escape(reset($values), true) . '%', false);
		}
		else
		{
			$and = array();

			foreach ($values as $value)
			{
				$and[] = $column . ' like ' . $db->q('%' . $db->escape($value, true) . '%', false);
			}

			return '(' . implode(' and ', $and) . ')';
		}
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   string           $column
	 * @param   string|string[]  $values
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

		$db  = JFactory::getDbo();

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
				$cmp[] = sprintf('JSON_CONTAINS(%s, %s, %s)', $db->qn($col), $db->q($value), $db->q('$.' . $key));
			}
			else
			{
				$cmp[] = sprintf('JSON_CONTAINS(%s, %s)', $db->qn($col), $db->q($value));
			}
		}

		return implode(' AND ', $cmp);
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   AbstractFilter[]  $elements
	 * @param   string            $operator
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected static function conjunct(array $elements, $operator)
	{
		$conditions = array_map(array(static::class, 'filter'), $elements);
		$pieces     = array_filter($conditions, 'strlen');

		if (count($pieces) === 0)
		{
			return null;
		}

		if (count($pieces) === 1)
		{
			reset($pieces);
		}

		return '(' . implode(' ' . $operator . ' ', $pieces) . ')';
	}

	/**
	 * Generate filter condition fragment
	 *
	 * @param   AbstractFilter[]  $elements
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected static function not(array $elements)
	{
		if (count($elements) !== 1)
		{
			return null;
		}

		$cond = static::filter(reset($elements));

		if ($cond === null)
		{
			return null;
		}

		return 'not ' . $cond;
	}

	/**
	 * Get type specific to mysql for native types
	 *
	 * @param   string  $type  The column type
	 *
	 * @return  string
	 *
	 * @since   2.4.5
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
				return 'double';

			default:
				return 'char';
		}
	}
}
