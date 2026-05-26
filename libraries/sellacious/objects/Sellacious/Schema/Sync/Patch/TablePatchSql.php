<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Protected License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Schema\Sync\Patch;

use Sellacious\Schema\Schema\TableSchema;
use Sellacious\Schema\Sync\TableDiff;
use Joomla\CMS\Factory;

/**
 * Class to generate SQL statement(s) for table patch
 *
 * @since   2.6.0
 */
class TablePatchSql
{
	/**
	 * Generate SQL statements based on the differences
	 *
	 * @param   TablePatch  $patch
	 * @param   bool        $safe
	 *
	 * @return  string[]
	 *
	 * @since   2.6.0
	 */
	public function generate(TablePatch $patch, bool $safe = true): array
	{
		$schema     = $patch->getSchema();
		$statements = [];

		if (!$safe && $patch->getDiffs(TableDiff::TABLE_EXTRA))
		{
			$statements[] = $this->getDropTable($schema);
		}

		if ($patch->getDiffs(TableDiff::TABLE_MISSING))
		{
			$statements[] = $this->getCreateTable($schema);
		}

		if ($patch->getDiffs(TableDiff::TABLE_ATTRIBUTE_MISMATCH))
		{
			$statements[] = $this->getAlterTableAttributes($schema);
		}

		$eCol = $safe ? [] : $patch->getDiffs(TableDiff::TABLE_COLUMN_EXTRA);
		$mCol = $patch->getDiffs(TableDiff::TABLE_COLUMN_MISSING);
		$aCol = $patch->getDiffs(TableDiff::TABLE_COLUMN_ATTRIBUTE_MISMATCH);

		if ($eCol || $mCol || $aCol)
		{
			$statements[] = $this->getAlterColumns($schema, $eCol, $mCol, $aCol);
		}

		$eIndex = $patch->getDiffs(TableDiff::TABLE_INDEX_EXTRA);
		$mIndex = $patch->getDiffs(TableDiff::TABLE_INDEX_MISSING);
		$aIndex = $patch->getDiffs(TableDiff::TABLE_INDEX_ATTRIBUTE_MISMATCH);
		$kIndex = $patch->getDiffs(TableDiff::TABLE_INDEX_FIELD_MISMATCH);

		if ($eIndex || $mIndex || $aIndex || $kIndex)
		{
			$statements[] = $this->getAlterIndexes($schema, $eIndex, $mIndex, $aIndex, $kIndex);
		}

		return $statements;
	}

	/**
	 * Generate a DROP TABLE statement from given schema
	 *
	 * @param   TableSchema  $schema
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function getDropTable(TableSchema $schema): string
	{
		$db = Factory::getDbo();

		return "DROP TABLE IF EXISTS {$db->qn($schema->name)};";
	}

	/**
	 * Generate a CREATE TABLE statement from given schema
	 *
	 * @param   TableSchema  $schema
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function getCreateTable(TableSchema $schema): string
	{
		$db = Factory::getDbo();

		$columns = array_map(fn($col) => $this->getColumnDefinition($col), $schema->columns);
		$indexes = array_map(fn($idx) => $this->getIndexDefinition($idx), $schema->indexes);

		$dColumns = implode(",\n  ", $columns);
		$dIndexes = implode(",\n  ", $indexes);

		$statement  = "CREATE TABLE IF NOT EXISTS {$db->qn($schema->name)} ";
		$statement .= "(\n  $dColumns,\n  $dIndexes\n)";
		$statement .= $schema->engine ? " ENGINE=$schema->engine" : '';
		$statement .= $schema->charset ? " DEFAULT CHARACTER SET=$schema->charset" : '';
		$statement .= $schema->collation ? " COLLATE=$schema->collation" : '';

		if ($schema->comment)
		{
			$statement .= ' COMMENT=' . $db->q($schema->comment);
		}

		return $statement . ';';
	}

	/**
	 * Get an ALTER TABLE statement for table attributes
	 *
	 * @param   TableSchema  $schema
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getAlterTableAttributes(TableSchema $schema): string
	{
		$db    = Factory::getDbo();
		$parts = [
			"ENGINE={$db->q($schema->engine)}",
			"DEFAULT CHARACTER SET={$db->q($schema->charset)}",
			"COLLATE={$db->q($schema->collation)}"
		];

		if ($schema->comment)
		{
			$parts[] = 'COMMENT=' . $db->q($schema->comment);
		}

		return "ALTER TABLE {$db->qn($schema->name)}\n  " . implode(' ', $parts) . ";";
	}

	/**
	 * Get an ALTER TABLE statement for table columns
	 *
	 * @param   TableSchema  $schema
	 * @param   TableDiff[]  $eCol    Extra columns
	 * @param   TableDiff[]  $mCol    Missing columns
	 * @param   TableDiff[]  $aCol    Mismatch columns attributes
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function getAlterColumns(TableSchema $schema, array $eCol, array $mCol, array $aCol)
	{
		$db    = Factory::getDbo();
		$parts = [];

		foreach ($eCol as $col)
		{
			$parts[] = "DROP COLUMN {$db->qn($col->name)}";
		}

		foreach ($mCol as $col)
		{
			$column = $schema->columns[$col->name];
			$after  = $this->getPreviousColumn($schema, $col->name);

			$parts[] = "ADD COLUMN {$this->getColumnDefinition($column, $after)}";
		}

		foreach ($aCol as $col)
		{
			$column = $schema->columns[$col->name];
			$after  = $this->getPreviousColumn($schema, $col->name);

			$parts[] = "MODIFY COLUMN {$this->getColumnDefinition($column, $after)}";
		}

		return "ALTER TABLE {$db->qn($schema->name)}\n  " . implode(",\n  ", $parts) . ";";
	}

	/**
	 * Get an ALTER TABLE statement for table indexes
	 *
	 * @param   TableSchema  $schema
	 * @param   TableDiff[]  $eIndex  Extra index
	 * @param   TableDiff[]  $mIndex  Missing index
	 * @param   TableDiff[]  $aIndex  Mismatch index attributes
	 * @param   TableDiff[]  $kIndex  Mismatch index fields
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	public function getAlterIndexes(TableSchema $schema, array $eIndex, array $mIndex, array $aIndex, array $kIndex): string
	{
		$db     = Factory::getDbo();
		$partsD = [];
		$partsA = [];

		foreach ($eIndex as $idx)
		{
			$partsD[$idx->name] = "DROP INDEX {$db->qn($idx->name)}";
		}

		foreach ($mIndex as $idx)
		{
			$index = $schema->indexes[$idx->name];

			$partsA[$idx->name] = "ADD {$this->getIndexDefinition($index)}";
		}

		foreach ($aIndex as $idx)
		{
			$index = $schema->indexes[$idx->name];

			$partsD[$idx->name] = "DROP INDEX {$db->qn($idx->name)}";
			$partsA[$idx->name] = "ADD {$this->getIndexDefinition($index)}";
		}

		foreach ($kIndex as $idx)
		{
			$index = $schema->indexes[$idx->name];

			$partsD[$idx->name] = "DROP INDEX {$db->qn($idx->name)}";
			$partsA[$idx->name] = "ADD {$this->getIndexDefinition($index)}";
		}

		$parts = array_merge(array_values($partsD), array_values($partsA));

		return "ALTER TABLE {$db->qn($schema->name)}\n  " . implode(",\n  ", array_values($parts)) . ";";
	}

	/**
	 * Generate a column definition for use in CREATE TABLE or ALTER statement
	 *
	 * @param   array    $column
	 * @param   ?string  $after
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function getColumnDefinition(array $column, ?string $after = null): string
	{
		$db = Factory::getDbo();

		$definition = $db->qn($column['name']) . ' ' . $column['type'];

		$isNullable = isset($column['null']) && $column['null'];

		$definition .= $isNullable ? ' NULL' : ' NOT NULL';

		if (array_key_exists('default', $column))
		{
			if ($column['default'] === null)
			{
				if ($isNullable)
				{
					$definition .= ' DEFAULT NULL';
				}
			}
			elseif (strtoupper($column['default']) === 'CURRENT_TIMESTAMP()' || strtoupper($column['default']) === 'CURRENT_TIMESTAMP')
			{
				$definition .= ' DEFAULT CURRENT_TIMESTAMP';
			}
			else
			{
				$definition .= ' DEFAULT ' . (is_numeric($column['default']) ? $column['default'] : $db->q($column['default']));
			}
		}

		if (isset($column['extra']) && $column['extra'] !== '')
		{
			$definition .= ' ' . $column['extra'];
		}

		if (isset($column['comment']) && $column['comment'] !== '')
		{
			$definition .= ' COMMENT ' . $db->q($column['comment']);
		}

		if ($after !== null)
		{
			$definition .= $after === '' ? ' FIRST' : ' AFTER ' . $db->qn($after);
		}

		return $definition;
	}

	/**
	 * Generate an index definition for use in CREATE TABLE or ALTER statement
	 *
	 * @param   array  $index
	 *
	 * @return  string
	 *
	 * @since   2.6.0
	 */
	protected function getIndexDefinition(array $index): string
	{
		$db = Factory::getDbo();

		$definition = '';

		if (strtoupper($index['name']) === 'PRIMARY')
		{
			$definition .= 'PRIMARY KEY';
		}
		elseif ($index['unique'])
		{
			$definition .= 'UNIQUE KEY ' . $db->qn($index['name']);
		}
		elseif (strtoupper($index['type']) === 'FULLTEXT')
		{
			$definition .= 'FULLTEXT KEY ' . $db->qn($index['name']);
		}
		elseif (strtoupper($index['type']) === 'SPATIAL')
		{
			$definition .= 'SPATIAL KEY ' . $db->qn($index['name']);
		}
		else
		{
			$definition .= 'KEY ' . $db->qn($index['name']);
		}

		$definition .= ' (' . implode(', ', array_map([$db, 'qn'], $index['column'])) . ')';

		if (strtoupper($index['name']) !== 'PRIMARY' && in_array(strtoupper($index['type']), ['BTREE', 'HASH']))
		{
			$definition .= ' USING ' . strtoupper($index['type']);
		}

		return $definition;
	}

	/**
	 * Get the name of the column that appears immediately before the specified column in the schema
	 *
	 * @param   TableSchema  $schema
	 * @param   string       $column
	 *
	 * @return  string  Name of the previous column, or empty string if it's the first column
	 *
	 * @since   2.6.0
	 */
	protected function getPreviousColumn(TableSchema $schema, string $column): ?string
	{
		$columns = array_keys($schema->columns);
		$index   = array_search($column, $columns, true);

		return $index === false || $index === 0 ? '' : $columns[$index - 1];
	}
}
