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

use PhpUnitConversion\Map;

defined('_JEXEC') or die;

class UnitCompat
{
	/**
	 * The units that were supported by the legacy (v1.x) UOM views
	 * The array entries are in the order: id, title, alias, symbol, type, decimal
	 *
	 * @var     string[][]
	 *
	 * @since   2.4.0
	 */
	protected static $units = array(
		1  => array('Centimeter', 'centi_meter', 'cm', 'length', 2),
		2  => array('Meter', 'meter', 'm', 'length', 2),
		4  => array('Pound', 'pound', 'lbs', 'mass', 3),
		5  => array('KiloGram', 'kilo_gram', 'Kg', 'mass', 3),
		6  => array('Litre', 'liter', 'ltr', 'volume', 2),
		7  => array('Mili-Litre', 'milli-liter', 'ml', 'volume', 3),
		8  => array('Inch', 'inch', 'in', 'length', 2),
		9  => array('Milimeter', 'milli_meter', 'mm', 'length', 2),
		10 => array('Foot', 'foot', 'ft', 'length', 2),
		11 => array('Yard', 'yard', 'yd', 'length', 2),
		12 => array('US Gallon', 'gallon', 'gal', 'volume', 2),
		13 => array('US fluid ounce', 'us_fluid_ounce', 'fl oz', 'volume', 2),
		14 => array('Cubic meter', 'cubic_meter', 'cm', 'volume', 2),
		16 => array('Miligram', 'milli_gram', 'mg', 'mass', 2),
		17 => array('Gram', 'gram', 'g', 'mass', 2),
		18 => array('US Ton', 'tonne', 'ton', 'mass', 2),
		19 => array('Ounce', 'ounce', 'oz', 'mass', 2),
	);

	/**
	 * Method to perform compatibility conversion of legacy value
	 *
	 * @param   mixed  $value
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public static function value($value)
	{
		if (is_string($value))
		{
			if (strpos($value, '{') !== 0)
			{
				return $value;
			}

			$value = json_decode($value, false);
		}

		if (is_object($value) && isset($value->m, $value->u, static::$units[$value->u]) && is_numeric($value->m) && $value->m > 0)
		{
			return sprintf("%s %s", $value->m, static::$units[$value->u][1]);
		}

		return null;
	}

	/**
	 * Method to perform compatibility conversion of legacy value
	 *
	 * @param   int     $id
	 * @param   string  $type
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public static function unit($id, $type = null)
	{
		if (isset(self::$units[$id]))
		{
			$unit = self::$units[$id];
			$type = $type === null ? $unit[3] : $type;

			return Map::getUnitClass($unit[1], $type);
		}

		return null;
	}
}
