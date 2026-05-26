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
 * Product Table class
 */
class SellaciousTableProductPhysical extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param JDatabaseDriver $db A database connector object
	 */
	public function __construct(&$db)
	{
		$this->_array_fields = array('params');

		parent::__construct('#__sellacious_product_physical', 'id', $db);
	}

	/**
	 * Override getUniqueConditions, We don't want the parent's logic here
	 */
	protected function getUniqueConditions()
	{
		$conditions   = array();
		$conditions['product_id'] = array('product_id' => $this->get('product_id'));

		return $conditions;
	}
}
