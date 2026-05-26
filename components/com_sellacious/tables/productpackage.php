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
 * Product Package Table class
 *
 * @since  2.4.0
 */
class SellaciousTableProductPackage extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param JDatabaseDriver $db A database connector object
	 *
	 * @since  2.4.0
	 */
	public function __construct(&$db)
	{
		parent::__construct('#__sellacious_product_package', 'id', $db);
	}

	/**
	 * Override getUniqueConditions, We don't want the parent's logic here
	 *
	 * @since  2.4.0
	 */
	protected function getUniqueConditions()
	{
		$conditions               = array();
		$conditions['product_id'] = array('product_id' => $this->get('product_id'));

		return $conditions;
	}
}
