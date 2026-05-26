<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Storage\MySQL;

use Exception;
use JDatabaseQuery;
use Joomla\Registry\Registry;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Storage\AbstractCacheStorageBuild;
use Sellacious\Database\MySQL\MySQLDatabaseDriver;
use Sellacious\Database\MySQL\MySQLQueryParser;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Database\Table\Sort\TableSort;

defined('_JEXEC') or die;

/**
 * Class MySQLCacheStorageBuild
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
class MySQLCacheStorageBuild extends AbstractCacheStorageBuild
{
	/**
	 * Database connection object to the storage
	 *
	 * @var   MySQLDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 * Table column names
	 *
	 * @var   string[]
	 *
	 * @since   2.4.0
	 */
	protected $columns = [];

	/**
	 * Flag to indicate we are working with temporary table
	 *
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected $temporary;

	/**
	 * Mark the beginning of a cache rebuild and let the storage handler prepare itself
	 *
	 * @param   string  $name     The table name
	 * @param   array   $columns  The table columns
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function initialise($name, $columns)
	{
		$this->temporary = true;
		$this->columns   = $columns;

		$this->setupTable($name, $columns);
	}

	/**
	 * Send the cache records for write in the cache database during full rebuild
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
	public function write($name, $records, $length)
	{
		$query = $this->createInsertQuery($records, $name);

		$this->getDbo()->setQuery($query)->execute();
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

		$this->getDbo()->setQuery(str_ireplace('INSERT INTO ', 'REPLACE INTO ', $query))->execute();
	}

	/**
	 * Send the cache records for write in the cache and also remove some records
	 * from the cache database for partial update in live cache
	 *
	 * @param   string          $name          The name of the table in which we will update records
	 * @param   Registry[]      $records       List of all records that needs to be updated
	 * @param   int             $length        Total length of records array
	 * @param   AbstractFilter  $removeFilter  Filter that will be used to remove existing records while update
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function replace($name, $records, $length, $removeFilter = null)
	{
		$this->remove($name, $removeFilter);

		$this->append($name, $records, $length);
	}

	/**
	 * Mark the end of cache rebuild and let the storage handler perform any post-write cleanup etc
	 *
	 * @param   string  $name  The collection name
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function finalise($name)
	{
		$tbl = $this->temporary ? 'tmp__' . $name : $name;

		$this->addIndexes($tbl);

		$this->replaceTable($tbl, $name);

		$this->updateSchema($name);
	}

	/**
	 * Update schema version table for given table
	 *
	 * @param   string  $name  Name of table to look for version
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
		$dbo->setQuery('REPLACE INTO schema_version (tbl_name, schema_version) VALUES (' . $dbo->q($name) . ', ' . $dbo->q($version) . ')')
			->execute();
	}

	/**
	 * Add indexes to specified table
	 *
	 * @param   string  $name  Name of table in which indexing will be applied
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

				$query = sprintf('CREATE UNIQUE INDEX idx_%s ON %s (%s)', implode('_', $index), $name, implode(', ', $index));
			}
			else
			{
				$query = sprintf('CREATE INDEX idx_%s ON %s (%s)', implode('_', $index), $name, implode(', ', $index));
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
	 * Method to delete a list of records with matching filters
	 *
	 * @param   string          $name         Name of table from which we will remove records
	 * @param   AbstractFilter  $filters      To filter records while deleting
	 * @param   boolean         $dropIfEmpty  Whether to drop the table if its empty
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function remove($name, AbstractFilter $filters, $dropIfEmpty = false)
	{
		$dbo    = $this->getDbo();
		$query  = $dbo->getQuery(true);
		$parser = $this->getQueryParser();

		$conditions = $parser::filter($filters);

		$query->delete($name);

		if ($conditions)
		{
			$query->where($conditions);
		}

		$dbo->setQuery($query)->execute();

		if ($dropIfEmpty)
		{
			$query = $dbo->getQuery(true);

			$query->from($name)->select('count(*)');

			$count = (int) $dbo->setQuery($query)->loadResult();

			if ($count === 0)
			{
				$dbo->setQuery('DROP TABLE IF EXISTS ' . $dbo->qn($name))->execute();
			}
		}
	}

	/**
	 * Get parser which will be used to parse query
	 *
	 * @return  MySQLQueryParser
	 *
	 * @since   2.4.0
	 */
	public function getQueryParser()
	{
		return new MySQLQueryParser;
	}

	/**
	 * Update some cache records in the cache database
	 *
	 * @param   string  $name   The table name
	 * @param   array   $batch  A list of updates each containing [values, conditions]
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function update($name, array $batch)
	{
		$dbo = $this->getDbo();

		foreach ($batch as $command)
		{
			$values     = $command['values'];
			$conditions = $command['conditions'];

			$query = $dbo->getQuery(true);

			$query->update($name);

			foreach ($values as $key => $value)
			{
				$query->set($dbo->qn($key) . ' = ' . $dbo->q(is_array($value) ? json_encode($value) : $value));
			}

			if ($conditions instanceof AbstractFilter)
			{
				$parser = $this->getQueryParser();
				$where  = $parser->filter($conditions);

				if ($where)
				{
					$query->where($where);
				}
			}

			$dbo->setQuery($query)->execute();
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

			$dbo->setQuery('RENAME TABLE ' . $dbo->qn($oldName) . ' TO ' . $dbo->qn($newName))->execute();
		}
	}

	/**
	 * Create the storage table
	 *
	 * @param   string  $tableName  The storage table name
	 * @param   array   $columns    The table columns
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function setupTable($tableName, array $columns)
	{
		$dbo = $this->getDbo();
		$tbl = $this->temporary ? 'tmp__' . $tableName : $tableName;

		$dbo->setQuery('DROP TABLE IF EXISTS ' . $dbo->qn($tbl))->execute();

		$this->createTableIfNotExist($tbl, $columns);
	}


	/**
	 * Load columns for table in cache
	 * This loaded columns will be considered for insert/update queries
	 *
	 * @param   array  $columns  The table columns
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setColumns($columns)
	{
		$this->columns = $columns;
	}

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
		$cols   = array('id int(11) NOT NULL AUTO_INCREMENT');
		$tables = $dbo->setQuery("SHOW TABLES")->loadColumn();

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
					$cols[] = $dbo->qn($col) . ' double';
					break;
				case 'date':
					$cols[] = $dbo->qn($col) . ' timestamp';
					break;
				default:
					$cols[] = $dbo->qn($col) . ' mediumtext';
					break;
			}
		}

		$cols[] = 'PRIMARY KEY (id)';

		$stmt = 'CREATE TABLE IF NOT EXISTS %s (%s) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

		return $dbo->setQuery(sprintf($stmt, $dbo->qn($tableName), implode(', ', $cols)))->execute();
	}

	/**
	 * Load the cache storage database if it exists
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
	 * Create insert query for cache records
	 *
	 * @param   array   $records    List of all records that needs to be inserted
	 * @param   string  $tableName  The name of table in which to insert
	 *
	 * @return  JDatabaseQuery
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function createInsertQuery(array $records, $tableName)
	{
		$dbo   = $this->getDbo();
		$query = $dbo->getQuery(true);
		$first = true;

		foreach ($records as $record)
		{
			$parameters = $record->toArray();

			ksort($parameters);

			if ($first === true)
			{
				$first = false;
				$tbl   = $this->temporary ? 'tmp__' . $tableName : $tableName;

				$query->insert($tbl)->columns(array_keys($this->columns));
			}

			$values = array();

			foreach ($this->columns as $col => $type)
			{
				$unsupportedDate   = $type === 'date' && $parameters[$col] === '0000-00-00 00:00:00';
				$unsupportedNumber = ($type === 'double' || $type === 'float' || $type === 'int') && ($parameters[$col] === '' || !isset($parameters[$col]));

				if (($unsupportedDate || $unsupportedNumber) && !($dbo instanceof MySQLDatabaseDriver))
				{
					// We wont be quoting NULL values so that it wont be replaced by empty strings
					$values[$col] = 'NULL';
				}
				elseif (isset($parameters[$col]) && !is_scalar($parameters[$col]))
				{
					$values[$col] = $dbo->quote(json_encode($parameters[$col]));
				}
				else
				{
					$values[$col] = isset($parameters[$col]) ? $dbo->quote($parameters[$col]) : 'NULL';
				}
			}

			$query->values(implode(', ', array_values($values)));
		}

		return $query;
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
		$dbo    = $this->getDbo();
		$query  = $dbo->getQuery(true);
		$parser = $this->getQueryParser();
		$tbl    = $this->temporary ? 'tmp__' . $tableName : $tableName;

		$query->update($tbl)
			->set($dbo->qn($orderName) . ' = (@rownum := 1 + @rownum)')
			->where('0 = (@rownum := 0)')
			->order($parser::ordering($sorts));

		$dbo->setQuery($query)->execute();
	}

	/**
	 * Copy data from one table to another
	 *
	 * @param   string          $from     Table from which we will select the data
	 * @param   string          $to       Target table where you want to copy data
	 * @param   array           $columns  List of all columns that needs to be copied
	 * @param   AbstractFilter  $filter   Filter data that you want to copy from one table to another
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function copy($from, $to, $columns, $filter)
	{
		$from       = $this->temporary ? 'tmp__' . $from : $from;
		$to         = $this->temporary ? 'tmp__' . $to : $to;
		$dbo        = $this->getDbo();
		$parser     = $this->getQueryParser();
		$selects    = $parser::select($columns);
		$conditions = $parser::filter($filter);
		$query      = $dbo->getQuery(true)->from($dbo->qn($from))->select($selects);

		if ($conditions)
		{
			$query->where($conditions);
		}

		$columns = implode(',', $dbo->qn(array_map(function($select) {
			$jsonCol = explode('.', $select->col);

			return $jsonCol[1] ?? $jsonCol[0];
		}, $columns)));

		$dbo->setQuery(sprintf('INSERT INTO %s (%s) %s', $dbo->qn($to), $columns, $query))->execute();
	}
}
