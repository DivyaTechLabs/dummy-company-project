<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

use Joomla\String\Normalise;
use Sellacious\UOM\UnitCompat;
use PhpUnitConversion\Map;

/**
 * Form Field class for measurement or time period selection
 *
 * @since   2.4.0
 */
class JFormFieldMeasurement extends JFormField
{
	/**
	 * The field type
	 *
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'Measurement';

	/**
	 * Name of the layout being used to render the field
	 *
	 * @var    string
	 *
	 * @since  2.4.0
	 */
	protected $layout = 'sellacious.form.field.measurement.default';

	/**
	 * Method to get the data to be passed to the layout for rendering.
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getLayoutData()
	{
		$data     = parent::getLayoutData();
		$unittype = (string) $this->element['unittype'];

		$data['value']    = UnitCompat::value($this->value);
		$data['unittype'] = $unittype;
		$data['units']    = $this->getUnits($unittype);

		return $data;
	}

	/**
	 * Method to return measurement units for given unit type
	 *
	 * @param   string|int  $unittype
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public function getUnits($unittype)
	{
		$units   = array();
		$classes = Map::getUnits($unittype);

		foreach ($classes as $name => $class)
		{
			if (class_exists($class))
			{
				$unit = new stdClass;

				$unit->name   = $name;
				$unit->symbol = $class::SYMBOL;
				$unit->label  = ucwords(Normalise::toSpaceSeparated($name));

				$units[$unit->name] = $unit;
			}
		}

		return $units;
	}
}
