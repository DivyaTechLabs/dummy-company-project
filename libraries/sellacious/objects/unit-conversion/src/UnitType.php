<?php
namespace PhpUnitConversion;

use JText;
use PhpUnitConversion\Unit\Area;
use PhpUnitConversion\Unit\Length;
use PhpUnitConversion\Unit\Mass;
use PhpUnitConversion\Unit\Volume;

/**
 * Unit Type class
 * Note: If we get more then 63 TYPE constants we need to adjust the shift 6 in __invoke && ::from
 *
 * @package  UnitConversion
 *
 * @since    2.4.0
 */
class UnitType
{
	const MASS = 1;

	const LENGTH = 2;

	const AREA = 3;

	const VOLUME = 4;

	/**
	 * Method to return supported unit types
	 *
	 * @return  string[]
	 *
	 * @since   2.4.0
	 */
	public static function getTypes()
	{
		return array(
			'mass'   => JText::_('COM_SELLACIOUS_UOM_UNIT_TYPE_MASS'),
			'length' => JText::_('COM_SELLACIOUS_UOM_UNIT_TYPE_LENGTH'),
			'area'   => JText::_('COM_SELLACIOUS_UOM_UNIT_TYPE_AREA'),
			'volume' => JText::_('COM_SELLACIOUS_UOM_UNIT_TYPE_VOLUME'),
		);
	}

	/**
	 * Method to get support unit type classes by unit type
	 *
	 * @param   int|string  $unittype  Can be a string like 'mass' or constant value like `UnitType::MASS`
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public static function getTypeClass($unittype)
	{
		$id = self::getTypeId($unittype);

		switch ($id)
		{
			case self::MASS:
				return Mass::class;
			case self::LENGTH:
				return Length::class;
			case self::AREA:
				return Area::class;
			case self::VOLUME:
				return Volume::class;
		}

		return null;
	}

	/**
	 * Get the internal type id from given type string
	 *
	 * @param   string  $unittype
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public static function getTypeId($unittype)
	{
		if (is_numeric($unittype))
		{
			return (int) $unittype;
		}

		if (is_string($unittype) && defined('self::' . strtoupper($unittype)))
		{
			return (int) constant('self::' . strtoupper($unittype));
		}

		return 0;
	}
}
