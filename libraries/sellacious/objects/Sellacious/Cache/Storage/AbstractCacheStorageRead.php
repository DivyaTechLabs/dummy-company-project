<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Storage;

use Exception;
use JDatabaseIterator;
use JDatabaseQuery;
use Sellacious\Cache\Reader\AbstractCacheReader;
use stdClass;

defined('_JEXEC') or die;

/**
 * Class AbstractCacheStorageRead
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
abstract class AbstractCacheStorageRead
{
	/**
	 * @var   AbstractCacheReader
	 *
	 * @since   2.4.0
	 */
	protected $reader;

	/**
	 * AbstractCacheStorage constructor
	 *
	 * @param   AbstractCacheReader  $reader
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractCacheReader $reader)
	{
		$this->setReader($reader);
	}

	/**
	 * Set the reader instance
	 *
	 * @param   AbstractCacheReader  $reader
	 *
	 * @since   2.4.0
	 */
	public function setReader(AbstractCacheReader $reader)
	{
		$this->reader = $reader;
	}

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
	abstract public function matchVersion($version);

	/**
	 * Method to load a single record found with matching filters
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function getItem();

	/**
	 * Method to load a list of records found with matching filters
	 *
	 * @param   int  $offset  The offset from where to start
	 * @param   int  $limit   The total number of records to retrieve
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function getItems($offset = 0, $limit = 0);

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
	abstract public function getIterator($offset = 0, $limit = 0);

	/**
	 * Method to find number of matching records
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	abstract public function getTotal();

	/**
	 * Get new fresh query for storage
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.0
	 */
	abstract public function getNewQuery();
}
