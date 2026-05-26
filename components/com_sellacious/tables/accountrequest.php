<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

/**
 * Table class
 *
 * @since   2.4.4
 */
class SellaciousTableAccountRequest extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param   JDatabaseDriver  $db  Database object
	 *
	 * @since   2.4.4
	 */
	public function __construct(&$db)
	{
		parent::__construct('#__sellacious_account_requests', 'id', $db);

		$this->setColumnAlias('published', 'status');
	}
}
