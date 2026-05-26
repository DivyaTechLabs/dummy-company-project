<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\ListView;

// No direct access
defined('_JEXEC') or die;

use Sellacious\CustomField\CustomField;
use Sellacious\ListView\ListTable\TableFieldParamColumn;
use stdClass;

/**
 * This class contains elements which will extend the current Fields List view
 *
 * @since   2.4.0
 */
class FieldParamsListTable extends ListTable
{
	/**
	 * Render all column headers for the fields list view
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function renderHeaders()
	{
		$elements = $this->getElements();
		$html     = '';

		/** @var TableFieldParamColumn $element */
		foreach ($elements as $element)
		{
			$html .= $element->renderHeader();
		}

		return $html;
	}

	/**
	 * Render all the cells in the current field row
	 *
	 * @param   stdClass  $field  Object containing field information
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function renderCells($field)
	{
		$html        = '';
		$elements    = $this->getElements();
		$customField = new CustomField;

		$customField->bind((array) $field);

		/** @var TableFieldParamColumn $element */
		foreach ($elements as $element)
		{
			$key   = $element->getValue();
			$value = $customField->getParam($key);
			$value = is_null($value) ? $value : strip_tags($value);
			$html  .= $element->renderCell($value, $customField);
		}

		return $html;
	}

	/**
	 * Load/Add elements to the table
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function loadElements()
	{
		// Adding Default, prefix and suffix params as columns in field table
		$this->addElement(
			[
				'type'  => 'field_param_column',
				'label' => 'COM_SELLACIOUS_FIELD_FIELD_DEFAULT_LABEL',
				'value' => 'default'
			]
		);

		$this->addElement(
			[
				'type'  => 'field_param_column',
				'label' => 'COM_SELLACIOUS_FIELD_FIELD_VALUE_PREFIX_LABEL',
				'value' => 'value_prefix',
			]
		);

		$this->addElement(
			[
				'type'  => 'field_param_column',
				'label' => 'COM_SELLACIOUS_FIELD_FIELD_VALUE_SUFFIX_LABEL',
				'value' => 'value_suffix',
			]
		);

		parent::loadElements();
	}
}
