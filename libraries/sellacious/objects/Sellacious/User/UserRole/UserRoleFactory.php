<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Rajesh Lohar <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\User\UserRole;

// No direct access.
defined('_JEXEC') or die;

use JText;
use Sellacious\User\UserRole\Exception\InvalidUserRoleException;

class UserRoleFactory
{
	/**
	 * List of Roles
	 *
	 * @var   stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected static $roles = array();

	/**
	 * Load roles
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

			static::register('client', ClientRole::class);
			static::register('manufacturer', ManufacturerRole::class);
			static::register('seller', SellerRole::class);
			static::register('staff', StaffRole::class);
		}
	}

	/**
	 * Add a template class name
	 *
	 * @param   string  $name       System identifier for the role
	 * @param   string  $className  Class name for the role to be instantiated
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public static function register($name, $className)
	{
		static::load();

		if (!isset(static::$roles[$name]) && class_exists($className))
		{
			static::$roles[$name] = (object) array('name' => $name, 'class_name' => $className);
		}
	}

	/**
	 * Get a role class by name
	 *
	 * @param   string  $name  System identifier for the role to load
	 *
	 * @return  string
	 *
	 * @throws  InvalidUserRoleException
	 *
	 * @since   2.4.0
	 */
	public static function get($name)
	{
		static::load();

		if (!isset(static::$roles[$name]))
		{
			throw new InvalidUserRoleException(JText::sprintf('COM_SELLACIOUS_ROLE_EXCEPTION_INVALID_ROLE_CONTEXT', $name));
		}

		return static::$roles[$name]->class_name;
	}
	
	/**
	 * Get a role class instance by name
	 *
	 * @param   string  $name  System identifier for the role to load
	 *
	 * @return  AbstractUserRole
	 *
	 * @since   2.4.0
	 */
	public static function getRole($name)
	{
		$className = static::get($name);

		return new $className;
	}
}
