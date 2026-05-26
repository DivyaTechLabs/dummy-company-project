<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\ListView\ListTable;

// No direct access
defined('_JEXEC') or die;

use JLayoutHelper;
use Sellacious\CustomField\CustomField;

/**
 * This class contains information about a specification param column
 *
 * @since   2.4.1
 */
class TableFieldParamRadioSwitch extends TableFieldParamColumn
{
	/**
	 * Type of the element
	 *
	 * @var   string
	 *
	 * @since   2.4.1
	 */
	protected $type = 'field_param_radio_switch';

	/**
	 * Attribute params will never be sortable
	 *
	 * @return  boolean
	 *
	 * @since   2.4.1
	 */
	public function isSortable()
	{
		return false;
	}

	/**
	 * Get the task to be performed on turn on switch
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public function getToggleOnTask()
	{
		return isset($this->onclick) ? $this->onclick[0] : ['option' => '', 'task' => ''];
	}

	/**
	 * Get the task to be performed on turn off switch
	 *
	 * @return  array
	 *
	 * @since   2.4.1
	 */
	public function getToggleOffTask()
	{
		return isset($this->onclick) ? $this->onclick[1] : ['option' => '', 'task' => ''];
	}

	/**
	 * Render the column's header for the fields list view
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function renderHeader()
	{
		return JLayoutHelper::render('sellacious.fieldparams.header', ['column' => $this]);
	}

	/**
	 * Render the field param's value in the current cell
	 *
	 * @param   string       $value  Value to render
	 * @param   CustomField  $field  Object containing field information
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function renderCell($value, $field)
	{
		if ($field->type === 'fieldgroup')
		{
			return '<td></td>';
		}

		return JLayoutHelper::render('sellacious.fieldparams.radioswitch', ['column'  => $this, 'value'   => is_null($value) ? $field->isFilterable() : $value, 'field'   => $field]);
	}

	/**
	 * Setter method to disallow any invalid property name to be accessed
	 *
	 * @param   string  $name   The property name
	 * @param   mixed   $value  The new property value
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	public function __set($name, $value)
	{
		if ($name == 'onclick')
		{
			$this->onclick = $value;
		}
		else
		{
			parent::__set($name, $value);
		}
	}
}
