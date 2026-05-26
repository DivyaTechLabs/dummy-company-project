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
 * Coupon Table class
 */
class SellaciousTableCoupon extends SellaciousTable
{
	/**
	 * Constructor
	 *
	 * @param   JDatabaseDriver  $db  A database connector object
	 */
	public function __construct(&$db)
	{
		$this->_array_fields = array('params', 'hide_publicly');

		parent::__construct('#__sellacious_coupons', 'id', $db);
	}

	/**
	 * Returns an array of conditions to meet for the uniqueness of the row, of course other than the primary key
	 *
	 * @return  array  Key-value pairs to check the table row uniqueness against the row being checked
	 *
	 * @since   2.4.0
	 */
	protected function getUniqueConditions()
	{
		$conditions = parent::getUniqueConditions();

		$conditions['coupon_code'] = array('coupon_code' => $this->get('coupon_code'));

		return $conditions;
	}

	/**
	 * Get Custom error message for each uniqueness error
	 *
	 * @param   string  $uk_index  Array index/identifier of unique keys returned by getUniqueConditions
	 * @param   JTable  $table     Table object with which conflicted
	 *
	 * @return  boolean|string
	 *
	 * @since   2.4.0
	 */
	protected function getUniqueError($uk_index, JTable $table)
	{
		if ($uk_index === 'coupon_code')
		{
			return JText::sprintf('COM_SELLACIOUS_COUPON_SAVE_ERROR_USED_CODE', $table->get('coupon_code'));
		}

		return parent::getUniqueError($uk_index, $table);
	}
}
