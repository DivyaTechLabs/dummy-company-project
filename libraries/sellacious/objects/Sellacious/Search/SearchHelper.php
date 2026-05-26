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
use JLog;
use Joomla\Utilities\ArrayHelper;
use JText;
use Sellacious\Cache\Reader\AbstractCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use Sellacious\Search\Adapter\AbstractSearchAdapter;
use Sellacious\Search\Adapter\CategoriesSearchAdapter;
use Sellacious\Search\Adapter\ProductsSearchAdapter;
use Sellacious\Search\Adapter\SellersSearchAdapter;
use Sellacious\Search\Storage\IndexRead\AbstractIndexRead;
use Sellacious\Search\Storage\IndexRead\MySQLIndexRead;
use Sellacious\Search\Storage\IndexRead\PostgreSQLIndexRead;
use Sellacious\Search\Storage\IndexRead\SQLiteIndexRead;

/**
 * Abstract class for search indexing and lookup
 *
 * @since   1.7.0
 */
class SearchHelper
{
	/**
	 * The list of search adapters loaded
	 *
	 * @var   AbstractSearchAdapter[]
	 *
	 * @since   2.4.0
	 */
	protected static $adapters = array();

	/**
	 * Method to load adapters for search records
	 *
	 * @return  AbstractSearchAdapter[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public static function getAdapters()
	{
		if (!static::$adapters)
		{
			$storage = static::getStorage();

			static::$adapters['products']   = new ProductsSearchAdapter($storage);
			static::$adapters['categories'] = new CategoriesSearchAdapter($storage);
			static::$adapters['sellers']    = new SellersSearchAdapter($storage);

			EventHelper::trigger('onLoadAdapters', array('com_sellacious.search.search', &static::$adapters, &$dbo));
		}

		return static::$adapters;
	}

	/**
	 * Create a new temporary cache storage
	 *
	 * @return  AbstractIndexRead
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected static function getStorage()
	{
		$config = ConfigHelper::getInstance('com_sellacious');
		$value  = $config->get('sellacious_cache_storage', 'sqlite');

		switch ($value)
		{
			case 'mysql':
				$storage = new MySQLIndexRead;
				break;

			case 'postgresql':
				$storage = new PostgreSQLIndexRead;
				break;

			case 'sqlite':
				$storage = new SQLiteIndexRead;
				break;

			default:
				throw new Exception(JText::sprintf('COM_SELLACIOUS_SEARCH_INDEX_STORAGE_UNSUPPORTED', $value));
		}

		return $storage;
	}

	/**
	 * Method to retrieve the data from the database
	 *
	 * @param   string  $keyword  The search query
	 * @param   int     $start    List offset for paginated results
	 * @param   int     $limit    List-limit for paginated results
	 * @param   array   $filters  The additional search filters
	 *
	 * @return  array  The suggested words, the result categories
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public static function search($keyword, $start = 0, $limit = 20, $filters = array())
	{
		$searches = array();
		$adapters = static::getAdapters();
		$scopes   = ArrayHelper::getValue($filters, 'scope', array(), 'array');

		// Sort Search adapters according to ordering in scopes
		$adapters = array_replace(array_intersect_key($scopes, $adapters), $adapters);

		$total  = $start + $limit;
		$offset = $start;
		$range  = $limit;
		$found  = 0;

		/** @var  AbstractSearchAdapter[]  $adapters */
		foreach ($adapters as $adapter)
		{
			if (!array_key_exists($adapter->getName(), $scopes))
			{
				continue;
			}

			try
			{
				$adapter->setKeyword($keyword)->setFilters($filters)->setRange($offset, $range);

				$adapter->search();

				$matches = $adapter->load();
				$hit     = $adapter->getTotal();

				$searches[] = $matches;

				$count = count($matches);

				$found += $count;

				if ($offset > 0)
				{
					$offset = max(0, $offset - $hit);
				}

				if ($range > 0)
				{
					$range = max(0, $range - $count);
				}

				if ($found >= $total)
				{
					break;
				}
			}
			catch (Exception $e)
			{
				// Ignore for now
				JLog::add($e->getMessage(), JLog::WARNING, 'debug');
			}
		}

		return array_reduce($searches, 'array_merge', array());
	}

	/**
	 * Add filter by search index matching to the cache reader
	 *
	 * @param   AbstractCacheReader  $loader  Cache Reader
	 * @param   string[]             $words   Search keywords
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function addSearchFilter(AbstractCacheReader $loader, $words)
	{
		$name    = $loader->getName();
		$storage = static::getStorage();

		$storage->useTable($name);

		if ($storage->isIndexed())
		{
			$storage->addIndexQuery($loader, $words);
		}
	}
}
