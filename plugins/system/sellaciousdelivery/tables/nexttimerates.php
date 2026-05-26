<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
defined('_JEXEC') or die;

/**
 * Table class
 *
 * @since   2.4.0
 */
class SellaciousTableNextTimeRates extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param  JDatabaseDriver  $db  A database connector object
	 *
	 * @since  2.4.0
	 */
	public function __construct(&$db)
	{
		$this->_array_fields = array('next_x_time');

		parent::__construct('#__sellacious_shiprule_next_time_rates', 'id', $db);
	}
}
