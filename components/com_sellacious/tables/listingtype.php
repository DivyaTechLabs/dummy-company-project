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
 * Listing Types Table class
 *
 * @since   2.4.0
 *
 */
class SellaciousTableListingType extends SellaciousTableNested
{
	/**
	 * Constructor
	 *
	 * @param JDatabaseDriver $db A database connector object
	 *
	 * @since   2.4.0
	 */
	public function __construct(&$db)
	{
		$this->_array_fields = array('usergroups','params');

		parent::__construct('#__sellacious_listing_types', 'id', $db);
	}

	/**
	 * Overloaded check function
	 *
	 * @since   2.4.0
	 */
	public function check()
	{
		if($this->get('type') == 'listing')
		{
			// A listing type must be under root only, update silently if not so.
			if ($this->parent_id != 1)
			{
				$this->parent_id = 1;

				$this->setLocation($this->parent_id, 'last-child');
			}
		}
		elseif ($this->parent_id > 1)
		{
			// If it is under some listing type which is not root
			$parent = SellaciousTable::getInstance('ListingType');
			$parent->load($this->parent_id);

			if ($parent->get('type') != 'listing')
			{
				throw new Exception(JText::_('COM_SELLACIOUS_LISTING_TYPE_INVALID'));
			}
		}

		return parent::check();
	}

}
