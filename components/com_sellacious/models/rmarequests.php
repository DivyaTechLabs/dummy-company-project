<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\TestMode\TestModeHelper;

/**
 * Methods supporting a list of Sellacious records.
 *
 * @since  2.4.0
 */
class SellaciousModelRmarequests extends SellaciousModelList
{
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

		$rma_placed          = $this->helper->order->getStatusIds(array('return_placed', 'exchange_placed', 'cancellation_placed'), null, 'product', false);
		$returned            = $this->helper->order->getStatusIds('returned', null, 'product', false);
		$return_cancelled    = $this->helper->order->getStatusIds('return_cancelled', null, 'product', false);
		$exchanged           = $this->helper->order->getStatusIds('exchanged', null, 'product', false);
		$exchange_cancelled  = $this->helper->order->getStatusIds('exchange_cancelled', null, 'product', false);
		$cancellation_denied = $this->helper->order->getStatusIds('cancellation_denied', null, 'product', false);
		$cancelled           = $this->helper->order->getStatusIds('cancelled', null, 'product', false);
		$approved            = array_merge($returned, $cancelled);

		$request_statuses  = array(
			SellaciousHelperRmarequest::REQUEST_STATUS_PENDING_PROCESS,
			SellaciousHelperRmarequest::REQUEST_STATUS_IN_PROCESS
		);
		$refunded_statuses = array(
			SellaciousHelperRmarequest::REFUND_DISALLOWED,
			SellaciousHelperRmarequest::REFUND_PROCESSED,
		);

		$query->select('c.*, c.params as oi_params, a.*, a.created as requested_date')
			->select('b.currency as order_currency, b.order_number, b.customer_uid, b.grand_total')
			->from($db->qn('#__sellacious_rma_requests', 'a'));

		$query->join('inner', $db->qn('#__sellacious_orders', 'b') . ' ON b.id = a.order_id');
		$query->join('inner', $db->qn('#__sellacious_order_items', 'c') . ' ON c.order_id = a.order_id AND c.item_uid = a.item_uid');

		// Order item status
		$query->select('ss.title AS oi_status, ss.type as oi_status_type')
			->join('left', '#__sellacious_order_status AS os ON os.id = a.order_status_id')
			->join('left', '#__sellacious_statuses AS ss ON ss.id = os.status');

		$query->where('b.customer_uid = ' . (int) $me->id);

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

		// TEST mode
		$query->where('b.test_mode = ' . (int) TestModeHelper::isActive());

		$query->order('a.created DESC');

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

		foreach ($items as $key => $request)
		{
			$request->form_values             = $this->helper->rmaRequest->getFormValues($request);
			$request->in_return               = $request->context == 'order.item.return';
			$request->in_exchange             = $request->context == 'order.item.exchange';
			$request->in_cancellation         = $request->context == 'order.item.cancellation';
			$request->message                 = $this->helper->message->getMessage($request->customer_uid, $request->seller_uid, $request->context, $request->id);
			$request->return_in_process       = $request->oi_status_type == 'return_placed';
			$request->exchange_in_process     = $request->oi_status_type == 'exchange_placed';
			$request->cancellation_in_process = $request->oi_status_type == 'cancellation_placed';
			$request->request_processed       = false;
			$request->refund_processed        = false;
			$request->total_amount_to_refund  = 0.00;
			$request->total_refunded          = 0.00;
			$request->statuses                = $this->helper->rmaRequest->getStatuses($request->order_id, $request->item_uid, $request->context, true);
			$request->status_has_notes        = !empty(array_filter(ArrayHelper::getColumn($request->statuses, 'customer_notes')));
			$request->total_refunded_amount   = array_sum(ArrayHelper::getColumn($request->statuses, 'refunded_amount'));

			if ($request->shoprules)
			{
				$request->shoprules = json_decode($request->shoprules);
			}

			// Order item status
			$status = $this->helper->order->getStatus($request->order_id, $request->item_uid);

			if (!$status->id)
			{
				$status = $this->helper->order->getStatus($request->order_id, null, $request->seller_uid);
			}

			// Process status and set the relevant status title
			$this->helper->rmaRequest->processOrderStatus($status, $request->order_id, $request->item_uid, $request);
			$request->oi_status = isset($status->s_title) ? $status->s_title : 'NA';

			// Custom Quantity Title
			$params   = new Registry($request->oi_params);
			$qtyTitle = $params->get('quantity_title');
			$qtyTitle = !$qtyTitle ? JText::sprintf('COM_SELLACIOUS_ORDER_PREFIX_ITEM_QUANTITY_N', $this->helper->product->formatStock($request->quantity)) : $qtyTitle . ':';

			$request->quantity_title = $qtyTitle;

			// Process refunds
			if (($request->in_return || $request->in_cancellation) && $request->request_processed)
			{
				foreach ($request->statuses as $requestStatus)
				{
					$request->total_refunded         += $requestStatus->refunded_amount;
					$request->total_amount_to_refund += $requestStatus->total_amount;
				}

				$response = new Registry($request->refund_source_response);
				$refTxnId = $response->get('refund_transaction_id');
				$partial  = $request->total_refunded < $request->total_amount_to_refund;

				if ($refTxnId)
				{
					$request->refunded_to_source = $partial ? JText::sprintf('COM_SELLACIOUS_RMAREQUESTS_RETURN_TRANSACTION_SOURCE_PARTIAL_SUCCESS', $request->refunded_to_source) : JText::sprintf('COM_SELLACIOUS_RMAREQUESTS_RETURN_TRANSACTION_SOURCE_SUCCESS', $request->refunded_to_source);
				}
				elseif ($request->refund_processed)
				{
					$text = $partial ? JText::_('COM_SELLACIOUS_RMAREQUESTS_RETURN_REFUND_PARTIAL_SUCCESS') : JText::_('COM_SELLACIOUS_RMAREQUESTS_RETURN_REFUND_SUCCESS');

					if ($request->refunded_to_source)
					{
						$text .= ' (' . $request->refunded_to_source . ($request->manual_payment ? ' - ' . $request->payment_mode : '') . ')';
					}

					$request->refunded_to_source = $text;
				}
				elseif (!empty($request->refunded_to_source))
				{
					$request->refunded_to_source = JText::sprintf('COM_SELLACIOUS_RMAREQUESTS_RETURN_TRANSACTION_SOURCE_FAILED', $request->refunded_to_source);
				}
			}
		}

		return parent::processList($items);
	}
}
