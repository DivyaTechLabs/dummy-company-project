<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Search\Storage\IndexWrite;

use Exception;
use JText;
use Sellacious\Cache\Storage\MySQL\MySQLCacheStorageRead;
use Sellacious\Database\MySQL\MySQLDatabaseDriver;
use Sellacious\Search\IndexHelper;

defined('_JEXEC') or die;

class MySQLIndexWrite extends AbstractIndexWrite
{
	/**
	 * Get the storage database driver instance
	 *
	 * @return  MySQLDatabaseDriver
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getDbo()
	{
		return MySQLCacheStorageRead::getDbo();
	}

	/**
	 * Create the storage table
	 *
	 * @param   string  $tableName
	 * @param   string  $prefix
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setupTable($tableName, $prefix = 'search_index_')
	{
		parent::setupTable($tableName, $prefix);

		if ($this->isTemporary())
		{
			$tableName = $this->getTableName();

			$dbo = $this->getDbo();
			$dbo->setQuery(sprintf('DROP TABLE IF EXISTS %1$s', $tableName))->execute();

			$dbo->setQuery(sprintf('CREATE TABLE IF NOT EXISTS %1$s (term VARCHAR(90), id INT, pos INT, exact INT)', $tableName))->execute();
			$dbo->setQuery(sprintf('CREATE UNIQUE INDEX idx_%1$s_terms ON %1$s (term(90), id)', $tableName))->execute();
			$dbo->setQuery(sprintf('CREATE UNIQUE INDEX idx_%1$s_term_pos ON %1$s (term(90), id, pos)', $tableName))->execute();
			$dbo->setQuery(sprintf('CREATE UNIQUE INDEX idx_%1$s_term_pos_exact ON %1$s (term(90), id, pos, exact)', $tableName))->execute();
		}
	}

	/**
	 * Write the index in the database during full rebuild
	 *
	 * @param   string[][]  $index
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function write(array $index)
	{
		if (count($index) === 0)
		{
			return;
		}

		$dbo       = $this->getDbo();
		$tableName = $this->getTableName();
		$tuples    = array();

		foreach ($index as $row)
		{
			$tuples[] = sprintf("(%s, %d, %d, %d)", $dbo->q($row['term']), $row['id'], $row['pos'], $row['exact']);
		}

		if ($tuples)
		{
			$query = sprintf("INSERT IGNORE INTO %s (term, id, pos, exact) VALUES %s", $tableName, implode(', ', $tuples));

			$dbo->setQuery($query)->execute();
		}
	}

	/**
	 * Remove the search indexes for give items
	 *
	 * @param   int[]  $pks
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function clearIndex(array $pks)
	{
		if ($pks)
		{
			$tableName = $this->getTableName();

			$this->getDbo()->setQuery(sprintf('DELETE FROM %s WHERE id IN (%s)', $tableName, implode(', ', $pks)))->execute();
		}
	}

	/**
	 * Do any table specific finalisation process
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function finaliseTable()
	{
		if ($this->isTemporary())
		{
			$oldName = $this->getTableName();
			$newName = $this->getTableName(false);
			$version = IndexHelper::getSchemaVersion();
			$dbo     = $this->getDbo();

			$dbo->setQuery('DROP TABLE IF EXISTS ' . $dbo->qn($newName))->execute();
			$dbo->setQuery(sprintf('RENAME TABLE %s TO %s', $dbo->qn($oldName), $dbo->qn($newName)))->execute();

			$dbo->setQuery('CREATE TABLE IF NOT EXISTS schema_version (tbl_name VARCHAR(50), schema_version VARCHAR(20), PRIMARY KEY (tbl_name))')->execute();
			$dbo->setQuery('REPLACE INTO schema_version (tbl_name, schema_version) VALUES (' . $dbo->q($newName) . ', ' . $dbo->q($version) . ')')->execute();
		}
	}

	/**
	 * Create the storage table
	 *
	 * @param   bool  $temporary
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTableName($temporary = null)
	{
		if (!$this->tableName)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_SEARCH_INDEX_WRITE_TABLE_NOT_INITIALISED'));
		}

		if ($temporary === null ? $this->isTemporary() : $temporary)
		{
			return 'tmp__' . $this->tablePrefix . $this->tableName;
		}
		else
		{
			return $this->tablePrefix . $this->tableName;
		}
	}

	/**
	 * Finalise the search indexing batch
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function finalise()
	{
		// Nothing to do as this uses temporary tables instead of temporary database
	}
}
