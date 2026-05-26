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
use JDatabaseIterator;
use JDatabaseQuerySqlite;
use JText;
use PDO;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Exception\CacheMissingException;
use Sellacious\Cache\Reader\AbstractCacheReader;
use Sellacious\Cache\Storage\AbstractCacheStorageRead;
use Sellacious\Database\SQLite\SQLiteDatabaseDriver;
use Sellacious\Database\SQLite\SQLiteFunctions;
use Sellacious\Database\SQLite\SQLiteQueryParser;
use Sellacious\Search\Storage\IndexWrite\SQLiteIndexWrite;
use stdClass;

defined('_JEXEC') or die;

/**
 * Class SqliteCacheStorageRead
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
class SqliteCacheStorageRead extends AbstractCacheStorageRead
{
	/**
	 * Database connection object to the storage database
	 *
	 * @var   SQLiteDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected $db;

	/**
	 * The sql statement for reading cache database
	 *
	 * @var  JDatabaseQuerySqlite
	 *
	 * @since   2.4.0
	 */
	protected $query;

	/**
	 * AbstractCacheStorage constructor
	 *
	 * @param   AbstractCacheReader  $reader  Cache Reader
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractCacheReader $reader)
	{
		parent::__construct($reader);

		$filename = CacheHelper::getFilename($this->reader->getName());

		$this->openSqliteDatabase($filename);
	}

	/**
	 * Method to check the schema version for the application compatibility
	 *
	 * @param   int  $version  Version
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function matchVersion($version)
	{
		$value = $this->db->setQuery('PRAGMA user_version')->loadResult();

		return version_compare($value, $version, '==');
	}

	/**
	 * Get the sql query bound to this object, new query if requested
	 *
	 * @param   bool  $new  Is new query
	 *
	 * @return  JDatabaseQuerySqlite
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getQuery($new = false)
	{
		if ($new || !$this->query)
		{
			$tableName = $this->reader->getFrom() ?: $this->reader->getName();
			$selects   = $this->reader->getSelects();
			$filters   = $this->reader->getFilters();
			$groupBy   = $this->reader->getGroupBy();
			$sortBy    = $this->reader->getSortOrders();
			$columns   = SQLiteQueryParser::select($selects);
			$filter    = SQLiteQueryParser::filter($filters);
			$ordering  = SQLiteQueryParser::ordering($sortBy);
			$distinct  = $this->reader->distinct();

			$this->query = clone $this->reader->getQuery();

			if ($columns)
			{
				if ($distinct)
				{
					$col = array_shift($columns);

					$this->query->select('DISTINCT ' . $col);
				}

				$this->query->select($columns);
			}
			else
			{
				$this->query->select($distinct ? 'DISTINCT *' : '*');
			}

			$this->query->from($tableName);

			if ($filter)
			{
				$this->query->where($filter);
			}

			if ($groupBy)
			{
				$this->query->group($groupBy);
			}

			if ($ordering)
			{
				$this->query->order($ordering);
			}
		}

		return $this->query;
	}

	/**
	 * Method to load a single record found with matching filters
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getItem()
	{
		$query = clone $this->getQuery();

		$this->db->setQuery($query, 0, 1);

		return $this->db->loadObject();
	}

	/**
	 * Method to load a list of records found with matching filters
	 *
	 * @param   int  $offset  The called method
	 * @param   int  $limit   The array of arguments passed to the method
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getItems($offset = 0, $limit = 0)
	{
		$query = clone $this->getQuery();

		$this->db->setQuery($query, $offset, $limit);

		return $this->db->loadObjectList();
	}

	/**
	 * Method to load an iterator for records found with matching filters
	 *
	 * @param   int  $offset  The offset from where to start
	 * @param   int  $limit   The total number of records to retrieve
	 *
	 * @return  JDatabaseIterator
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getIterator($offset = 0, $limit = 0)
	{
		$query = clone $this->getQuery();

		$this->db->setQuery($query, $offset ?: null, $limit ?: null);

		return $this->db->getIterator();
	}

	/**
	 * Method to find number of matching records
	 *
	 * @return  integer
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTotal()
	{
		$query = clone $this->getQuery();

		$sql = $this->db->getQuery(true);
		$sql->select('COUNT(*)')->from($query, 'a');

		return $this->db->setQuery($sql)->loadResult();
	}

	/**
	 * Open a connection to the sqlite database file if it exists or create one if it doesn't exist
	 *
	 * @param   string  $path  Absolute path for the database file
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function openSqliteDatabase($path)
	{
		if (!file_exists($path))
		{
			throw new CacheMissingException(JText::sprintf('COM_SELLACIOUS_ERROR_CACHE_MISSING_DATABASE', $this->reader->getName()));
		}

		$db = SQLiteDatabaseDriver::getInstance(array('database' => $path));

		$db->setOption(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		$db->setOption(PDO::ATTR_CASE, PDO::CASE_LOWER);

		$db->addFunction('json_val', array(SQLiteFunctions::class, 'jsonField'));
		$db->addFunction('json_in_array', array(SQLiteFunctions::class, 'jsonInArray'));
		$db->addFunction('json_in_key', array(SQLiteFunctions::class, 'jsonInKey'));
		$db->addFunction('json_intersect_array', array(SQLiteFunctions::class, 'jsonIntersectArray'));
		$db->addFunction('json_intersect_key', array(SQLiteFunctions::class, 'jsonIntersectKey'));

		$currentDatabases = $db->setQuery('PRAGMA database_list')->loadObjectList('name');

		if (!array_key_exists('idx_db', $currentDatabases))
		{
			$idxPath = SQLiteIndexWrite::getFilename('search');
			$db->setQuery("ATTACH '{$idxPath}' AS idx_db")->execute();
		}

		$this->db = $db;
	}

	/**
	 * Get fresh sqlite query
	 *
	 * @return  JDatabaseQuerySqlite
	 *
	 * @since   2.4.0
	 */
	public function getNewQuery()
	{
		return new JDatabaseQuerySqlite;
	}
}
