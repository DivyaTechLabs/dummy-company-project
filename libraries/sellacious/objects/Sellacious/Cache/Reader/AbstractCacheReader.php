<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Reader;

defined('_JEXEC') or die;

use ArrayIterator;
use Exception;
use Iterator;
use JText;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Storage\AbstractCacheStorageRead;
use Sellacious\Database\Query\QueryBuilderTrait;
use stdClass;

/**
 * Class AbstractCacheReader
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
abstract class AbstractCacheReader
{
	use QueryBuilderTrait;

	/**
	 * Cache object name
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $name;

	/**
	 * The storage handler
	 *
	 * @var   AbstractCacheStorageRead
	 *
	 * @since   2.4.0
	 */
	protected $store;

	/**
	 * AbstractCacheReader constructor
	 *
	 * @param   string  $name  Cache object name
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($name = null)
	{
		if ($name)
		{
			$this->name = $name;
		}

		$this->store = CacheHelper::getReadStorage($this);

		$version = CacheHelper::getSchemaVersion();
		$matched = $this->store->matchVersion($version);

		if (!$matched)
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_ERROR_CACHE_OUTDATED_VERSION', $name));
		}
	}

	/**
	 * The instance name
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return $this->name;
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
		if ($this->fallacy)
		{
			return null;
		}

		return $this->store->getItem();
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
		if ($this->fallacy)
		{
			return array();
		}

		return $this->store->getItems($offset, $limit);
	}

	/**
	 * Method to load an iterator for records found with matching filters
	 *
	 * @param   int  $offset  The offset from where to start
	 * @param   int  $limit   The total number of records to retrieve
	 *
	 * @return  Iterator
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getIterator($offset = 0, $limit = 0)
	{
		if ($this->fallacy)
		{
			return new ArrayIterator;
		}

		return $this->store->getIterator($offset, $limit);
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
		if ($this->fallacy)
		{
			return 0;
		}

		return $this->store->getTotal();
	}
}
