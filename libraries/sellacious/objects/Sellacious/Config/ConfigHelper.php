<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.

namespace Sellacious\Config;

use JFactory;
use RuntimeException;

defined('_JEXEC') or die;

/**
 * Helper class for configuration objects
 *
 * @since   1.6.0
 */
class ConfigHelper
{
	/**
	 * The instance element's settings
	 *
	 * @var   Config[]
	 *
	 * @since   1.6.0
	 */
	protected static $instances;

	/**
	 * Retrieve a configuration object instance.
	 *
	 * @param   string  $element  The base element for which this instance will hold the settings
	 * @param   string  $context  The context within the base element to allow more nuclear settings management
	 *
	 * @return  Config
	 *
	 * @throws  RuntimeException
	 *
	 * @since   1.6.0
	 */
	public static function getInstance($element, $context = 'core')
	{
		$key = strtolower($element . ':' . $context);

		if (!isset(static::$instances[$key]))
		{
			static::$instances[$key] = new Config($element, $context);
		}

		return static::$instances[$key];
	}

	/**
	 * Retrieve a configuration form object instance
	 *
	 * @param   string  $subcontext  Context within the base context
	 * @param   string  $context     Base context for which this instance manage the form
	 *
	 * @return  ConfigForm
	 *
	 * @since   2.4.0
	 */
	public static function getConfigForm($subcontext, $context = 'com_sellacious')
	{
		$className = str_replace(' ', '', ucwords(str_replace('_', ' ', $subcontext)));
		$className = 'Sellacious\Config\ConfigForm\\' . $className;

		if (class_exists($className))
		{
			return new $className($subcontext, $context);
		}
		else
		{
			return new ConfigForm($subcontext, $context);
		}
	}

	/**
	 * Method to check whether the PHP Cli executable path is configured
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public static function hasCli()
	{
		$config = JFactory::getConfig();

		return $config->get('use_cli') && $config->get('php_executable');
	}

	/**
	 * Method to check whether the PHP `exec()` is enabled
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public static function hasExec()
	{
		$disabled = array_map('trim', explode(',', ini_get('disable_functions')));

		return is_callable('exec') && !in_array('exec', $disabled) && ini_get('safe_mode') != 1;
	}
}
