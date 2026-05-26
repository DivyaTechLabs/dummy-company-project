<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Sync\Compare;

use Sellacious\Schema\Schema\TableSchema;
use Sellacious\Schema\Sync\Patch\TablePatch;
use Sellacious\Schema\Sync\TableDiff;

/**
 * Class to support table comparison
 *
 * @since   2.6.0
 */
class TableComparator
{
	/**
	 * The extension owning this table
	 *
	 * @var   string
	 *
	 * @since   2.6.0
	 */
	protected string $owner;

	/**
	 * Base schema for comparison
	 *
	 * @var   ?TableSchema
	 *
	 * @since   2.6.0
	 */
	protected ?TableSchema $base = null;

	/**
	 * Target schema for comparison
	 *
	 * @var   ?TableSchema
	 *
	 * @since   2.6.0
	 */
	protected ?TableSchema $target = null;

	/**
	 * The computed differences
	 *
	 * @var   TablePatch
	 *
	 * @since   2.6.0
	 */
	protected TablePatch $patch;

	/**
	 * Constructor
	 *
	 * @param   string        $owner
	 * @param   ?TableSchema  $base
	 * @param   ?TableSchema  $live
	 *
	 * @since   2.6.0
	 */
	public function __construct(string $owner, ?TableSchema $base = null, ?TableSchema $live = null)
	{
		$this->owner  = $owner;
		$this->base   = $base;
		$this->target = $live;
	}

	/**
	 * Method to compare base schema with live/target schema
	 *
	 * @return  TablePatch
	 *
	 * @since   2.6.0
	 */
	public function compare()
	{
		if ($this->target && !$this->base)
		{
			$this->patch = new TablePatch($this->owner, $this->target);

			$this->patch->add(new TableDiff(TableDiff::TABLE_EXTRA));
		}

		if ($this->base && !$this->target)
		{
			$this->patch = new TablePatch($this->owner, $this->base);

			$this->patch->add(new TableDiff(TableDiff::TABLE_MISSING));
		}

		if ($this->base && $this->target)
		{
			$this->patch = new TablePatch($this->owner, $this->base);

			$this->compareTableAttributes();

			$this->compareColumns();

			$this->compareIndexes();
		}

		return $this->patch;
	}

	/**
	 * Method to compare the table attributes between the two schema
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	protected function compareTableAttributes()
	{
		$expected = [];
		$actual   = [];

		foreach (['engine', 'charset', 'collation', 'comment'] as $key)
		{
			if ($this->base->$key && $this->base->$key !== $this->target->$key)
			{
				$expected[$key] = $this->base->$key;
				$actual[$key]   = $this->target->$key;
			}
		}

		if ($expected)
		{
			$this->patch->add(new TableDiff(TableDiff::TABLE_ATTRIBUTE_MISMATCH, null, $expected, $actual));
		}
	}

	/**
	 * Method to compare the table columns between the two schema
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	protected function compareColumns()
	{
		$base = $this->base->columns;
		$live = $this->target->columns;

		foreach ($base as $name => $bColumn)
		{
			if (isset($live[$name]))
			{
				$this->compareColumnAttributes($name);
			}
			else
			{
				$this->patch->add(new TableDiff(TableDiff::TABLE_COLUMN_MISSING, $name));
			}
		}

		foreach ($live as $name => $cColumn)
		{
			if (!isset($base[$name]))
			{
				$this->patch->add(new TableDiff(TableDiff::TABLE_COLUMN_EXTRA, $name));
			}
		}
	}

	/**
	 * Method to compare a column's attributes between the two schema
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	protected function compareColumnAttributes($name)
	{
		$base = $this->base->columns[$name];
		$live = $this->target->columns[$name];

		$expected = [];
		$actual   = [];

		if (!$this->compareType($base['type'], $live['type']))
		{
	        $expected['type'] = $base['type'];
	        $actual['type']   = $live['type'];
	    }

		if ($base['null'] !== $live['null'])
		{
			$expected['null'] = $base['null'] ? 'Null' : 'Not Null';
			$actual['null']   = $live['null'] ? 'Null' : 'Not Null';
		}

		if ($base['default'] !== $live['default'])
		{
			$expected['default'] = ($base['default'] === null ? ($base['null'] ? 'Null' : 'None') : $base['default']);
			$actual['default']   = ($live['default'] === null ? ($live['null'] ? 'Null' : 'None') : $live['default']);
		}

		if ($base['extra'] !== $live['extra'])
		{
			$expected['extra'] = $base['extra'];
			$actual['extra']   = $live['extra'];
		}

		if ($base['comment'] !== $live['comment'])
		{
			$expected['comment'] = $base['comment'];
			$actual['comment']   = $live['comment'];
		}

		if ($expected)
		{
			$this->patch->add(new TableDiff(TableDiff::TABLE_COLUMN_ATTRIBUTE_MISMATCH, $name, $expected, $actual));
		}
	}

	/**
	 * Compare the columns' type attributes
	 *
	 * @param   string  $typeA
	 * @param   string  $typeB
	 *
	 * @return  bool
	 *
	 * @since   2.6.0
	 */
	protected function compareType($typeA, $typeB)
	{
		if ($typeA === $typeB)
		{
			return true;
		}

		[$tA, $sA, $uA] = $this->normalizeType($typeA);
		[$tB, $sB, $uB] = $this->normalizeType($typeB);

		$integer = ['int', 'tinyint', 'smallint', 'mediumint', 'bigint'];

		return in_array($tA, $integer) && $tA === $tB ? $uA === $uB : $tA === $tB && $sA === $sB;
	}

	/**
	 * Method to normalise the column type to type and size value separately
	 *
	 * @return  array  The type, size, and unsigned values as [type, size, unsigned]
	 *
	 * @since   2.6.0
	 */
	protected function normalizeType($type)
	{
		return preg_match('/^([A-Z]+)(?:\(([^)]+)\))?\s*(unsigned)?$/i', $type, $m) ? [$m[1], $m[2] ?? null, $m[3] ?? null] : [$type, null, null];
	}

	/**
	 * Method to compare the table indexes between the two schema
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	protected function compareIndexes()
	{
		$base = $this->base->indexes;
		$live = $this->target->indexes;

		foreach ($base as $name => $bIndex)
		{
			if (isset($live[$name]))
			{
				$this->compareIndexAttributes($name);
			}
			else
			{
				$this->patch->add(new TableDiff(TableDiff::TABLE_INDEX_MISSING, $name));
			}
		}

		foreach ($live as $name => $cIndex)
		{
			if (!isset($base[$name]))
			{
				$this->patch->add(new TableDiff(TableDiff::TABLE_INDEX_EXTRA, $name, null, $cIndex['column']));
			}
		}
	}

	/**
	 * Method to compare an index's attributes and fields between the two schema
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	protected function compareIndexAttributes($name)
	{
		$base = $this->base->indexes[$name];
		$live = $this->target->indexes[$name];

		$expected = [];
		$actual   = [];

		// Primary is always unique, no need to check for PRIMARY index
		if ($name !== 'PRIMARY' && $base['unique'] !== $live['unique'])
		{
			$expected['unique'] = $base['unique'] ? 'Unique' : 'Not Unique';
			$actual['unique']   = $live['unique'] ? 'Unique' : 'Not Unique';
		}

		// If type is not defined in schema, db will take the default type (usually BTREE) and this is okay
		if ($base['type'] && $base['type'] !== $live['type'])
		{
			$expected['type'] = $base['type'];
			$actual['type']   = $live['type'];
		}

		if ($expected)
		{
			$this->patch->add(new TableDiff(TableDiff::TABLE_INDEX_ATTRIBUTE_MISMATCH, $name, $expected, $actual));
		}

		if ($base['column'] != $live['column'])
		{
			$this->patch->add(new TableDiff(TableDiff::TABLE_INDEX_FIELD_MISMATCH, $name, $base['column'], $live['column']));
		}
	}
}
