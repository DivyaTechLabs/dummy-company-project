<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\ListView;

// No direct access
defined('_JEXEC') or die;

use stdClass;

/**
 * Factory for collecting ListTable classes
 *
 * @since   2.4.0
 */
class ListTableFactory
{
	/**
	 * List of known templates
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static $factory = [];

	/**
	 * Load internal templates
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

			static::register('default', 'Sellacious\ListView\ListTable');
		}
	}

	/**
	 * Add a ListTable class name
	 *
	 * @param   string  $name       System identifier for the ListTable class
	 * @param   string  $className  Class name to be instantiated
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function register($name, $className)
	{
		if (!isset(static::$factory[$name]))
		{
			static::$factory[$name] = (object) ['name' => $name, 'class_name' => $className];
		}
	}

	/**
	 * Un-register a registered class
	 *
	 * @param   string  $name  Name of the class
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function unregister($name)
	{
		unset(static::$factory[$name]);
	}

	/**
	 * Get ListTable class name from its identifier
	 *
	 * @param   string  $name  System identifier for the class
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public static function getClass($name)
	{
		static::load();

		if (!isset(static::$factory[$name]) || !class_exists(static::$factory[$name]->class_name))
		{
			return null;
		}

		return static::$factory[$name]->class_name;
	}

	/**
	 * Get ListTable class instance from its identifier
	 *
	 * @param   string  $name  System identifier for the class
	 *
	 * @return  ListTable
	 *
	 * @since   2.4.0
	 */
	public static function getInstance($name = 'default')
	{
		$class = static::getClass($name);

		if (!$class)
		{
			// If class is not found, call the default class instead
			$class = static::getClass('default');
		}

		return new $class($name);
	}
}
