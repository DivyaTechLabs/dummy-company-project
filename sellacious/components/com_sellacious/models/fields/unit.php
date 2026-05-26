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
use PhpUnitConversion\Map;

JFormHelper::loadFieldClass('list');

/**
 * Form field class for units of measurement
 *
 * @since   1.0.0
 */
class JFormFieldUnit extends JFormFieldList
{
	/**
	 * The field type
	 *
	 * @var   string
	 *
	 * @since   1.0.0
	 */
	protected $type = 'unit';

	/**
	 * Method to get the field options
	 *
	 * @return  array  The field option objects
	 *
	 * @since   1.0.0
	 */
	protected function getOptions()
	{
		$options  = parent::getOptions();
		$unittype = (string) $this->element['unittype'];
		$units    = $this->getUnits($unittype);

		foreach ($units as $unit)
		{
			$options[] = JHtml::_('select.option', $unit->name, $unit->label, 'value', 'text');
		}

		return $options;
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
