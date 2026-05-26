<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
namespace Sellacious\Cache;

use Exception;
use JCache;
use JFactory;
use JFolder;
use JPath;
use JUri;
use Sellacious\Cache\Builder\ProductsCacheBuilder;
use Sellacious\Cache\Reader\AbstractCacheReader;
use Sellacious\Cache\Storage\AbstractCacheStorageBuild;
use Sellacious\Cache\Storage\AbstractCacheStorageRead;
use Sellacious\Cache\Storage\MySQL\MySQLCacheStorageBuild;
use Sellacious\Cache\Storage\MySQL\MySQLCacheStorageRead;
use Sellacious\Cache\Storage\PostgreSQL\PostgreSQLCacheStorageBuild;
use Sellacious\Cache\Storage\PostgreSQL\PostgreSQLCacheStorageRead;
use Sellacious\Cache\Storage\Remote\RemoteCacheStorageBuild;
use Sellacious\Cache\Storage\Remote\RemoteCacheStorageRead;
use Sellacious\Cache\Storage\Sqlite\SqliteCacheStorageBuild;
use Sellacious\Cache\Storage\Sqlite\SqliteCacheStorageRead;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\MediaCleanup;
use Sellacious\Process\ProcessLock;
use Sellacious\Utilities\Timer;

defined('_JEXEC') or die;

/**
 * Sellacious Cache helper class.
 *
 * @since  1.6.1
 */
class CacheHelper
{
	/**
	 * @var   Timer
	 *
	 * @since   2.4.0
	 */
	protected static $timer;

	/**
	 * @var   boolean
	 *
	 * @since   2.4.0
	 */
	protected static $live = true;

	/**
	 * Load the cache storage handler
	 *
	 * @param   string  $name  The storage database name
	 *
	 * @return  AbstractCacheStorageBuild
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getBuildStorage($name)
	{
		$config  = ConfigHelper::getInstance('com_sellacious');
		$storage = $config->get('sellacious_cache_storage', 'sqlite');

		switch ($storage)
		{
			case 'remote':
				return new RemoteCacheStorageBuild;
			case 'mysql':
				return new MySQLCacheStorageBuild;
			case 'postgresql':
				return new PostgreSQLCacheStorageBuild;
			case 'sqlite':
			default:
				return new SqliteCacheStorageBuild($name);
		}
	}

	/**
	 * Load the cache storage handler
	 *
	 * @param   AbstractCacheReader  $reader  The Cache reader which is responsible for fetching data from current cache
	 *
	 * @return  AbstractCacheStorageRead
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getReadStorage(AbstractCacheReader $reader)
	{
		$config  = ConfigHelper::getInstance('com_sellacious');
		$storage = $config->get('sellacious_cache_storage', 'sqlite');

		switch ($storage)
		{
			case 'remote':
				return new RemoteCacheStorageRead($reader);
			case 'mysql':
				return new MySQLCacheStorageRead($reader);
			case 'postgresql':
				return new PostgreSQLCacheStorageRead($reader);
			case 'sqlite':
			default:
				return new SqliteCacheStorageRead($reader);
		}
	}

	/**
	 * Method to queue the cli based cache builder to run in the background
	 *
	 * @param   string  $logfile  Path to the log file where the generated output will be saved
	 * @param   int     $userId   The masked joomla/sellacious user as which the process will be run
	 *
	 * @return  false|string|null  The output from the executed command or NULL if an error occurred or false when the command produces no output.
	 *
	 * @since   1.6.1
	 *
	 * @deprecated  Use {@var \Sellacious\Process\Cli}
	 */
	public static function executeCli($logfile, $userId)
	{
		$config     = JFactory::getConfig();
		$executable = $config->get('php_executable', 'php');
		$script     = escapeshellarg(JPATH_SELLACIOUS . '/cli/sellacious_cache.php');
		$logfileE   = escapeshellarg($logfile);
		$rootUri    = escapeshellarg(rtrim(JUri::root(), '/'));

		if (!JFolder::exists(dirname($logfile)))
		{
			JFolder::create(dirname($logfile));
		}

		// Truncate/initialize log file
		file_put_contents($logfile, '');

		if (IS_WIN)
		{
			$CMD = "$executable $script --user=$userId --siteurl=$rootUri --log=$logfileE > $logfileE";

			return shell_exec($CMD);
		}
		else
		{
			$CMD = "$executable $script --user=$userId --siteurl=$rootUri --log=$logfileE > $logfileE 2> $logfileE & echo \$!";

			return exec($CMD);
		}
	}

	/**
	 * Build the cache for all cache handlers.
	 * We'd soon load the handlers dynamically instead of hard-coding here
	 *
	 * @param   bool    $force    Whether to forcefully shutdown existing cache process and restart
	 * @param   string  $logfile  File where all cache log details will be stored
	 *
	 * @throws  Exception
	 *
	 * @return  void
	 *
	 * @since   1.6.1
	 *
	 * @deprecated   Use separate dedicated helper class or inline where used
	 */
	public static function buildCache($force, $logfile = null)
	{
		@set_time_limit(0);

		ini_set('memory_limit', '5G');

		$lock = new ProcessLock('s-cache');

		$lock->unlock($force)->lock($logfile);

		if ($logfile)
		{
			static::setTimer(Timer::getInstance('s-cache', $logfile));
		}

		$builder = new ProductsCacheBuilder;

		$builder->setLock($lock);

		$builder->build();

		$cleanup = new MediaCleanup;

		$cleanup->execute();

		$jCache = JCache::getInstance('output', array('caching' => true, 'cachebase' => JPATH_SITE . '/cache'));

		$jCache->clean('product_cache', 'group');
		$jCache->clean('categories_cache', 'group');

		$lock->unlock();
	}

	/**
	 * Running status check when running by Cli,
	 * if running in a web session this will return false anyway
	 *
	 * @return  boolean
	 *
	 * @since   1.6.1
	 *
	 * @deprecated  Use {@var  \Sellacious\Process\ProcessLock} instead
	 */
	public static function isRunning()
	{
		$lock = new ProcessLock('s-cache');

		return $lock->check();
	}

	/**
	 * Method to get the file name for the cache database for given object type
	 *
	 * @param   string  $element  The item type to be cached
	 * @param   string  $secret   The secret key to encode filename, uses JConfig->secret if omitted
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 *
	 * @deprecated   No alternatives yet, maybe use plain names directly
	 */
	public static function getFilename($element, $secret = null)
	{
		$secret   = $secret ?: JFactory::getConfig()->get('secret');
		$filename = JPath::clean($element . '-' . md5($element . $secret));

		return JPATH_SELLACIOUS . '/cache/sellacious/' . $filename . '.scdb';
	}

	/**
	 * Method to get/set live state for search indexer
	 *
	 * @param   bool  $live  Enable/Disable live state. If its some other value than true/false it will be ignored
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 *
	 * @deprecated   Use separate dedicated class
	 */
	public static function isLive($live = null)
	{
		$old = static::$live;

		if (is_bool($live))
		{
			static::$live = $live;
		}

		return $old;
	}

	/**
	 * The schema version for the cache storage
	 *
	 * @return  integer
	 *
	 * @since   2.4.0
	 *
	 * @deprecated  Use hashing of keys from all event observers that take part in cache build
	 */
	public static function getSchemaVersion()
	{
		return 20240805;
	}

	/**
	 * Set timer instance
	 *
	 * @param   Timer  $timer  The timer object that will be used to log throughout cache life cycle.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 *
	 * @deprecated  Directly assign to specific class or object
	 */
	public static function setTimer(Timer $timer)
	{
		static::$timer = $timer;
	}

	/**
	 * Get timer instance
	 *
	 * @return  Timer
	 *
	 * @since   2.4.0
	 *
	 * @deprecated  Directly read from specific class or object
	 */
	public static function getTimer()
	{
		return static::$timer;
	}

	/**
	 * Check whether main cache server is live or need to be fallback
	 *
	 * @return  bool
	 *
	 * @since   2.5.1
	 */
	public static function isMainCacheLive(): bool
	{
		$cache           = JCache::getInstance('output', array('caching' => true));
		$fallbackExpires = JFactory::getDate($cache->get('fallback_expire', 'com_sellacious') ?: 'now');
		$now             = JFactory::getDate();
		$diff            = $now->diff($fallbackExpires);
		$diffInSeconds   = ($diff->days * 24 * 3600) + ($diff->h * 3600) + ($diff->i * 60) + $diff->s;

		return $diffInSeconds == 0 || ($diffInSeconds > 0 && $diff->invert);
	}

	/**
	 * Set flag to indicate main cache server is down and fetch data from fallback for defined duration
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.5.1
	 */
	public static function enableCacheFallback(): void
	{
		$config  = ConfigHelper::getInstance('com_sellacious');
		$jcache  = JCache::getInstance('output', array('caching' => true));
		$now     = JFactory::getDate();
		$expires = $now->add(new \DateInterval('PT' . $config->get('cache_fallback_postgresql.fallback_duration') . 'M'))->format('Y-m-d H:i:s');

		$jcache->store($expires, 'fallback_expire', 'com_sellacious');
	}
}
