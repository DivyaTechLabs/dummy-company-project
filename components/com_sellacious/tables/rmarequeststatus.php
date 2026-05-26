<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/**
 * Table class
 *
 * @since  2.4.0
 */
class SellaciousTableRmaRequestStatus extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param  JDatabaseDriver  &$db  Database instance
	 *
	 * @since  2.4.0
	 */
	public function __construct(&$db)
	{
		$this->_array_fields = array('refund_source_response');

		parent::__construct('#__sellacious_rma_request_status', 'id', $db);
	}
}
