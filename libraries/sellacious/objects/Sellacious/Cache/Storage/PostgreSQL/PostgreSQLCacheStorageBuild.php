<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Storage\PostgreSQL;

use Exception;
use Joomla\Registry\Registry;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Storage\MySQL\MySQLCacheStorageBuild;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\PostgreSQL\PostgreSQLDatabaseDriver;
use Sellacious\Database\PostgreSQL\PostgreSQLQueryParser;
use Sellacious\Database\Table\Sort\TableSort;

defined('_JEXEC') or die;

/**
 * Class PostgreSQLCacheStorageBuild
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
class PostgreSQLCacheStorageBuild extends MySQLCacheStorageBuild
{
	/**
	 * Database connection object to the storage
	 *
	 * @var     PostgreSQLDatabaseDriver
	 *
	 * @since   2.5.1
	 */
	protected $dbo;

	/**
	 * Create the storage table on loaded database
	 *
	 * @param   string  $tableName  The storage table name
	 * @param   array   $columns    The table columns
	 *
	 * @return  integer|false
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function createTableIfNotExist($tableName, $columns)
	{
		$dbo    = $this->getDbo();
		$cols   = array('id SERIAL');
		$tables = $dbo->setQuery('SELECT tablename FROM pg_catalog.pg_tables')->loadColumn();

		if (in_array($tableName, $tables))
		{
			return false;
		}

		foreach ($columns as $col => $type)
		{
			switch ($type)
			{
				case 'int':
					$cols[] = $dbo->qn($col) . ' int';
					break;
				case 'float':
					$cols[] = $dbo->qn($col) . ' float';
					break;
				case 'date':
					$cols[] = $dbo->qn($col) . ' timestamp';
					break;
				default:
					$cols[] = $dbo->qn($col) . ' text';
					break;
			}
		}

		$cols[] = 'PRIMARY KEY (id)';

		$stmt = 'CREATE TABLE IF NOT EXISTS %s (%s)';

		return $dbo->setQuery(sprintf($stmt, $dbo->qn($tableName), implode(', ', $cols)))->execute();
	}

	/**
	 * Send the cache records for write in the cache database for partial update in live cache
	 *
	 * @param   string      $name     The name of the table in which we will write records
	 * @param   Registry[]  $records  List of all records that needs to be inserted
	 * @param   int         $length   Total length of records array
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function append($name, $records, $length)
	{
		$query = $this->createInsertQuery($records, $name);

		$this->getDbo()->setQuery($query)->execute();
	}

	/**
	 * Update row orders based on given sort conditions in the cache database
	 *
	 * @param   string       $tableName  The table name
	 * @param   string       $orderName  The column name in which the row index will be set
	 * @param   TableSort[]  $sorts      A list of sort columns based on which the sort order will be set
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function reorder($tableName, $orderName, array $sorts)
	{
		$dbo       = $this->getDbo();
		$tableName = $this->temporary ? 'tmp__' . $tableName : $tableName;
		$parser    = $this->getQueryParser();
		$ord       = $parser::ordering($sorts);

		$rearrangeListQuery = 'SELECT id AS cache_record_id, ROW_NUMBER() OVER(ORDER BY ' . implode(', ', $ord) . ') AS rn FROM ' . $tableName;

		// We need to perform update based on in-memory data instead of queried one
		// To reduce update time
		$dbo->setQuery('DROP TABLE IF EXISTS tmp__order_idx')->execute();
		$dbo->setQuery('CREATE TABLE IF NOT EXiSTS tmp__order_idx(cache_record_id int, rn int)')->execute();

		$insertQuery = 'INSERT INTO tmp__order_idx (cache_record_id, rn) %s';
		$dbo->setQuery(sprintf($insertQuery, $rearrangeListQuery))->execute();

		$query = 'UPDATE ' . $tableName . ' SET ' . $orderName . ' = rn FROM tmp__order_idx WHERE id = cache_record_id';

		$dbo->setQuery($query)->execute();

		$dbo->setQuery('DROP TABLE IF EXISTS tmp__order_idx')->execute();
	}

	/**
	 * Add indexes to specified table
	 *
	 * @param   string  $name  The name of table to index
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function addIndexes($name)
	{
		$dbo = $this->getDbo();

		foreach ($this->indexes as $index)
		{
			if (reset($index) === true)
			{
				array_shift($index);

				$query = sprintf('CREATE UNIQUE INDEX idx_%s_%s ON %s (%s)', $name, implode('_', $index), $name, implode(', ', $index));
			}
			else
			{
				$query = sprintf('CREATE INDEX idx_%s_%s ON %s (%s)', $name, implode('_', $index), $name, implode(', ', $index));
			}

			try
			{
				$dbo->setQuery($query)->execute();
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}
	}

	/**
	 * Replace the old table with the newly created table
	 *
	 * @param   string  $oldName  The old collection name
	 * @param   string  $newName  The new collection name
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function replaceTable($oldName, $newName)
	{
		if ($oldName !== $newName)
		{
			$dbo = $this->getDbo();

			$dbo->setQuery('DROP TABLE IF EXISTS ' . $dbo->qn($newName))->execute();

			$dbo->setQuery('ALTER TABLE ' . $dbo->qn($oldName) . ' RENAME TO ' . $dbo->qn($newName))->execute();

			$this->renameIndexes($oldName, $newName);
		}
	}

	/**
	 * Rename indexes to new names from temporary
	 * PostgreSQL indexes names are shared between all table so we cannot retain the same index name
	 * Modifying index name will allow use to use this current index name on next index rebuild
	 *
	 * @param   string  $oldName  The old table name
	 * @param   string  $newName  The new table name
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function renameIndexes($oldName, $newName)
	{
		$dbo = $this->getDbo();

		foreach ($this->indexes as $index)
		{
			$query = sprintf('ALTER INDEX idx_%s_%s RENAME TO idx_%s_%s', $oldName, implode('_', $index), $newName, implode('_', $index));

			try
			{
				$dbo->setQuery($query)->execute();
			}
			catch (Exception $e)
			{
				// Ignore
			}
		}
	}

	/**
	 * Update schema version table for given table
	 *
	 * @param   string  $name  The name of table for which version will be updated on database
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function updateSchema($name)
	{
		$dbo = $this->getDbo();

		// Update schema version
		$version = CacheHelper::getSchemaVersion();

		$dbo->setQuery('CREATE TABLE IF NOT EXISTS schema_version (tbl_name VARCHAR(50), schema_version VARCHAR(20), PRIMARY KEY (tbl_name))')
			->execute();
		$dbo->setQuery(
			sprintf(
				'INSERT INTO schema_version (tbl_name, schema_version) VALUES (%s, %s) ON CONFLICT(tbl_name) DO UPDATE SET schema_version = %s',
				$dbo->q($name),
				$dbo->q($version),
				$dbo->q($version)
			)
		)->execute();
	}

	/**
	 * Load the cache storage database if it exists
	 *
	 * @return  PostgreSQLDatabaseDriver
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getDbo()
	{
		if (!$this->dbo)
		{
			$options = array();
			$config  = ConfigHelper::getInstance('com_sellacious');

			$options['host']     = $config->get('cache_postgresql.host');
			$options['port']     = $config->get('cache_postgresql.port');
			$options['user']     = $config->get('cache_postgresql.user');
			$options['password'] = $config->get('cache_postgresql.pass');
			$options['database'] = $config->get('cache_postgresql.db');

			$this->dbo = PostgreSQLDatabaseDriver::getInstance($options);
		}

		return $this->dbo;
	}

	/**
	 * Get parser which will be used to parse query
	 *
	 * @return  PostgreSQLQueryParser
	 *
	 * @since   2.4.0
	 */
	public function getQueryParser()
	{
		return new PostgreSQLQueryParser;
	}
}
