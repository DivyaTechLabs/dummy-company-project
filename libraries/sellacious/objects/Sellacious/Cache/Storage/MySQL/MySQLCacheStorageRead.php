<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Storage\MySQL;

use Exception;
use JDatabaseIterator;
use JDatabaseQuery;
use JDatabaseQueryMysqli;
use Sellacious\Cache\Storage\AbstractCacheStorageRead;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\MySQL\MySQLDatabaseDriver;
use Sellacious\Database\MySQL\MySQLQueryParser;
use stdClass;

defined('_JEXEC') or die;

/**
 * Class MySQLCacheStorageRead
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
class MySQLCacheStorageRead extends AbstractCacheStorageRead
{
	/**
	 * Database connection object to the storage
	 *
	 * @var   MySQLDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected static $dbo;

	/**
	 * The sql statement for reading cache database
	 *
	 * @var  JDatabaseQueryMysqli
	 *
	 * @since   2.4.0
	 */
	protected $query;

	/**
	 * Method to check the schema version for the application compatibility
	 *
	 * @param   int  $version
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function matchVersion($version)
	{
		$dbo   = static::getDbo();
		$query = $dbo->getQuery(true);

		$query->select('schema_version')->from('schema_version')->where('tbl_name = ' . $dbo->q($this->reader->getName()));

		try
		{
			$value = $dbo->setQuery($query)->loadResult();

			return version_compare($value, $version, '==');
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Get the sql query bound to this object, new query if requested
	 *
	 * @param   bool  $new
	 *
	 * @return  JDatabaseQueryMysqli
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getQuery($new = false)
	{
		if ($new || !$this->query)
		{
			$parser = $this->getQueryParser();

			$tableName = $this->reader->getName();
			$selects   = $this->reader->getSelects();
			$filters   = $this->reader->getFilters();
			$groupBy   = $this->reader->getGroupBy();
			$sortBy    = $this->reader->getSortOrders();
			$joins     = $this->reader->getJoins();
			$columns   = $parser::select($selects);
			$filter    = $parser::filter($filters);
			$ordering  = $parser::ordering($sortBy);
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

			$this->query->from($this->reader->getFrom() ?: $tableName);

			if ($joins)
			{
				foreach ($joins as $join)
				{
					$this->query->join($join->type, $join->table . ' AS ' . $join->alias . ' ON ' . str_replace('@.', $tableName . '.', $join->condition));
				}
			}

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
		$dbo   = static::getDbo();
		$query = clone $this->getQuery();

		$dbo->setQuery($query, 0, 1);

		return $dbo->loadObject();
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
		$dbo   = static::getDbo();
		$query = clone $this->getQuery();

		$dbo->setQuery($query, $offset, $limit);

		return $dbo->loadObjectList();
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
		$dbo   = static::getDbo();
		$query = clone $this->getQuery();

		$dbo->setQuery($query, $offset, $limit);

		return $dbo->getIterator();
	}

	/**
	 * Method to find number of matching records
	 *
	 * @return  int
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTotal()
	{
		$dbo   = static::getDbo();
		$query = clone $this->getQuery();

		$query->clear('order');

		$sql = 'SELECT COUNT(*) FROM (' . $query . ') AS a';

		return $dbo->setQuery($sql)->loadResult();
	}

	/**
	 * Get fresh mysqli query
	 *
	 * @return  JDatabaseQuery|JDatabaseQueryMysqli|string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getNewQuery()
	{
		return $this->getDbo()->getQuery(true);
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
	public static function getDbo()
	{
		if (!static::$dbo)
		{
			$config  = ConfigHelper::getInstance('com_sellacious');
			$options = array();

			$options['host']     = $config->get('cache_mysql.host');
			$options['port']     = $config->get('cache_mysql.port');
			$options['user']     = $config->get('cache_mysql.user');
			$options['password'] = $config->get('cache_mysql.pass');
			$options['database'] = $config->get('cache_mysql.db');

			static::$dbo = MySQLDatabaseDriver::getInstance($options);
		}

		return static::$dbo;
	}
}
