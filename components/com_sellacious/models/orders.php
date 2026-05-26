<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\TestMode\TestModeHelper;

/**
 * Methods supporting a list of Sellacious records.
 *
 * @since  3.0
 */
class SellaciousModelOrders extends SellaciousModelList
{
	/** @var  array */
	protected $items;

	/**
	 * Get the filter form
	 *
	 * @param   array    $data     The data to load
	 * @param   boolean  $loadData load current data
	 *
	 * @return  JForm/false  the JForm object or false
	 *
	 * @since   2.4.0
	 */
	public function getFilterForm($data = array(), $loadData = true)
	{
		$form = parent::getFilterForm($data, $loadData);

		if ($form instanceof JForm)
		{
			$config  = ConfigHelper::getInstance('com_sellacious');
			$default = $config->get('orders_default_payment_status', 'all');

			$form->setFieldAttribute('status', 'default', $default, 'filter');
		}

		return $form;
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 */
	protected function getListQuery()
	{
		$me    = JFactory::getUser();
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.*')
			->from($db->qn('#__sellacious_orders', 'a'))
			->where($db->qn('a.customer_uid') . ' = ' . (int) $me->id)
			->where('a.parent_id = 0')
			->order('a.created DESC');

		// TEST mode
		$query->where('a.test_mode = ' . (int) TestModeHelper::isActive());

		$config  = ConfigHelper::getInstance('com_sellacious');
		$default = $config->get('orders_default_payment_status', 'all');
		$status  = $this->state->get('filter.status', $default);

		if ($status === 'paid')
		{
			$query->join('INNER', $db->qn('#__sellacious_payments', 'p') . 'ON p.order_id = a.id AND p.state > ' . $db->q('0'));
		}
		elseif ($status === 'unpaid')
		{
			$query->join('LEFT', $db->qn('#__sellacious_payments', 'p') . 'ON p.order_id = a.id AND p.state > ' . $db->q('0'))
				->where('p.id IS NULL');
		}

		return $query;
	}

	/**
	 * Process list to add items in order
	 *
	 * @param   array  $items The items loaded from the database using the list query
	 *
	 * @return  array
	 */
	protected function processList($items)
	{
		if (is_array($items))
		{
			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);
			$oid   = ArrayHelper::getColumn($items, 'id');

			$query->select('a.*')
				->from($db->qn('#__sellacious_order_items', 'a'))
				->where('a.order_id IN (' . (count($oid) ? implode(', ', $db->q($oid)) : '0') . ')');

			try
			{
				$db->setQuery($query);

				$products = $db->loadObjectList();
				$oItems   = ArrayHelper::pivot($products, 'order_id');

				foreach ($items as &$item)
				{
					$value       = ArrayHelper::getValue($oItems, $item->id, array());
					$item->items = is_object($value) ? array($value) : $value;

					foreach ($item->items as $oi)
					{
						// Custom Quantity Title
						$params   = new Registry($oi->params);
						$qtyTitle = $params->get('quantity_title');
						$qtyTitle = !$qtyTitle ? JText::_('COM_SELLACIOUS_ORDER_PREFIX_ITEM_QUANTITY_N') : $qtyTitle . ':';

						$oi->quantity_title = $qtyTitle;
					}
				}
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
			}
		}

		return parent::processList($items);
	}
}
