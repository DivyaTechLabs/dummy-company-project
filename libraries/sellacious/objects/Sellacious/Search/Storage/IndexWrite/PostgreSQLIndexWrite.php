<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Search\Storage\IndexWrite;

use Exception;
use Sellacious\Cache\Storage\PostgreSQL\PostgreSQLCacheStorageRead;
use Sellacious\Database\PostgreSQL\PostgreSQLDatabaseDriver;
use Sellacious\Search\IndexHelper;

defined('_JEXEC') or die;

class PostgreSQLIndexWrite extends MySQLIndexWrite
{
	/**
	 * Get the storage database driver instance
	 *
	 * @return  PostgreSQLDatabaseDriver
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getDbo()
	{
		return PostgreSQLCacheStorageRead::getDbo();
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
		$this->tableName   = $tableName;
		$this->tablePrefix = $prefix;

		if ($this->isTemporary())
		{
			$tableName = $this->getTableName();

			$dbo = $this->getDbo();
			$dbo->setQuery(sprintf('DROP TABLE IF EXISTS %1$s', $tableName))->execute();

			$dbo->setQuery(sprintf('CREATE TABLE IF NOT EXISTS %1$s (term VARCHAR, id INT, pos INT, exact INT)', $tableName))->execute();
			$dbo->setQuery(sprintf('CREATE UNIQUE INDEX idx_%1$s_terms ON %1$s (term, id)', $tableName))->execute();
			$dbo->setQuery(sprintf('CREATE UNIQUE INDEX idx_%1$s_term_pos ON %1$s (term, id, pos)', $tableName))->execute();
			$dbo->setQuery(sprintf('CREATE UNIQUE INDEX idx_%1$s_term_pos_exact ON %1$s (term, id, pos, exact)', $tableName))->execute();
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
		try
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
				$key = $row['term'] . '-' . $row['id'];

				// As we dont have INSERT IGNORE INTO in postgresql, we need to make sure to avoid duplicates in single query
				if (!isset($tuples[$key]))
				{
					$tuples[$key] = sprintf("(%s, %d, %d, %d)", $dbo->q($row['term']), $row['id'], $row['pos'], $row['exact']);
				}
			}

			if ($tuples)
			{
				$query = sprintf("INSERT INTO %s (term, id, pos, exact) VALUES %s ON CONFLICT (term, id) DO NOTHING", $tableName, implode(', ', $tuples));

				$dbo->setQuery($query)->execute();
			}
		}
		catch (Exception $e)
		{
			// Do Nothing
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

			$dbo->setQuery(sprintf('DROP TABLE IF EXISTS %s', $newName))->execute();
			$dbo->setQuery(sprintf('ALTER TABLE %s RENAME TO %s', $oldName, $newName))->execute();

			// PostgreSQL indexes names are shared between all table so we cannot retain the index name.
			// Modifying index name will allow use to use this current index name on next index rebuild.
			$dbo->setQuery(sprintf('ALTER INDEX idx_%1$s_terms RENAME TO idx_%2$s_terms', $oldName, $newName))->execute();
			$dbo->setQuery(sprintf('ALTER INDEX idx_%1$s_term_pos RENAME TO idx_%2$s_term_pos', $oldName, $newName))->execute();
			$dbo->setQuery(sprintf('ALTER INDEX idx_%1$s_term_pos_exact RENAME TO idx_%2$s_term_pos_exact', $oldName, $newName))->execute();

			$dbo->setQuery('CREATE TABLE IF NOT EXISTS schema_version (tbl_name VARCHAR(50), schema_version VARCHAR(20), PRIMARY KEY (tbl_name))')->execute();
			$dbo->setQuery('INSERT INTO schema_version (tbl_name, schema_version) VALUES (' . $dbo->q($newName) . ', ' . $dbo->q($version) . ') ON CONFLICT(tbl_name) DO UPDATE SET schema_version = ' . $dbo->q($version))->execute();
		}
	}
}
