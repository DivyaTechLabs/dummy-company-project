<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Media\Management;

use JFactory;

/**
 * User Media scope class
 *
 * @since  2.4.1
 */
class ProductSellersMediaScope extends MediaScope
{
	/**
	 * Method to get the url of a controller task for the record id
	 *
	 * @param   int     $id    The record id
	 * @param   string  $type  The task type
	 *
	 * @return  string
	 *
	 * @since   2.4.1
	 */
	public function getRoute($id, $type = 'edit')
	{
		$db = JFactory::getDbo();

		$query = $db->getQuery(true);

		$query->select('product_id')
			->from('#__sellacious_product_sellers')
			->where('id = ' . $id);

		$db->setQuery($query);

		$product_id = $db->loadResult();

		return $product_id ? 'index.php?option=' . $this->component . '&task=product.' . $type . '&id=' . $product_id : '';
	}
}
