<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\UOM;

defined('_JEXEC') or die;

use PhpUnitConversion\Map;
use PhpUnitConversion\Unit;
use PhpUnitConversion\UnitType;

class UnitHelper
{
	/**
	 * Create a unit instance from string representation
	 *
	 * @param   string  $value
	 * @param   string  $unittype
	 * @param   string  $key
	 *
	 * @return  Unit
	 *
	 * @since   2.4.0
	 */
	public static function parse($value, $unittype, $key = 'key')
	{
		$parts = explode(' ', $value, 2);

		if (isset($parts[1]))
		{
			$class = Map::getUnitClass($parts[1], $unittype, $key);

			if ($class && class_exists($class))
			{
				return new $class($parts[0]);
			}
		}

		$class = UnitType::getTypeClass($unittype);

		return new $class;
	}

	/**
	 * Create a unit instance from string representation by guessing the unit type
	 *
	 * @param   string  $value
	 * @param   string  $key
	 *
	 * @return  Unit|null
	 *
	 * @since   2.4.0
	 */
	public static function guess($value, $key = 'key')
	{
		$parts = explode(' ', $value, 2);

		if (isset($parts[1]))
		{
			$types = UnitType::getTypes();

			foreach ($types as $type => $label)
			{
				$class = Map::getUnitClass($parts[1], $type, $key);

				if ($class && class_exists($class))
				{
					return new $class($parts[0]);
				}
			}
		}

		return null;
	}
}
