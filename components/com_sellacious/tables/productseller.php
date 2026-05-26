<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/**
 * Product Attributes Table class
 *
 * @since   1.0.0
 */
class SellaciousTableProductSeller extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param JDatabaseDriver $db A database connector object
	 *
	 * @since   1.0.0
	 */
	public function __construct(&$db)
	{
		$this->_array_fields = array('query_form');

		parent::__construct('#__sellacious_product_sellers', 'id', $db);
	}

	/**
	 * Override getUniqueConditions, We don't want the parent's logic here
	 *
	 * @return  array
	 *
	 * @since   1.0.0
	 */
	protected function getUniqueConditions()
	{
		$conditions   = array();
		$conditions['product-seller'] = array(
			'product_id' => $this->get('product_id'),
			'seller_uid' => $this->get('seller_uid')
		);

		return $conditions;
	}
}
