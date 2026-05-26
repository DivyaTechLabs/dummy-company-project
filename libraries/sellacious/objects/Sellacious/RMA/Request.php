<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

namespace Sellacious\RMA;

// No direct access.
defined('_JEXEC') or die;

use DateInterval;
use Exception;
use Joomla\CMS\Factory;
use Sellacious\Order\Transaction\CancellationTransactionBatch;
use Sellacious\Order\Transaction\ReturnTransactionsBatch;
use SellaciousHelper;
use SellaciousHelperRmaRequest;
use stdClass;

/**
 * Sellacious class containing RMA request information
 *
 * @since   2.4.0
 */
class Request
{
	/**
	 * Id of the RMA request in the table
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $id;

	/**
	 * Order Id with respect to the request
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $orderId;

	/**
	 * Order Item code
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $itemUid;

	/**
	 * Order Item object
	 *
	 * @var   stdClass
	 *
	 * @since   2.4.0
	 */
	protected $orderItem;

	/**
	 * Context of the RMA request
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $context;

	/**
	 * Type of request
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $type;

	/**
	 * Current order status (type) with respect to the request
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $statusType;

	/**
	 * Status of the request
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $requestStatus;

	/**
	 * Status of the refund with respect to the request
	 *
	 * @var   integer
	 *
	 * @since   2.4.0
	 */
	protected $refundStatus;

	/**
	 * @param   int  $id  Request id
	 *
	 * @since   2.4.0
	 */
	public function __construct($id = null)
	{
		if ($id)
		{
			$this->load($id);
		}
	}

	/**
	 * Whether the RMA request is valid
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isValid()
	{
		return $this->id > 0 && $this->type != '';
	}

	/**
	 * Whether the request was denied
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isDenied()
	{
		return $this->statusType == 'return_cancelled' || $this->statusType == 'cancellation_denied';
	}

	/**
	 * Whether the request was approved
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isApproved()
	{
		return $this->statusType == 'returned' || $this->statusType == 'cancelled';
	}

	/**
	 * Whether the request is processed (approved or denied)
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isProcessed()
	{
		return $this->requestStatus == SellaciousHelperRmarequest::REQUEST_STATUS_PROCESSED;
	}

	/**
	 * Whether the request is approved and order amount is also refunded back to the customer
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function isRefunded()
	{
		return $this->isApproved() && $this->refundStatus == SellaciousHelperRmarequest::REFUND_PROCESSED;
	}

	/**
	 * Check whether all order items except the current item,
	 * has reached the final status (returned or cancelled) for the seller or their RMA days are expired
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function hasOrderFinalised()
	{
		if (!$this->isValid() && !$this->orderItem)
		{
			return false;
		}

		$finalised = false;
		$sellerUid = $this->orderItem->seller_uid;

		if ($this->context == 'order.item.return')
		{
			// Check if all other items are already returned
			$otBatch   = new ReturnTransactionsBatch($this->orderId, $this->itemUid);
			$finalised = $otBatch->hasOrderFinalised($sellerUid);

			// If not, then check if RMA days are expired for other items
			if (!$finalised)
			{
				$helper        = SellaciousHelper::getInstance();
				$orderItems    = $otBatch->getOrderItems();
				$currOrderItem = $otBatch->getOrderItem();
				$expired       = array();

				foreach ($orderItems as $orderItem)
				{
					// Ignore current item
					if (($sellerUid > 0 && $orderItem->seller_uid != $sellerUid) || $this->itemUid == $currOrderItem->item_uid)
					{
						continue;
					}

					$now  = Factory::getDate();
					$days = $this->type . '_days';

					if (!isset($orderItem->$days))
					{
						$expired[] = true;
						continue;
					}

					// If order+seller status exists, then use seller wise status
					$orderStatus = $helper->order->getStatus($orderItem->order_id);
					$sellerWise  = $orderStatus->seller_uid > 0;
					$itemCode    = $sellerWise ? null : $orderItem->item_uid;
					$sUid        = $sellerWise ? $orderItem->seller_uid : null;
					$itemStatus  = $helper->order->getStatus($orderItem->order_id, $itemCode, $sUid);
					$lastUpdated = $itemStatus->created;

					$date = Factory::getDate($lastUpdated);
					$date->add(new DateInterval('P' . (int) $orderItem->$days . 'D'));

					$expired[] = strtotime($date) < strtotime($now);
				}

				$finalised = !in_array(false, $expired, true);
			}
		}
		elseif ($this->context == 'order.item.cancellation')
		{
			// Check if all other items are already returned
			$otBatch   = new CancellationTransactionBatch($this->orderId, $this->itemUid);
			$finalised = $otBatch->hasOrderFinalised($sellerUid);
		}

		return $finalised;
	}

	/**
	 * Load latest request from order item id
	 *
	 * @param   integer   $orderItemId  Id of the order item
	 * @param   string[]  $contexts     RMA contexts to find the request from
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function loadByItemId($orderItemId, $contexts = ['order.item.return', 'order.item.cancellation'])
	{
		if (!$contexts)
		{
			$contexts = ['order.item.return', 'order.item.cancellation'];
		}

		$helper          = SellaciousHelper::getInstance();
		$filter          = [
			'list.from' => '#__sellacious_order_items',
			'id'        => $orderItemId
		];
		$this->orderItem = $helper->order->loadObject($filter);

		if (!$this->orderItem)
		{
			return;
		}

		// Get the latest request, whether it's for return or cancellation
		$request = $this->getByItem($contexts);

		if ($request && $helper->rmaRequest->cleanContext($request['context']))
		{
			$this->bind($request);
		}
	}

	/**
	 * Load latest request from order item code
	 *
	 * @param   integer   $orderId   Id of the order
	 * @param   string    $itemUid   Code of the order item
	 * @param   string[]  $contexts  RMA contexts to find the request from
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function loadByItemUid($orderId, $itemUid, $contexts = ['order.item.return', 'order.item.cancellation'])
	{
		if (!$contexts)
		{
			$contexts = ['order.item.return', 'order.item.cancellation'];
		}

		$helper          = SellaciousHelper::getInstance();
		$filter          = [
			'list.from' => '#__sellacious_order_items',
			'order_id'  => $orderId,
			'item_uid'  => $itemUid
		];
		$this->orderItem = $helper->order->loadObject($filter);

		if (!$this->orderItem)
		{
			return;
		}

		// Get the latest request, whether it's for return or cancellation
		$request = $this->getByItem($contexts);

		if ($request && $helper->rmaRequest->cleanContext($request['context']))
		{
			$this->bind($request);
		}
	}

	/**
	 * Bind an associative array to the Request object.
	 *
	 * @param   array  $record  Associative array to bind with custom field
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function bind(array $record)
	{
		foreach ($record as $key => $value)
		{
			$this->__set($key, $value);
		}
	}

	/**
	 * Load RMA Request values from its table using id
	 *
	 * @param   integer  $id  ID of the request
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function load($id)
	{
		$db     = Factory::getDbo();
		$helper = SellaciousHelper::getInstance();
		$query  = $db->getQuery(true);

		$query->select('a.id, a.order_id, a.item_uid, a.context, a.refund_to_source_status, a.request_status, c.type as statusType')
			->from($db->qn('#__sellacious_rma_requests', 'a'))
			->join('left', '#__sellacious_order_status b ON b.id = a.order_status_id')
			->join('left', '#__sellacious_statuses c ON c.id = b.status')
			->where('a.id = ' . (int) $id);

		$request = $db->setQuery($query)->loadAssoc();

		if ($request && $helper->rmaRequest->cleanContext($request['context']))
		{
			$this->bind($request);
		}
	}

	/**
	 * Get the latest RMA request for the order item
	 *
	 * @param   string[]  $contexts  RMA contexts to find the request from
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getByItem($contexts = ['order.item.return', 'order.item.cancellation'])
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);
		$query->select('a.id, a.order_id, a.item_uid, a.context, a.refund_to_source_status, a.request_status, c.type as statusType')
			->from($db->qn('#__sellacious_rma_requests', 'a'))
			->join('left', '#__sellacious_order_status b ON b.id = a.order_status_id')
			->join('left', '#__sellacious_statuses c ON c.id = b.status')
			->where('a.order_id = ' . (int) $this->orderItem->order_id)
			->where('a.item_uid = ' . $db->q($this->orderItem->item_uid))
			->where('a.context IN (' . implode(',', $db->q($contexts)) . ')')
			->order('a.created DESC');

		return $db->setQuery($query)->loadAssoc();
	}

	/**
	 * Magic method to read properties
	 *
	 * @param   string  $name  Property name to read
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function __get($name)
	{
		return property_exists($this, $name) ? $this->$name : null;
	}

	/**
	 * Setter method to disallow any invalid property name to be accessed
	 *
	 * @param   string  $name   The property name
	 * @param   mixed   $value  The new property value
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __set($name, $value)
	{
		switch ($name)
		{
			case 'id':
			case 'orderId':
				$this->$name = (int) $value;
				break;
			case 'itemUid':
			case 'statusType':
			case 'refundStatus':
			case 'requestStatus':
			case 'orderItem':
				$this->$name = $value;
				break;
			case 'context':
				$helper = SellaciousHelper::getInstance();

				$this->$name = $value;
				$this->type  = $helper->rmaRequest->cleanContext($value);
				break;
			case 'order_id':
				$this->orderId = (int) $value;
				break;
			case 'item_uid':
				$this->itemUid = $value;
				break;
			case 'refund_to_source_status':
				$this->refundStatus = (int) $value;
				break;
			case 'request_status':
				$this->requestStatus = (int) $value;
				break;
		}
	}
}
