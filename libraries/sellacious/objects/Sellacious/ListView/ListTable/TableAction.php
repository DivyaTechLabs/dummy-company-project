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

/**
 * This class contains information about an action element of the list table
 *
 * @since   2.4.0
 */
class TableAction extends TableElement
{
	/**
	 * Type of the element (column or action)
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'action';

	/**
	 * Actions will never be sortable
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isSortable()
	{
		return false;
	}
}
