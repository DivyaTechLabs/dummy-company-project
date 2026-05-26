<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Cache\Storage\PostgreSQL;

use Exception;
use Sellacious\Cache\CacheHelper;
use Sellacious\Cache\Storage\MySQL\MySQLCacheStorageRead;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\PostgreSQL\PostgreSQLDatabaseDriver;
use Sellacious\Database\PostgreSQL\PostgreSQLQueryParser;

defined('_JEXEC') or die;

/**
 * Class PostgreSQLCacheStorageRead
 *
 * @package  Sellacious\Cache
 *
 * @since   2.4.0
 */
class PostgreSQLCacheStorageRead extends MySQLCacheStorageRead
{
	/**
	 * Database connection object to the storage
	 *
	 * @var     PostgreSQLDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected static $dbo;

	/**
	 * Load the cache storage database if it exists
	 *
	 * @return  PostgreSQLDatabaseDriver
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public static function getDbo()
	{
		if (!static::$dbo)
		{
			$config = ConfigHelper::getInstance('com_sellacious');

			if (CacheHelper::isMainCacheLive())
			{
				try
				{
					$options = array();

					$options['host']     = $config->get('cache_postgresql.host');
					$options['port']     = $config->get('cache_postgresql.port');
					$options['user']     = $config->get('cache_postgresql.user');
					$options['password'] = $config->get('cache_postgresql.pass');
					$options['database'] = $config->get('cache_postgresql.db');

					$dbo = PostgreSQLDatabaseDriver::getInstance($options);

					$dbo->connect();

					static::$dbo = $dbo;
				}
				catch (Exception $e)
				{
					if (static::canFallbackConnect())
					{
						CacheHelper::enableCacheFallback();

						static::$dbo = static::getFallbackDbo();
					}
				}
			}
			else
			{
				static::$dbo = static::getFallbackDbo();
			}
		}

		return static::$dbo;
	}

	/**
	 * Check whether fallback server can be connected
	 *
	 * @return  bool
	 *
	 * @since   2.5.1
	 */
	protected static function canFallbackConnect(): bool
	{
		try
		{
			static::getFallbackDbo()->connect();

			return true;
		}
		catch (Exception $e)
		{
			return false;
		}
	}

	/**
	 * Get fallback dbo server configured from settings
	 *
	 * @return  PostgreSQLDatabaseDriver
	 *
	 * @since   2.5.1
	 */
	protected static function getFallbackDbo(): PostgreSQLDatabaseDriver
	{
		$options = array();
		$config  = ConfigHelper::getInstance('com_sellacious');

		$options['host']     = $config->get('cache_fallback_postgresql.host');
		$options['port']     = $config->get('cache_fallback_postgresql.port');
		$options['user']     = $config->get('cache_fallback_postgresql.user');
		$options['password'] = $config->get('cache_fallback_postgresql.pass');
		$options['database'] = $config->get('cache_fallback_postgresql.db');

		return PostgreSQLDatabaseDriver::getInstance($options);
	}

	/**
	 * Get parser which will be used to parse query
	 *
	 * @return  PostgreSQLQueryParser
	 *
	 * @since   2.4.0
	 */
	public function getQueryParser()
	{
		return new PostgreSQLQueryParser;
	}
}
