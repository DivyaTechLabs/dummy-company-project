<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

/**
 * Product dynamic price table class
 *
 * @since   1.0.0
 */
class SellaciousTableProductPrices extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param   JDatabaseDriver  $db
	 *
	 * @since   1.0.0
	 */
	public function __construct(&$db)
	{
		parent::__construct('#__sellacious_product_prices', 'id', $db);
	}

	/**
	 * Override to check whether price_override value is applicable or not
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function check()
	{
		$this->set('product_price', $this->get('ovr_price') > 0 ? $this->get('ovr_price') : $this->get('calculated_price'));

		if ($this->get('is_fallback'))
		{
			$table = static::getInstance($this->getName());
			$k     = $this->_tbl_key;
			$u_key = array(
				'seller_uid'  => $this->get('seller_uid'),
				'product_id'  => $this->get('product_id'),
				'is_fallback' => 1,
			);

			if ($table->load($u_key) && ($table->$k != $this->$k || $this->$k == 0))
			{
				$this->$k = $table->$k;
			}
		}

		return parent::check();
	}
}
