<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Search\Indexer;

use Exception;
use Sellacious\Search\SearchIndex;
use Sellacious\Search\Storage\IndexWrite\AbstractIndexWrite;
use Sellacious\Utilities\Timer;

defined('_JEXEC') or die;

/**
 * Abstract class for search indexers
 *
 * @since   2.4.0
 */
abstract class AbstractSearchIndexer
{
	/**
	 * Name of the indexer
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $name;

	/**
	 * The timer instance
	 *
	 * @var   Timer
	 *
	 * @since   2.4.0
	 */
	protected $timer;

	/**
	 * The search index object to collect search keywords for indexing
	 *
	 * @var   SearchIndex
	 *
	 * @since   2.4.0
	 */
	protected $index;

	/**
	 * AbstractSearchIndexer constructor
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct()
	{
		// Do not remove, placeholder for future implementation
	}

	/**
	 * Method to get the indexer name
	 *
	 * @return  string  The name of the dispatcher
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		if (empty($this->name))
		{
			$r = null;

			if (preg_match('/([^\\\]+)SearchIndexer$/i', static::class, $r))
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
	 * Set the timer instance for logging, if not set logging will not be stored
	 *
	 * @param   Timer  $timer
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setTimer(Timer $timer)
	{
		$this->timer = $timer;
	}

	/**
	 * Add log message
	 *
	 * @param   string  $message
	 * @param   string  $type
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function enqueueMessage($message, $type = 'info')
	{
		if ($this->timer instanceof Timer)
		{
			$this->timer->enqueueMessage($message, $type);
		}
	}

	/**
	 * Generate search index for searches
	 *
	 * @param   AbstractIndexWrite  $storage
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function buildIndex(AbstractIndexWrite $storage)
	{
		$this->setupIndex($storage);

		$this->index();

		$storage->finaliseTable();
	}

	/**
	 * Refresh search index for searches
	 *
	 * @param   AbstractIndexWrite  $storage
	 * @param   int[]               $items
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function refreshIndex(AbstractIndexWrite $storage, array $items = array())
	{
		// Calling with empty items array will result in full re-index
		if ($items)
		{
			$this->setupIndex($storage);

			$storage->clearIndex($items);

			$this->index($items);

			$storage->finaliseTable();
		}
	}

	/**
	 * Set up an index object
	 *
	 * @param   AbstractIndexWrite  $storage
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function setupIndex(AbstractIndexWrite $storage)
	{
		$storage->setupTable($this->getName());

		$this->index = new SearchIndex($this, $storage);
	}

	/**
	 * Perform the index operation by adding keywords to $index object
	 *
	 * @param   int[]  $pks
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract protected function index(array $pks = array());
}
