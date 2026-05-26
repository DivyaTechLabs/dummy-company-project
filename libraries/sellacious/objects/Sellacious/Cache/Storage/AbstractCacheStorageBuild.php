<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache\Storage;

use Exception;
use Joomla\Registry\Registry;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Database\Table\Sort\TableSort;

defined('_JEXEC') or die;

/**
 * Class AbstractCacheStorageBuild
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
abstract class AbstractCacheStorageBuild
{
	const REBUILD_FULL = 1;

	const REBUILD_PARTIAL = 2;

	const REBUILD_PATCH = 3;

	/**
	 * The table indexes
	 *
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $indexes = [];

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
	abstract public function initialise($name, $columns);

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
	abstract public function setColumns($columns);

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
		return false;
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
	abstract public function write($name, $records, $length);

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
	abstract public function append($name, $records, $length);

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
	abstract public function replace($name, $records, $length, $removeFilter = null);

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
	abstract public function finalise($name);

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
	abstract public function remove($name, AbstractFilter $filters, $dropIfEmpty = false);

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
	abstract public function update($name, array $batch);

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
	abstract public function reorder($tableName, $orderName, array $sorts);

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
	 * @since   2.4.0
	 */
	abstract public function copy($from, $to, $columns, $filter);

	/**
	 * Set database to live and delete temporarily created database if any
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setLive()
	{
		return true;
	}

	/**
	 * Method to set the table indexes
	 *
	 * @param   $indexes
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setIndexes($indexes)
	{
		$this->indexes = $indexes;
	}
}
