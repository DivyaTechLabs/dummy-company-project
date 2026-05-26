<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
use PhpUnitConversion\UnitType;

defined('_JEXEC') or die;

JFormHelper::loadFieldClass('list');

/**
 * Form Field class for unit types
 *
 * @since  1.2.0
 */
class JFormFieldUnitGroup extends JFormFieldList
{
	/**
	 * The field type
	 *
	 * @var  string
	 *
	 * @since   1.2.0
	 */
	protected $type = 'unitGroup';

	/**
	 * Method to get the field options
	 *
	 * @return  array  The field option objects
	 *
	 * @since   1.2.0
	 */
	protected function getOptions()
	{
		$options = parent::getOptions();
		$groups  = UnitType::getTypes();

		foreach ($groups as $value => $text)
		{
			$options[] = JHtml::_('select.option', $value, $text);
		}

		return $options;
	}
}
