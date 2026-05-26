<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\ListView;

// No direct access
defined('_JEXEC') or die;

use Exception;
use Sellacious\ListView\ListTable\TableElement;
use SellaciousHelper;

/**
 * This class extracts columns from order items view config
 *
 * @since   2.4.0
 */
class OrderItemsListTable extends ListTable
{
	/**
	 * Get all elements in list table based on order items columns config
	 *
	 * @return  TableElement[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getElements()
	{
		$helper     = SellaciousHelper::getInstance();
		$viewConfig = $helper->order->getViewConfig();
		$default    = $this->getDefaultValues();
		$orderCols  = $viewConfig->get('order_item_form_columns', $default) ?: $default;

		foreach (parent::getElements() as $element)
		{
			if (!in_array($element->getValue(), $orderCols))
			{
				$this->removeByValue($element->getValue());
			}
		}

		return parent::getElements();
	}
}
