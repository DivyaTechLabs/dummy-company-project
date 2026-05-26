<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * Manufacturer Table class
 */
class SellaciousTableManufacturer extends SellaciousTable
{
	/**
	 * Flag to set whether to increment the alias or not
	 *
	 * @var   bool
	 *
	 * @since   2.4.2
	 */
	protected $_incrementAlias = true;

	/**
	 * List of fields that needs to be JSON encoded before saving and decoded on load
	 * Constructor of child class is supposed to set this.
	 *
	 * @var   array
	 *
	 * @since   2.4.0
	 */
	protected $_array_fields = array('params');

	/**
	 * Constructor
	 *
	 * @param  JDatabaseDriver  $db  A database connector object
	 */
	public function __construct(&$db)
	{
		parent::__construct('#__sellacious_manufacturers', 'id', $db);
	}
}
