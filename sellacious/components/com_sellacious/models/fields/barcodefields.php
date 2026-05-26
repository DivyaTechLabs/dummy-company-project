<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
use Sellacious\Barcode\BarcodeHelper;

defined('_JEXEC') or die;

JFormHelper::loadFieldClass('Checkboxes');

/**
 * Form Field class for the Joomla Framework
 *
 * @since   2.4.0
 */
class JFormFieldBarcodeFields extends JFormFieldCheckboxes
{
	/**
	 * The field type
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'BarcodeFields';

	/**
	 * Method to get a list of options for a list input
	 *
	 * @return  array  An array of JHtml options
	 *
	 * @since   2.4.0
	 */
	protected function getOptions()
	{
		$options = array();
		$fields  = BarcodeHelper::getFields();
		$global  = BarcodeHelper::getGlobalFields();

		// Whether to exclude barcode types which are already selected globally
		$exclude = (string) $this->element['exclude_global'] === 'true';

		foreach ($fields as $name => $label)
		{
			if (!$exclude || !array_key_exists($name, $global))
			{
				$options[] = JHtml::_('select.option', $name, $label);
			}
		}

		return $options;
	}
}
