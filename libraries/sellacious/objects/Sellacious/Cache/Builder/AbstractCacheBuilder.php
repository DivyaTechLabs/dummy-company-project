<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Builder;

defined('_JEXEC') or die;

use Exception;
use JFactory;
use Joomla\CMS\Application\CliApplication;
use Joomla\Registry\Registry;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Storage\AbstractCacheStorageBuild;
use Sellacious\Database\Table\Filter\AbstractFilter;
use Sellacious\Exception\ProcessAbortedException;
use Sellacious\Process\ProcessLock;
use Sellacious\Utilities\Timer;

/**
 * Class AbstractCacheBuilder
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
abstract class AbstractCacheBuilder
{
	/**
	 * Cache object name
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected string $name;

	/**
	 * Process lock instance
	 *
	 * @var   ?ProcessLock
	 *
	 * @since   2.5.4
	 */
	protected ?ProcessLock $lock = null;

	/**
	 * Names of the columns names to be used in the cache table
	 *
	 * @var   string[]
	 *
	 * @since   2.4.0
	 */
	protected array $columns = [];

	/**
	 * Record index to track how many records are currently appended. Not using <var>count($records)</var> intentionally
	 *
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected int $cursor = 0;

	/**
	 * Records queued to be added to the cache table
	 *
	 * @var   Registry[]
	 *
	 * @since   2.4.0
	 */
	protected array $records = [];

	/**
	 * Number of records to hold before writing out data to the cache table. Zero value means no auto writing.
	 *
	 * @var   int
	 *
	 * @since   2.4.0
	 */
	protected int $implicitFlush = 0;

	/**
	 * The storage handler
	 *
	 * @var   ?AbstractCacheStorageBuild
	 *
	 * @since   2.4.0
	 */
	protected ?AbstractCacheStorageBuild $store;

	/**
	 * A list time taken in seconds for each reported adapter or task
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	protected static array $timeTaken = [];

	/**
	 * CacheBuilder constructor
	 *
	 * @param   string  $name  Cache object name
	 *
	 * @since   2.4.0
	 */
	public function __construct(string $name)
	{
		$this->name = $name;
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
	 * The insert queue
	 *
	 * @return  Registry[]
	 *
	 * @since   2.4.0
	 */
	public function getRecords()
	{
		return $this->records;
	}

	/**
	 * The insert queue size
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function getCursor()
	{
		return $this->cursor;
	}

	/**
	 * Build the complete cache
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	abstract public function build();

	/**
	 * Build cache for given specific items
	 *
	 * @param   int|int[]  $pks
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function rebuild($pks);

	/**
	 * Delete specific cache records
	 *
	 * @param   AbstractFilter  $filter
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function remove(AbstractFilter $filter);

	/**
	 * Update specific cache records
	 *
	 * @param   array  $batch  A list of updates each containing [values, conditions]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	abstract public function update(array $batch);

	/**
	 * Get a list of columns relevant to the given table
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	abstract public function getColumns();

	/**
	 * Enable implicit flush to the output database
	 *
	 * @param   int  $value  Flush automatically after {$value} records are appended. Set zero value to disable.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function implicitFlush(int $value = 0)
	{
		$this->implicitFlush = $value;
	}

	/**
	 * Append a new record to the cache,
	 * It will be written to the storage automatically if implicit flush is enabled
	 * Otherwise you need to call <var>flush()</var> when needed
	 *
	 * @param   Registry  $record  The record to insert
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function append(Registry $record)
	{
		$this->records[] = $record;

		$this->cursor++;

		if ($this->implicitFlush > 0 && $this->cursor >= $this->implicitFlush)
		{
			$this->flush();
		}
	}

	/**
	 * Write the records stored in write queue to the storage
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function flush()
	{
		static $total = 0;
		static $start = null;

		$start ??= JFactory::getDate()->format('U');

		if (!$this->getLock()->check(true))
		{
			throw new ProcessAbortedException('Aborting cache flush as lock file removed externally.');
		}

		$size = $this->getCursor();

		if ($size)
		{
			$this->write();
		}

		$total += $size;

		$this->stdout($total . ' flushed at ' . (microtime(true) - $start) . ' seconds.');

		$this->enqueueMessage($total . ' flushed at ' . (microtime(true) - $start) . ' seconds.');
		$this->enqueueMessage(json_encode(static::$timeTaken), 'verbose');

		$this->reset();
	}

	/**
	 * Method to write the queue to the output storage
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.0.0
	 */
	protected function write()
	{
		$this->store->write($this->getName(), $this->getRecords(), $this->getCursor());
	}

	/**
	 * Reset the write queue
	 * This should be called after writing the cache or when a write operation is not desired
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function reset()
	{
		$this->records = [];
		$this->cursor  = 0;
	}

	/**
	 * Get the lock instance
	 *
	 * @return  ProcessLock
	 *
	 * @since   2.5.4
	 */
	public function getLock(): ProcessLock
	{
		if (!$this->lock)
		{
			$this->lock = new ProcessLock($this->getName() . '-cache');
		}

		return $this->lock;
	}

	/**
	 * Set the lock instance
	 *
	 * @param   ProcessLock  $lock
	 *
	 * @return  void
	 *
	 * @since   2.5.4
	 */
	public function setLock(ProcessLock $lock)
	{
		$this->lock = $lock;
	}

	/**
	 * Report the time taken by an adapter or task
	 *
	 * @param   string  $name
	 * @param   int     $sec
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function addTimeTaken($name, $sec = 0)
	{
		if (!isset(static::$timeTaken[$name]))
		{
			static::$timeTaken[$name] = 0;
		}

		static::$timeTaken[$name] += $sec;
	}

	/**
	 * Add a message to the logger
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
		$timer = CacheHelper::getTimer();

		if ($timer instanceof Timer)
		{
			$timer->enqueueMessage($message, $type);
		}
	}

	/**
	 * Add a message to the Cli screen
	 *
	 * @param   string  $message
	 *
	 * @return  void
	 *
	 * @since   2.5.4
	 */
	public function stdout($message)
	{
		$app = JFactory::getApplication();

		if ($app instanceof CliApplication)
		{
			$app->out($message);
		}
	}
}
