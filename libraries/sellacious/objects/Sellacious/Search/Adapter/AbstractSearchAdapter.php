<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Search\Adapter;

use Exception;
use Iterator;
use Joomla\Registry\Registry;
use Sellacious\Search\Storage\IndexRead\AbstractIndexRead;
use stdClass;

defined('_JEXEC') or die;

/**
 * Abstract class for search adapters
 *
 * @since   1.7.0
 */
abstract class AbstractSearchAdapter
{
	/**
	 * Name of the adapter
	 *
	 * @var   string
	 *
	 * @since   1.7.0
	 */
	protected $name;

	/**
	 * Index storage reader
	 *
	 * @var  AbstractIndexRead
	 *
	 * @since   2.4.0
	 */
	protected $storage;

	/**
	 * The search keyword
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $keyword;

	/**
	 * Additional filters for the search
	 *
	 * @var   Registry
	 *
	 * @since   1.7.0
	 */
	protected $filters;

	/**
	 * Total number of records to skip
	 *
	 * @var   int
	 *
	 * @since   1.7.0
	 */
	protected $start;

	/**
	 * Maximum number of records to return
	 *
	 * @var   int
	 *
	 * @since   1.7.0
	 */
	protected $limit;

	/**
	 * Total number of matching records found
	 *
	 * @var   int
	 *
	 * @since   1.7.0
	 */
	protected $total;

	/**
	 * The keyword matching record ids
	 *
	 * @var  int[]
	 *
	 * @since   2.4.0
	 */
	protected $pks;

	/**
	 * The iterator after applying all the filters
	 *
	 * @var    Iterator
	 *
	 * @since   1.7.0
	 */
	protected $iterator;

	/**
	 * The keyword matching record objects
	 *
	 * @var  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected $items;

	/**
	 * AbstractSearchAdapter constructor
	 *
	 * @param   AbstractIndexRead  $storage
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function __construct(AbstractIndexRead $storage)
	{
		// Keep placeholder for future improvements
		$this->storage = $storage;
	}

	/**
	 * Method to get the adapter name
	 *
	 * @return  string  The name of the dispatcher
	 *
	 * @since   1.7.0
	 */
	public function getName()
	{
		if (empty($this->name))
		{
			$r = null;

			if (preg_match('/([^\\\]+)SearchAdapter$/i', static::class, $r))
			{
				$this->name = strtolower($r[1]);
			}
			else
			{
				$this->name = md5(static::class);
			}
		}

		return $this->name;
	}

	/**
	 * Set the search keyword
	 *
	 * @param   string  $keyword
	 *
	 * @return  static
	 *
	 * @since   2.4.0
	 */
	public function setKeyword($keyword)
	{
		$this->keyword = $keyword;

		$this->clearStat();

		return $this;
	}

	/**
	 * Set additional filter values to limit the search
	 *
	 * @param   array  $filters  The filter values to be set
	 *
	 * @return  static
	 *
	 * @since   1.7.0
	 */
	public function setFilters(array $filters)
	{
		$this->filters = new Registry($filters);

		$this->clearStat();

		return $this;
	}

	/**
	 * Set list offset and limit to limit the search
	 *
	 * @param   int  $start  List offset for paginated results
	 * @param   int  $limit  List limits for paginated results
	 *
	 * @return  static
	 *
	 * @since   1.7.0
	 */
	public function setRange($start = 0, $limit = 0)
	{
		$this->start = $start;
		$this->limit = $limit;

		$this->clearStat();

		return $this;
	}

	/**
	 * Execute the search query to set the matching records list and total count
	 *
	 * @return  void
	 *
	 * @since   1.7.0
	 */
	abstract protected function execute();

	/**
	 * Prepare the search result objects for the matched records
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.7.0
	 */
	abstract public function load();

	/**
	 * Get total number of matching records
	 *
	 * @return  int
	 *
	 * @since   1.7.0
	 */
	public function getTotal()
	{
		return $this->total;
	}

	/**
	 * Get list of matching records
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public function getItems()
	{
		return $this->items;
	}

	/**
	 * Find the records matching the given keywords
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function search()
	{
		$this->clearStat();

		$this->pks = $this->getMatches();

		$this->execute();
	}

	/**
	 * Find the records matching the given keywords
	 *
	 * @param   string  $tableName
	 *
	 * @return  int[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getMatches($tableName = null)
	{
		if ($tableName === null)
		{
			$tableName = $this->getName();
		}

		$this->storage->useTable($tableName);

		return $this->storage->getMatches($this->keyword);
	}

	/**
	 * Method to clear the query result and related values
	 * Called when a query parameter is modified
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function clearStat()
	{
		$this->total    = null;
		$this->pks      = null;
		$this->items    = null;
		$this->iterator = null;
	}
}
