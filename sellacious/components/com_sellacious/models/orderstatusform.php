<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;

/**
 * Sellacious model.
 *
 * @since   2.4.0
 */
class SellaciousModelOrderstatusform extends SellaciousModelAdmin
{
	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object $record A record object.
	 *
	 * @return  boolean  True if allowed to delete the record. Defaults to the permission for the component.
	 *
	 * @since   2.4.0
	 */
	protected function canDelete($record)
	{
		return false;
	}

	/**
	 * Method to get a table object, load it if necessary.
	 *
	 * @param   string  $name     The table name. Optional.
	 * @param   string  $prefix   The class prefix. Optional.
	 * @param   array   $options  Configuration array for model. Optional.
	 *
	 * @return  JTable  A JTable object
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTable($name = 'OrderItem', $prefix = 'SellaciousTable', $options = array())
	{
		return parent::getTable($name, $prefix, $options);
	}

	/**
	 * Abstract method for getting the form from the model.
	 *
	 * @param   array  $data      Data for the form.
	 * @param   bool   $loadData  True if the form is to load its own data (default case), false if not.
	 *
	 * @return  mixed  A JForm object on success, false on failure
	 *
	 * @since   2.4.0
	 */
	public function getForm($data = array(), $loadData = true)
	{
		return false;
	}

	/**
	 * Method to return a single record. Joomla model doesn't use caching, we use.
	 *
	 * @param   int  $pk  (optional) The record id of desired item.
	 *
	 * @return  JObject
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getItem($pk = null)
	{
		$me           = JFactory::getUser();
		$orderId      = (int) $this->app->getUserState('com_sellacious.orderstatusform.order_id');
		$orderItemId  = (!empty($pk)) ? $pk : $this->getState('orderstatusform.id');
		$orderItemIds = $this->app->getUserStateFromRequest('com_sellacious.orderitems.ids', 'cid', array(), 'array');
		$orderItemIds = ArrayHelper::toInteger($orderItemIds);
		$statusId     = $this->app->getUserState('com_sellacious.orderstatusform.status_id');
		$orderItems   = array();

		$returnTypes          = array('returned', 'return_cancelled', 'refunded', 'refund_cancelled');
		$returnStatuses       = $this->helper->order->getStatusIds($returnTypes, null, 'product', false);
		$exchangeTypes        = array('exchanged', 'exchange_cancelled');
		$exchangeStatuses     = $this->helper->order->getStatusIds($exchangeTypes, null, 'product', false);
		$cancellationTypes    = array('cancelled');
		$cancellationStatuses = $this->helper->order->getStatusIds($cancellationTypes, null, 'product', false);

		if (!$orderItemIds)
		{
			$orderItemIds = array((int) $orderItemId);
		}

		if ($orderId)
		{
			$filters    = array(
				'list.from' => '#__sellacious_order_items',
				'id'        => $orderItemIds,
				'order_id'  => $orderId
			);
			$orderItems = $this->helper->order->loadObjectList($filters);
		}

		if (!$orderItems && !$orderId)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ORDER_INVALID_ERROR'));
		}

		if (!$orderId && $orderItems)
		{
			$orderId = (int) $orderItems[0]->order_id;
		}

		$order = $this->helper->order->getItem($orderId);

		if (!$order->id)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ORDER_INVALID_ERROR'));
		}

		$order->order_status_edit = $orderId && !$orderItems;

		$item = new JObject;

		foreach ($orderItems as $orderItem)
		{
			$productType = $orderItem->product_type;
			$status      = $this->helper->order->getStatus($orderId, $orderItem->item_uid);

			$order->manufacturers[$orderItem->manufacturer_id] = $orderItem->manufacturer_title;

			if (!$status->id)
			{
				$order->order_status_edit = true;
				$status                   = $this->helper->order->getStatus($orderId, null, $orderItem->seller_uid);
			}

			$orderItem->status    = $status;
			$orderItem->oi_status = isset($status->s_title) ? $status->s_title : 'NA';

			$statuses = $item->get('statuses');

			if (!$statuses)
			{
				// Exchange order cannot go beyond delivered
				if ($status->s_type == 'delivered' && $this->helper->order->isExchangedOrder($orderId, $orderItem->item_uid))
				{
					$statuses    = array();
					$statusIds   = array();
					$statusTypes = array();
				}
				else
				{
					$statuses    = $this->helper->order->getStatuses('order.' . $productType, $status->s_id, false, true);
					$statusIds   = ArrayHelper::getColumn($statuses, 'id');
					$statusTypes = array_unique(ArrayHelper::getColumn($statuses, 'type'));
				}

				$inReturn       = array_intersect($statusIds, $returnStatuses) || in_array($status->status, $returnStatuses);
				$inExchange     = array_intersect($statusIds, $exchangeStatuses) || in_array($status->status, $exchangeStatuses);
				$inCancellation = array_intersect($statusIds, $cancellationStatuses) || in_array($status->status, $cancellationStatuses);

				if ($inReturn || $inExchange || $inCancellation)
				{
					foreach ($statuses as $key => $status)
					{
						$statuses[$status->type] = $status;
						unset($statuses[$key]);
					}

					$context = 'order.item.return';

					if ($inCancellation)
					{
						$context = 'order.item.cancellation';
					}
					elseif ($inExchange)
					{
						$context = 'order.item.exchange';
					}

					$request = $this->helper->rmaRequest->getItem(
						array(
							'order_id' => $orderItem->order_id,
							'item_uid' => $orderItem->item_uid,
							'context'  => $context,
						)
					);

					$item->set('rma_request', $request);
				}

				$item->set('statuses', $statuses);
				$item->set('current_status', $orderItem->status->s_id);
				$item->set('status_types', $statusTypes);
				$item->set('is_return', $inReturn);
				$item->set('is_exchange', $inExchange);
				$item->set('is_cancellation', $inCancellation);
			}
		}

		if (isset($order->manufacturers))
		{
			$order->manufacturers = array_values($order->manufacturers);
		}

		if ($order->order_status_edit)
		{
			$order->status  = $this->helper->order->getStatus($order->id, null, 0);
			$order->sellers = $this->helper->order->getSellers($order->id);

			$mfrFilter = array(
				'list.select' => 'manufacturer_title, seller_uid',
				'list.from'   => '#__sellacious_order_items',
				'order_id'    => $order->id,
				'list.group'  => 'manufacturer_id, seller_uid'
			);

			if (!$this->helper->access->check('order.item.edit.status') && $this->helper->access->check('order.item.edit.status.own'))
			{
				$order->status = $this->helper->order->getStatus($order->id, null, $me->id);

				$mfrFilter['seller_uid'] = $me->id;
			}
			elseif (count($order->sellers) == 1)
			{
				$order->status = $this->helper->order->getStatus($order->id, null, $order->sellers[0]->seller_uid);
			}

			$order->statuses      = $this->helper->order->getStatuses('order', $order->status->s_id, false, true);
			$order->manufacturers = $this->helper->order->loadObjectList($mfrFilter);

			foreach ($order->sellers as $key => $seller)
			{
				$sellerStatus  = $this->helper->order->getStatus($order->id, null, $seller->seller_uid);

				if ($statusId)
				{
					$nextStatusIds = $this->helper->order->getStatuses('order', $sellerStatus->status, true);

					if (in_array($statusId, $nextStatusIds) && !$item->get('default_seller'))
					{
						$item->set('default_seller', $seller->seller_uid);
					}
				}

				$filters = array(
					'list.from' => '#__sellacious_order_items',
					'order_id'  => $order->id,
					'seller_uid' => $seller->seller_uid
				);

				$order->sellers[$key]->items  = $this->helper->order->loadObjectList($filters);
				$order->sellers[$key]->status = $sellerStatus;
			}
		}

		$item->set('order', $order);
		$item->set('default_status', $statusId);

		if ($orderItems)
		{
			$item->set('order_items', $orderItems);
		}

		$item->set('shipping_details', $this->helper->order->getShippingMethodFormDetails($order, $orderItems));

		return $item;
	}
}
