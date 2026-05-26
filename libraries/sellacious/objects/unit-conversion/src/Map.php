<?php
namespace PhpUnitConversion;

use PhpUnitConversion\Unit\Area;
use PhpUnitConversion\Unit\Length;
use PhpUnitConversion\Unit\Mass;
use PhpUnitConversion\Unit\Volume;

abstract class Map
{
	protected static $map = array(
		UnitType::MASS   => array(
			'centi_gram' => Mass\CentiGram::class,
			'drachm'     => Mass\Drachm::class,
			'dram'       => Mass\Dram::class,
			'grain'      => Mass\Grain::class,
			'gram'       => Mass\Gram::class,
			'kilo_gram'  => Mass\KiloGram::class,
			'micro_gram' => Mass\MicroGram::class,
			'milli_gram' => Mass\MilliGram::class,
			'ounce'      => Mass\Ounce::class,
			'pound'      => Mass\Pound::class,
			'quarter'    => Mass\Quarter::class,
			'stone'      => Mass\Stone::class,
			'tonne'      => Mass\Tonne::class,
		),
		UnitType::LENGTH => array(
			'centi_meter' => Length\CentiMeter::class,
			'foot'        => Length\Foot::class,
			'furlong'     => Length\Furlong::class,
			'inch'        => Length\Inch::class,
			'kilo_meter'  => Length\KiloMeter::class,
			'meter'       => Length\Meter::class,
			'mile'        => Length\Mile::class,
			'milli_meter' => Length\MilliMeter::class,
			'yard'        => Length\Yard::class,
		),
		UnitType::AREA   => array(
			'acre'               => Area\Acre::class,
			'are'                => Area\Are::class,
			'hectare'            => Area\Hectare::class,
			'square_centi_meter' => Area\SquareCentiMeter::class,
			'square_foot'        => Area\SquareFoot::class,
			'square_inch'        => Area\SquareInch::class,
			'square_kilo_meter'  => Area\SquareKiloMeter::class,
			'square_meter'       => Area\SquareMeter::class,
			'square_mile'        => Area\SquareMile::class,
			'square_milli_meter' => Area\SquareMilliMeter::class,
			'square_yard'        => Area\SquareYard::class,
		),
		UnitType::VOLUME => array(
			'cubic_centi_meter' => Volume\CubicCentiMeter::class,
			'cubic_foot'        => Volume\CubicFoot::class,
			'cubic_inch'        => Volume\CubicInch::class,
			'cubic_kilo_meter'  => Volume\CubicKiloMeter::class,
			'cubic_meter'       => Volume\CubicMeter::class,
			'cubic_milli_meter' => Volume\CubicMilliMeter::class,
			'cubic_yard'        => Volume\CubicYard::class,
			'dry_barrel'        => Volume\DryBarrel::class,
			'dry_gallon'        => Volume\DryGallon::class,
			'dry_pint'          => Volume\DryPint::class,
			'dry_quart'         => Volume\DryQuart::class,
			'fluid_drachm'      => Volume\FluidDrachm::class,
			'fluid_ounce'       => Volume\FluidOunce::class,
			'gallon'            => Volume\Gallon::class,
			'gill'              => Volume\Gill::class,
			'kilo_liter'        => Volume\KiloLiter::class,
			'liquid_barrel'     => Volume\LiquidBarrel::class,
			'liter'             => Volume\Liter::class,
			'milli_liter'       => Volume\MilliLiter::class,
			'peck'              => Volume\Peck::class,
			'pint'              => Volume\Pint::class,
			'quart'             => Volume\Quart::class,
			'tablespoon'        => Volume\Tablespoon::class,
			'teaspoon'          => Volume\Teaspoon::class,
			'us_fluid_dram'     => Volume\USFluidDram::class,
			'us_fluid_ounce'    => Volume\USFluidOunce::class,
			'us_gill'           => Volume\USGill::class,
			'us_liquid_gallon'  => Volume\USLiquidGallon::class,
			'us_liquid_pint'    => Volume\USLiquidPint::class,
			'us_liquid_quart'   => Volume\USLiquidQuart::class,
		),
	);

	protected static $values = [];

	protected static function value($mapType)
	{
		return static::$values[$mapType];
	}

	/**
	 * Method to get support unit classes by unit type
	 *
	 * @param   int|string  $unittype  Can be a string like 'mass' or constant value like `UnitType::MASS`
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public static function getUnits($unittype)
	{
		$id = UnitType::getTypeId($unittype);

		return isset(self::$map[$id]) ? self::$map[$id] : array();
	}

	/**
	 * Method to get support unit classes by unit type
	 *
	 * @param   string      $identifier  Unit name like 'centi_meter'
	 * @param   int|string  $unittype    Can be a string like 'mass' or constant value like `UnitType::MASS`
	 * @param   string      $key         Scope to lookup for the identifier
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public static function getUnitClass($identifier, $unittype, $key = 'key')
	{
		$typeId = UnitType::getTypeId($unittype);

		switch ($key)
		{
			case 'key':
				if (isset(self::$map[$typeId][$identifier]))
				{
					return self::$map[$typeId][$identifier];
				}
				break;
			case 'symbol':
				if (isset(self::$map[$typeId]))
				{
					if (1 <= $typeId && $typeId <= 4)
					{
						// Safe to match case insensitive for MASS, LENGTH, AREA, VOLUME symbols, except 'Tbsp'
						$identifier = strtolower($identifier);
						$identifier = $identifier === 'tbsp' ? 'Tbsp' : $identifier;
					}

					foreach (self::$map[$typeId] as $t => $class)
					{
						if (defined("$class::SYMBOL") && $class::SYMBOL === $identifier)
						{
							return $class;
						}
					}
				}
				break;
		}

		return null;
	}
}
