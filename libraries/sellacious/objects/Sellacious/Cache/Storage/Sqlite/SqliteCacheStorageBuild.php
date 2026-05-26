<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Storage\Sqlite;

use Exception;
use JDatabaseQuerySqlite;
use JFile;
use JFolder;
use Joomla\Registry\Registry;
use PDO;
use PDOStatement;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Storage\AbstractCacheStorageBuild;
use Sellacious\Database\SQLite\SQLiteFunctions;
use Sellacious\Database\SQLite\SQLiteQueryParser;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Database\Table\Sort\TableSort;

defined('_JEXEC') or die;

/**
 * Class SqliteCacheStorageBuild
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
class SqliteCacheStorageBuild extends AbstractCacheStorageBuild
{
	/**
	 * PDO connection object to the storage database
	 *
	 * @var   PDO
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 * @var     string
	 *
	 * @since   2.4.0
	 */
	protected $dbName;

	/**
	 * PDO prepared statement for record insertion
	 *
	 * @var   PDOStatement
	 *
	 * @since   2.4.0
	 */
	protected $statement;

	/**
	 * Table column names
	 *
	 * @var   string[]
	 *
	 * @since   2.4.0
	 */
	protected $columns;

	/**
	 * Whether loaded storage is temporary or not
	 *
	 * @var     boolean
	 *
	 * @since   2.4.0
	 */
	protected $temporary = false;

	/**
	 * @param   string  $dbName  The name of the database to create or load
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($dbName)
	{
		$this->loadStorage($dbName);

		$this->dbName = $dbName;
	}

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
		$this->createTemporaryStorage($this->dbName);

		$this->setupTable($name, $columns);

		$this->columns   = $columns;
		$this->statement = $this->createStatement($name);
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
		try
		{
			if (!isset($this->statement))
			{
				throw new Exception('The cache build insert batch was not initialised.');
			}

			$this->dbo->beginTransaction();

			foreach ($records as $record)
			{
				$parameters = $record->toArray();

				foreach ($parameters as $key => $value)
				{
					if (!is_scalar($value))
					{
						$parameters[$key] = json_encode($value);
					}
				}

				$this->statement->execute($parameters);
			}

			$this->dbo->commit();
		}
		catch (Exception $e)
		{
			if ($this->dbo->inTransaction())
			{
				$this->dbo->rollBack();
			}

			throw $e;
		}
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
		try
		{
			$statement = $this->createStatement($name, true);

			$this->dbo->beginTransaction();

			foreach ($records as $record)
			{
				$parameters = $record->toArray();

				foreach ($parameters as $key => $value)
				{
					if (!is_scalar($value))
					{
						$parameters[$key] = json_encode($value);
					}
				}

				$statement->execute($parameters);
			}

			$this->dbo->commit();
		}
		catch (Exception $e)
		{
			if ($this->dbo->inTransaction())
			{
				$this->dbo->rollBack();
			}

			throw $e;
		}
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
		$tableExist = $this->dbo->query('pragma table_info(' . $tableName . ')')->fetchObject() !== false;

		if ($tableExist)
		{
			return false;
		}

		$cols = array('id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT');

		foreach ($columns as $col => $type)
		{
			switch ($type)
			{
				case 'int':
					$cols[] = $col . ' INT';
					break;
				case 'float':
					$cols[] = $col . ' FLOAT';
					break;
				default:
					$cols[] = $col . ' VARCHAR';
					break;
			}
		}

		return $this->dbo->exec('CREATE TABLE IF NOT EXISTS ' . $tableName . ' (' . implode(', ', $cols) . ')');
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
		$this->statement = null;

		foreach ($this->indexes as $index)
		{
			if (reset($index) === true)
			{
				array_shift($index);

				$str = 'CREATE UNIQUE INDEX IF NOT EXISTS idx_%s ON %s (%s)';
			}
			else
			{
				$str = 'CREATE INDEX IF NOT EXISTS idx_%s ON %s (%s)';
			}

			$this->dbo->exec(sprintf($str, implode('_', $index), $name, implode(', ', $index)));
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
		$query      = new JDatabaseQuerySqlite;
		$conditions = SQLiteQueryParser::filter($filters);

		$query->delete($name);

		if ($conditions)
		{
			$query->where($conditions);
		}

		$this->dbo->exec((string) $query);

		if ($dropIfEmpty)
		{
			$query = new JDatabaseQuerySqlite;

			$query->from($name)->select('COUNT(*)');

			$count = $this->dbo->exec($query);

			if ($count === 0)
			{
				$this->dbo->exec('DROP TABLE IF EXISTS ' . $name);
			}
		}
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
		foreach ($batch as $command)
		{
			$values     = $command['values'];
			$conditions = $command['conditions'];

			$query = new JDatabaseQuerySqlite;

			$query->update($name);

			foreach ($values as $key => $value)
			{
				$query->set($key . ' = ?');
			}

			if ($conditions instanceof AbstractFilter)
			{
				$where = SQLiteQueryParser::filter($conditions);

				if ($where)
				{
					$query->where($where);
				}
			}

			$ps = $this->dbo->prepare($query);

			$ps->execute(array_values($values));
		}
	}

	/**
	 * Load the cache storage database if it exists
	 *
	 * @param   string  $name  The collection name
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function createTemporaryStorage($name)
	{
		$this->temporary = true;
		$filename        = CacheHelper::getFilename($name);
		$filename        = $filename . '.tmp';

		$this->openSqliteDatabase($filename);

		$version = CacheHelper::getSchemaVersion();

		$this->dbo->exec('PRAGMA user_version = ' . (int) $version);
	}

	/**
	 * Open a connection to the sqlite database file if it exists or create one if it doesn't exist
	 *
	 * @param   string  $path  Absolute path to the database file
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function openSqliteDatabase($path)
	{
		if (!JFolder::exists(dirname($path)))
		{
			JFolder::create(dirname($path));
		}

		$dbo = new PDO('sqlite:' . $path);

		$dbo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		$dbo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

		$dbo->sqliteCreateFunction('json_val', array(SQLiteFunctions::class, 'jsonField'));
		$dbo->sqliteCreateFunction('json_in_array', array(SQLiteFunctions::class, 'jsonInArray'));
		$dbo->sqliteCreateFunction('json_in_key', array(SQLiteFunctions::class, 'jsonInKey'));
		$dbo->sqliteCreateFunction('json_intersect_array', array(SQLiteFunctions::class, 'jsonIntersectArray'));
		$dbo->sqliteCreateFunction('json_intersect_key', array(SQLiteFunctions::class, 'jsonIntersectKey'));

		$this->dbo = $dbo;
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
		$this->dbo->exec('DROP TABLE IF EXISTS ' . $tableName);

		$this->dbo->exec('VACUUM');

		$this->createTableIfNotExist($tableName, $columns);
	}

	/**
	 * Create a prepared statement from PDO instance for record inserts
	 *
	 * @param   string  $tableName  The storage table name to insert into, defaults to current db name
	 * @param   bool    $replace    Whether to create a REPLACE INTO statement instead of INSERT INTO.
	 *
	 * @return  PDOStatement
	 *
	 * @since   2.4.0
	 */
	protected function createStatement($tableName, $replace = false)
	{
		$values = ':' . implode(', :', $this->columns);

		if ($replace)
		{
			$query = sprintf('REPLACE INTO %s (%s) VALUES (%s);', $tableName, implode(', ', $this->columns), $values);
		}
		else
		{
			$query = sprintf('INSERT INTO %s (%s) VALUES (%s);', $tableName, implode(', ', $this->columns), $values);
		}

		return $this->dbo->prepare($query);
	}

	/**
	 * Replace the actual cache database with the newly created temporary cache storage
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setLive()
	{
		$filename = CacheHelper::getFilename($this->dbName);

		if (JFile::exists($filename . '.tmp'))
		{
			if (JFile::exists($filename))
			{
				JFile::delete($filename);
			}

			if (IS_WIN)
			{
				// File lock is not released at this point, so just copy! Fixes for later.
				JFile::copy($filename . '.tmp', $filename);
			}
			else
			{
				JFile::move($filename . '.tmp', $filename);
			}
		}
	}

	/**
	 * Load the cache storage database if it exists
	 *
	 * @param   string  $name  The collection name
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function loadStorage($name)
	{
		if (!$this->dbo)
		{
			$filename = CacheHelper::getFilename($name);

			$this->openSqliteDatabase($filename);
		}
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
		$ord = SQLiteQueryParser::ordering($sorts);

		$order = 'SELECT id, ROW_NUMBER() OVER(ORDER BY ' . implode(', ', $ord) . ') AS rn FROM ' . $tableName;
		$val   = 'SELECT rn FROM order_idx WHERE order_idx.id = ' . $tableName . '.id';

		$query = 'WITH order_idx AS (' . $order . ') UPDATE ' . $tableName . ' SET ' . $orderName . ' = (' . $val . ')';

		$this->dbo->exec($query);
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
		$query      = new JDatabaseQuerySqlite;
		$selects    = SQLiteQueryParser::select($columns);
		$conditions = SQLiteQueryParser::filter($filter);

		$query->from($from)->select($selects);

		if ($conditions)
		{
			$query->where($conditions);
		}

		$columns = implode(',', array_map(function($select) {
			$jsonCol = explode('.', $select->col);

			return isset($jsonCol[1]) ? $jsonCol[1] : $jsonCol[0];
		}, $columns));

		$this->dbo->exec(sprintf('INSERT INTO %s (%s) %s', $to, $columns, $query));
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
}
