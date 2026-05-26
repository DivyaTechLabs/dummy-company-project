<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;
use Sellacious\TestMode\TestModeHelper;
use Sellacious\User\UserHelper;

defined('_JEXEC') or die;

/**
 * Methods supporting a list of Sellacious records.
 *
 * @since  2.4.0
 */
class SellaciousModelRmarequests extends SellaciousModelList
{
	/**
	 * Constructor
	 *
	 * @param   array  $config  An array of configuration options (name, state, dbo, table_path, ignore_request).
	 *
	 * @see     JModelList
	 * @since   2.4.0
	 */
	public function __construct(array $config)
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'a.id',
				'order_created',
				'requested_date',
				'b.customer_name',
				'c.product_title',
				'b.order_number',
				'ss.title',
				'payment_method',
				'c.basic_price',
				'c.shipping_amount',
				'c.tax_amount',
				'c.discount_amount',
				'c.sub_total',
				'time_since_ordered',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.0
	 */
	protected function getListQuery()
	{
		$me    = JFactory::getUser();
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);
		$canDo = AccessHelper::getAllowed('com_sellacious');

		$rma_placed          = $this->helper->order->getStatusIds(array('return_placed', 'exchange_placed', 'cancellation_placed'), null, 'product', false);
		$returned            = $this->helper->order->getStatusIds('returned', null, 'product', false);
		$return_cancelled    = $this->helper->order->getStatusIds('return_cancelled', null, 'product', false);
		$exchanged           = $this->helper->order->getStatusIds('exchanged', null, 'product', false);
		$exchange_cancelled  = $this->helper->order->getStatusIds('exchange_cancelled', null, 'product', false);
		$cancellation_denied = $this->helper->order->getStatusIds('cancellation_denied', null, 'product', false);
		$cancelled           = $this->helper->order->getStatusIds('cancelled', null, 'product', false);
		$approved            = array_merge($returned, $cancelled);
		$declined            = array_merge($return_cancelled, $exchange_cancelled, $cancellation_denied);

		$request_statuses  = array(
			SellaciousHelperRmarequest::REQUEST_STATUS_PENDING_PROCESS,
			SellaciousHelperRmarequest::REQUEST_STATUS_IN_PROCESS
		);
		$refunded_statuses = array(
			SellaciousHelperRmarequest::REFUND_DISALLOWED,
			SellaciousHelperRmarequest::REFUND_PROCESSED,
		);

		$query->select('c.*, c.id as order_item_id, (c.sub_total + c.shipping_subtotal) AS sub_total')
			->select('a.id, a.context, a.created as requested_date, a.refunded_to_source, a.refund_to_source_status, a.refund_source_response, a.request_status')
			->select('IF(c.seller_company != ' . $db->q('') . ' , c.seller_company, c.seller_name) as seller_name')
			->select('b.created as order_created, b.currency as order_currency, b.customer_name, b.order_number, b.customer_uid, b.params as order_params')
			->from($db->qn('#__sellacious_rma_requests', 'a'));

		$query->select('rs.id as rma_status_id')
			->join('left', '#__sellacious_rma_request_status AS rs ON rs.request_id = a.id and rs.created_by = ' . (int) $me->id);

		$query->join('inner', $db->qn('#__sellacious_orders', 'b') . ' ON b.id = a.order_id');
		$query->join('inner', $db->qn('#__sellacious_order_items', 'c') . ' ON c.order_id = a.order_id AND c.item_uid = a.item_uid');

		if ($canDo->get('rmarequest.list'))
		{
			if ($seller_uid = $this->state->get('filter.seller_uid'))
			{
				$query->where('c.seller_uid = ' . (int) $seller_uid);
			}
		}
		elseif ($canDo->get('rmarequest.list.own'))
		{
			$query->where('c.seller_uid = ' . (int) $me->id);
		}
		else
		{
			// Fallacy
			return $query->where('0 = 1');
		}

		$query->select('TIMESTAMPDIFF(SECOND, b.created, NOW()) as time_since_ordered');

		// Order item status
		$query->select('ss.title AS oi_status, ss.type as oi_status_type')
			->join('left', '#__sellacious_order_status AS os ON os.id = a.order_status_id')
			->join('left', '#__sellacious_statuses AS ss ON ss.id = os.status');

		$query->select('os.status IN (' . implode(',', $declined) . ') as is_declined');

		// Payment method name
		$query->select('op.method_id as payment_method_id, op.method_name AS payment_method, op.handler AS payment_handler, op.beneficiary_id AS payment_beneficiary_id')
			->join('left', '#__sellacious_payments AS op ON op.id = a.order_payment_id');

		if ($search = $this->getState('filter.search'))
		{
			if (stripos($search, 'id:') === 0)
			{
				$query->where('a.id = ' . (int) substr($search, 3));
			}
			elseif (stripos($search, 'order_id:') === 0)
			{
				$query->where('a.order_id = ' . (int) substr($search, 9));
			}
			else
			{
				$textSearch = $db->quote('%' . str_replace(' ', '%', $db->escape(trim($search), true) . '%'));
				$query->where('(b.order_number = '. $db->q($search) .
				              ' OR b.customer_name LIKE '. $textSearch .
				              ' OR ss.title LIKE '. $textSearch .
				              ' OR op.method_name LIKE '. $textSearch . ')');
			}
		}

		$request_status = $this->getState('filter.request_status', SellaciousHelperRmarequest::REQUEST_STATUS_PENDING_PROCESS);

		if ($request_status == SellaciousHelperRmarequest::REQUEST_STATUS_PENDING_PROCESS)
		{
			$query->where('a.request_status IN (' . implode(',', $request_statuses) . ') AND os.status IN (' . implode(',', $rma_placed) . ')');
		}
		elseif ($request_status == SellaciousHelperRmarequest::REQUEST_STATUS_IN_PROCESS)
		{
			$query->where('(os.status IN (' . implode(',', $approved) . ') AND a.refund_to_source_status = ' . SellaciousHelperRmarequest::REFUND_IN_PROCESS . ' AND a.request_status = ' . SellaciousHelperRmarequest::REQUEST_STATUS_PROCESSED . ')');
		}
		elseif ($request_status == SellaciousHelperRmarequest::REQUEST_STATUS_PROCESSED)
		{
			$arr  = array_merge($return_cancelled, $exchange_cancelled, $exchanged, $cancellation_denied);
			$cond = array(
				'(os.status IN (' . implode(',', $returned) . ') AND a.refund_to_source_status = ' . SellaciousHelperRmarequest::REFUND_PROCESSED . ')',
				'(os.status IN (' . implode(',', $cancelled) . ') AND a.refund_to_source_status IN (' . implode(',', $refunded_statuses) . '))',
				'os.status IN (' . implode(',', $arr) . ')',
			);

			$query->where('a.request_status = ' . SellaciousHelperRmarequest::REQUEST_STATUS_PROCESSED . ' AND (' . implode(' OR ' , $cond) . ')');
		}

		$context = $this->getState('filter.context');

		if ($context)
		{
			$query->where('a.context = ' . $db->q($context));
		}

		// TEST mode
		$query->where('b.test_mode = ' . (int) TestModeHelper::isActive());

		$query->group('a.id');

		$ordering = $this->state->get('list.fullordering', 'ss.title DESC');

		if (trim($ordering))
		{
			// For pending requests view, if ordered by status then show requests in process at the bottom
			// Request in process for current user should show higher
			if ($request_status == SellaciousHelperRmarequest::REQUEST_STATUS_PENDING_PROCESS && $this->state->get('list.ordering', 'ss.title') == 'ss.title')
			{
				if ($this->state->get('list.direction', 'DESC') == 'DESC')
				{
					$query->order('a.request_status ASC, CASE WHEN rma_status_id IS NULL THEN 0 ELSE 1 END, a.id DESC');
				}
				else
				{
					$query->order('a.request_status DESC, CASE WHEN rma_status_id IS NULL THEN 1 ELSE 0 END, a.id DESC');
				}
			}
			else
			{
				$query->order($db->escape($ordering));
			}
		}

		return $query;
	}

	/**
	 * Process requests
	 *
	 * @param   stdClass[]  $items
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	protected function processList($items)
	{
		if (count($items) == 0)
		{
			return array();
		}

		$userId     = JFactory::getUser()->id;
		$isAdmin    = AccessHelper::allow('app.admin');
		$recipients = UserHelper::getSuperUsers();

		foreach ($items as $key => $request)
		{
			// Initialize variables and additional properties for the object
			$recipients  = array_merge(array($request->seller_uid), $recipients);
			$orderParams = new Registry($request->order_params);
			$itemParams  = new Registry($request->params);
			$pytOwner    = (int) $request->payment_beneficiary_id;

			$request->allow_retry            = false;
			$request->order_status_edit      = false;
			$request->approval_required      = false;
			$request->total_amount_to_refund = 0.00;
			$request->seller_approved_refund = 0.00;
			$request->admin_approved_refund  = 0.00;
			$request->total_refunded         = 0.00;
			$request->child_order            = null;

			$statusData                 = array('context' => $request->context);
			$request->processed         = $this->helper->rmaRequest->isProcessed($request->order_id, $request->item_uid, $statusData, true);
			$request->rma_approval      = $orderParams->get('rma_approval', 'admin_seller');
			$request->allow_auto_refund = $this->helper->paymentMethod->isAutoRefundSupported($request->payment_handler);
			$request->is_pyt_owner      = ($pytOwner > 0 && $pytOwner == $userId) || ($pytOwner == 0 && $isAdmin);

			$request->in_return               = $request->context == 'order.item.return';
			$request->in_exchange             = $request->context == 'order.item.exchange';
			$request->in_cancellation         = $request->context == 'order.item.cancellation';
			$request->return_in_process       = $request->oi_status_type == 'return_placed';
			$request->exchange_in_process     = $request->oi_status_type == 'exchange_placed';
			$request->cancellation_in_process = $request->oi_status_type == 'cancellation_placed';
			$request->request_approved        = false;
			$request->request_processed       = false;
			$request->refund_processed        = false;
			$request->message                 = $this->helper->message->getMessage($request->customer_uid, $request->seller_uid, $request->context, $request->id, array('recipients' => $recipients));

			$time_since_ordered          = abs(floor($request->time_since_ordered / 86400)) == 1 ? (0 - $request->time_since_ordered) : $request->time_since_ordered;
			$request->time_since_ordered = $this->helper->core->secondsToTime($time_since_ordered);

			// Order item status
			$status = $this->helper->order->getStatus($request->order_id, $request->item_uid);

			if (!$status->id)
			{
				$request->order_status_edit = true;
				$status                     = $this->helper->order->getStatus($request->order_id, null, $request->seller_uid);
			}

			// Process status and set the relevant status title
			$this->helper->rmaRequest->processOrderStatus($status, $request->order_id, $request->item_uid, $request, array('check_approval' => true));
			$request->oi_status = isset($status->s_title) ? $status->s_title : 'NA';

			// Process refunds
			if ($request->in_return || $request->in_cancellation)
			{
				$requestStatuses = $this->helper->rmaRequest->getStatuses($request->order_id, $request->item_uid, $request->context, true);

				foreach ($requestStatuses as $requestStatus)
				{
					if ($requestStatus->created_by == $request->seller_uid)
					{
						$request->seller_approved_refund += $requestStatus->refunded_amount;
					}
					else
					{
						$request->admin_approved_refund += $requestStatus->refunded_amount;
					}

					$request->total_refunded         += $requestStatus->refunded_amount;
					$request->total_amount_to_refund += $requestStatus->total_amount;
				}

				if ($request->request_processed)
				{
					$response = new Registry($request->refund_source_response);
					$refTxnId = $response->get('refund_transaction_id');
					$partial  = $request->total_refunded < $request->total_amount_to_refund;

					if ($refTxnId)
					{
						$request->refunded_to_source = $partial ? JText::sprintf('COM_SELLACIOUS_RMAREQUESTS_RETURN_TRANSACTION_SOURCE_PARTIAL_SUCCESS', $request->refunded_to_source) : JText::sprintf('COM_SELLACIOUS_RMAREQUESTS_RETURN_TRANSACTION_SOURCE_SUCCESS', $request->refunded_to_source);
					}
					elseif ($request->refund_processed)
					{
						$request->refunded_to_source = $partial ? JText::_('COM_SELLACIOUS_RMAREQUESTS_RETURN_REFUND_PARTIAL_SUCCESS') : JText::_('COM_SELLACIOUS_RMAREQUESTS_RETURN_REFUND_SUCCESS');
					}
					elseif (!empty($request->refunded_to_source))
					{
						$request->refunded_to_source = JText::sprintf('COM_SELLACIOUS_RMAREQUESTS_RETURN_TRANSACTION_SOURCE_FAILED', $request->refunded_to_source);
						$request->allow_retry        = true;
					}
				}
			}

			$this->postProcessRequest($request);
		}

		return parent::processList($items);
	}

	/**
	 * Process RMA request object further with permissions
	 *
	 * @param   stdClass  $request
	 *
	 * @since   2.4.0
	 */
	protected function postProcessRequest($request)
	{
		// Initialize variables
		$me    = JFactory::getUser();
		$canDo = AccessHelper::getAllowed('com_sellacious');

		$isAdmin       = AccessHelper::allow('app.admin');
		$isSeller      = $request->seller_uid == $me->id;
		$canEditStatus = $canDo->some(array('order.item.edit.status', 'order.item.edit.status.own'));
		$canViewTxns   = $canDo->some(array('transaction.list', 'transaction.list.own'));

		$request->rma_in_process    = $request->return_in_process || $request->exchange_in_process || $request->cancellation_in_process;
		$request->exchange_approved = $request->child_order && $request->child_order->id > 0 && $request->context == 'order.item.exchange';

		// View/edit permissions
		$request->allow_edit            = $request->rma_approval == 'admin_seller' ? true : ($request->rma_approval == 'admin' ? $isAdmin : $isSeller);
		$request->can_view_transactions = ($request->in_return || $request->in_cancellation) && $canViewTxns && $request->request_processed && $request->refund_processed;
		$request->can_view_edit         = $canDo->get('rmarequest.edit') || ($canDo->get('rmarequest.edit.own') && $request->seller_uid == $me->id);
		$request->can_view_status       = $request->can_view_edit && !empty($request->processed);
		$request->can_edit_status       = $request->allow_edit && $request->rma_in_process && !$request->order_status_edit && $canEditStatus && !$request->approval_required;

		// Messaging permissions
		$request->can_msg_return   = ($isAdmin || $request->allow_edit) && ($request->return_in_process || ($request->message->id && $request->in_return));
		$request->can_msg_exchange = ($isAdmin || $request->allow_edit) && ($request->exchange_in_process || ($request->message->id && $request->in_exchange));
		$request->can_msg_cancel   = ($isAdmin || $request->allow_edit) && ($request->cancellation_in_process || ($request->message->id && $request->in_cancellation));
		$request->can_msg          = $request->can_msg_return || $request->can_msg_exchange || $request->can_msg_cancel;

		// Manual payment permissions
		$request->allow_manual_payment     = $request->request_processed && !$request->in_exchange && !$request->allow_auto_refund && $request->is_pyt_owner && $request->can_view_edit;
		$request->manual_payment_processed = $request->allow_manual_payment && $request->refund_to_source_status == SellaciousHelperRmarequest::REFUND_PROCESSED;
		$request->manual_payment_pending   = $request->allow_manual_payment && !$request->is_declined && $request->refund_to_source_status != SellaciousHelperRmarequest::REFUND_DISALLOWED;

		// Whether to show Action buttons or not
		$showOtherActions          = $request->can_view_status || $request->manual_payment_processed || $request->manual_payment_pending || $request->can_view_transactions;
		$request->show_actions     = $request->can_edit_status || $showOtherActions;
		$request->edit_status_only = $request->can_edit_status && !$showOtherActions;
	}
}
