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
 * Table class
 */
class SellaciousTableCartInfo extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param JDatabaseDriver $db
	 */
	public function __construct(&$db)
	{
		$this->_array_fields = array(
			'payment_params',
			'ship_quotes',
			'seller_ship_quotes',
			'seller_ship_quote_ids',
			'shipment_params',
			'params',
		);

		parent::__construct('#__sellacious_cart_info', 'id', $db);
	}

	/**
	 * Overloaded check function to prevent guest user cart info
	 *
	 * @return  bool
	 * @throws  Exception
	 */
	public function check()
	{
		if (empty($this->user_id) && empty($this->cart_token))
		{
			throw new Exception(JText::_('COM_SELLACIOUS_CART_CARTINFO_ERROR_USER_UNREGISTERED'));
		}

		return parent::check();
	}
}
