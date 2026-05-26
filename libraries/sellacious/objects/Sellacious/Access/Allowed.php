<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Access;

defined('_JEXEC') or die;

/**
 * Class that handles all access authorisation values
 *
 * @since  2.4.0
 */
class Allowed
{
	/**
	 * The key value pair of rules and allowed state
	 *
	 * @var  bool[]
	 *
	 * @since   2.4.0
	 */
	protected $store = array();

	/**
	 * Set the allowed state value
	 *
	 * @param   string  $key    The rule name
	 * @param   bool    $value  The rule allowed value
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function set($key, $value)
	{
		$this->store[$key] = (bool) $value;
	}

	/**
	 * Get the allowed state value
	 *
	 * @param   string  $key  The rule name
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function get($key)
	{
		return isset($this->store[$key]) && $this->store[$key];
	}

	/**
	 * Check if at least one of these is allowed
	 *
	 * @param   string[]  $keys  The rule names
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function some(array $keys)
	{
		foreach ($keys as $key)
		{
			if ($this->get($key))
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if all of these are allowed
	 *
	 * @param   string[]  $keys  The rule names
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function all(array $keys)
	{
		if (count($keys))
		{
			foreach ($keys as $key)
			{
				if (!$this->get($key))
				{
					return false;
				}
			}

			return true;
		}

		return false;
	}

	/**
	 * Return the data as array
	 *
	 * @return  bool[]
	 *
	 * @since   2.4.0
	 */
	public function toArray()
	{
		return $this->store;
	}
}
