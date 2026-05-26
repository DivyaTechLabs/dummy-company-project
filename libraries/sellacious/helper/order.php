<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\Config;
use Sellacious\Config\ConfigHelper;
use Sellacious\Event\EventHelper;
use Sellacious\Form\FormHelper;
use Sellacious\Media\File\MediaFileHelper;
use Sellacious\Media\Storage\MediaDatabaseTable;
use Sellacious\Order\Exchange;
use Sellacious\Order\Invoice;
use Sellacious\Order\InvoiceHelper;
use Sellacious\Order\Transaction\CancellationTransactionBatch;
use Sellacious\Order\Transaction\ReturnTransactionsBatch;
use Sellacious\Order\Transaction\TransactionsBatch;
use Sellacious\Shipping\ShippingParam;
use Sellacious\Shipping\ShippingParamList;
use Sellacious\Transaction\TransactionRecord;
use Sellacious\User\User;
use Sellacious\User\UserHelper;

/**
 * Sellacious order helper.
 *
 * @since  1.0.0
 */
class SellaciousHelperOrder extends SellaciousHelperBase
{
	/**
	 * Shorthand method to set order/item status
	 *
	 * @param   string  $context     The context of the status
	 * @param   string  $statusType  The status type value
	 * @param   int     $orderId     The id of the order
	 * @param   string  $itemUid     The unique id of the item
	 * @param   bool    $recursive   Whether to set recursively
	 * @param   bool    $core        Whether to set a core status
	 * @param   string  $notes       Notes on status change
	 * @param   int     $sellerUid   The unique id of the seller
	 * @param   array   $record      Additional data
	 * @param   bool    $forced      Whether to bypass the check whether the status being set is actually allowed or not
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @see     setStatus()
	 *
	 * @since   1.0.0
	 */
	public function setStatusByType($context, $statusType, $orderId, $itemUid, $recursive = true, $core = false, $notes = '', $sellerUid = 0, $record = null, $forced = false)
	{
		$statusId = $this->getStatusId($statusType, $core, $context);

		if ($statusId)
		{
			// ['order_id', 'item_uid', 'seller_uid', 'status', 'notes', 'shipment', 'params']
			$arr = array(
				'order_id'   => $orderId,
				'item_uid'   => $itemUid,
				'seller_uid' => $sellerUid,
				'status'     => $statusId,
				'notes'      => $notes,
			);

			if (is_array($record))
			{
				$arr = array_merge($record, $arr);
			}

			return $this->setStatus($arr, $recursive, $forced);
		}

		return false;
	}

	/**
	 * Shorthand method to set order/seller status
	 *
	 * @param   string  $context     The context of the status
	 * @param   string  $statusType  The status type value
	 * @param   int     $order_id    The id of the order
	 * @param   bool    $core        Whether to set a core status
	 * @param   string  $notes       Notes on status change
	 * @param   array   $record      Additional data
	 * @param   bool    $forced      Whether to bypass the check whether the status being set is actually allowed or not
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @see     setStatus()
	 *
	 * @since   2.4.0
	 */
	public function setStatusForSellers($context, $statusType, $order_id, $core = false, $notes = '', $record = null, $forced = false)
	{
		$sellers = $this->getSellers($order_id);

		foreach ($sellers as $seller)
		{
			$this->setStatusByType($context, $statusType, $order_id, '', false, $core, $notes, $seller->seller_uid, $record, $forced);
		}
	}

	/**
	 * Update order status
	 *
	 * @param   array  $record     Array('order_id', 'item_uid', 'status', 'notes', 'customer_notes', 'shipment', 'params')
	 * @param   bool   $recursive  Whether to update the Order status as well if the items are all in same status after this change
	 * @param   bool   $forced     Whether to bypass the check whether the status being set is actually allowed or not
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function setStatus(array $record, $recursive = true, $forced = false)
	{
		$order_id    = ArrayHelper::getValue($record, 'order_id');
		$seller_uid  = ArrayHelper::getValue($record, 'seller_uid');
		$item_uid    = ArrayHelper::getValue($record, 'item_uid');
		$rma_context = ArrayHelper::getValue($record, 'context');

		$rmaStatuses  = array('returned', 'return_cancelled', 'exchanged', 'exchange_cancelled', 'cancelled', 'cancellation_denied');
		$rmaCancelled = array('return_cancelled', 'exchange_cancelled', 'cancellation_denied');
		$rmaPlaced    = array('return_placed', 'exchange_placed', 'cancellation_placed');

		// Whether order status needs to be updated seller wise or not
		$config        = ConfigHelper::getInstance('com_sellacious');
		$status_change = (int) $config->get('order_status_change', 0);
		$seller_wise   = !$item_uid && $seller_uid > 0 && $status_change === 1;

		$old = $this->getStatus($order_id, $item_uid, $seller_uid);

		// If not setting a new status value and we have a previous one, retain it here.
		if (empty($record['status']))
		{
			if (!$old->status)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUS_INVALID'));
			}

			$record['status'] = $old->status;
		}

		$status_ids = $this->getStatuses(null, $old->status, true);

		if ($record['status'] == $old->status)
		{
			// Carry over old status properties but only if status is unchanged.
			// @20151121: No need to carry over attributes
		}
		elseif (!$forced && !in_array($record['status'], $status_ids))
		{
			// New status must be the old one or any of the next allowed statuses.
			throw new Exception(JText::sprintf('COM_SELLACIOUS_ORDER_STATUS_CHANGE_SWITCH_DISALLOWED_TO_FROM', $record['status'], $old->status));
		}

		$statusType = $this->getStatusTypesById($record['status']);

		if ($item_uid && $rma_context && in_array($statusType[0], $rmaStatuses))
		{
			$record['context']         = $rma_context;
			$record['status_id']       = $record['status'];
			$record['approval_status'] = in_array($statusType[0], $rmaCancelled) ? 0 : 1;

			// If admin is approving for both self and seller
			if (isset($record['refunded_amount_admin']) && isset($record['refunded_amount_seller']))
			{
				$record['total_amount']    = $record['total_amount_admin'];
				$record['refunded_amount'] = $record['refunded_amount_admin'];

				// What if admin and seller are the same user?
				if ($record['oi_seller_uid'] == JFactory::getUser()->id)
				{
					$record['total_amount']    += $record['total_amount_seller'];
					$record['refunded_amount'] += $record['refunded_amount_seller'];
				}
				else
				{
					$this->helper->rmaRequest->saveStatus($record);

					$record['total_amount']    = $record['total_amount_seller'];
					$record['refunded_amount'] = $record['refunded_amount_seller'];
					$record['created_by']      = $record['oi_seller_uid'];

					// Don't save form data (approver fields) again, as its already saved above
					$parts = explode('.', $rma_context);
					$ctx   = $parts[2];
					unset($record[$ctx . 'form']);
				}
			}

			$processed = $this->helper->rmaRequest->saveStatus($record);

			// Set status as final only if both seller and admin has processed the RMA request (depends on config)
			if (!$processed)
			{
				return true;
			}
		}

		// Do not overwrite ever!
		$table = $this->getTable('OrderStatus');

		$table->bind($record);
		$table->set('id', 0);
		$table->check();

		$saved = $table->store();

		if ($saved)
		{
			// Disable old status entries, and enable latest one
			$query = $this->db->getQuery(true);

			$query->update($table->getTableName())
				->set('state = (id = ' . (int) $table->get('id') . ')')
				->where('order_id = ' . (int) $order_id)
				->where('item_uid = ' . $this->db->q($item_uid))
				->where('seller_uid = ' . $this->db->q((int) $seller_uid));

			$this->db->setQuery($query)->execute();
		}
		else
		{
			return false;
		}

		$new = $this->getStatus($order_id, $item_uid, $seller_uid);

		// Nothing has actually changed after all, so just exit.
		// In case of seller-wise, also check if nothing is changed for same seller
		if ($new->status == $old->status && (!$seller_wise || $new->seller_uid == $old->seller_uid))
		{
			return true;
		}

		// If this is a whole order status change / and has changed indeed, we need to update items' statuses if required so.
		if ($item_uid)
		{
			// Create RMA request, if applicable
			if ($rma_context && in_array($statusType[0], $rmaPlaced))
			{
				$reqData      = array(
					'order_id'        => $order_id,
					'item_uid'        => $item_uid,
					'order_status_id' => $new->id,
					'context'         => $rma_context,
				);

				$this->helper->rmaRequest->createRequest($reqData, $order_id);
			}

			// Update related RMA requests with status id, if applicable
			$this->helper->rmaRequest->updateOrderStatusId($order_id, $item_uid, $new);

			// We must do the stock handling if required.
			$this->handleStock($order_id, $item_uid);
		}
		elseif ($seller_wise)
		{
			// We must do the seller-wise stock handling if required.
			$this->handleStock($order_id, $item_uid, $seller_uid);
		}

		// Early exit if nothing more to do
		// We don't want to run recursive ever for seller wise status change
		if ($recursive && !$seller_wise)
		{
			if ($item_uid)
			{
				// Sync with order also if all items are in same status type
				$this->syncOrderStatus($order_id);
			}
			else
			{
				// If we are on recursive mode, set all items status to match orders status type.
				$o_items  = $this->getOrderItems($order_id);
				$io_types = array('physical', 'electronic', 'package');

				foreach ($o_items as $oi)
				{
					if (in_array($oi->product_type, $io_types))
					{
						$notes = isset($record['notes']) ? $record['notes'] : '';
						$this->setStatusByType('order.' . $oi->product_type, $new->s_type, $oi->order_id, $oi->item_uid, false, null, $notes, 0, $record, $forced);
					}
				}
			}
		}

		$isExchangeOrder = $this->isExchangedOrder($order_id, $item_uid, $seller_uid);

		// Handle e-product approved payment to delivered jump
		if ($new->s_type === 'approved' && !$isExchangeOrder)
		{
			if ($seller_wise)
			{
				$approved = $new->s_context == 'order' && $this->hasAllItemsApproved($order_id, $seller_uid);
			}
			else
			{
				$approved = in_array($new->s_context, array('order.physical', 'order.electronic', 'order.package')) && $this->hasAllItemsApproved($order_id);
			}

			if ($approved)
			{
				// Update payment status
				$this->helper->payment->markPaid('order', $order_id);

				// Generate Shipment label
				$this->generateShipmentLabels($order_id);

				// Execute all transactions
				$this->executeTransactions($order_id);

				$keys = array('context' => 'order', 'order_id' => $order_id, 'list.order' => 'a.created DESC');
				$pyt  = $this->helper->payment->loadObject($keys);

				EventHelper::trigger('onAfterExecuteOrderTransaction', array('order_id' => $order_id, 'payment' => $pyt));
			}

			if ($new->s_context == 'order.package')
			{
				$this->deliverEPackage($new, $order_id, $item_uid, $seller_uid);
			}

			if ($new->s_context === 'order.electronic')
			{
				$this->deliverEProducts($order_id, $item_uid, $seller_uid);
			}
		}
		elseif ($new->s_type == 'returned' && $item_uid)
		{
			$this->returnOrderItem($order_id, $item_uid);
		}
		elseif ($new->s_type === 'exchanged' && $item_uid)
		{
			// Create new order when exchange is approved with current order as reference
			$exchangeOrder = new Exchange($order_id, $item_uid);
			$exchangeOrder->create();
		}
		elseif ($new->s_type == 'cancelled' && $item_uid)
		{
			$this->cancelOrderItem($order_id, $item_uid);
		}
		// Save form values on return/exchange/cancellation placed
		elseif ($ctx = $this->helper->rmaRequest->getContextByStatusType($new->s_type))
		{
			$formData = (array) ArrayHelper::getValue($record, $ctx . 'form', array());
			$this->helper->rmaRequest->saveFormData($ctx, $formData, $order_id, $item_uid, 'requester', false);

			if ($new->s_type == 'cancellation_placed' && $item_uid)
			{
				// Process auto refunds on cancellation, if applicable
				$this->helper->rmaRequest->autoCancellation((int) $order_id, $item_uid);
			}
		}

		$this->updateLockedTransactions($order_id, $table, $item_uid, $seller_wise, $seller_uid);

		return true;
	}

	/**
	 * Sync status with order if all items are in same status type
	 *
	 * @param   int  $orderId  Id of the order
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function syncOrderStatus($orderId)
	{
		$config        = ConfigHelper::getInstance('com_sellacious');
		$status_change = $config->getInt('order_status_change');

		// No syncing if status change is seller wise
		if ($status_change == 1)
		{
			return;
		}

		// Sync with order also if all items are in same status type
		$ois_filter = array(
			'list.select' => 'DISTINCT s.type',
			'list.from'   => '#__sellacious_order_status',
			'order_id'    => $orderId,
			'state'       => 1,
			'list.where'  => 'a.item_uid != ' . $this->db->q(''),
			'list.join'   => array(array('left', '#__sellacious_statuses s ON s.id = a.status')),
		);
		$ois_types  = $this->loadColumn($ois_filter);

		// Items are in same status type,
		if (count($ois_types) == 1)
		{
			$currentStatus   = $this->getStatus($orderId, '');
			$currentStatusId = $currentStatus->status;
			$currStatusType  = $currentStatus->s_type;

			// If items' current status type is the next status type for order, then set it directly
			$nextStatusIds   = $this->getStatuses('order', $currentStatusId, true);
			$finalStatusType = $ois_types[0];
			$finalStatusId   = $this->getStatusId($finalStatusType, null);

			if (in_array($finalStatusId, $nextStatusIds))
			{
				$this->setStatusByType('order', $finalStatusType, $orderId, '', false, null);
				return;
			}

			// If not then, get shortest status route from order items to sync order status
			$orderItems  = $this->getOrderItems($orderId, array('a.item_uid, a.product_type'));
			$statusTypes = array();

			foreach ($orderItems as $orderItem)
			{
				$context   = 'order.' . $orderItem->product_type;
				$statusId  = $this->getStatusId($currStatusType, null, $context);
				$oldStatus = $this->getStatus($orderId, $orderItem->item_uid, null, $statusId);

				$filters = array(
					'list.select' => 'DISTINCT s.type',
					'list.from'   => '#__sellacious_order_status',
					'order_id'    => $orderId,
					'list.where'  => array(
						'a.item_uid = ' . $this->db->q($orderItem->item_uid),
						'a.id > ' . $oldStatus->id,
					),
					'list.join'   => array(array('left', '#__sellacious_statuses s ON s.id = a.status')),
					'list.order'  => 'a.id ASC'
				);
				$types   = $this->loadColumn($filters);

				if (!$statusTypes || (count($types) < count($statusTypes)))
				{
					$statusTypes = $types;
				}
			}

			if (!$statusTypes)
			{
				return;
			}

			$statusIds = $this->getStatusIds($statusTypes, null);
			$statusIds = array_replace(array_flip($statusTypes), $statusIds);

			// Set the order statuses one by one
			foreach ($statusIds as $type => $s_id)
			{
				if (!in_array($s_id, $nextStatusIds))
				{
					throw new Exception(JText::sprintf('COM_SELLACIOUS_ORDER_STATUS_CHANGE_SWITCH_DISALLOWED_TO_FROM', $s_id, $currentStatusId));
				}

				$done = $this->setStatusByType('order', $type, $orderId, '', false, null);

				// If status is not set, then no point of going further
				if (!$done)
				{
					break;
				}

				$currentStatusId = $s_id;
				$nextStatusIds   = $this->getStatuses('order', $currentStatusId, true);
			}
		}
	}

	/**
	 * Check if payment of all items in an order are already approved (in past or present)
	 *
	 * @param   int  $orderId    Id of the concerned order
	 * @param   int  $sellerUid  User id of the concerned order seller
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function hasAllItemsApproved($orderId, $sellerUid = null)
	{
		$statuses = $this->helper->order->getStatusIds('approved', null, $sellerUid ? 'order' : 'product', false);
		$query    = $this->getStatusQuery($orderId);

		$query->where('a.status IN (' . implode(',', $statuses) . ')');
		$this->db->setQuery($query)->execute();

		$totalApproved = $this->db->getNumRows();

		if ($sellerUid)
		{
			$orderSellers = $this->getSellers($orderId);

			return $totalApproved == count($orderSellers);
		}
		else
		{
			$orderItems = $this->getOrderItems($orderId, array('a.id'));

			return $totalApproved == count($orderItems);
		}
	}

	/**
	 * Get the current order status
	 *
	 * @param   int     $order_id    Order Id
	 * @param   string  $item_uid    Item UID within order
	 * @param   int     $seller_uid  Seller user id within order
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getStatus($order_id, $item_uid = null, $seller_uid = null, $status_id = null)
	{
		$query = $this->getStatusQuery($order_id, $item_uid, $seller_uid);

		// Get order status by status-type id (if provided), even if its an old status
		if ($status_id > 0)
		{
			$query->where('a.status = ' . (int) $status_id);
		}

		try
		{
			$this->db->setQuery($query, 0, 1);

			$status = $this->db->loadObject();

			if ($status)
			{
				/** @var  \SellaciousTableOrderStatus  $table */
				$table = $this->getTable('OrderStatus');
				$table->parseJson($status);

				$this->helper->translation->translateValue($status->status, 'sellacious_status', 'title', $status->s_title);
			}
		}
		catch (Exception $e)
		{
			$status = null;

			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		if (!$status)
		{
			// Set default empty values
			$status = new stdClass;
			$props  = array('id', 'order_id', 'seller_uid', 'item_uid', 'status', 'notes', 'customer_notes', 'shipment', 'created',
				's_id', 's_title', 's_type', 's_context', 's_notes_required', 's_allow_change_to', 's_alert', 's_stock');

			foreach ($props as $prop)
			{
				$status->$prop = null;
			}
		}

		return $status;
	}

	/**
	 * Get a sql query for the order / order-item status
	 *
	 * @param   int              $order_id   The id of the order
	 * @param   string|string[]  $item_uid   The unique id of the item in the order
	 * @param   int              $seller_uid The unique id of the seller in the order
	 * @param   string[]         $order_by   The sorting direction
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   1.2.0
	 */
	protected function getStatusQuery($order_id, $item_uid = null, $seller_uid = null, $order_by = null)
	{
		$query    = $this->db->getQuery(true);
		$order_by = $order_by ?: array('a.item_uid ASC', 'a.created DESC', 'a.id DESC');

		$query->select('a.*')
			->from($this->db->qn('#__sellacious_order_status', 'a'))
			->where('a.order_id = ' . (int) $order_id)
			->order($order_by);

		// We accept blank or zero $item_uid, so that order only status can be queried
		if (!is_null($item_uid) && $item_uid != '')
		{
			$item_uid = is_array($item_uid) ? $item_uid : array($item_uid);
			$query->where('a.item_uid IN (' . implode(',', $this->db->q($item_uid)) . ')');
		}
		elseif (isset($seller_uid))
		{
			// Check seller user id
			$query->where('a.seller_uid = ' . $this->db->q($seller_uid));
		}

		$f_names = array('s.id', 's.title', 's.type', 's.context', 's.notes_required', 's.allow_change_to', 's.alert', 's.stock');
		$f_alias = array('s_id', 's_title', 's_type', 's_context', 's_notes_required', 's_allow_change_to', 's_alert', 's_stock');

		// $f_names = array('s.id', 's.title', 's.type');
		// $f_alias = array('s_id', 's_title', 's_type');

		$query->select($this->db->qn($f_names, $f_alias))
			->join('LEFT', $this->db->qn('#__sellacious_statuses', 's') . ' ON a.status = s.id');

		$query->select($this->db->qn(array('product_title', 'variant_title')))
			->join('LEFT', $this->db->qn('#__sellacious_order_items', 'oi') . ' ON oi.item_uid = a.item_uid AND oi.order_id = a.order_id');

		return $query;
	}

	/**
	 * Get a list of valid status types for orders.
	 * We identify custom statuses with these types for internal logic.
	 *
	 * @param   bool  $assoc  Whether to return an associative array of key and label (true, default) or just the keys
	 *
	 * @return  array
	 *
	 * @since   1.2.0
	 */
	public function getStatusTypes($assoc = true)
	{
		$types = array(
			'general'             => 'COM_SELLACIOUS_STATUS_TYPE_GENERAL',
			'order_placed'        => 'COM_SELLACIOUS_STATUS_TYPE_ORDER_PLACED',
			'authorized'          => 'COM_SELLACIOUS_STATUS_TYPE_AUTHORIZED',
			'paid'                => 'COM_SELLACIOUS_STATUS_TYPE_PAID',
			'payment_failed'      => 'COM_SELLACIOUS_STATUS_TYPE_PAYMENT_FAILED',
			'approved'            => 'COM_SELLACIOUS_STATUS_TYPE_APPROVED',
			'completed'           => 'COM_SELLACIOUS_STATUS_TYPE_COMPLETED',
			'undelivered'         => 'COM_SELLACIOUS_STATUS_TYPE_UNDELIVERED',
			'delivered'           => 'COM_SELLACIOUS_STATUS_TYPE_DELIVERED',
			'packaged'            => 'COM_SELLACIOUS_STATUS_TYPE_PACKAGED',
			'waiting_pickup'      => 'COM_SELLACIOUS_STATUS_TYPE_WAITING_PICKUP',
			'shipped'             => 'COM_SELLACIOUS_STATUS_TYPE_SHIPPED',
		);

		$config = ConfigHelper::getInstance('com_sellacious');

		$allow_return       = $config->get('purchase_return', 0);
		$allow_exchange     = $config->get('purchase_exchange', 0);
		$allow_cancellation = $config->get('purchase_cancellation', 1);

		if ($allow_return > 0)
		{
			$types['return_placed']    = 'COM_SELLACIOUS_STATUS_TYPE_RETURN_PLACED';
			$types['return_cancelled'] = 'COM_SELLACIOUS_STATUS_TYPE_RETURN_CANCELLED';
			$types['returned']         = 'COM_SELLACIOUS_STATUS_TYPE_RETURNED';
			$types['refund_placed']    = 'COM_SELLACIOUS_STATUS_TYPE_REFUND_PLACED';
			$types['refund_cancelled'] = 'COM_SELLACIOUS_STATUS_TYPE_REFUND_CANCELLED';
			$types['refunded']         = 'COM_SELLACIOUS_STATUS_TYPE_REFUNDED';
		}

		if ($allow_exchange > 0)
		{
			$types['exchange_placed']    = 'COM_SELLACIOUS_STATUS_TYPE_EXCHANGE_PLACED';
			$types['exchange_cancelled'] = 'COM_SELLACIOUS_STATUS_TYPE_EXCHANGE_CANCELLED';
			$types['exchanged']          = 'COM_SELLACIOUS_STATUS_TYPE_EXCHANGED';
		}

		if ($allow_cancellation)
		{
			$types['cancellation']        = 'COM_SELLACIOUS_STATUS_TYPE_CANCELLATION';
			$types['cancellation_placed'] = 'COM_SELLACIOUS_STATUS_TYPE_CANCELLATION_PLACED';
			$types['cancelled']           = 'COM_SELLACIOUS_STATUS_TYPE_CANCELLED';
			$types['cancellation_denied'] = 'COM_SELLACIOUS_STATUS_TYPE_CANCELLATION_DENIED';
		}

		return $assoc ? $types : array_keys($types);
	}

	/**
	 * Return list of valid statuses
	 *
	 * @param   string  $context  The context for which to load the statuses
	 * @param   int     $old      Old status in case we are about to update the status,
	 *                            we need to know old value to get allowable change
	 * @param   bool    $id_only  Whether to return only status ids
	 * @param   bool    $access   Whether to return only allowed by the individual set access level
	 *
	 * @return  stdClass[]|int[]
	 *
	 * @since   1.0.0
	 */
	public function getStatuses($context, $old = null, $id_only = false, $access = false)
	{
		$filters = array();

		// Todo: Check config and load return/exchange when applicable or any statuses only when allowed to
		try
		{
			if ($id_only)
			{
				$filters['list.select'] = 'a.id';
			}

			$filters['list.from'] = $this->getTable('Status')->getTableName();

			if ($context)
			{
				$filters['context'] = $context;
			}

			$filters['type'] = $this->getStatusTypes(false);

			if ($old)
			{
				$sub       = array();
				$sub['id'] = (int) $old;

				if ($context)
				{
					$sub['context'] = $context;
				}

				$status = $this->getTable('Status');
				$status->load($sub);

				if ($status->get('id'))
				{
					$change        = $status->get('allow_change_to');
					$filters['id'] = empty($change) ? 0 : (array) $change;
				}
			}

			$filters['list.where'][] = '(a.state = 1 OR a.is_core = 1)';

			$statuses = $this->loadObjectList($filters);

			if ($access)
			{
				$user    = User::getInstance();
				$groups  = $user->getAuthorisedGroups();

				foreach ($statuses as $key => $status)
				{
					$usergroups = isset($status->usergroups) ? json_decode($status->usergroups) : array();

					if (!empty($usergroups) && empty(array_intersect($usergroups, $groups)) && !$user->authorise('app.admin'))
					{
						unset($statuses[$key]);
					}

					$this->helper->translation->translateRecord($status, 'sellacious_status');
				}
			}

			if ($id_only)
			{
				$statuses = ArrayHelper::getColumn($statuses, 'id');
			}
		}
		catch (Exception $e)
		{
			$statuses = array();

			JLog::add($e->getMessage(), JLog::WARNING);
		}

		return $statuses;
	}

	/**
	 * Method to check if items in an order have same status
	 *
	 * @param   int    $orderId   Id of the order in question
	 * @param   array  $itemUids  Item codes in question
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function checkItemsStatusMatch($orderId, $itemUids = null)
	{
		if (!$orderId)
		{
			return false;
		}

		// Check for all items in the order, if not specifically given
		if (!$itemUids)
		{
			$ois_filter = array(
				'list.select' => 'DISTINCT s.type',
				'list.from'   => '#__sellacious_order_status',
				'order_id'    => $orderId,
				'state'       => 1,
				'list.where'  => 'a.item_uid != ' . $this->db->q(''),
				'list.join'   => array(array('left', '#__sellacious_statuses s ON s.id = a.status')),
			);
			$ois_types  = $this->loadColumn($ois_filter);

			return count($ois_types) == 1;
		}

		$statusIds = array();

		foreach ($itemUids as $itemUid)
		{
			// In case order item id is provided, get item uid
			if (is_numeric($itemUid))
			{
				$filters = array(
					'list.select' => 'item_uid',
					'list.from'   => '#__sellacious_order_items',
					'id'          => $itemUid
				);
				$itemUid = $this->loadResult($filters);
			}

			$status      = $this->helper->order->getStatus($orderId, $itemUid);
			$statusIds[] = (int) $status->s_id;
		}

		// Method would return true if all items have the same status
		return count(array_unique($statusIds)) == 1;
	}

	/**
	 * Method to generate shipment labels for order
	 *
	 * @param   int  $orderId  Order id in question
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function generateShipmentLabels($orderId)
	{
		if (!$orderId)
		{
			return;
		}

		$config    = ConfigHelper::getInstance('com_sellacious');
		$shippedBy = $config->get('shipped_by');
		$order     = $this->helper->order->getItem($orderId);
		$params    = new Registry($order->params);

		// If Shipping is cart wise
		if ($order->shipping_rule_id)
		{
			$shipParams = array('service_code' => $order->shipping_service_code);
			$this->requestShipmentLabel($orderId, $order->shipping_rule_id, $order->shipping_handler, $orderId, 'orders/shipping', array(), null, $shipParams);
		}
		// If Shipping is seller wise
		elseif ($order->seller_shipping_rule_ids)
		{
			$productWise = $params->get('product_select_shipping', 0);
			$shipRuleIds = (array) $order->seller_shipping_rule_ids;
			$shipRules   = new Registry($order->seller_shipping_rules);
			$sellerUids  = array_keys($shipRuleIds);

			// When sellerwise shipping is per product
			if ($productWise)
			{
				foreach ($shipRules as $sellerUid => $orderItems)
				{
					$orderItems = (array) $orderItems;

					foreach ($orderItems as $itemUid => $rule)
					{
						$shipParams = array('service_code' => $rule->serviceCode);
						$this->requestShipmentLabel($orderId, $rule->ruleId, $rule->ruleHandler, $orderId, 'orders/seller_shipping_' . $sellerUid . '_' . $itemUid, array($itemUid), $shippedBy == 'shop' ? 0 : $sellerUid, $shipParams);
					}
				}
			}
			else
			{
				foreach ($sellerUids as $sellerUid)
				{
					$orderItems = $this->getOrderItems($orderId, 'a.item_uid', array('a.seller_uid = ' . (int) $sellerUid));
					$itemUids   = ArrayHelper::getColumn($orderItems, 'item_uid');
					$shipping   = $shipRules->get($sellerUid);
					$shipParams = array('service_code' => $shipping->serviceCode);

					$this->requestShipmentLabel($orderId, $shipping->ruleId, $shipping->ruleHandler, $orderId, 'orders/seller_shipping_' . $sellerUid, $itemUids, $shippedBy == 'shop' ? 0 : $sellerUid, $shipParams);
				}
			}
		}
		// Itemised Shipping
		else
		{
			$orderItems = $this->getOrderItems($orderId);

			foreach ($orderItems as $orderItem)
			{
				if (!$orderItem->shipping_rule_id)
				{
					continue;
				}

				$shipParams = array('service_code' => $orderItem->shipping_service_code);

				$this->requestShipmentLabel($orderId, $orderItem->shipping_rule_id, $orderItem->shipping_handler, $orderItem->id, 'order_items/shipping', array($orderItem->item_uid), $shippedBy == 'shop' ? 0 : $orderItem->seller_uid, $shipParams);
			}
		}
	}

	/**
	 * Request shipment label from shipping handler API for order and store it
	 *
	 * @param   int     $orderId      Order id
	 * @param   int     $shipRuleId   Id of the shipping rule
	 * @param   string  $shipHandler  Name of the shipping handler
	 * @param   string  $recordId     Id related to the context
	 * @param   string  $context      Context of the shipment label media file
	 * @param   array   $itemUids     Array of order item codes
	 * @param   int     $shipperUid   Id of the user who is shipping the items (shop or seller)
	 * @param   array   $params       Extra parameters
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function requestShipmentLabel($orderId, $shipRuleId, $shipHandler, $recordId, $context = 'orders/shipping', $itemUids = array(), $shipperUid = 0, $params = array())
	{
		if (!$orderId || !$shipRuleId)
		{
			return;
		}

		$dispatcher     = $this->helper->core->loadPlugins();
		$shipHandlers   = $this->helper->shipping->getHandlers();
		$labelSupported = $shipHandler && isset($shipHandlers[$shipHandler]) && $shipHandlers[$shipHandler]->printLabelSupported;

		if (!$labelSupported)
		{
			return;
		}

		$parts     = explode('/', $context);
		$tableName = $parts[0];
		$field     = count($parts) > 1 ? $parts[1] : 'shipping';

		$file = MediaFileHelper::getFile($tableName, $recordId, $field);

		// Check if label is already generated
		if ($file)
		{
			return;
		}

		// Request for shipment label
		/** @var  string  $labelPath  Shipment label path relative to site root */
		$labelPath = '';
		$dispatcher->trigger('onRequestShipmentLabel', array('com_sellacious.order', $orderId, $shipRuleId, &$labelPath, $itemUids, $shipperUid, $params));

		// Store file information in db
		if ($labelPath && file_exists(JPATH_SITE . '/' . $labelPath))
		{
			$media = new MediaDatabaseTable($tableName);
			$media->add($field, $recordId, $labelPath);
		}
	}

	/**
	 * Stock handling for the items in the order when a status change is triggered.
	 *
	 * @param   int  $orderId    The concerned order id
	 * @param   int  $itemUid    The uid of the order item (PnVnSn)
	 * @param   int  $sellerUid  The seller user id of the order
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function handleStock($orderId, $itemUid, $sellerUid = null)
	{
		if ($sellerUid > 0)
		{
			$history = $this->getStatusLog($orderId, null, $sellerUid);
		}
		else
		{
			$history = $this->getStatusLog($orderId, $itemUid);
		}

		if (empty($history))
		{
			return;
		}

		$recent = array_shift($history);

		// If this status has no effect on stock, exit.
		if ($recent->s_stock == '')
		{
			return;
		}

		$filters = array(
			'list.select' => 'a.product_id, a.variant_id, a.seller_uid, a.quantity, a.product_type, a.params',
			'list.from'   => '#__sellacious_order_items',
			'order_id'    => (int) $orderId,
		);

		// If seller id is provided, update stock for each item in seller
		if ($sellerUid > 0)
		{
			$filters['seller_uid'] = $sellerUid;
		}
		else
		{
			$filters['item_uid'] = $itemUid;
		}

		$orderItems = $this->loadObjectList($filters);

		// If its a TEST order, check if handling stock is enabled
		$isTestMode = $this->loadResult(array('list.select' => 'a.test_mode', 'id' => $orderId));

		if ($isTestMode)
		{
			foreach ($orderItems as $key => $orderItem)
			{
				$params = new Registry($orderItem->params);

				if (!$params->get('test_mode.stock_handling', 1))
				{
					unset($orderItems[$key]);
				}
			}
		}

		if (!$orderItems)
		{
			return;
		}

		while ($previous = array_shift($history))
		{
			if (in_array($previous->s_stock, array('A', 'R', 'O')))
			{
				break;
			}
		}

		$c_handle = $recent->s_stock;
		$o_handle = $previous ? $previous->s_stock : '';
		$o_handle = $o_handle ? $o_handle : '-';
		$h_key    = $o_handle . $c_handle;

		// Key => [A=Stock, R=Reserved, O=Sold]
		$handle_map = array(
		//  '-A' => array( '0',  '0',  '0'),
			'-R' => array('-1', '+1',  '0'),
			'-O' => array('-1',  '0', '+1'),
			'AR' => array('-1', '+1',  '0'),
			'AO' => array('-1',  '0', '+1'),
			'RA' => array('+1', '-1',  '0'),
			'RO' => array( '0', '-1', '+1'),
			'OA' => array('+1',  '0', '-1'),
			'OR' => array( '0', '+1', '-1'),
		);

		$change = ArrayHelper::getValue($handle_map, $h_key);

		if (empty($change))
		{
			return;
		}

		foreach ($orderItems as $oi)
		{
			$this->updateStock($oi, $change);
		}
	}

	/**
	 * Restore/Reverse stock changes for the items in a TEST order
	 *
	 * @param   int       $orderId   The concerned order id
	 * @param   string[]  $itemUids  An array of order item codes
	 * @param   string[]  $errors    List of errors found
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function restoreTestOrderStock($orderId, $itemUids, &$errors = array())
	{
		$order = $this->getTable('Order');
		$order->load($orderId);

		$orderParams = new Registry($order->get('params'));

		// Restoring stock only allowed for test orders which allow stock handling
		if (!$order->get('test_mode') || !$orderParams->get('test_mode.stock_handling', 1))
		{
			$errors[] = JText::_('COM_SELLACIOUS_ORDER_RESTORE_STOCK_NOT_TEST_MODE');

			return false;
		}

		$orderItems = $this->loadObjectList(array('list.from' => '#__sellacious_order_items', 'order_id' => $orderId), 'item_uid');
		$totalItems = count($orderItems);

		foreach ($orderItems as $orderItem)
		{
			$orderItem->params = new Registry($orderItem->params);
		}

		// Check stock handling for items also
		foreach ($itemUids as $key => $itemUid)
		{
			$oi = $orderItems[$itemUid];

			if (!$oi->params->get('test_mode.stock_handling', 1))
			{
				$v_title = $oi->variant_title;
				$title   = $oi->product_title . ($v_title ? ' - ' . $v_title : '');

				unset($itemUids[$key]);
				$errors[] = JText::sprintf('COM_SELLACIOUS_ORDER_RESTORE_STOCK_ITEM_NOT_HANDLE_STOCK', $title);
			}
		}

		// If none of the selected items require stock restoring
		if (!$itemUids)
		{
			return false;
		}

		foreach ($itemUids as $itemUid)
		{
			$orderItem = $this->getTable('OrderItem');
			$orderItem->load(array('order_id' => $orderId, 'item_uid' => $itemUid));

			try
			{
				$this->restoreStock($orderId, $itemUid);

				// Disable further stock handling for the item
				$oi = $orderItems[$itemUid];
				$oi->params->set('test_mode', array('stock_handling' => 0));

				$orderItem->bind(array('params' => $oi->params->toArray()));
				$orderItem->check();
				$orderItem->store();
			}
			catch (Exception $e)
			{
				$errors[] = $e->getMessage();

				return false;
			}
		}

		// Disable further stock handling for the test order as well, if all items are set that way
		$totalRestored = 0;

		foreach ($orderItems as $oi)
		{
			if ($oi->params->get('test_mode.stock_handling', 1) == 0)
			{
				$totalRestored++;
			}
		}

		if ($totalItems == $totalRestored)
		{
			$orderParams->set('test_mode.stock_handling', 0);

			$order->bind(array('params' => $orderParams->toArray()));
			$order->check();
			$order->store();
		}

		return true;
	}

	/**
	 * Restore/Reverse stock changes for the items in the order
	 *
	 * @param   int  $orderId    The concerned order id
	 * @param   int  $itemUid    The uid of the order item (PnVnSn)
	 * @param   int  $sellerUid  The seller user id of the order
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function restoreStock($orderId, $itemUid, $sellerUid = null)
	{
		if ($sellerUid > 0)
		{
			$history = $this->getStatusLog($orderId, null, $sellerUid);
		}
		else
		{
			$history = $this->getStatusLog($orderId, $itemUid);
		}

		if (empty($history))
		{
			return false;
		}

		$dispatcher = $this->helper->core->loadPlugins();

		// Get Stock changes to be reversed/restored and execute
		$reverseChanges = array(0, 0, 0);

		while ($recent = array_shift($history))
		{
			if ($recent->s_stock == '')
			{
				continue;
			}

			$previousLog = $history;

			while ($previous = array_shift($previousLog))
			{
				if (in_array($previous->s_stock, array('A', 'R', 'O')))
				{
					break;
				}
			}

			$c_handle = $recent->s_stock;
			$o_handle = $previous ? $previous->s_stock : '';
			$o_handle = $o_handle ? $o_handle : '-';
			$h_key    = $o_handle . $c_handle;

			// Key => [A=Stock, R=Reserved, O=Sold]
			$handle_map = array(
				'-R' => array('+1', '-1',  '0'),
				'-O' => array('+1',  '0', '-1'),
				'AR' => array('+1', '-1',  '0'),
				'AO' => array('+1',  '0', '-1'),
				'RA' => array('-1', '+1',  '0'),
				'RO' => array( '0', '+1', '-1'),
				'OA' => array('-1',  '0', '+1'),
				'OR' => array( '0', '-1', '+1'),
			);

			$reverseChange = ArrayHelper::getValue($handle_map, $h_key);

			if (empty($reverseChange))
			{
				continue;
			}

			$reverseChanges[0] += $reverseChange[0];
			$reverseChanges[1] += $reverseChange[1];
			$reverseChanges[2] += $reverseChange[2];
		}

		if (empty(array_filter($reverseChanges)))
		{
			throw new Exception(JText::sprintf('COM_SELLACIOUS_ORDER_RESTORE_STOCK_ITEM_STOCK_NOT_DEDUCTED'));
		}

		$filters = array(
			'list.select' => 'a.product_id, a.variant_id, a.seller_uid, a.quantity, a.product_type',
			'list.from'   => '#__sellacious_order_items',
			'order_id'    => (int) $orderId,
		);

		// If seller id is provided, update stock for each item in seller
		if ($sellerUid > 0)
		{
			$filters['seller_uid'] = $sellerUid;

			$orderItems = $this->loadObjectList($filters);

			foreach ($orderItems as $oi)
			{
				$this->updateStock($oi, $reverseChanges);

				$table = SellaciousTable::getInstance('Product');
				$table->load($oi->product_id);

				$dispatcher->trigger('onContentAfterSave', array('com_sellacious.product', $table, false));
			}
		}
		else
		{
			$filters['item_uid'] = $itemUid;

			$oi = $this->loadObject($filters);

			$this->updateStock($oi, $reverseChanges);

			$table = SellaciousTable::getInstance('Product');
			$table->load($oi->product_id);

			$dispatcher->trigger('onContentAfterSave', array('com_sellacious.product', $table, false));
		}

		return true;
	}

	/**
	 * Method to update seller stocks
	 *
	 * @param   stdClass  $orderItem     The order item object
	 * @param   array     $stockChanges  Array changes to make in stock
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function updateStock($orderItem, $stockChanges)
	{
		// Pick appropriate table based on the variant id
		if ($orderItem->variant_id)
		{
			$table = $this->getTable('VariantSeller');

			$table->load(array('variant_id' => $orderItem->variant_id, 'seller_uid' => $orderItem->seller_uid));
		}
		else
		{
			$table = $this->getTable('ProductSeller');

			$table->load(array('product_id' => $orderItem->product_id, 'seller_uid' => $orderItem->seller_uid));
		}

		if ($table->get('id'))
		{
			$c_stock = $table->get('stock');
			$r_stock = $table->get('stock_reserved');
			$o_stock = $table->get('stock_sold');

			$c_stock += $stockChanges[0] * $orderItem->quantity;
			$r_stock += $stockChanges[1] * $orderItem->quantity;
			$o_stock += $stockChanges[2] * $orderItem->quantity;

			$table->set('stock', $c_stock);
			$table->set('stock_reserved', $r_stock);
			$table->set('stock_sold', $o_stock);

			$table->store();
		}
	}

	/**
	 * Get the list of items in a given order. Includes any child products as in packages.
	 *
	 * @param   int       $orderId  The concerned Order id
	 * @param   string    $columns  The table columns to load for order items
	 * @param   string[]  $where    The additional filter condition, usually a seller filter may be used.
	 * @param   string    $key      The name of a field on which to key the result array
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.0.0
	 */
	public function getOrderItems($orderId, $columns = null, array $where = array(), $key = '')
	{
		/** @var  SellaciousTableOrderItem  $table */
		$table   = $this->getTable('OrderItem');
		$filters = array('list.from' => '#__sellacious_order_items', 'order_id'  => (int) $orderId);

		if ($columns)
		{
			$filters['list.select'] = $columns;
		}

		if ($where)
		{
			$filters['list.where'] = $where;
		}

		$items = (array) $this->loadObjectList($filters, $key);

		foreach ($items as $item)
		{
			$table->parseJson($item);

			$item->package_items = null;

			// The field 'product_type' may have been omitted using $columns parameter in the method call.
			if (isset($item->product_type, $item->id) && $item->product_type === 'package')
			{
				$filters = array(
					'list.select' => 'a.*',
					'list.from'   => '#__sellacious_order_package_items',
					'list.where'  => 'a.order_item_id = ' . (int) $item->id,
				);

				$item->package_items = (array) $this->loadObjectList($filters);
			}
		}

		return $items;
	}

	/**
	 * Get the list of items in a given order. Includes any child products as in packages.
	 *
	 * @param   int     $orderId  The concerned Order id
	 * @param   string  $itemUid  The item uid
	 *
	 * @return  stdClass
	 *
	 * @since   1.7.3
	 */
	public function getOrderItem($orderId, $itemUid)
	{
		/** @var  SellaciousTableOrderItem  $table */
		$table   = $this->getTable('OrderItem');
		$filters = array(
			'list.select' => 'a.*',
			'list.from'   => '#__sellacious_order_items',
			'order_id'    => (int) $orderId,
			'item_uid'    => $itemUid,
		);
		$item = $this->loadObject($filters);

		if ($item)
		{
			$table->parseJson($item);

			$item->package_items = null;

			// The field 'product_type' may have been omitted using $columns parameter in the method call.
			if ($item->product_type === 'package')
			{
				$filters = array(
					'list.select'   => 'a.*',
					'list.from'     => '#__sellacious_order_package_items',
					'order_item_id' => (int) $item->id,
				);

				$item->package_items = (array) $this->loadObjectList($filters);
			}
		}

		return $item;
	}

	/**
	 * Build a new order number from given cart
	 *
	 * @param   int     $userId
	 * @param   string  $hash
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function genOrderNumber($userId, $hash = null)
	{
		$pattern = strtoupper(ConfigHelper::getInstance('com_sellacious')
			->get('order_number_pattern', 'SO{USERID}{HASH}{YY}{M}{D}{OID}'));
		$hash    = substr($hash ?: md5(time()), 0, 5);
		$date    = JFactory::getDate();

		// {OID} is a mandatory parameter
		if (strpos($pattern, '{OID}') === false)
		{
			$pattern .= '{OID}';
		}

		// Y:{16-99} M:{1-C} D:{1-V}
		$replace = array(
			'{USERID}' => $userId,
			'{HASH}'   => $hash,
			'{YYYY}'   => $date->format('Y'),
			'{MM}'     => $date->format('m'),
			'{DD}'     => $date->format('d'),
			'{YY}'     => $date->format('y'),
			'{M}'      => base_convert($date->month, 10, 16),
			'{D}'      => base_convert($date->day, 10, 36),
			'{OID}'    => '{OID}',
		);

		$value = strtoupper(str_replace(array_keys($replace), array_values($replace), $pattern));

		return $value;
	}

	/**
	 * Method to get amount to refund for order item
	 *
	 * @param   int     $orderId       Order id
	 * @param   string  $itemUid       Order item code
	 * @param   string  $context       RMA request context
	 * @param   array   $refundTxns    Transactions which affect total refund
	 * @param   array   $params        Extra Parameters
	 *
	 * @return  float|array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getItemRefundAmount($orderId, $itemUid, $context = 'order.item.return', &$refundTxns = array(), $params = array())
	{
		$me          = JFactory::getUser();
		$orderItem   = $this->getOrderItem($orderId, $itemUid);
		$totalRefund = 0.00;

		$allowedContexts = array('order.item.return', 'order.item.cancellation');

		if (!$orderItem->id || !in_array($context, $allowedContexts))
		{
			return $totalRefund;
		}

		// If the payment was never approved, then no refund
		$approved_status      = $this->helper->order->getStatusId('approved', true, 'order.' . $orderItem->product_type);
		$item_approved_status = $this->getStatus($orderId, $itemUid, null, $approved_status);

		if (!$item_approved_status->id)
		{
			return $totalRefund;
		}

		/** @var  bool $showCurrency  Show amount with currency or not */
		$showCurrency = ArrayHelper::getValue($params, 'currency', false);
		/** @var bool $checkShipping  Whether to check that shipping to be included or not */
		$checkShipping = ArrayHelper::getValue($params, 'check_shipping', false);
		/** @var bool $getAll Whether to get all refund amounts by default */
		$getAll = ArrayHelper::getValue($params, 'get_all', false);

		$c_currency = $this->helper->currency->current('code_3');
		$o_currency = $this->loadResult(array('id' => $orderId, 'list.select' => 'a.currency'));
		$approval   = $this->helper->order->getOrderParam($orderId, 'rma_approval', 'admin_seller');
		$sellerUid  = $orderItem->seller_uid;
		$isAdmin    = AccessHelper::allow('core.admin', 'com_sellacious', $me->id);
		$isSeller   = $sellerUid == $me->id;
		$otBatch    = $context == 'order.item.cancellation' ? new CancellationTransactionBatch($orderId, $itemUid) : new ReturnTransactionsBatch($orderId, $itemUid);

		$otBatch->setCheckShipping($checkShipping);
		$otBatch->setTransactions();

		$refunds         = $otBatch->getTotalItemRefunds();
		$totalItemRefund = $otBatch->getTotalItemRefund();

		if ($getAll || ($isAdmin && $approval == 'admin'))
		{
			$refundTxns = $otBatch->getItemRefunds();

			return array(
				'admin'  => $showCurrency ? $this->helper->currency->display($refunds[0], $o_currency, $c_currency) : $refunds[0],
				'seller' => $showCurrency ? $this->helper->currency->display($refunds[$sellerUid], $o_currency, $c_currency) : $refunds[$sellerUid],
				'total'  => $showCurrency ? $this->helper->currency->display($totalItemRefund, $o_currency, $c_currency) : $totalItemRefund
			);
		}

		if ($isAdmin && $approval == 'admin_seller')
		{
			$totalRefund = $isSeller ? $totalItemRefund : $refunds[0];
			$refundTxns  = $otBatch->getItemRefunds($isSeller ? null : 0);
		}
		elseif ($isSeller && $approval != 'admin')
		{
			$totalRefund = $refunds[$sellerUid];
			$refundTxns  = $otBatch->getItemRefunds($sellerUid);

			// If approval is seller only, show admin amount which will be auto approved
			if ($approval == 'seller')
			{
				$refundTxns[] = array(
					'title'  => JText::_('COM_SELLACIOUS_ORDERS_STATUS_AUTOMATIC_ADMIN_APPROVED_AMOUNT'),
					'change' => $refunds[0] . ' ' . $o_currency,
					'amount' => $refunds[0]
				);
			}
		}
		else
		{
			$totalRefund = $totalItemRefund;
			$refundTxns  = $otBatch->getItemRefunds();
		}

		return $showCurrency ? $this->helper->currency->display($totalRefund, $o_currency, $c_currency) : $totalRefund;
	}

	/**
	 * Get Order parameter value
	 *
	 * @param   int     $orderId   The order id
	 * @param   string  $key       The registry path for the parameter value
	 * @param   mixed   $default   The default value
	 *
	 * @return  mixed
	 *
	 * @since   2.4.0
	 */
	public function getOrderParam($orderId, $key, $default = null)
	{
		$params = $this->loadResult(array('id' => $orderId, 'list.select' => 'a.params'));

		if (!$params)
		{
			return $default;
		}

		$params = new Registry($params);

		return $params->get($key, $default);
	}

	/**
	 * Get status edit/update form's JForm object for relevant context
	 *
	 * @param   int       $status_id  The selected status for which to load the form
	 * @param   stdClass  $data       The data to bind to the form. If a data is already present it will be set as readonly
	 *
	 * @return  JForm
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getStatusForm($status_id = 0, $data = null)
	{
		/** @var  JForm  $form */
		$formName = 'com_sellacious.order_status' . ($status_id ? '_' . $status_id : '');
		$form     = JForm::getInstance($formName, 'orderstatus/general', array('control' => 'jform'));

		if (!$form)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_ORDERSTATUS_FORM_INVALID'));
		}

		$note_req = 0;
		$alert    = '';

		if ($status_id > 0)
		{
			$sTable = $this->getTable('Status');
			$sTable->load($status_id);

			$note_req = $sTable->get('notes_required');
			$alert    = $sTable->get('alert');

			if ($type = $sTable->get('type'))
			{
				$rmaContext = $this->helper->rmaRequest->getContextByStatusType($type);

				if ($rmaContext && isset($data->order_id) && isset($data->item_uid))
				{
					// Process RMA status form separately
					$form->loadFile('orderstatus/form');
					$this->processRmaStatusForm($form, $data, $type, $status_id);

					return $form;
				}
				elseif ($type == 'shipped')
				{
					$params = new Registry($sTable->get('params'));
					$xml    = $this->getShippedFormXml($params);
					$form->load($xml->asXML());
				}
				else
				{
					$form->loadFile('orderstatus/' . $type);
				}
			}
		}

		$form->loadFile('orderstatus/form');

		if ($note_req)
		{
			$form->setFieldAttribute('notes', 'required', 'true');
		}

		if ($alert)
		{
			$form->setFieldAttribute('alert', 'label', $alert);
		}
		else
		{
			$form->removeField('alert');
		}

		$inactiveFields = $this->getInactiveFormFields();

		if (count($inactiveFields) > 0)
		{
			foreach ($inactiveFields as $fieldName)
			{
				$form->removeField($fieldName);
			}
		}

		// Bind data
		$form->bind($data);

		return $form;
	}

	/**
	 * Get the status history of given order or order item
	 *
	 * @param   int              $order_id    Order Id
	 * @param   string|string[]  $item_uid    Item UID within order
	 * @param   int              $seller_uid  Seller user id
	 * @param   string[]         $status_ids  Ids of specific statuses for which the log will be loaded
	 * @param   string[]         $order_by    Specify columns with ASC/DESC
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function getStatusLog($order_id, $item_uid = null, $seller_uid = null, $status_ids = null, $order_by = null)
	{
		$db       = $this->db;
		$order_by = $order_by ?: array('a.item_uid ASC', 'a.created DESC', 'a.id DESC');
		$query    = $this->getStatusQuery($order_id, $item_uid, $seller_uid, $order_by);

		if (is_array($status_ids) && $status_ids)
		{
			$query->where('s.id IN (' . implode(',', array_map('intval', $status_ids)) . ')');
		}

		try
		{
			$db->setQuery($query);

			$statuses = $db->loadObjectList();

			if ($statuses)
			{
				$table = $this->getTable('OrderStatus');

				array_walk($statuses, array($table, 'parseJson'));

				foreach ($statuses as $status)
				{
					$this->helper->translation->translateValue($status->status, 'sellacious_status', 'title', $status->s_title);

					// Process shipment data, if applicable
					if (!empty($status->shipment))
					{
						$shipment = (array) $status->shipment;

						foreach ($shipment as $key => $value)
						{
							unset($shipment[$key]);

							// Convert keys to aliases
							$key            = str_replace('_', '-', $key);
							$shipment[$key] = $value;
						}

						$status->shipment = $this->helper->field->buildData($shipment, 'alias');
					}

					// Check if its an order item which is in RMA and status needs to be processed
					$this->helper->rmaRequest->processOrderStatus($status, $order_id, is_array($item_uid) ? null : $item_uid);
				}
			}
		}
		catch (Exception $e)
		{
			$statuses = array();

			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
		}

		return $statuses;
	}

	/**
	 * Get a order status id by type and core flag
	 *
	 * @param   string  $type     The status type value
	 * @param   bool    $core     Whether to load a core status
	 * @param   string  $context  The context for which status is queried
	 *
	 * @return  int  First matching status Id
	 *
	 * @since   1.1.0
	 */
	public function getStatusId($type, $core = false, $context = 'order')
	{
		$table  = $this->getTable('Status');
		$filter = array('type' => $type, 'context' => $context);

		// Null means pick any
		if (isset($core))
		{
			$filter['is_core'] = (int) $core;
		}

		$table->load($filter);

		return $table->get('id');
	}

	/**
	 * Get order status ids by types and core flag
	 *
	 * @param   string|string[]  $types    Status types
	 * @param   bool             $core     Whether to load a core status
	 * @param   string           $context  The context for which status is queried
	 * @param   bool             $grouped  Group results by type
	 * @param   string           $orderBy  Column to sort the status ids
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getStatusIds($types, $core = false, $context = 'order', $grouped = true, $orderBy = null)
	{
		if (empty($types))
		{
			return array();
		}

		$table = $this->getTable('Status');

		// Lookup in all product types
		if ($context == 'product')
		{
			$context = array('order.physical', 'order.electronic', 'order.package');
		}

		$filters = array(
			'list.select' => 'a.id, a.type',
			'list.from'   => $table->getTableName(),
			'context'     => $context,
			'type'        => $types,
		);

		if ($orderBy)
		{
			$filters['list.order'] = $orderBy;
		}

		if ($grouped)
		{
			$filters['list.group'] = 'a.type';
		}

		// Null means pick any
		if (isset($core))
		{
			$filters['is_core'] = (int) $core;
		}

		if (!$grouped)
		{
			return $this->loadColumn($filters);
		}

		$statusIds = array();
		$results   = $this->loadObjectList($filters, 'id');

		foreach ($results as $id => $result)
		{
			$statusIds[$result->type] = $id;
		}

		return $statusIds;
	}

	/**
	 * Get Form XML for Order shipped status
	 *
	 * @param   Registry  $params  Status parameters
	 *
	 * @return  SimpleXMLElement
	 *
	 * @since   2.4.0
	 */
	protected function getShippedFormXml($params)
	{
		$fields = $params->get('shippedform', '');
		$fields = is_string($fields) ? explode(',', $fields) : (array) $fields;

		$globalFields = $this->helper->field->getGlobalFields('ordershipped');

		if ($globalFields)
		{
			foreach ($globalFields as $globalField)
			{
				array_unshift($fields, $globalField);
			}
		}

		$fields      = $this->helper->field->getListWithGroup($fields, false, 'a.id, a.params, a.type, a.parent_id');
		$fieldIds    = array();
		$fieldGroups = array();

		foreach ($fields as $i => $field)
		{
			$fieldIds[$field->id] = $field->id;

			// Check if there are any valid children for the fieldgroups
			if ($field->type == 'fieldgroup')
			{
				$fieldGroups[$field->id] = 0;
			}
			elseif ($field->parent_id > 1)
			{
				$fieldGroups[$field->parent_id]++;
			}
		}

		if ($fieldGroups)
		{
			// Eliminate any fieldgroups that have no children
			$fieldGroups = array_diff($fieldGroups, array_filter($fieldGroups));
			$fieldIds    = array_diff_key($fieldIds, $fieldGroups);
		}

		// Create the form
		return $this->helper->field->createFormXml($fieldIds, '', 'shipment');
	}

	/**
	 * Add transaction records (in pending state) when a order has been placed but not paid/processed for payment.
	 *
	 * @param   int  $orderId  Order Id
	 *
	 * @return  TransactionRecord[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function createTransactions($orderId)
	{
		$otBatch = new TransactionsBatch($orderId);

		return $otBatch->getAll();
	}

	/**
	 * Add transaction records when a order has been paid/processed for payment.
	 *
	 * @param   int  $orderId  Order Id
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function executeTransactions($orderId)
	{
		$otBatch = new TransactionsBatch($orderId);

		$otBatch->executeBatch();
	}

	/**
	 * Add transaction records when a order item has been returned.
	 *
	 * @param   int     $orderId  Order Id
	 * @param   string  $itemUid  Order item code
	 * @param   bool    $execute  Whether to execute transactions or not
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function returnOrderItem($orderId, $itemUid, $execute = true)
	{
		// If auto refund is not supported, then we cannot proceed further
		$keys       = array('context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.created DESC');
		$pyt        = $this->helper->payment->loadObject($keys);
		$autoRefund = $pyt->handler && $this->helper->paymentMethod->isAutoRefundSupported($pyt->handler);

		if (!$autoRefund)
		{
			return;
		}

		$otBatch = new ReturnTransactionsBatch($orderId, $itemUid);
		$otBatch->setTransactions();

		if ($execute)
		{
			$otBatch->executeBatch();
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$refund     = $otBatch->getTotalItemRefund();

		$dispatcher->trigger('onOrderItemRefund', array('com_sellacious.order', $orderId, $itemUid, $refund));

		// Check if refund payment is complete, then release locked transactions for the order item
		$filters = array(
			'list.select' => 'a.refund_to_source_status',
			'order_id'    => $orderId,
			'item_uid'    => $itemUid,
			'context'     => 'order.item.return'
		);

		$refund_to_source_status = $this->helper->rmaRequest->loadResult($filters);

		if ($refund_to_source_status == SellaciousHelperRmarequest::REFUND_PROCESSED)
		{
			$orderItem = $this->getOrderItem($orderId, $itemUid);

			$this->releaseLockedTransactions($orderId, $orderItem, 'order.item.return');

			// Trigger the event for successful refund payment.
			$dispatcher->trigger('onOrderItemRefundSuccess', array('order.item.return', $orderId, $itemUid, $refund));
		}
	}

	/**
	 * Add transaction records when a order item has been cancelled.
	 *
	 * @param   int     $orderId  Order Id
	 * @param   string  $itemUid  Order item code
	 * @param   bool    $execute  Whether to execute transactions or not
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function cancelOrderItem($orderId, $itemUid, $execute = true)
	{
		$orderItem           = $this->getOrderItem($orderId, $itemUid);
		$cancellation_refund = $this->helper->order->getOrderParam($orderId, 'cancellation_refund', 'request');
		$context             = 'order.item.cancellation';

		if ($cancellation_refund == 'none')
		{
			// No refunds
			$table = $this->getTable('RmaRequest');
			$table->load(array(
				'order_id' => $orderId,
				'item_uid' => $itemUid,
				'context'  => $context,
			));

			if ($table->get('id'))
			{
				$table->set('refund_to_source_status', SellaciousHelperRmarequest::REFUND_DISALLOWED);
				$table->check();
				$table->store();
			}

			// Release locked transactions if any
			$this->releaseLockedTransactions($orderId, $orderItem, 'order.item.cancellation');

			return;
		}

		// If auto refund is not supported, then we cannot proceed further
		$keys       = array('context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.created DESC');
		$pyt        = $this->helper->payment->loadObject($keys);
		$autoRefund = $pyt->handler && $this->helper->paymentMethod->isAutoRefundSupported($pyt->handler);

		if (!$autoRefund)
		{
			return;
		}

		$otBatch = new CancellationTransactionBatch($orderId, $itemUid);
		$otBatch->setTransactions();

		if ($execute)
		{
			$otBatch->executeBatch();
		}

		$dispatcher = $this->helper->core->loadPlugins();
		$refund     = $otBatch->getTotalItemRefund();

		$dispatcher->trigger('onOrderItemRefund', array('com_sellacious.order', $orderId, $itemUid, $refund));

		// Check if refund payment is complete, then release locked transactions for the order item
		$filters                 = array(
			'list.select' => 'a.refund_to_source_status',
			'order_id'    => $orderId,
			'item_uid'    => $itemUid,
			'context'     => $context
		);
		$refund_to_source_status = $this->helper->rmaRequest->loadResult($filters);

		if ($refund_to_source_status == SellaciousHelperRmarequest::REFUND_PROCESSED)
		{
			$this->releaseLockedTransactions($orderId, $orderItem, 'order.item.cancellation');

			// Trigger the event for successful refund payment.
			$dispatcher->trigger('onOrderItemRefundSuccess', array($context, $orderId, $itemUid, $refund));
		}
	}

	/**
	 * Check whether the order is an Exchange order
	 *
	 * @param   int     $orderId    The concerned order id
	 * @param   string  $itemUid    Code of the concerned order item
	 * @param   int     $sellerUid  User of the concerned seller in the order
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function isExchangedOrder($orderId, $itemUid = null, $sellerUid = null)
	{
		$parentOrderId = $this->loadResult(array('list.select' => 'a.parent_id', 'id' => $orderId));

		if (!$parentOrderId)
		{
			return false;
		}

		$parentOrderStatus = $this->getStatus($parentOrderId, $itemUid, $sellerUid);

		return $parentOrderStatus->s_type == 'exchanged';
	}

	/**
	 * Get a list of sellers for the given order
	 *
	 * @param   int     $orderId  Order id to fetch sellers
	 * @param   string  $itemUid  Order item uid to fetch seller of that item
	 * @param   string  $key      Column name whose values will be the keys of returned sellers array
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.0.0
	 */
	public function getSellers($orderId, $itemUid = null, $key = '')
	{
		$selected = array('a.seller_uid', 'a.seller_name', 'a.seller_company', 'a.seller_email');

		if ($key !== '')
		{
			$selected[] = $key;
			$selected   = array_unique($selected);
		}

		$filters  = array(
			'list.select' => $selected,
			'list.from'   => '#__sellacious_order_items',
			'list.where'  => array('a.order_id = ' . (int) $orderId),
			'list.group'  => 'a.seller_uid',
		);

		if ($itemUid)
		{
			$filters['item_uid'] = $itemUid;
		}

		return $this->loadObjectList($filters, $key);
	}

	/**
	 * Method to get total shipping amount for a seller in an order
	 *
	 * @param   int  $orderId    Id of the order
	 * @param   int  $sellerUid  User id of the seller
	 *
	 * @return  float
	 *
	 * @since   2.4.0
	 */
	public function getSellerShippingRate($orderId, $sellerUid)
	{
		$query = $this->db->getQuery(true);
		$query->select('SUM(a.amount)')
			->from($this->db->qn('#__sellacious_order_shiprates', 'a'))
			->where('a.order_id = '  . (int) $orderId)
			->where('a.seller_uid = '  . (int) $sellerUid);

		$this->db->setQuery($query);

		return (float) $this->db->loadResult();
	}

	/**
	 * Get the coupon which was used with this order
	 *
	 * @param   int  $order_id
	 * @param   int  $seller_uid
	 *
	 * @return  stdClass
	 *
	 * @since   1.0.0
	 */
	public function getCoupon($order_id, $seller_uid = null)
	{
		$filter = array(
			'list.select' => 'a.*, c.seller_uid',
			'list.from' => '#__sellacious_coupon_usage',
			'list.join' => array(array('left', '#__sellacious_coupons c ON c.id = a.coupon_id')),
			'order_id'  => $order_id
		);

		if ($seller_uid > 0)
		{
			$filter['list.where'] = array('c.seller_uid = ' . (int) $seller_uid);
		}

		$value = $this->loadObject($filter);

		return is_object($value) ? $value : null;
	}

	/**
	 * Get the total number of orders placed for a given item/variant/seller
	 *
	 * @param   int   $product_id
	 * @param   int   $variant_id
	 * @param   int   $seller_uid
	 * @param   bool  $quantity
	 *
	 * @return  int
	 *
	 * @since   1.0.0
	 */
	public function getOrderCount($product_id, $variant_id, $seller_uid, $quantity = false)
	{
		$query = $this->db->getQuery(true);

		$query->select($quantity ? 'SUM(a.quantity)' : 'COUNT(DISTINCT a.order_id)')
			->from($this->db->qn('#__sellacious_order_items', 'a'));

		if (isset($product_id))
		{
			$query->where('a.product_id = ' . $product_id);
		}

		if (isset($variant_id))
		{
			$query->where('a.variant_id = ' . $variant_id);
		}

		if (isset($seller_uid))
		{
			$query->where('a.seller_uid = ' . $seller_uid);
		}

		try
		{
			$count = $this->db->setQuery($query)->loadResult();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			$count = 0;
		}

		return $count;
	}

	/**
	 * Load an bill-to address from database
	 *
	 * @param   int   $id   Order Id
	 * @param   bool  $raw  Whether to get the address in raw form, i.e. without expanding the titles from location id
	 *
	 * @return  Registry
	 *
	 * @since   1.0.0
	 */
	public function getBillToAddress($id, $raw = false)
	{
		$filters = array(
			'id'          => $id,
			'list.select' => 'a.customer_uid, a.bt_address, a.customer_email, a.bt_mobile, a.bt_name, a.bt_country, a.bt_state, a.bt_district, a.bt_landmark, a.bt_zip',
		);

		$order = $this->helper->order->loadObject($filters);
		$order = new Registry($order);

		if (!$raw)
		{
			// Todo: Return a SellaciousAddress object
		}

		return $order;
	}

	/**
	 * Load an ship-to address from database
	 *
	 * @param   int   $id   Order Id
	 * @param   bool  $raw  Whether to get the address in raw form, i.e. without expanding the titles from location id
	 *
	 * @return  Registry
	 *
	 * @since   1.0.0
	 */
	public function getShipToAddress($id, $raw = false)
	{
		$filters = array(
			'list.select' => array(
				'a.customer_uid, a.st_address, a.customer_email, a.st_mobile',
				'a.st_name, a.st_country, a.st_state, a.st_district, a.st_landmark, a.st_zip',
			),
			'id'          => $id,
		);

		$order = $this->helper->order->loadObject($filters);
		$order = new Registry($order);

		if (!$raw)
		{
			// Todo: Return a SellaciousAddress object
		}

		return $order;
	}

	/**
	 * Record the purchased e-products media in the downloads/delivery table
	 *
	 * @param   int     $order_id
	 * @param   string  $item_uid
	 * @param   string  $seller_uid
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function deliverEProducts($order_id, $item_uid, $seller_uid)
	{
		$config        = ConfigHelper::getInstance('com_sellacious');
		$status_change = $config->getInt('order_status_change');
		$seller_wise   = !$item_uid && $status_change === 1;

		if ($seller_wise)
		{
			$this->deliverEProductSellerWise($order_id, $seller_uid);
		}
		else
		{
			$this->deliverEProductProductWise($order_id, $item_uid);
		}
	}

	/**
	 * Record the purchased e-product media in the downloads/delivery table if order status change is seller wise.
	 *
	 * @param   int  $order_id
	 * @param   int  $seller_uid
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function deliverEProductSellerWise($order_id, $seller_uid)
	{
		$order     = $this->loadObject(array('id' => $order_id));
		$oItems    = $this->loadObjectList(array('list.from' => '#__sellacious_order_items', 'order_id' => $order_id));
		$delivered = true;

		foreach ($oItems as $oItem)
		{
			$inserted = $this->count(array('list.from' => '#__sellacious_eproduct_delivery', 'order_id' => $order_id, 'item_uid' => $oItem->item_uid));

			if (isset($order, $oItem, $oItem->quantity) && $inserted < $oItem->quantity)
			{
				// Insert remaining units only
				$quantity     = $oItem->quantity - $inserted;
				$productTitle = trim(sprintf('%s %s', $oItem->product_title, $oItem->variant_title));

				$delivered = $delivered && $this->deliverEproductItem($order_id, $order->customer_uid, $oItem->item_uid, $productTitle, $quantity);
			}
		}

		// Set next status as delivered for this item
		if ($delivered)
		{
			$statusId = $this->getStatusId('delivered', true, 'order.electronic');

			if ($statusId)
			{
				$arr = array(
					'order_id'         => $order_id,
					'seller_uid'       => $seller_uid,
					'item_uid'         => '',
					'status'           => $statusId,
					'notes'            => JText::_('COM_SELLACIOUS_ORDER_EPRODUCT_AUTO_DELIVERED_LABEL'),
					'seller_exclusive' => 1
				);

				return $this->setStatus($arr);
			}
		}
	}

	/**
	 * Record the purchased e-product media in the downloads/delivery table if order status change is product wise.
	 *
	 * @param   int     $order_id
	 * @param   string  $item_uid
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function deliverEProductProductWise($order_id, $item_uid)
	{
		// See if already delivered
		$dFilter  = array('list.from' => '#__sellacious_eproduct_delivery', 'order_id' => $order_id, 'item_uid' => $item_uid);
		$iFilter  = array('list.from' => '#__sellacious_order_items', 'order_id' => $order_id, 'item_uid' => $item_uid);
		$oFilter  = array('id' => $order_id);
		$inserted = $this->count($dFilter);
		$oItem    = $this->loadObject($iFilter);
		$order    = $this->loadObject($oFilter);

		if (isset($order, $oItem, $oItem->quantity) && $inserted < $oItem->quantity)
		{
			// Insert remaining units only
			$quantity     = $oItem->quantity - $inserted;
			$productTitle = trim(sprintf('%s %s', $oItem->product_title, $oItem->variant_title));

			$delivered = $this->deliverEproductItem($order_id, $order->customer_uid, $item_uid, $productTitle, $quantity);

			// Set next status as delivered for this item
			if ($delivered)
			{
				return $this->setStatusByType('order.electronic', 'delivered', $order_id, $item_uid, true, true);
			}
		}

		return false;
	}

	/**
	 * Record the purchased package with e-products media in the downloads/delivery table
	 *
	 * @param   stdClass  $status      Current order/item status
	 * @param   int       $order_id    ID of the order
	 * @param   string    $item_uid    Code of the order item
	 * @param   string    $seller_uid  User id of the order item seller
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function deliverEPackage($status, $order_id, $item_uid, $seller_uid)
	{
		$config        = ConfigHelper::getInstance('com_sellacious');
		$status_change = $config->getInt('order_status_change', 0);
		$seller_wise   = !$item_uid && $status_change === 1 && $seller_uid;

		if ($seller_wise)
		{
			$delivered = $this->deliverEPackageProducts($order_id, null, $seller_uid);

			// Set next status as delivered for this item
			if ($delivered)
			{
				$statusId = $this->getStatusId('delivered', null, $status->s_context);

				if ($statusId)
				{
					$arr = array(
						'order_id'         => $order_id,
						'seller_uid'       => $seller_uid,
						'item_uid'         => '',
						'status'           => $statusId,
						'notes'            => JText::_('COM_SELLACIOUS_ORDER_EPRODUCT_AUTO_DELIVERED_LABEL'),
						'seller_exclusive' => 1
					);

					$this->setStatus($arr);
				}
			}
		}
		else
		{
			$delivered = $this->deliverEPackageProducts($order_id, $item_uid);

			// Set next status as delivered for this item
			if ($delivered)
			{
				$this->setStatusByType('order.package', 'delivered', $order_id, $item_uid, true, null);
			}
		}
	}

	/**
	 * Record the products with e-products media within purchased package in the downloads/delivery table
	 *
	 * @param   int     $order_id
	 * @param   string  $item_uid
	 * @param   string  $seller_uid
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function deliverEPackageProducts($order_id, $item_uid = null, $seller_uid = null)
	{
		$delivered  = array();
		$orderItems = array();
		$order      = $this->getItem($order_id);

		if ($seller_uid)
		{
			$orderItems = $this->getOrderItems($order_id, null, array('order_id' => $order_id, 'seller_uid' => $seller_uid));
		}
		elseif ($item_uid)
		{
			$orderItems[] = $this->getOrderItem($order_id, $item_uid);
		}

		foreach ($orderItems as $orderItem)
		{
			$products = $orderItem->package_items ?: array();

			foreach ($products as $product)
			{
				if ($product->type != 'electronic')
				{
					$delivered[] = false;

					continue;
				}

				// See if already delivered
				$inserted = $this->count(array('list.from' => '#__sellacious_eproduct_delivery', 'order_id' => $order_id, 'item_uid' => $product->code));

				if (isset($order, $orderItem, $orderItem->quantity) && $inserted < $orderItem->quantity)
				{
					// Insert remaining units only
					$quantity     = $orderItem->quantity - $inserted;
					$productTitle = trim(sprintf('%s %s', $product->product_title, $product->variant_title));

					$delivered[] = $this->deliverEproductItem($order_id, $order->customer_uid, $product->code, $productTitle, $quantity);
				}
			}
		}

		return !empty($delivered) && !in_array(false, $delivered, true);
	}

	/**
	 * Validate whether the selected file can be allowed for download or not based on the relevant e-product purchase
	 *
	 * @param   int  $delivery_id
	 * @param   int  $file_id
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function checkEProductDelivery($delivery_id, $file_id = null)
	{
		$me    = JFactory::getUser();
		$query = $this->db->getQuery(true);

		$query->select($this->db->qn(array('a.id', 'a.order_id', 'a.item_uid', 'a.mode', 'a.download_limit', 'a.expiry', 'a.state')))
			->from($this->db->qn('#__sellacious_eproduct_delivery', 'a'))
			->where('a.id = ' . (int) $delivery_id)
			->where('a.user_id = ' . (int) $me->id);

		$query->select($this->db->qn(array('oi.product_id', 'oi.variant_id', 'oi.seller_uid', 'oi.quantity')))
			->join('inner', $this->db->qn('#__sellacious_order_items', 'oi') . ' ON oi.order_id = a.order_id AND oi.item_uid = a.item_uid');

		$delivery = $this->db->setQuery($query)->loadObject();

		if (!$delivery)
		{
			// Check for package as well
			$query->clear()->select($this->db->qn(array('a.id', 'a.order_id', 'a.item_uid', 'a.mode', 'a.download_limit', 'a.expiry', 'a.state')))
				->from($this->db->qn('#__sellacious_eproduct_delivery', 'a'))
				->where('a.id = ' . (int) $delivery_id)
				->where('a.user_id = ' . (int) $me->id);

			$query->select($this->db->qn(array('poi.product_id', 'poi.variant_id', 'oi.seller_uid', 'oi.quantity')))
				->join('inner', $this->db->qn('#__sellacious_order_package_items', 'poi') . ' ON poi.order_id = a.order_id AND poi.code = a.item_uid')
				->join('inner', $this->db->qn('#__sellacious_order_items', 'oi') . ' ON oi.id = poi.order_item_id');

			$delivery = $this->db->setQuery($query)->loadObject();

			if (!$delivery)
			{
				// No such purchase.
				throw new Exception(JText::_('COM_SELLACIOUS_ORDER_EPRODUCT_DELIVERY_NOT_FOUND'));
			}
		}

		$expiry = JFactory::getDate($delivery->expiry)->toUnix();

		if ($delivery->state != 1 || $expiry < JFactory::getDate()->toUnix())
		{
			// Expired.
			throw new Exception(JText::_('COM_SELLACIOUS_ORDER_EPRODUCT_DELIVERY_EXPIRED'));
		}

		if ($delivery->mode !== 'download')
		{
			// Download mode disabled.
			throw new Exception(JText::_('COM_SELLACIOUS_ORDER_EPRODUCT_DELIVERY_NOT_DOWNLOAD'));
		}

		$filter = array(
			'list.select' => 'a.id',
			'list.from'   => '#__sellacious_eproduct_media',
			'product_id'  => $delivery->product_id,
			'variant_id'  => $delivery->variant_id,
			'seller_uid'  => $delivery->seller_uid,
			'state'       => 1,
		);

		$medias = $this->loadColumn($filter);

		// If no media in variant, inherit from main product
		if (!$medias && $delivery->variant_id > 0)
		{
			$filter = array(
				'list.select' => 'a.id',
				'list.from'   => '#__sellacious_eproduct_media',
				'product_id'  => $delivery->product_id,
				'variant_id'  => 0,
				'seller_uid'  => $delivery->seller_uid,
				'state'       => 1,
			);

			$medias = $this->loadColumn($filter);
		}

		if (!$medias)
		{
			// No media in this purchase
			throw new Exception(JText::_('COM_SELLACIOUS_ORDER_EPRODUCT_DELIVERY_NO_DOWNLOAD_FILES'));
		}

		$filter = array(
			'list.select' => 'a.id',
			'table_name'  => 'eproduct_media',
			'record_id'   => $medias,
			'state'       => 1,
		);

		if ($file_id)
		{
			// Limit search if file already specified
			$filter['id'] = (int) $file_id;
		}

		$file_ids = $this->helper->media->loadColumn($filter);

		// If limit is not set, then allow unlimited
		if ($file_ids && (int) $delivery->download_limit > 0)
		{
			$delivery->files = array();

			foreach ($file_ids as $fid)
			{
				$count = $this->helper->media->getDownloadCount(null, $fid, 'media', $delivery->id);

				if ($count < (int) $delivery->download_limit)
				{
					$delivery->files[] = $fid;
				}
			}
		}
		else
		{
			$delivery->files = (array) $file_ids;
		}

		return $delivery;
	}

	/**
	 * Update the download log for the selected media
	 *
	 * @param   int       $delivery_id  The e-product purchase delivery record from the eproduct_delivery table
	 * @param   stdClass  $file         The media file record for the file being downloaded from the media table
	 *
	 * @return  void
	 *
	 * @see     checkEProductDelivery()
	 *
	 * @since   1.0.0
	 *
	 * @deprecated   Use $helper->media->addDownloadEntry() directly
	 */
	public function logDownload($delivery_id, $file)
	{
		$this->helper->media->addDownloadEntry($file, JFactory::getUser()->id, $delivery_id);
	}

	/**
	 * Track an order by source id, transaction id or cart id or a combination
	 *
	 * @param   string  $cartId  The Cart id
	 * @param   string  $txnId   The transaction id
	 * @param   string  $srcId   The source id
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.5
	 */
	public function trackOrder($cartId, $txnId, $srcId)
	{
		$db = JFactory::getDbo();

		$filter = array(
			'list.select' => array(
				'oi.order_id',
				'a.customer_uid',
				'a.customer_name',
				'a.customer_email',
				'a.customer_ip',
				'a.bt_name',
				'a.bt_address',
				'a.bt_district',
				'a.bt_landmark',
				'a.bt_city',
				'a.bt_state',
				'a.bt_zip',
				'a.bt_country',
				'a.bt_mobile',
				'a.bt_company',
				'a.bt_po_box',
				'a.bt_residential',
				'a.st_name',
				'a.st_address',
				'a.st_district',
				'a.st_landmark',
				'a.st_city',
				'a.st_state',
				'a.st_zip',
				'a.st_country',
				'a.st_mobile',
				'a.st_company',
				'a.st_po_box',
				'a.st_residential',
				'a.currency',
				'a.shipping_rule AS order_shipping_rule',
				'a.shipping_service AS order_shipping_service',
				'oi.item_uid',
				'oi.product_title',
				'oi.product_type',
				'oi.local_sku',
				'oi.manufacturer_sku',
				'oi.manufacturer_title',
				'oi.seller_email',
				'oi.seller_code',
				'oi.seller_name',
				'oi.seller_company',
				'oi.cost_price',
				'oi.price_margin',
				'oi.price_perc_margin',
				'oi.list_price',
				'oi.calculated_price',
				'oi.override_price',
				'oi.sales_price',
				'oi.basic_price',
				'oi.discount_amount',
				'oi.tax_amount',
				'oi.shipping_rule',
				'oi.shipping_service',
				'oi.shipping_amount',
				'oi.quantity',
				'oi.sub_total',
				'oi.cart_id',
				'oi.transaction_id',
				'oi.source_id',
				'oi.created',
			),
			'list.join' => array(array('left', '#__sellacious_order_items oi ON oi.order_id = a.id')),
		);

		if ($cartId)
		{
			$filter['list.where'][] = 'oi.cart_id = ' . $db->q($cartId);
		}

		if ($txnId)
		{
			$filter['list.where'][] = 'oi.transaction_id = ' . $db->q($txnId);
		}

		if ($srcId)
		{
			$filter['list.where'][] = 'oi.source_id = ' . $db->q($srcId);
		}

		$items = $this->helper->order->loadObjectList($filter);

		foreach ($items as $item)
		{
			$status = $this->getStatus($item->order_id, $item->item_uid);

			$item->order_status  = $status->s_title;
			$item->order_updated = $status->created;
		}

		return $items;
	}

	/**
	 * Check whether the selected order has payment completed
	 *
	 * @param   int  $orderId  The order id to check for
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   1.4.4
	 *
	 * @deprecated   Use payment helper directly
	 */
	public function isPaid($orderId)
	{
		return $this->helper->payment->isPaid('order', $orderId);
	}

	/**
	 * Check whether the selected order has shipping address
	 *
	 * @param   int  $order_id  The order id to check for
	 *
	 * @return  boolean
	 *
	 * @since   1.5.3
	 */
	public function hasShippingAddress($order_id)
	{
		$filter = array(
			'id'          => $order_id,
			'list.select' => array(
				'a.st_name',
				'a.st_address',
				'a.st_district',
				'a.st_landmark',
				'a.st_city',
				'a.st_state',
				'a.st_zip',
				'a.st_country',
				'a.st_mobile',
			),
		);

		$order = $this->loadRow($filter);
		$address  = implode(array_map('trim', $order));

		return $address != '';
	}

	/**
	 * Check whether the selected order has shipping address
	 *
	 * @param   int  $order_id  The order id to check for
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function hasBillingAddress($order_id)
	{
		$filter = array(
			'id'          => $order_id,
			'list.select' => array(
				'a.bt_name',
				'a.bt_address',
				'a.bt_district',
				'a.bt_landmark',
				'a.bt_city',
				'a.bt_state',
				'a.bt_zip',
				'a.bt_country',
				'a.bt_mobile',
			),
		);

		$order = $this->loadRow($filter);
		$address  = implode(array_map('trim', $order));

		return $address != '';
	}

	/**
	 * Check whether the selected order has shipping address
	 *
	 * @param   int  $orderId  The order id to check for
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function checkAddressPending($orderId)
	{
		return !$this->hasBillingAddress($orderId) || !$this->hasShippingAddress($orderId);
	}

	/**
	 * Calculate the effective seller commission for the selected order item (seller > seller_category > global)
	 *
	 * @param   stdClass  $item     The order item to check for
	 * @param   int       $orderId  The order id to check for
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.0
	 */
	public function getSellerCommission($item, $orderId)
	{
		$productId  = $item->product_id;
		$sellerUid  = $item->seller_uid;
		$basicPrice = $item->basic_price;

		// We'll use inheritance if a category is not mapped
		$pCatLevels = array();
		$categories = $this->helper->product->getCategories($productId);

		foreach ($categories as $categoryId)
		{
			$pCatLevel    = $this->helper->category->getParents($categoryId, true);
			$pCatLevels[] = array_reverse($pCatLevel);
		}

		// Check seller uid - product category specific
		$commissions = $this->helper->seller->getCommissions($sellerUid);

		list($bestA, $bestR, $bestP) = $this->pickCommission($commissions, $pCatLevels, $basicPrice);

		// We've found a commission value? Return!
		if (isset($bestA))
		{
			return array($bestA, $bestR, $bestP);
		}

		// Now lookup into the seller category
		$categoryS  = $this->helper->seller->loadResult(array('list.select' => 'a.category_id', 'user_id' => $sellerUid));
		$categories = $this->helper->category->getParents($categoryS, true);
		$sCatLevel  = array_reverse($categories);

		// We'll use inheritance if a category is not mapped. Inheritance includes default category here.
		foreach ($sCatLevel as $sCatid)
		{
			$commissions = $this->helper->category->getSellerCommissionsBySellerCategory($sCatid);

			list($bestA, $bestR, $bestP) = $this->pickCommission($commissions, $pCatLevels, $basicPrice);

			// We've found a commission value
			if (isset($bestA))
			{
				return array($bestA, $bestR, $bestP);
			}
		}

		// Calculate commission rate from global default
		$config = ConfigHelper::getInstance('com_sellacious');
		$value  = $config->get('on_sale_commission', 0);
		$perc   = substr($value, -1) === '%';
		$rate   = $perc ? substr($value, 0, -1) : $value;
		$amount = $perc ? ($basicPrice * $rate / 100.0) : $rate;

		return array($amount, $rate, $perc);
	}

	/**
	 * Pick the best commission rate (minimum) for the seller's sale
	 *
	 * @param   string[]  $commissions     The commissions array from which to pick
	 * @param   int[][]   $categoriesList  The product categories id groups each for the inheritance level for each assigned category
	 * @param   float     $basicPrice      The effective sales price on which to calculate commission
	 *
	 * @return  array
	 *
	 * @since   1.5.0
	 */
	protected function pickCommission($commissions, $categoriesList, $basicPrice)
	{
		$bestA = null;
		$bestR = null;
		$bestP = null;

		// Iterate over each assigned category
		foreach ($categoriesList as $categories)
		{
			// Iterate for each parent upward for the assigned category in this iteration
			foreach ($categories as $categoryId)
			{
				if (isset($commissions[$categoryId]))
				{
					$value  = $commissions[$categoryId];
					$perc   = substr($value, -1) === '%';
					$rate   = $perc ? substr($value, 0, -1) : $value;
					$amount = $perc ? ($basicPrice * $rate / 100.0) : $rate;

					if (!isset($bestA) || $amount < $bestA)
					{
						$bestA = $amount;
						$bestR = $rate;
						$bestP = $perc;
					}

					// No more inherit as we have found a value
					break;
				}
			}
		}

		return array($bestA, $bestR, $bestP);
	}

	/**
	 * Delivery of an e-product item as an individual
	 *
	 * @param   int     $orderId        The order id if available
	 * @param   string  $userId         The customer user id
	 * @param   string  $itemUid        The product unique code
	 * @param   string  $productTitle   The full product title
	 * @param   int     $quantity       Quantity ordered
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   1.5.3
	 */
	public function deliverEproductItem($orderId, $userId, $itemUid, $productTitle, $quantity)
	{
		// Todo: Allow variants to set their own parameters for use here
		$this->helper->product->parseCode($itemUid, $productId, $variantId, $sellerUid);

		$filter    = array(
			'list.from'  => '#__sellacious_eproduct_sellers',
			'list.join'  => array(
				array('left', '#__sellacious_product_sellers AS psx ON psx.id = a.psx_id'),
			),
			'list.where' => array(
				'psx.product_id = ' . (int) $productId,
				'psx.seller_uid = ' . (int) $sellerUid,
				'psx.state = 1',
			),
		);
		$seller    = $this->loadObject($filter);

		if (!$seller)
		{
			// Panic! Throw exception?
			throw new Exception(JText::_('COM_SELLACIOUS_ORDER_PRODUCT_ELECTRONIC_DELIVER_ERROR_SELLER_MISSING'));
		}

		$period = preg_match('/^([1-9]\d*) (day|week|month|year)s?$/i', $seller->download_period) ? $seller->download_period : '30 day';
		$expiry = JFactory::getDate()->modify('+' . $period)->format('Y-m-d H:i:s');

		$me  = JFactory::getUser();
		$now = JFactory::getDate();

		$delivery = array(
			'id'             => null,
			'order_id'       => $orderId,
			'item_uid'       => $itemUid,
			'user_id'        => $userId,
			'product_name'   => $productTitle,
			'license_id'     => $seller->license,
			'mode'           => $seller->delivery_mode,
			'download_limit' => $seller->download_limit,
			'license_limit'  => $seller->license_count,
			'expiry'         => $expiry,
			'preview_mode'   => $seller->preview_mode,
			'preview_url'    => $seller->preview_url,
			'state'          => 1,
			'created'        => $now->toSql(),
			'created_by'     => $me->id,
		);

		for ($i = 1; $i <= $quantity; $i++)
		{
			$obj = (object) $delivery;

			$this->db->insertObject('#__sellacious_eproduct_delivery', $obj, 'id');
		}

		return true;
	}

	/**
	 * Get e-product order delivery information
	 *
	 * @param   int  $orderId
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.5.3
	 */
	public function getEproductDelivery($orderId)
	{
		$query = $this->db->getQuery(true);

		$query->select($this->db->qn(array('a.id', 'a.order_id', 'a.item_uid', 'a.mode')))
			->from($this->db->qn('#__sellacious_eproduct_delivery', 'a'))
			->where('a.order_id = ' . (int) $orderId)
			->where('a.state = 1');

		$delivery = $this->db->setQuery($query)->loadObjectList();

		return $delivery;
	}

	/**
	 * Get rendered order view template html with shortcodes replaced from plugins/components
	 * TODO: This should be replaced with Template class structure in future
	 *
	 * @param   string    $subContext  Sub-context of the order view/document template
	 * @param   Registry  $data        Data which will be used to replace shortcodes
	 * @param   array     $options     Options for Template (eg. seller_uid, user_type)
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function renderViewTemplate($subContext, $data, $options = array())
	{
		$dispatcher = $this->helper->core->loadPlugins();
		$html       = '';

		$dispatcher->trigger('onParseViewTemplate', array('com_sellacious.order.' . $subContext, $data, &$html, $options));

		// Remove shortcodes which has suffixed (_LABEL_BEGIN, _LABEL_END) and it's belonging content if aren't
		// replaced by its actual value
		$labelPattern = '@(%([A-Z]\w+)_LABEL_BEGIN%).*?<span>(.*?)</span>.*?(%([A-Z]\w+)_LABEL_END%)@s';
		$html         = preg_replace($labelPattern, '', $html);

		// Remove all shortcodes which aren't replaced by its actual value
		return preg_replace('/%([A-Z])\w+%/', '', $html);
	}

	/**
	 * Method to get Invoice PDF
	 *
	 * @param   Registry  $order
	 * @param   int       $sellerUid  User id of the seller whose invoice we need to fetch
	 * @param   string    $userType   Type of user for whom invoice is being generated
	 * @param   string    $itemUids   Item uid to consider for which invoice is generated
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function getInvoiceHtml($order, $sellerUid = null, $userType = null, $itemUids = null)
	{
		$config = ConfigHelper::getInstance('com_sellacious');

		$html                    = '';
		$options                 = array();
		$seller_separate_invoice = $config->get('seller_separate_invoice', 0);

		if ($userType)
		{
			$options['user_type'] = $userType;
		}

		if (!is_null($itemUids) && $itemUids != '')
		{
			$options['item_uid'] = $itemUids;
		}

		if ($sellerUid > 0)
		{
			$orderInvoice = new Invoice($order->get('id'), $sellerUid, $itemUids);
			$invoice      = $orderInvoice->getInvoiceData();

			$options['seller_uid'] = $sellerUid;
			$sellerHtml            = $this->renderViewTemplate('pdf', $invoice, $options);

			$html .= $sellerHtml;
		}
		elseif ($seller_separate_invoice == 1)
		{
			$sellers = $this->helper->order->getSellers($order->get('id'));
			$count   = 0;

			foreach ($sellers as $seller)
			{
				$count++;

				$orderInvoice = new Invoice($order->get('id'), $seller->seller_uid, $itemUids);
				$invoice      = $orderInvoice->getInvoiceData();

				$options['seller_uid'] = $sellerUid;
				$sellerHtml            = $this->renderViewTemplate('pdf', $invoice, $options);

				if (count($invoice->get('items')) > 0)
				{
					if ($count < count($sellers))
					{
						$sellerHtml .= '<div style="page-break-before: always;"></div>';
					}

					$html .= $sellerHtml;
				}
			}
		}
		else
		{
			$html = $this->renderViewTemplate('pdf', $order, $options);
		}

		return $html;
	}

	/**
	 * Render pdf from the html layout using tcPDF or from existing PDF
	 *
	 * @param   Registry  $order     Object with order details
	 * @param   string    $content   Content for Invoice PDF
	 * @param   array     $options   Extra options
	 * @param   bool      $viewOnly  PDF only for view, do not create if it doesn't exists
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function renderInvoicePdf($order, $content = '', $options = array(), $viewOnly = false)
	{
		jimport('joomla.filesystem.folder');

		$defaultFilename = InvoiceHelper::getFilename($order->get('id'));

		$app       = JFactory::getApplication();
		$filename  = ArrayHelper::getValue($options, 'filename', $defaultFilename);
		$path      = ArrayHelper::getValue($options, 'path', $filename . '.pdf');
		$type      = strtoupper(ArrayHelper::getValue($options, 'type', 'I'));
		$userType  = ArrayHelper::getValue($options, 'user_type');
		$sellerUid = ArrayHelper::getValue($options, 'seller_uid');

		try
		{
			if ($viewOnly)
			{
				$this->createInvoicePdf($order, $content, $options, $viewOnly);
			}
			elseif (JFile::exists($path))
			{
				// If PDF file exists, then just render it
				$disposition = $type === 'I' ? 'inline' : 'attachment';

				header('Content-type: application/pdf');
				header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '.pdf"');
				header('Content-Transfer-Encoding: binary');
				header('Accept-Ranges: bytes');
				@readfile($path);
			}
			else
			{
				// If PDF File does not exist, create it
				$pdfOptions         = $options;
				$pdfOptions['type'] = 'f';

				if (empty($content))
				{
					$content = $this->getInvoiceHtml($order, $sellerUid, $userType);
				}

				$this->createInvoicePdf($order, $content, $pdfOptions, $viewOnly);
				$this->renderInvoicePdf($order, $content, $options);
			}
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING);

			throw new Exception(JText::sprintf('COM_SELLACIOUS_INVOICE_RENDER_ERROR', $e->getMessage()));
		}

		if ($type === 'I')
		{
			$app->close();
		}
	}

	/**
	 * Create pdf from the html layout using tcPDF
	 *
	 * @param   Registry  $order     Object with order details
	 * @param   string    $content   Content for Invoice PDF
	 * @param   array     $options   Extra options
	 * @param   bool      $viewOnly  PDF only for view, do not create if it doesn't exists
	 * @param   string    $font      Name of the font to set in the pdf
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function createInvoicePdf($order, $content = '', $options = array(), $viewOnly = false, $font = 'dejavusanscondensed')
	{
		$defaultFilename = InvoiceHelper::getFilename($order->get('id'));

		$filename = ArrayHelper::getValue($options, 'filename', $defaultFilename);
		$path     = ArrayHelper::getValue($options, 'path', $filename . '.pdf');
		$type     = strtoupper(ArrayHelper::getValue($options, 'type', 'I'));
		$title    = ArrayHelper::getValue($options, 'title', 'Invoice_' . $order->get('order_number'));
		$subject  = ArrayHelper::getValue($options, 'subject', 'Invoice_' . $order->get('order_number'));

		if (!JFolder::exists(JPATH_SITE . '/images/com_sellacious/orders/invoices'))
		{
			JFolder::create(JPATH_SITE . '/images/com_sellacious/orders/invoices');
		}

		$encoding = mb_detect_encoding($content, mb_list_encodings());

		$doc = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
		$doc->SetCreator(JFactory::getConfig()->get('sitename'));
		$doc->SetAuthor(JFactory::getConfig()->get('sitename'));
		$doc->SetTitle($title);
		$doc->SetSubject($subject);
		$doc->SetKeywords('');
		$doc->setPrintHeader(false);
		$doc->setPrintFooter(false);
		$doc->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
		$doc->SetMargins(10, 10, 10, true);
		$doc->SetAutoPageBreak(true, 10);
		$doc->setImageScale(PDF_IMAGE_SCALE_RATIO);
		$doc->SetDisplayMode('fullpage');
		$doc->SetTextColor(119, 119, 119);
		$doc->SetDrawColor(119, 119, 119, false, '');
		$doc->SetFont($font, '', 10);
		$doc->SetTextColor();
		$doc->AddPage('P', 'A4');
		$content = $encoding !== 'UTF-8' ? utf8_decode($content) : $content;
		$content = str_replace('???????', '', $content);
		$doc->writeHTML($content, true, false, true);

		if ($viewOnly)
		{
			ob_end_clean();
		}

		$doc->Output($path, $type);
	}

	/**
	 * Get a map for the stock changes for given order item's last status change
	 *
	 * @param   int     $orderId
	 * @param   string  $itemUid
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getStatusStockChange($orderId, $itemUid)
	{
		$history = $this->getStatusLog($orderId, $itemUid);

		if (!$history)
		{
			return null;
		}

		$recent = array_shift($history);

		// If this status has no effect on stock, exit
		if (!$recent->s_stock)
		{
			return null;
		}

		$o_stock = '-';

		while ($prev = array_shift($history))
		{
			if (in_array($prev->s_stock, array('A', 'R', 'O')))
			{
				$o_stock = $prev->s_stock;

				break;
			}
		}

		// [OLD/NEW] => [A=Stock, R=Reserved, O=Sold]
		$map = array(
			'-A' => array( '0',  '0',  '0'),
			'-R' => array('-1', '+1', '0'),
			'-O' => array('-1', '0', '+1'),
			'AR' => array('-1', '+1', '0'),
			'AO' => array('-1', '0', '+1'),
			'RA' => array('+1', '-1', '0'),
			'RO' => array('0', '-1', '+1'),
			'OA' => array('+1', '0', '-1'),
			'OR' => array('0', '+1', '-1'),
		);

		return ArrayHelper::getValue($map, $o_stock . $recent->s_stock);
	}

	/**
	 * Check whether the order has shippable product
	 *
	 * @param   int  $orderId
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function hasShippable($orderId)
	{
		$items = $this->getOrderItems($orderId, 'id', array('a.product_type = ' . $this->db->q('electronic')));

		return count($items) == 0;
	}

	/**
	 * Set addresses to an existing order
	 *
	 * @param   int  $orderId
	 * @param   int  $billing
	 * @param   int  $shipping
	 *
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setAddresses($orderId, $billing, $shipping)
	{
		$order = new stdClass;

		if ($billing)
		{
			$addr   = $this->helper->user->getAddressById($billing);

			if ($addr)
			{
				$address = new Registry($addr);

				$address->set('country_title', $this->helper->location->loadResult(array('list.select' => 'a.title', 'id' => $addr->country)));
				$address->set('state_title', $this->helper->location->loadResult(array('list.select' => 'a.title', 'id' => $addr->state_loc)));
				$address->set('district_title', $this->helper->location->loadResult(array('list.select' => 'a.title', 'id' => $addr->district)));

				$order->bt_name        = $address->get('name');
				$order->bt_address     = $address->get('address');
				$order->bt_landmark    = $address->get('landmark');
				$order->bt_district    = $address->get('district_title');
				$order->bt_state       = $address->get('state_title');
				$order->bt_zip         = $address->get('zip');
				$order->bt_country     = $address->get('country_title');
				$order->bt_mobile      = $address->get('mobile');
				$order->bt_company     = $address->get('company');
				$order->bt_po_box      = $address->get('po_box');
				$order->bt_residential = $address->get('residential');
			}
		}

		if ($shipping)
		{
			$addr = $this->helper->user->getAddressById($shipping);

			if ($addr)
			{
				$address = new Registry($addr);

				$address->set('country_title', $this->helper->location->loadResult(array('list.select' => 'a.title', 'id' => $addr->country)));
				$address->set('state_title', $this->helper->location->loadResult(array('list.select' => 'a.title', 'id' => $addr->state_loc)));
				$address->set('district_title', $this->helper->location->loadResult(array('list.select' => 'a.title', 'id' => $addr->district)));

				$order->st_name        = $address->get('name');
				$order->st_address     = $address->get('address');
				$order->st_landmark    = $address->get('landmark');
				$order->st_district    = $address->get('district_title');
				$order->st_state       = $address->get('state_title');
				$order->st_zip         = $address->get('zip');
				$order->st_country     = $address->get('country_title');
				$order->st_mobile      = $address->get('mobile');
				$order->st_company     = $address->get('company');
				$order->st_po_box      = $address->get('po_box');
				$order->st_residential = $address->get('residential');
				$order->bt_same_st     = $billing == $shipping;
			}
		}

		$table = $this->getTable();

		$table->load($orderId);
		$table->bind($order);
		$table->check();
		$table->store();
	}

	/**
	 * Method to get billing/shipping address from order in one object
	 *
	 * @param   Registry|JObject  $order  Order object
	 * @param   string            $type   Type of address
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	public function getOrderAddress($order, $type = 'bt')
	{
		$address = array(
			'country'        => $order->get($type . '_country_id'),
			'name'           => $order->get($type . '_name'),
			'first_name'     => $order->get($type . '_first_name'),
			'middle_name'    => $order->get($type . '_middle_name'),
			'last_name'      => $order->get($type . '_last_name'),
			'company'        => $order->get($type . '_company'),
			'po_box'         => $order->get($type . '_po_box'),
			'address'        => $order->get($type . '_address'),
			'landmark'       => $order->get($type . '_landmark'),
			'state_loc'      => $order->get($type . '_state_id'),
			'district'       => $order->get($type . '_district'),
			'city'           => $order->get($type . '_city'),
			'zip'            => $order->get($type . '_zip'),
			'mobile'         => $order->get($type . '_mobile'),
			'residential'    => $order->get($type . '_residential'),
			'province'       => $order->get($type . '_province'),
			'street'         => $order->get($type . '_street'),
			'locality'       => $order->get($type . '_locality'),
			'settlement'     => $order->get($type . '_settlement'),
			'municipality'   => $order->get($type . '_municipality'),
			'federal_entity' => $order->get($type . '_federal_entity'),
		);

		return (object) $address;
	}

	/**
	 * Method to update locked transactions related to order
	 *
	 * @param   int     $orderId      Order Id
	 * @param   JTable  $orderStatus  Order status object
	 * @param   string  $itemUid      Order Item code
	 * @param   bool    $sellerWise   Whether order status is changed seller wise
	 * @param   int     $sellerUid    Seller user id within order
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function updateLockedTransactions($orderId, $orderStatus, $itemUid = null, $sellerWise = false, $sellerUid = null)
	{
		$order        = $this->getItem($orderId);
		$orderItem    = null;
		$orderContext = $sellerWise ? 'order' : 'order.physical';
		$itemContext  = 'order';
		$core         = $sellerWise ? false : true;
		$now          = JFactory::getDate();
		$config       = ConfigHelper::getInstance('com_sellacious');

		// If order status change is itemwise, then item uid is mandatory for updating locked txns
		if (!$sellerWise && !$itemUid)
		{
			return;
		}

		$delivered_status      = $this->getStatusId('delivered', $core, $orderContext);
		$return_status         = $this->getStatusId('return_placed', $core, $orderContext);
		$return_declined       = $this->getStatusId('return_cancelled', false, $orderContext);
		$exchange_status       = $this->getStatusId('exchange_placed', $core, $orderContext);
		$exchanged_status      = $this->getStatusId('exchanged', false, $orderContext);
		$exchanged_declined    = $this->getStatusId('exchanged_cancelled', false, $orderContext);
		$cancellation_status   = $this->getStatusId('cancellation_placed', true, $orderContext);
		$cancellation_declined = $this->getStatusId('cancellation_denied', true, $orderContext);

		if (!$sellerWise && $itemUid)
		{
			$orderItem   = $this->getOrderItem($orderId, $itemUid);
			$itemContext = 'order.' . $orderItem->product_type;
		}

		$delivered                   = $this->getStatus($orderId, $itemUid, $sellerUid, $delivered_status);
		$statusId                    = (int) $orderStatus->get('status');
		$defaultLockCountStatus      = $sellerWise ? $delivered_status : $this->getStatusId('delivered', $core, $itemContext);
		$lockCountOrderStatus        = $config->get('lock_count_order_status', $defaultLockCountStatus);
		$isLockAndCurrentStatusMatch = is_array($lockCountOrderStatus) ? in_array($statusId, $lockCountOrderStatus) : $statusId == $lockCountOrderStatus;
		$lockedTransactions          = $this->helper->transaction->getLockedTransactions($orderId);

		// Update lock transaction if lock fund count status matches current order status
		if ($isLockAndCurrentStatusMatch)
		{
			foreach ($lockedTransactions as $transaction)
			{
				// If status change is itemwise and txn is also for an item, then it should match for updating lock
				if ($orderItem && $transaction->order_item_id > 0 && $orderItem->id != $transaction->order_item_id)
				{
					continue;
				}

				//If status change is sellerwise, then txn seller should match with current seller to update lock
				if (!$this->isTxnSellerMatched($transaction->order_item_id, $sellerWise, $sellerUid))
				{
					continue;
				}

				$oi       = ($orderItem && $orderItem->id == $transaction->order_item_id) ? $orderItem : null;
				$days     = $this->getTxnLockedUntilDays($order, $oi);
				$lockFrom = JFactory::getDate($orderStatus->get('created'));

				$this->helper->transaction->updateLock($transaction->id, $order, $lockFrom, $days);
			}
		}

		// If cancellation/return/exchange is placed, then update lock for indefinite time once again
		if ($return_status == $statusId || $exchange_status == $statusId || $cancellation_status == $statusId)
		{
			foreach ($lockedTransactions as $transaction)
			{
				if ($orderItem && $transaction->order_item_id > 0 && $orderItem->id != $transaction->order_item_id)
				{
					continue;
				}

				//If status change is sellerwise, then txn seller should match with current seller to update lock
				if (!$this->isTxnSellerMatched($transaction->order_item_id, $sellerWise, $sellerUid))
				{
					continue;
				}

				$txn = $this->helper->transaction->getTable();
				$txn->load($transaction->id);

				$txn->set('locked_reason', JText::sprintf('COM_SELLACIOUS_NOTES_ORDER_TRANSACTION_LOCKED', $order->order_number));

				$txn->check();
				$txn->store();
			}
		}

		// If exchange is approved, then release locked transactions
		if ($exchanged_status == $statusId)
		{
			$this->releaseLockedTransactions($orderId, $orderItem);
		}

		// If cancellation/return/exchange is declined, then update locks
		if ((($return_declined == $statusId || $exchanged_declined == $statusId) && $delivered->id > 0) || $cancellation_declined == $statusId)
		{
			$deliveredDate  = JFactory::getDate($delivered->created);
			$deliveredSince = $now->diff($deliveredDate)->days;

			foreach ($lockedTransactions as $transaction)
			{
				if ($orderItem && $transaction->order_item_id > 0 && $orderItem->id != $transaction->order_item_id)
				{
					continue;
				}

				//If status change is sellerwise, then txn seller should match with current seller to update lock
				if (!$this->isTxnSellerMatched($transaction->order_item_id, $sellerWise, $sellerUid))
				{
					continue;
				}

				$oi       = ($orderItem && $orderItem->id == $transaction->order_item_id) ? $orderItem : null;
				$days     = $this->getTxnLockedUntilDays($order, $oi) - $deliveredSince;
				$lockFrom = JFactory::getDate($orderStatus->get('created'));

				$this->helper->transaction->updateLock($transaction->id, $order, $lockFrom, $days);
			}
		}
	}

	/**
	 * Release locked transactions for an order
	 *
	 * @param   int       $orderId     Id of the order
	 * @param   stdClass  $orderItem   Order item object, if specified
	 * @param   string    $rmaContext  RMA request context (like order.item.xxx), if relevant
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function releaseLockedTransactions($orderId, $orderItem = null, $rmaContext = null)
	{
		$order = $this->getItem($orderId);

		if ($rmaContext)
		{
			$lockedTransactions = $this->helper->rmaRequest->getLockedTransactions($order, $orderItem, $rmaContext);
		}
		else
		{
			$lockedTransactions = $this->helper->transaction->getLockedTransactions($orderId);
		}

		foreach ($lockedTransactions as $transaction)
		{
			if ($orderItem)
			{
				// Only release locks for transactions of the item or item seller
				$sellerUid      = $orderItem->seller_uid;
				$txnUserId      = $transaction->user_id;
				$txnOrderItemId = $transaction->order_item_id;
				$sellerNotFound = $transaction->context == 'user.id' && $txnUserId > 0 && $txnUserId != $sellerUid;
				$itemNotFound   = $txnOrderItemId > 0 && $orderItem->id != $txnOrderItemId;

				if ($itemNotFound || $sellerNotFound)
				{
					continue;
				}
			}

			$this->helper->transaction->updateLock($transaction->id, $order);
		}
	}

	/**
	 * Method to get days until an order transaction will be locked
	 *
	 * @param   stdClass  $order  The order object
	 * @param   stdClass  $item   The order item object
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function getTxnLockedUntilDays($order = null, $item = null)
	{
		static $itemsRmaDays = null;

		$config = ConfigHelper::getInstance('com_sellacious');

		$lockFunds      = $config->get('lock_funds_until', '');
		$lockFundsUntil = $config->get('lock_funds_until_days', 0);

		if ($lockFunds == 'custom')
		{
			return $lockFundsUntil;
		}

		// RMA Days
		$rmaDays = 0;

		if ($item)
		{
			$rmaDays = max($item->return_days, $item->exchange_days);
		}
		elseif ($order)
		{
			if (is_null($itemsRmaDays))
			{
				$itemsRmaDays = 0;
				$items        = $this->helper->order->getOrderItems($order->id);

				foreach ($items as $item)
				{
					$itemsRmaDays = max($itemsRmaDays, $item->return_days, $item->exchange_days);
				}
			}

			$rmaDays = $itemsRmaDays;
		}

		switch ($lockFunds)
		{
			case 'rma':
				return $rmaDays;
			case 'rma_extra':
				return (int) $lockFundsUntil + $rmaDays;
			default:
				return 0;
		}
	}

	/**
	 * Method to process status form for RMA status types
	 *
	 * @param   JForm     $form        Status form to process
	 * @param   stdClass  $data        The data to bind to the form. If a data is already present it will be set as readonly
	 * @param   string    $statusType  Type of status type
	 * @param   int       $statusId    The selected status for which to load the form
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processRmaStatusForm($form, $data, $statusType, $statusId)
	{
		if (!$statusType && !$statusId)
		{
			return;
		}

		$sTable = $this->getTable('Status');
		$sTable->load($statusId);

		// Initialize variables
		$txns     = array();
		$orderId  = $data->order_id;
		$itemUid  = $data->item_uid;
		$old      = $this->getStatus($orderId, $itemUid);
		$ctx      = $this->helper->rmaRequest->getContextByStatusType($statusType);
		$note_req = $sTable->get('notes_required');
		$alert    = $sTable->get('alert');

		// Load form for the status type
		$form->loadFile('orderstatus/' . $statusType);

		// If status is denied, then no need to add refund fields
		$deniedStatus = array('return_cancelled', 'cancellation_denied', 'exchange_cancelled');

		if (!in_array($statusType, $deniedStatus))
		{
			$context  = 'order.item.' . $ctx;
			$refund   = $this->getItemRefundAmount($orderId, $itemUid, $context, $txns);
			$approval = $this->helper->order->getOrderParam($orderId, 'rma_approval', 'admin_seller');

			// If no refund on cancellation is configured
			if ($statusType == 'cancelled' && $this->helper->order->getOrderParam($orderId, 'cancellation_refund', 'request') == 'none')
			{
				$refund = 0.00;

				$form->setFieldAttribute('refunded_amount', 'type', 'hidden');
				$form->setFieldAttribute('total_amount', 'type', 'hidden');
				$form->removeField('refund_calculations');
			}
			else
			{
				$form->removeField('no_refund_on_cancellation');
			}

			$form->setValue('total_amount', null, is_array($refund) ? $refund['total'] : $refund);

			if ($approval != 'admin')
			{
				FormHelper::removeFields($form, array('refunded_amount_admin', 'refunded_amount_seller', 'total_amount_admin', 'total_amount_seller', 'oi_seller_uid'));
			}
			else
			{
				$form->removeField('refunded_amount');
			}

			// Setup refund fields
			if (in_array($statusType, array('returned', 'cancelled')))
			{
				if ($approval == 'admin')
				{
					$form->setValue('refunded_amount_admin', null, is_array($refund) ? $refund['admin'] : 0);
					$form->setValue('total_amount_admin', null, is_array($refund) ? $refund['admin'] : 0);
					$form->setValue('refunded_amount_seller', null, is_array($refund) ? $refund['seller'] : 0);
					$form->setValue('total_amount_seller', null, is_array($refund) ? $refund['seller'] : 0);

					$orderItem = $this->getOrderItem($orderId, $itemUid);
					$form->setValue('oi_seller_uid', null, $orderItem->seller_uid);
				}
				else
				{
					$form->setValue('refunded_amount', null, $refund);
				}

				$html = JLayoutHelper::render('com_sellacious.orderstatusform.refund_calculations', $txns, '', array('debug' => false));
				$form->setFieldAttribute('refund_calculations', 'description', $html);
			}

			if ($old->s_id == $statusId)
			{
				FormHelper::removeFields($form, array('total_amount', 'refunded_amount'));
			}

			if (isset($data->partial) && !$data->partial)
			{
				$form->setFieldAttribute('refunded_amount', 'readonly', true);
				$form->setFieldAttribute('refunded_amount_admin', 'readonly', true);
				$form->setFieldAttribute('refunded_amount_seller', 'readonly', true);
			}
		}

		if ($this->helper->rmaRequest->getUserTypeByStatusType($statusType) == 'requester')
		{
			$rmaForm = $this->helper->rmaRequest->getForm($ctx, $orderId, $itemUid, 'requester', true);

			if ($rmaForm)
			{
				$form->load($rmaForm->getXml());
			}
		}

		if ($note_req)
		{
			$form->setFieldAttribute('notes', 'required', 'true');
		}

		if ($alert)
		{
			$form->setFieldAttribute('alert', 'label', $alert);
		}
		else
		{
			$form->removeField('alert');
		}

		$inactiveFields = $this->getInactiveFormFields();

		if (count($inactiveFields) > 0)
		{
			foreach ($inactiveFields as $fieldName)
			{
				$form->removeField($fieldName);
			}
		}

		// Bind data
		$form->bind($data);

		// Now set readonly and disabled
		$fieldset = $form->getFieldset();
		$form_grp = $ctx . 'form';

		foreach ($fieldset as $field)
		{
			$name    = $field->getAttribute('name');
			$allowed = array('refunded_amount', 'refunded_amount_admin', 'refunded_amount_seller', 'total_amount', 'total_amount_admin', 'total_amount_seller', 'oi_seller_uid', 'context');

			if ($field->value && !in_array($name, $allowed) && $field->group != $form_grp)
			{
				$form->setFieldAttribute($field->fieldname, 'readonly', 'true', $field->group);
				$form->setFieldAttribute($field->fieldname, 'disabled', 'true', $field->group);
			}
		}
	}

	/**
	 * Method to check transaction seller matches with current seller or not
	 *
	 * @param   bool  $sellerWise
	 * @param   int   $sellerUid
	 * @param   int   $order_item_id
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function isTxnSellerMatched($order_item_id, $sellerWise = false, $sellerUid = null)
	{
		if ($sellerWise && $sellerUid)
		{
			$txnSellerUid = $this->loadResult(array('list.select' => 'seller_uid', 'list.from' => '#__sellacious_order_items', 'id' => $order_item_id));

			return $sellerUid == $txnSellerUid;
		}

		return true;
	}

	/**
	 * Get order view global/category wise settings
	 *
	 * @param   bool  $refresh
	 *
	 * @return  Registry
	 *
	 * @since   2.4.0
	 */
	public function getViewConfig($refresh = false)
	{
		static $cache = null;

		if (is_null($cache) || $refresh)
		{
			$globalConfig   = ConfigHelper::getInstance('com_sellacious');
			$setting        = ConfigHelper::getConfigForm('listviews');
			$config         = $setting->getData();
			$isAdmin        = AccessHelper::allow('app.admin');
			$userCategories = UserHelper::getGroupsByUser(JFactory::getUser()->id, false);
			$viewConfig     = $config->extract('order_view_settings') ?: new Registry;

			if ($isAdmin)
			{
				$defaultColumns = array(
					'a.id',
					'a.created',
					'a.customer_name',
					'order_items',
					'restore_stock_button',
					'a.order_number',
					'view_items_button',
					'ss.title',
					'fulfilment_pending',
					'payment_method',
					'a.shipping_rule',
					'a.product_shipping',
					'cu.amount',
					'a.cart_taxes',
					'a.cart_discounts',
					'a.grand_total'
				);
				$defaultItemColumns = array(
					'listing_type',
					'seller',
					'quantity',
					'status',
					'list_price',
					'sales_price',
					'shipping_rule',
					'shipping_cost',
					'tax_amount',
					'discount_amount',
					'grand_total'
				);

				$viewConfig->set('order_view_columns', $this->getActiveElementsList($viewConfig->get('order_view_columns', []), $defaultColumns));
				$viewConfig->set('order_item_form_columns', $this->getActiveElementsList($viewConfig->get('order_item_form_columns', []), $defaultItemColumns));
				$viewConfig->set('order_view_actions', $this->getActiveElementsList($globalConfig->get('order_view_settings.order_view_actions', [])));
				$viewConfig->set('show_export_orders', $globalConfig->get('order_view_settings.show_export_orders', 1));
				$viewConfig->set('show_preferred_currency', $globalConfig->get('order_view_settings.show_preferred_currency', 1));
				$viewConfig->set('show_modify_report', $globalConfig->get('order_view_settings.show_modify_report', 1));
				$viewConfig->set('delete_orders', $this->getActiveElementsList($globalConfig->get('order_view_settings.delete_orders', ['delete_with_transaction', 'delete_without_transaction'])));
				$viewConfig->set('fulfilment_pending_status', $globalConfig->get('order_view_settings.fulfilment_pending_status', array('9', '43', '48')));
				$viewConfig->set('badge_click_action', $globalConfig->get('order_view_settings.badge_click_action', 1));
				$viewConfig->set('order_status_change_fields', $this->getActiveElementsList($globalConfig->get('order_view_settings.order_status_change_fields', [])));
			}
			elseif ($userCategories)
			{
				$catViewConfig = $this->getViewConfigCatWise($userCategories);

				foreach ($catViewConfig as $key => $value)
				{
					if (is_array($value) && count($value) > 0)
					{
						$viewConfig->set($key, array_unique(array_reduce($value, 'array_merge', array())));
					}
					else
					{
						$viewConfig->set($key, $value);
					}
				}

				// As this config wont be overriden and will always be loaded from global
				$viewConfig->set('fulfilment_pending_status', $globalConfig->get('order_view_settings.fulfilment_pending_status', array('9', '43', '48')));
			}

			$cache = $viewConfig;
		}

		return $cache;
	}

	/**
	 * Get orders view configuration user category wise.
	 *
	 * @param   array  $userCategories
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function getViewConfigCatWise($userCategories)
	{
		$defaultColumns             = array(
			'a.id',
			'a.created',
			'a.customer_name',
			'order_items',
			'restore_stock_button',
			'a.order_number',
			'view_items_button',
			'ss.title',
			'fulfilment_pending',
			'payment_method',
			'a.shipping_rule',
			'a.product_shipping',
			'cu.amount',
			'a.cart_taxes',
			'a.cart_discounts',
			'a.grand_total'
		);
		$defaultActions             = array(
			'history',
			'invoice',
			'transaction',
			'receipt',
			'resend_email_customer',
			'resend_email_seller',
			'resend_email_admin'
		);
		$defaultItemColumns         = array(
			'listing_type',
			'seller',
			'quantity',
			'status',
			'list_price',
			'sales_price',
			'shipping_rule',
			'shipping_cost',
			'tax_amount',
			'discount_amount',
			'grand_total'
		);
		$defaultDeleteOptions       = array('delete_with_transaction', 'delete_without_transaction');
		$defaultStatusDrawerOptions = array('customer_notes', 'notes');

		$globalConfig = ConfigHelper::getInstance('com_sellacious');
		$setting      = ConfigHelper::getConfigForm('listviews');
		$config       = $setting->getData();
		$viewConfig   = $config->extract('order_view_settings') ?: new Registry;
		$isSellerWise = $globalConfig->get('order_status_change', 0);

		if (!$isSellerWise)
		{
			$defaultItemColumns[] = 'fulfil_now';
		}

		$catViewConfig = new stdClass;

		$catViewConfig->show_preferred_currency = 0;
		$catViewConfig->show_modify_report      = 0;
		$catViewConfig->show_export_orders      = 0;

		foreach ($userCategories as $userCategory)
		{
			$isClientCategory = $this->helper->category->getItem($userCategory)->type === 'client';

			if ($isClientCategory)
			{
				continue;
			}

			$orderViewSettings = $this->helper->category->getCategoryParam($userCategory, 'category.order_view_settings', '');
			$registry          = new Registry($orderViewSettings);
			$isGlobal          = $registry->get('order_view_scope', 'global') === 'global';

			if ($isGlobal)
			{
				$catViewConfig->order_view_columns[]         = $this->getActiveElementsList($viewConfig->get('order_view_columns', []), $defaultColumns);
				$catViewConfig->order_item_form_columns[]    = $this->getActiveElementsList($viewConfig->get('order_item_form_columns', []), $defaultItemColumns);
				$catViewConfig->order_view_actions[]         = $this->getActiveElementsList($globalConfig->get('order_view_settings.order_view_actions', []), $defaultActions);
				$catViewConfig->order_status_change_fields[] = $this->getActiveElementsList($globalConfig->get('order_view_settings.order_status_change_fields', []), $defaultStatusDrawerOptions);
				$catViewConfig->delete_orders[]              = $this->getActiveElementsList($globalConfig->get('order_view_settings.delete_orders', []), $defaultDeleteOptions);
				$catViewConfig->order_view_status[]          = $globalConfig->get('order_view_settings.order_view_status', array());
				$catViewConfig->show_preferred_currency      += $globalConfig->get('order_view_settings.show_preferred_currency', 1);
				$catViewConfig->show_modify_report           += $globalConfig->get('order_view_settings.show_modify_report', 1);
				$catViewConfig->show_export_orders           += $globalConfig->get('order_view_settings.show_export_orders', 1);

				if (is_null($viewConfig->get('order_view_status')))
				{
					$catViewConfig->order_view_status = array();
				}
			}
			else
			{
				$catViewConfig->order_view_columns[]         = $this->getActiveElementsList($registry->get('order_view_columns', ['a.id']), $defaultColumns);
				$catViewConfig->order_item_form_columns[]    = $this->getActiveElementsList($registry->get('order_item_form_columns', []), $defaultItemColumns);
				$catViewConfig->order_view_actions[]         = $this->getActiveElementsList($registry->get('order_view_actions', []), $defaultActions);
				$catViewConfig->order_status_change_fields[] = $this->getActiveElementsList($registry->get('order_status_change_fields', []), $defaultStatusDrawerOptions);
				$catViewConfig->delete_orders[]              = $this->getActiveElementsList($registry->get('delete_orders', []), $defaultDeleteOptions);
				$catViewConfig->order_view_status[]          = $registry->get('order_view_status', array());
				$catViewConfig->show_preferred_currency      += $registry->get('show_preferred_currency', 0);
				$catViewConfig->show_modify_report           += $registry->get('show_modify_report', 0);
				$catViewConfig->show_export_orders           += $registry->get('show_export_orders', 0);
			}
		}

		return $catViewConfig;
	}

	/**
	 * Method to get list of active elements of a orders view
	 *
	 * @param   stdClass|array  $config
	 * @param   array           $default
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getActiveElementsList($config, $default = [])
	{
		if (is_object($config))
		{
			$config = ArrayHelper::fromObject($config);
		}

		if (!is_array($config)) {
			return is_null($config) ? $default : $config;
		}

		$activeElements = array_diff($default, array_keys($config));

		foreach ($config as $elementName => $val)
		{
			if ($val == 1)
			{
				$activeElements[] = $elementName;
			}
		}

		return $activeElements;
	}

	/**
	 * Method to get shipping method forms
	 *
	 * @param   int    $orderId
	 * @param   array  $itemUids
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getShippingMethodForms($orderId, $itemUids)
	{
		$order = $this->helper->order->loadObject(['id' => $orderId]);
		$me    = JFactory::getUser();
		$html  = '';

		if ($order->shipping_rule_id != '0')
		{
			$shippingRuleIds = array($order->shipping_rule_id);
		}
		elseif ($order->seller_shipping_rules !== '')
		{
			$shippingRuleIds = $this->getSellerwiseShippingRuleIds($orderId, $itemUids);
		}
		else
		{
			$db      = JFactory::getDbo();
			$whereIn = '(' . implode(', ', $db->q($itemUids)) . ')';

			$shippingRuleIds = $this->helper->order->getOrderItems($orderId, 'shipping_rule_id', ['item_uid IN ' . $whereIn], 'shipping_rule_id');
			$shippingRuleIds = array_keys($shippingRuleIds);
		}

		foreach ($shippingRuleIds as $shippingRuleId)
		{
			$form = $this->helper->shippingRule->getForm($shippingRuleId, 'shippingmethod[' . $me->id . ']', null, null, null, 'shipper');
			$xml  = $form ? $form->getXml() : null;

			if ($xml instanceof SimpleXMLElement && count($xml->xpath('//field')))
			{
				$args = ['form' => $form];

				$html .= JLayoutHelper::render('com_sellacious.order.item.status_form', $args);
			}
		}

		return $html;
	}

	/**
	 * Method to get seller wise order shipping method rule ids
	 *
	 * @param   int    $orderId
	 * @param   array  $itemUids
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getSellerwiseShippingRuleIds($orderId, $itemUids)
	{
		$order            = $this->helper->order->loadObject(['id' => $orderId]);
		$sellers          = $this->helper->order->getSellers($orderId, $itemUids);
		$shippingRules    = new Registry($order->seller_shipping_rule_ids);
		$orderParams      = new Registry($order->params);
		$itemisedShipping = $orderParams->get('product_select_shipping', 0);
		$shippingRuleIds  = array();

		if ($itemisedShipping)
		{
			foreach ($sellers as $seller)
			{
				$shippingRuleIds[] = $shippingRules->get($seller->seller_uid, 0)->rule_ids;
			}

			$shippingRuleIds = array_reduce($shippingRuleIds, 'array_merge', array());
		}
		else
		{
			foreach ($sellers as $seller)
			{
				$shippingRuleIds[] = $shippingRules->get($seller->seller_uid, 0);
			}
		}

		return array_unique($shippingRuleIds);
	}

	/**
	 * Method to save shipping method fields
	 *
	 * @param   array  $shippingMethods
	 * @param   int    $orderId
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function saveShippingMethodFields($shippingMethods, $orderId, $itemUids = array())
	{
		if (count($itemUids) === 0)
		{
			return false;
		}

		$order             = $this->helper->order->loadObject(['id' => $orderId]);
		$shippingParamList = new ShippingParamList($order->shipping_params);
		$me                = JFactory::getUser();

		foreach ($shippingMethods as $item)
		{
			$shipmentFields = $this->helper->field->buildData($item['shipmentform']);

			foreach ($shipmentFields as $field)
			{
				$shippingParamList->updateParam($field, $me->id, $itemUids);
			}
		}

		try
		{
			$shippingParams = $shippingParamList->toArray();
			$db             = JFactory::getDbo();
			$queryU         = $db->getQuery(true);

			$queryU->update($db->qn('#__sellacious_orders'))
				->set('shipping_params = ' . $db->q(json_encode($shippingParams)))
				->where('id = ' . (int) $orderId);

			$db->setQuery($queryU)->execute();
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		return true;
	}

	/**
	 * Method to get global shop commission
	 *
	 * @param   array  $orderItems
	 *
	 * @return  float
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getGlobalCommission($orderItems)
	{
		$config          = ConfigHelper::getInstance('com_sellacious');
		$commission      = $config->get('on_sale_commission', 0);
		$perc            = substr($commission, -1) === '%';
		$rate            = $perc ? substr($commission, 0, -1) : $commission;
		$totalCommission = 0;

		foreach ($orderItems as $orderItem)
		{
			$item            = array_change_key_case($orderItem);
			$basicPrice      = (float) $item['product_price_amount'];
			$totalRate       = $rate * (int) $item['product_quantity'];
			$totalCommission += ($perc ? ($basicPrice * $totalRate / 100.0) : $totalRate);
		}

		return $totalCommission;
	}

	/**
	 * Get inactive form fields (change status) configured in show/hide view config
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getInactiveFormFields()
	{
		$viewConfig        = $this->helper->order->getViewConfig();
		$defaultFormFields = array('customer_notes', 'notes');
		$activeFormFields  = array_filter($viewConfig->get('order_status_change_fields', $defaultFormFields));

		return array_diff($defaultFormFields, $activeFormFields);
	}

	/**
	 * Method to check if order items has same shipping rule
	 *
	 * @param   int    $orderId   ID of the order
	 * @param   array  $itemUids  Order items itemUid/id
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function hasSameShippingRuleItems($orderId, $itemUids)
	{
		if (!$orderId || !$itemUids)
		{
			return false;
		}

		if (count($itemUids) === 1)
		{
			return true;
		}

		$filters = array(
			'list.select' => 'a.shipping_rule_id, a.seller_shipping_rules, a.params',
			'id'          => $orderId
		);
		$order   = $this->loadObject($filters);

		if ($order->shipping_rule_id)
		{
			return true;
		}

		$filters             = array(
			'item_uid IN (' . implode(',', $this->db->q($itemUids)) . ')'
		);
		$orderItems          = $this->getOrderItems($orderId, 'shipping_rule_id, seller_uid', $filters);
		$orderParams         = new Registry($order->params);
		$sellerShippingRules = new Registry($order->seller_shipping_rules);
		$shippingRuleIds     = array();

		foreach ($orderItems as $key => $item)
		{
			$sellerUid = $item->seller_uid;

			if ($sellerShippingRules->exists($sellerUid))
			{
				$itemisedShipping = $orderParams->get('product_select_shipping', 0);
				$shippingRuleId   = $itemisedShipping ? $sellerShippingRules->get($sellerUid . '.' . $itemUids[$key] . '.ruleId', '')
					: $sellerShippingRules->get($sellerUid . '.ruleId', '');

				$shippingRuleIds[$shippingRuleId] = $shippingRuleId;

				continue;
			}

			$shippingRuleIds[$item->shipping_rule_id] = $item->shipping_rule_id;
		}

		return count($shippingRuleIds) === 1;
	}

	/**
	 * Check whether next status match with selected status type or not
	 *
	 * @param   string           $statusType  Status type to match against
	 * @param   int              $orderId     ID of the order
	 * @param   string|string[]  $itemUids    Item UID within order
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function hasNextStatus($statusType, $orderId, $itemUids = null)
	{
		$currentStatus   = $this->getStatus($orderId, $itemUids);
		$nextStatusTypes = $this->getStatusTypesById(json_decode($currentStatus->s_allow_change_to));

		return in_array($statusType, $nextStatusTypes);
	}

	/**
	 * Get order status types by status id.
	 *
	 * @param   int|int[]  $statusIds  Order status id/ids to get status type/types
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getStatusTypesById($statusIds)
	{
		$filter = array(
			'list.select' => 'type',
			'list.from'   => '#__sellacious_statuses',
			'id'          => $statusIds
		);

		return $this->loadColumn($filter);
	}

	/**
	 * Method to get shipping method form details of an order
	 *
	 * @param   stdClass  $order
	 * @param   array     $orderItems
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getShippingMethodFormDetails($order, $orderItems = array())
	{
		$orderItems      = count($orderItems) === 0 ? $this->getOrderItems($order->id, 'item_uid, seller_uid, shipping_rule') : $orderItems;
		$shippingDetails = array();

		foreach ($orderItems as $orderItem)
		{
			$shippingParamList = new ShippingParamList($order->shipping_params);

			if ($order->shipping_rule)
			{
				$shippingDetails[$orderItem->item_uid] = array(
					'method' => $order->shipping_rule,
					'forms'  => $shippingParamList->filter(function (ShippingParam $param) use ($orderItem) {
						return $param->hasItem($orderItem->item_uid);
					})->toArray()
				);
			}
			elseif ($order->seller_shipping_rules)
			{
				$shippingDetails[$orderItem->item_uid] = $this->getSellerwiseShippingDetails($order, $orderItem);
			}
			else
			{
				$shippingDetails[$orderItem->item_uid] = array(
					'method' => $orderItem->shipping_rule,
					'forms'  => $shippingParamList->filter(function (ShippingParam $param) use ($orderItem) {
						return $param->hasItem($orderItem->item_uid);
					})->toArray()
				);
			}
		}

		return $shippingDetails;
	}

	/**
	 * Method to get seller wise shipping details
	 *
	 * @param   stdClass  $order      Current order to get shipping rules
	 * @param   stdClass  $orderItem  Current order item to get its shipping details
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getSellerwiseShippingDetails($order, $orderItem)
	{
		$shippingRules     = ArrayHelper::fromObject($order->seller_shipping_rules);
		$orderParams       = new Registry($order->params);
		$shippingParamList = new ShippingParamList($order->shipping_params);
		$itemisedShipping  = $orderParams->get('product_select_shipping', 0);

		if ($itemisedShipping)
		{
			$shippingDetails = array(
				'method' => $shippingRules[$orderItem->seller_uid][$orderItem->item_uid]['ruleTitle'],
				'forms'  => $shippingParamList->filter(function (ShippingParam $param) use ($orderItem) {
					return $param->hasItem($orderItem->item_uid);
				})->toArray()
			);
		}
		else
		{
			$shippingDetails = array(
				'method' => $shippingRules[$orderItem->seller_uid]['ruleTitle'],
				'forms'  => $shippingParamList->filter(function (ShippingParam $param) use ($orderItem) {
					return $param->hasSeller($orderItem->seller_uid) || $param->hasItem($orderItem->item_uid);
				})->toArray()
			);
		}

		return $shippingDetails;
	}

	/**
	 * Check whether order status update was failed for given order when payment completed
	 *
	 * @param   Registry  $order
	 *
	 * @return  bool
	 *
	 * @since   2.5.2
	 */
	public function isMarkedFailedForPaid(Registry $order): bool
	{
		$sellerWise = $order->get('status')->seller_uid;

		if ($sellerWise)
		{
			$allowed = $this->getStatusIds('approved', null, 'order', false);
		}
		else
		{
			$allowed = $this->getStatusIds('approved', null, 'product', false);
		}

		$paidChecks = [];

		foreach ($allowed as $status)
		{
			$paidChecks[] = '(os.status = ' . $status . ')';
		}

		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('MAX(IF(' . implode(' OR ', $paidChecks) . ', 1, 0))')
			->from('#__sellacious_orders as o')
			->innerJoin('#__sellacious_payments as p ON p.order_id = o.id AND p.state = 2')
			->leftJoin('#__sellacious_order_status as os ON os.order_id = o.id')
			->where('o.id = ' . $order->get('id'));

		$isMarkedPaid = $db->setQuery($query)->loadResult();

		return !$isMarkedPaid;
	}
}
