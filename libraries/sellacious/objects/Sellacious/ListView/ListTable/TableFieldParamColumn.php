<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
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
 * @since   2.4.0
 */
class TableFieldParamColumn extends TableElement
{
	/**
	 * Type of the element
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'field_param_column';

	/**
	 * Attribute params will never be sortable
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isSortable()
	{
		return false;
	}

	/**
	 * Render the column's header for the fields list view
	 *
	 * @return  string
	 *
	 * @since   2.4.0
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
	 * @since   2.4.0
	 */
	public function renderCell($value, $field)
	{
		return JLayoutHelper::render('sellacious.fieldparams.cell', ['column' => $this, 'value' => $value, 'field' => $field]);
	}
}
