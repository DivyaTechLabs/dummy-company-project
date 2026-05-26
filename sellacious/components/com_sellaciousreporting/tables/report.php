<?php
/**
 * @version     2.6.2
 * @package     com_sellaciousreporting
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access
defined('_JEXEC') or die;

/**
 * Reports table class
 *
 * @since 1.6.0
 */
class SellaciousTableReport extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param   JDatabaseDriver $db A database connector object
	 *
	 * @since   1.6.0
	 */
	public function __construct(&$db)
	{
		parent::__construct('#__sellacious_reports', 'id', $db);
	}
}
