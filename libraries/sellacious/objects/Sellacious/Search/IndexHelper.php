<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Search;

defined('_JEXEC') or die;

use Exception;
use Joomla\Utilities\ArrayHelper;
use JText;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use Sellacious\Search\Indexer\AbstractSearchIndexer;
use Sellacious\Search\Indexer\CategoriesSearchIndexer;
use Sellacious\Search\Indexer\ProductsSearchIndexer;
use Sellacious\Search\Indexer\SellersSearchIndexer;
use Sellacious\Search\Storage\IndexWrite\AbstractIndexWrite;
use Sellacious\Search\Storage\IndexWrite\MySQLIndexWrite;
use Sellacious\Search\Storage\IndexWrite\PostgreSQLIndexWrite;
use Sellacious\Search\Storage\IndexWrite\SQLiteIndexWrite;
use Sellacious\Utilities\Timer;

/**
 * Abstract class for search indexing and lookup
 *
 * @since   2.4.0
 */
class IndexHelper
{
	/**
	 * @var   Timer
	 *
	 * @since   2.4.0
	 */
	protected static $timer;

	/**
	 * The list of search indexers loaded
	 *
	 * @var   AbstractSearchIndexer[]
	 *
	 * @since   2.4.0
	 */
	protected static $indexers = array();

	/**
	 * Method to load adapters for search records
	 *
	 * @return  AbstractSearchIndexer[]
	 *
	 * @since   2.4.0
	 */
	public static function getIndexers()
	{
		if (!static::$indexers)
		{
			static::$indexers['products']   = new ProductsSearchIndexer;
			static::$indexers['categories'] = new CategoriesSearchIndexer;
			static::$indexers['sellers']    = new SellersSearchIndexer;

			EventHelper::trigger('onLoadAdapters', array('com_sellacious.search.indexer', &static::$indexers));
		}

		return static::$indexers;
	}

	/**
	 * Rebuild full index
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function createIndex()
	{
		$indexers = static::getIndexers();

		if (count($indexers) === 0)
		{
			return;
		}

		$storage = static::getStorage(true);
		$timer   = static::getTimer();

		if (!$timer instanceof Timer)
		{
			$timer = Timer::getInstance('search_indexer');
		}

		foreach ($indexers as $indexer)
		{
			try
			{
				$storage->releaseTable();

				$indexer->setTimer($timer);

				$indexer->buildIndex($storage);

				$indexer->enqueueMessage('Indexing completed for ' . $indexer->getName());
			}
			catch (Exception $e)
			{
				$indexer->enqueueMessage($e->getMessage(), 'error');
			}
		}

		$storage->finalise();
	}

	/**
	 * Rebuild index for given indexer for selective records
	 *
	 * @param   string  $name
	 * @param   array   $pks
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function refreshIndex($name, $pks)
	{
		$indexers = static::getIndexers();
		$indexer  = ArrayHelper::getValue($indexers, $name);

		if ($indexer instanceof AbstractSearchIndexer)
		{
			$temporary = false;
			$storage   = static::getStorage($temporary);

			$indexer->refreshIndex($storage, $pks);

			$storage->finalise();
		}
	}

	/**
	 * Create a new temporary cache storage
	 *
	 * @return  AbstractIndexWrite
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected static function getStorage($temporary = false)
	{
		$config = ConfigHelper::getInstance('com_sellacious');
		$value  = $config->get('sellacious_cache_storage', 'sqlite');

		switch ($value)
		{
			case 'mysql':
				$storage = new MySQLIndexWrite($temporary);
				break;

			case 'sqlite':
				$storage = new SQLiteIndexWrite($temporary);
				break;
			case 'postgresql':
				$storage = new PostgreSQLIndexWrite($temporary);
				break;

			default:
				throw new Exception(JText::sprintf('COM_SELLACIOUS_SEARCH_INDEX_STORAGE_UNSUPPORTED', $value));
		}

		return $storage;
	}

	/**
	 * Set timer instance
	 *
	 * @param   Timer  $timer
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function setTimer(Timer $timer)
	{
		self::$timer = $timer;
	}

	/**
	 * Get timer instance
	 *
	 * @return  Timer
	 *
	 * @since   2.4.0
	 */
	public static function getTimer()
	{
		return self::$timer;
	}

	/**
	 * The schema version for the indexes storage
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public static function getSchemaVersion()
	{
		return 20210804;
	}
}
