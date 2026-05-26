<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Template;

// no direct access.
defined('_JEXEC') or die;

use JText;
use Sellacious\Communication\Exception\InvalidTemplateException;
use SellaciousHelper;
use stdClass;

class TemplateFactory
{
	/**
	 * List of known templates
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static $templates = array();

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

			// No internal templates for now
			$helper     = SellaciousHelper::getInstance();
			$dispatcher = $helper->core->loadPlugins();
			$dispatcher->trigger('onLoadHandlers', array('com_sellacious.template'));
		}
	}

	/**
	 * Add a template class name
	 *
	 * @param   string  $name       System identifier for the template
	 * @param   string  $className  Class name for the template to be instantiated
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function register($name, $className)
	{
		static::load();

		if (!isset(static::$templates[$name]))
		{
			static::$templates[$name] = (object) array('name' => $name, 'class_name' => $className);
		}
	}

	/**
	 * Un-register a registered template class
	 *
	 * @param   string  $name
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function unregister($name)
	{
		unset(static::$templates[$name]);
	}

	/**
	 * Get a template class by name
	 *
	 * @param   string  $name  System identifier for the template to load
	 *
	 * @return  string
	 *
	 * @throws  InvalidTemplateException
	 *
	 * @since   2.4.0
	 */
	public static function getTemplateClass($name)
	{
		static::load();

		if (!isset(static::$templates[$name]) || !class_exists(static::$templates[$name]->class_name))
		{
			throw new InvalidTemplateException(JText::sprintf('COM_SELLACIOUS_TEMPLATE_EXCEPTION_INVALID_TEMPLATE_CONTEXT', $name));
		}

		return static::$templates[$name]->class_name;
	}

	/**
	 * Get a list of all known templates
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public static function getMap()
	{
		static::load();

		return static::$templates;
	}
}
