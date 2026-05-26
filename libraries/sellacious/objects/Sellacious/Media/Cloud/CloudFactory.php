<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\Media\Cloud;

use JFactory;
use RuntimeException;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;

/**
 * It maintains registry of all cloud services
 *
 * @package     Sellacious\Media
 *
 * @since       2.4.0
 */
class CloudFactory
{
	/**
	 * List of all registered cloud services
	 *
	 * @var     CloudServiceInterface[]
	 *
	 * @since   2.4.0
	 */
	protected static $instances = [];

	/**
	 * Load the cloud service classes
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected static function load()
	{
		static $loaded;

		if (!$loaded)
		{
			$loaded = true;
			$config = ConfigHelper::getInstance('com_distyman_media');

			if ($config->getBool('enable_cloud_storage', true))
			{
				EventHelper::trigger('onLoadCloudServices', array('context' => 'com_sellacious.media'));
			}
		}
	}

	/**
	 * Register cloud service class
	 *
	 * @param   string                 $name      The name of the cloud service
	 * @param   CloudServiceInterface  $instance  The service class instance
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function register($name, CloudServiceInterface $instance)
	{
		static::load();

		static::$instances[$name] = $instance;
	}

	/**
	 * Get a class of a cloud service
	 *
	 * @return  CloudServiceInterface
	 *
	 * @since   2.4.0
	 */
	public static function getCloud()
	{
		static::load();

		$config = JFactory::getConfig();
		$name   = $config->get('cloud_storage_type');

		if (!isset(static::$instances[$name]))
		{
			throw new RuntimeException('Unable to find cloud service handler:' . $name);
		}

		return static::$instances[$name];
	}

	/**
	 * Method to check if cloud is enabled and available
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public static function isAvailable()
	{
		static::load();

		$config   = ConfigHelper::getInstance('com_distyman_media');
		$enabled  = $config->getBool('enable_cloud_storage', true);

		if (!$enabled)
		{
			return false;
		}

		try
		{
			return self::getCloud()->isAvailable();
		}
		catch (RuntimeException $e)
		{
			return false;
		}
	}
}
