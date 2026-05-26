<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
use Joomla\CMS\Form\Form;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Form\FormHelper;
use Sellacious\Media\Upload\Uploader;
use Sellacious\Media\Upload\UploaderForm;
use Sellacious\Order\Transaction\CancellationTransactionBatch;
use Sellacious\Access\AccessHelper;
use Sellacious\Order\Transaction\ReturnTransactionsBatch;
use Sellacious\User\UserHelper;

defined('_JEXEC') or die;

/**
 * Sellacious RMA requests helper.
 *
 * @since  2.4.0
 */
class SellaciousHelperRmaRequest extends SellaciousHelperBase
{
	const REQUEST_STATUS_PENDING_PROCESS = -1;
	const REQUEST_STATUS_IN_PROCESS = 0;
	const REQUEST_STATUS_PROCESSED = 1;

	const REFUND_DISALLOWED = -2;
	const REFUND_IN_PROCESS = 0;
	const REFUND_PROCESSED = 1;

	/**
	 * Clean RMA context like order.item.xxxxxx into just the relavant one, if valid
	 *
	 * @param   string  $context  Long RMA context
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function cleanContext($context)
	{
		$parts = explode('.', $context);

		if (count($parts) == 3 && $parts[2])
		{
			switch ($parts[2])
			{
				case 'return':
				case 'exchange':
				case 'cancellation':
					return $parts[2];
				default:
					return '';
			}
		}

		return '';
	}

	/**
	 * Get the relevant RMA form user type for the order status type
	 *
	 * @param   string  $statusType  Type of the order status
	 *
	 * @return  string  User type viz. 'approver' or 'requester'
	 *
	 * @since   2.4.0
	 */
	public function getUserTypeByStatusType($statusType)
	{
		switch ($statusType)
		{
			case 'return_placed':
			case 'exchange_placed':
			case 'cancellation_placed':
				return 'requester';

			case 'returned':
			case 'return_cancelled':
			case 'exchanged':
			case 'exchange_cancelled':
			case 'cancelled':
			case 'cancellation_denied':
				return 'approver';

			default:
				return '';
		}
	}

	/**
	 * Get RMA request context by order status type
	 *
	 * @param   string  $statusType  Type of order status
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getContextByStatusType($statusType)
	{
		switch ($statusType)
		{
			case 'return_placed':
			case 'returned':
			case 'return_cancelled':
				return 'return';

			case 'exchange_placed':
			case 'exchanged':
			case 'exchange_cancelled':
				return 'exchange';

			case 'cancellation_placed':
			case 'cancelled':
			case 'cancellation_denied':
				return 'cancellation';

			default:
				return '';
		}
	}

	/**
	 * Method to get RMA request form for order or order item
	 *
	 * @param   string  $context       Type of request (Return, Exchange or Cancellation)
	 * @param   int     $orderId       Id of the order
	 * @param   string  $itemUid       Unique code of the order item
	 * @param   string  $userType      Type of user - requester or approver
	 * @param   bool    $selectedOnly  Whether to include selected fields only (i.e. none from xml) or not
	 * @param   bool    $loadData      Whether to fill form with request data, if available
	 *
	 * @return  Form
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getForm($context, $orderId, $itemUid = null, $userType = 'requester', $selectedOnly = false, $loadData = false)
	{
		if (!in_array($context, array('return', 'exchange', 'cancellation')))
		{
			return null;
		}

		JFormHelper::addFieldPath(JPATH_SELLACIOUS . '/components/com_sellacious/models/fields');
		JFormHelper::addRulePath(JPATH_SELLACIOUS . '/components/com_sellacious/models/rules');

		$formName = 'com_sellacious.order.' . $context . '_modal.' . $orderId;

		if ($itemUid)
		{
			$formName .= '.' . strtolower($itemUid);
		}

		$form = JForm::getInstance($formName, $context . '_modal', array('control' => 'jform'));
		$form->setValue('order_id', '', $orderId);

		$c_currency = $this->helper->currency->current('code_3');
		$o_currency = $this->helper->order->loadResult(array('id' => $orderId, 'list.select' => 'a.currency'));

		$totalRefundEst = 0;
		$globalOnly     = false;

		if ($context == 'cancellation')
		{
			$cancellation_refund = $this->helper->order->getOrderParam($orderId, 'cancellation_refund', 'request');
			$refundAllowed       = $cancellation_refund != 'none';
		}
		else
		{
			$refundAllowed = $context == 'return';
		}

		// Setup estimated total refund, if applicable
		if ($itemUid)
		{
			$form->setValue('item_uid', '', $itemUid);

			$orderItem  = $this->helper->order->getOrderItem($orderId, $itemUid);
			$sellerUids = array($orderItem->seller_uid);

			if ($refundAllowed)
			{
				$txns           = array();
				$filters        = array('check_shipping' => true, 'get_all' => true);
				$totalRefunds   = $this->helper->order->getItemRefundAmount($orderId, $itemUid, 'order.item.' . $context, $txns, $filters);
				$totalRefundEst = is_array($totalRefunds) ? $totalRefunds['total'] : $totalRefunds;
			}
		}
		else
		{
			$form->removeField('item_uid');

			// If request is for whole order, then only show global fields if there are more than 1 seller in order
			$orderItems = $this->helper->order->getOrderItems($orderId, 'a.seller_uid', array());
			$sellerUids = array_unique(ArrayHelper::getColumn($orderItems, 'seller_uid'));
			$globalOnly = count($sellerUids) > 1;

			if ($refundAllowed)
			{
				$totalRefundEst = $this->helper->order->loadResult(array('list.select' => 'a.grand_total', 'id' => $orderId));
			}
		}

		// Setup form fields
		$config = ConfigHelper::getInstance('com_sellacious');
		$fields = $config->get($context . 'form', '');
		$fields = is_string($fields) ? explode(',', $fields) : (array) $fields;

		$globalFields = $this->helper->field->getGlobalFields($context);

		if ($globalFields)
		{
			foreach ($globalFields as $globalField)
			{
				array_unshift($fields, $globalField);
			}
		}

		// Get fields sorted by fieldgroups first with their respective children following them
		$fields      = $this->helper->field->getListWithGroup($fields, false, 'a.id, a.params, a.type, a.parent_id');
		$fieldIds    = array();
		$fieldGroups = array();

		// Setup which fields to show for user
		$rmaApproval = $this->helper->order->getOrderParam($orderId, 'rma_approval', 'admin_seller');
		$userId      = JFactory::getUser()->id;
		$isAdmin     = AccessHelper::allow('core.admin', 'com_sellacious', $userId);

		foreach ($fields as $i => $field)
		{
			$params = new Registry($field->params);
			$sUid   = (int) $params->get('seller_uid');

			$approverField   = $params->get('rma_show_after_filled_by_approver', 0);
			$hideForApprover = false;

			if ($userType == 'approver')
			{
				// Include all fieldgroups by default
				$notAllowed      = ($rmaApproval == 'seller' && !in_array($userId, $sellerUids)) || ($rmaApproval == 'admin' && !$isAdmin);
				$hideForApprover = $field->type != 'fieldgroup' && (!$approverField || $notAllowed);
			}

			// Seller specific field
			if ($sUid && ($globalOnly || !in_array($sUid, $sellerUids)))
			{
				continue;
			}

			// Show by user type
			if (($userType == 'requester' && $approverField) || $hideForApprover)
			{
				continue;
			}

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

		// If form is for approver, then dont show form if there are not custom fields
		if ($userType == 'approver' && !$fieldIds)
		{
			return null;
		}

		if ($fieldGroups)
		{
			// Eliminate any fieldgroups that have no children
			$fieldGroups = array_diff($fieldGroups, array_filter($fieldGroups));
			$fieldIds    = array_diff_key($fieldIds, $fieldGroups);
		}

		// Create the form
		$formGrp = 'O' . $orderId . $itemUid;
		$formXml = $this->helper->field->createFormXml($fieldIds, $context . '_modal', $context . 'form.' . $formGrp);
		$form->load($formXml->asXML());

		if ($userType == 'requester' && $refundAllowed)
		{
			$form->removeField('id');

			// Show estimated refund
			$totalRefundEst  = $totalRefundEst > CURRENCY_PRECISION_STD ? $this->helper->currency->display($totalRefundEst, $o_currency, $c_currency) : JText::_('COM_SELLACIOUS_ORDER_' . strtoupper($context) . '_FORM_ESTIMATED_REFUND_VALUE_NONE');
			$totalRefundHtml = JText::_('COM_SELLACIOUS_ORDER_' . strtoupper($context) . '_FORM_ESTIMATED_REFUND_LABEL') . ': <b>' . $totalRefundEst . '</b>';

			$element = new SimpleXMLElement('
			<form>
				<fieldset name="request_form_note">
					<field
						name="estimated_refund"
						type="note"
						label=""
						heading="span"
						class="estimated_refund"
					/>
				</fieldset>
			</form>');

			$form->load($element);
			$form->setFieldAttribute('estimated_refund', 'label', $totalRefundHtml);
		}

		// Show customer notes field or not
		$showNotes = $config->get('purchase_' . $context . '_show_notes_field', true);

		if (!$showNotes)
		{
			$form->removeField('customer_notes');
		}

		if ($selectedOnly)
		{
			// Remove fields from xml, get selected only
			FormHelper::removeFields($form, array('id', 'order_id', 'item_uid', 'context', 'customer_notes'));
		}

		// Load Form data
		if ($loadData)
		{
			$this->processFormData($form, $context, $orderId, $itemUid);
		}

		return $form;
	}

	/**
	 * Method to get RMA request form values
	 *
	 * @param   JObject|stdClass  $request  RMA request object
	 *
	 * @return  array
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getFormValues($request)
	{
		$request     = $request instanceof stdClass ? new JObject($request) : $request;
		$context     = $request->get('context');
		$orderId     = $request->get('order_id');
		$itemUid     = $request->get('item_uid');
		$orderItem   = $this->helper->order->getOrderItem($orderId, $itemUid);
		$statusId    = $this->getStatusIdByContext($context, 'order.' . $orderItem->product_type);
		$orderStatus = $this->helper->order->getStatus($orderId, $itemUid, null, $statusId);

		$formValues = $this->helper->field->getValue('rma_requests', $request->get('id'));
		$formValues = $this->helper->field->buildData($formValues);

		$formValue             = new stdClass();
		$formValue->field_id   = 'customer_notes';
		$formValue->field_type = 'text';
		$formValue->group_id   = 0;
		$formValue->label      = JText::_('COM_SELLACIOUS_RMAREQUEST_FORM_CUSTOMER_NOTES_LABEL');
		$formValue->value      = $orderStatus->customer_notes;
		$formValue->html       = $orderStatus->customer_notes;

		array_unshift($formValues, $formValue);

		return $formValues;
	}

	/**
	 * Method to get all statuses for RMA request of an order item
	 *
	 * @param   int     $orderId       Order id
	 * @param   string  $itemUid       Order item code
	 * @param   string  $context       Context of the request
	 * @param   bool    $approvedOnly  Get only approved records
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	public function getStatuses($orderId, $itemUid, $context = 'order.item.return', $approvedOnly = false)
	{
		$rTable = $this->getTable();
		$sTable = $this->getTable('RmaRequestStatus');
		$query  = $this->db->getQuery(true);

		$query->select('a.*')
			->from($this->db->qn($sTable->getTableName(), 'a'))
			->join('inner', $this->db->qn($rTable->getTableName(), 'b') . ' ON b.id = a.request_id')
			->where('b.context = ' . $this->db->q($context))
			->where('b.order_id = ' . (int) $orderId)
			->where('b.item_uid = ' . $this->db->q($itemUid));

		if ($approvedOnly)
		{
			$query->where('a.approval_status = 1');
		}

		$query->group('a.created_by')->order('a.created DESC');

		$this->db->setQuery($query);

		return $this->db->loadObjectList();
	}

	/**
	 * Get Order status id corresponding to RMA request context
	 *
	 * @param   string  $context        Context of RMA request
	 * @param   string  $statusContext  Context of the order status whose ID need to be fetched
	 * @param   string  $statusType     Order status type
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function getStatusIdByContext($context, $statusContext = 'order.physical', $statusType = 'placed')
	{
		switch ($context)
		{
			case 'order.item.exchange':
				switch($statusType)
				{
					case 'approved':
						return $this->helper->order->getStatusId('exchanged', null, $statusContext);
					case 'denied':
						return $this->helper->order->getStatusId('exchange_cancelled', null, $statusContext);
					case 'placed':
					default:
						return $this->helper->order->getStatusId('exchange_placed', null, $statusContext);
				}
			case 'order.item.cancellation':
				switch($statusType)
				{
					case 'approved':
						return $this->helper->order->getStatusId('cancelled', null, $statusContext);
					case 'denied':
						return $this->helper->order->getStatusId('cancellation_denied', null, $statusContext);
					case 'placed':
					default:
						return $this->helper->order->getStatusId('cancellation_placed', null, $statusContext);
				}
			case 'order.item.return':
			default:
				switch($statusType)
				{
					case 'approved':
						return $this->helper->order->getStatusId('returned', null, $statusContext);
					case 'denied':
						return $this->helper->order->getStatusId('return_cancelled', null, $statusContext);
					case 'placed':
					default:
						return $this->helper->order->getStatusId('return_placed', null, $statusContext);
				}
		}
	}

	/**
	 * Get valid transactions which are currently locked for an order/item
	 *
	 * @param   stdClass  $order      Object containing order information
	 * @param   stdClass  $orderItem  Object containing order item information
	 * @param   string    $context    RMA request context (like order.item.xxx)
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getLockedTransactions($order, $orderItem, $context)
	{
		$batch  = null;
		$locked = [];

		if (!$order->id || !$orderItem)
		{
			return $locked;
		}

		// Get Batch object
		if ($context == 'order.item.cancellation')
		{
			$batch = new CancellationTransactionBatch($order->id, $orderItem->item_uid);
		}
		elseif ($context == 'order.item.return')
		{
			$batch = new ReturnTransactionsBatch($order->id, $orderItem->item_uid);
		}

		if (!$batch)
		{
			return $locked;
		}

		$batch->setTransactions();

		$transactions   = $this->helper->transaction->getLockedTransactions($order->id);
		$orderShopRules = new Registry($order->shoprules);

		// Filter out any locked transactions which aren't relevant
		foreach ($transactions as $transaction)
		{
			if (strpos($transaction->reason, 'order.shoprule') !== false)
			{
				// Find the shop rule corresponding to the transaction
				$foundRule = null;

				foreach ($orderShopRules as $shopRule)
				{
					if ($shopRule->id == $transaction->context_id)
					{
						$foundRule = $shopRule;
					}
				}

				if (!$batch->validateShopRule($foundRule, $order, true))
				{
					continue;
				}
			}

			if (strpos($transaction->reason, 'order.shippingrule') !== false)
			{
				// Find the ship rate record corresponding to the shipping transaction
				$filter = array(
					'list.from'  => '#__sellacious_order_shiprates',
					'order_id'   => (int) $order->id,
					'seller_uid' => (int) $transaction->user_id,
				);

				if ($oi = $batch->getOrderItemById($transaction->order_item_id))
				{
					$filter['item_uid'] = $oi->item_uid;
				}

				$shipRate = $this->helper->order->loadObject($filter);

				if (!$batch->validateShippingRule($shipRate))
				{
					continue;
				}
			}

			if (strpos($transaction->reason, 'order.coupon') !== false)
			{
				$coupon = $this->helper->order->getCoupon($order->id);

				if (!$batch->validateCoupon($coupon, $order))
				{
					continue;
				}
			}

			$locked[] = $transaction;
		}

		return $locked;
	}

	/**
	 * Update RMA requests with order status id
	 *
	 * @param   int       $orderId  Id of the order
	 * @param   string    $itemUid  Order item code
	 * @param   stdClass  $status   Status object from order status table
	 *
	 * @since   2.4.0
	 */
	public function updateOrderStatusId($orderId, $itemUid, $status)
	{
		if (!$status->id)
		{
			return;
		}

		$orderItem = $this->helper->order->getOrderItem($orderId, $itemUid);

		// Update RMA related statuses only
		$context        = 'order.' . $orderItem->product_type;
		$placed         = array('return_placed', 'exchange_placed');
		$finalised      = array('returned', 'return_cancelled', 'exchanged', 'exchange_cancelled');
		$cancellation   = array('cancellation_placed', 'cancelled', 'cancellation_denied');
		$placedStatuses = $this->helper->order->getStatusIds($placed, null, $context);
		$finalStatuses  = $this->helper->order->getStatusIds($finalised, null, $context);
		$cancelStatuses = $this->helper->order->getStatusIds($cancellation, null, $context);
		$rmaStatuses    = array_merge($placedStatuses, $finalStatuses, $cancelStatuses);

		if (!in_array($status->s_id, $rmaStatuses))
		{
			return;
		}

		// Don't update requests which have reached their final status e.g. Return approved
		$finalised[] = 'cancelled';
		$finalised[] = 'cancellation_denied';

		$contexts   = array('order.item.return', 'order.item.exchange', 'order.item.cancellation');
		$filters    = array(
			'list.select' => 'a.id',
			'list.join'   => array(
				array('left', '#__sellacious_order_status b ON b.id = a.order_status_id'),
				array('left', '#__sellacious_statuses c ON c.id = b.status'),
			),
			'order_id'    => (int) $orderId,
			'item_uid'    => $itemUid,
			'list.where'  => array(
				'a.context IN (' . implode(',', $this->db->q($contexts)) . ')',
				'c.type NOT IN (' . implode(',', $this->db->q($finalised)) . ')'
			)
		);
		$requestIds = $this->loadColumn($filters);

		foreach ($requestIds as $requestId)
		{
			$table = $this->getTable();
			$table->load($requestId);

			$table->set('order_status_id', $status->id);
			$table->check();
			$table->store();
		}
	}

	/**
	 * Process automatic refund on cancellation for the order/item, if applicable
	 *
	 * @param   int     $orderId  Order id
	 * @param   string  $itemUid  Order Item code
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function autoCancellation($orderId, $itemUid = null)
	{
		// Check if order supports automatic refund on cancellation
		$cancellation_refund = $this->helper->order->getOrderParam($orderId, 'cancellation_refund', 'request');

		if ($cancellation_refund != 'automatic')
		{
			return;
		}

		// Get Cancellation RMA Requests for the order
		$filters  = array(
			'order_id'       => (int) $orderId,
			'context'        => 'order.item.cancellation',
			'request_status' => self::REQUEST_STATUS_PENDING_PROCESS
		);

		if ($itemUid)
		{
			$filters['list.where'] = array('a.item_uid = ' . $this->db->q($itemUid));
		}
		else
		{
			$filters['list.where'] = array('a.item_uid != ' . $this->db->q(''));
		}

		$requests = $this->loadObjectList($filters);

		if (!$requests)
		{
			return;
		}

		foreach ($requests as $request)
		{
			$reqItemUid = $request->item_uid;
			$orderItem  = $this->helper->order->getOrderItem($orderId, $reqItemUid);

			// Set Cancellation approved status automatically
			$status     = $this->helper->order->getStatusId('cancelled', true, 'order.' . $orderItem->product_type);
			$notes      = JText::_('COM_SELLACIOUS_ORDER_STATUS_AUTO_CANCELLATION_NOTES');
			$refundTxns = array();
			$refunds    = $this->helper->order->getItemRefundAmount($orderId, $reqItemUid, $request->context, $refundTxns, array('get_all' => true));

			// Auto approve by Super User
			$superUserIds  = UserHelper::getSuperUsers();
			$refundByAdmin = $refunds['admin'];
			$data          = array(
				'order_id'        => $orderId,
				'item_uid'        => $reqItemUid,
				'status'          => $status,
				'notes'           => $notes,
				'context'         => $request->context,
				'total_amount'    => $refundByAdmin,
				'refunded_amount' => $refundByAdmin,
				'created_by'      => $superUserIds ? $superUserIds[0] : 0,
			);

			$this->helper->order->setStatus($data);

			// Now Auto approve by Seller
			$refundBySeller          = $refunds['seller'];
			$data['total_amount']    = $refundBySeller;
			$data['refunded_amount'] = $refundBySeller;
			$data['created_by']      = $orderItem->seller_uid;

			$this->helper->order->setStatus($data);
		}
	}

	/**
	 * Create RMA Request
	 *
	 * @param   array  $data     Request data
	 * @param   int    $orderId  Order id
	 *
	 * @return  int
	 *
	 * @since   2.4.0
	 */
	public function createRequest($data, $orderId)
	{
		$table = $this->getTable();

		// Get Payment Id
		$keys  = array('context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.created DESC', 'list.select' => 'a.id');
		$pytId = $this->helper->payment->loadResult($keys);

		$data['order_payment_id'] = (int) $pytId;

		if (!isset($data['order_id']))
		{
			$data['order_id'] = (int) $orderId;
		}

		if (!isset($data['context']))
		{
			$data['context'] = 'order.item.return';
		}

		if (!isset($data['request_status']))
		{
			$data['request_status'] = self::REQUEST_STATUS_PENDING_PROCESS;
		}

		$table->bind($data);
		$table->check();

		$table->store();

		return (int) $table->get('id');
	}

	/**
	 * Validate RMA Request form data
	 *
	 * @param   string  $context   Context of the request (return, exchange, cancellation)
	 * @param   array   $formData  Form Data to save
	 * @param   int     $orderId   Order id
	 * @param   string  $itemUid   Unique identifier of the order item
	 * @param   string  $userType  Type of user who is providing the data - requester/approver
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function validateForm($context, $formData, $orderId, $itemUid = null, $userType = 'requester')
	{
		$form = $this->helper->rmaRequest->getForm($context, $orderId, $itemUid, $userType, true);

		if (!$form)
		{
			return false;
		}

		// Data might or might not be grouped under form group
		$formGrp        = $context . 'form';
		$dataToValidate = isset($formData[$formGrp]) ? $formData : array($formGrp => $formData);

		if (!$form->validate($dataToValidate))
		{
			$errors = $form->getErrors();

			foreach ($errors as $error)
			{
				// Just show the 1st error
				throw new Exception(JText::sprintf('COM_SELLACIOUS_RMAREQUEST_FORM_SAVE_FAILED', $error->getMessage()));
			}
		}

		return true;
	}

	/**
	 * Save RMA Request form data
	 *
	 * @param   string  $context   Context of the request (return, exchange, cancellation)
	 * @param   array   $formData  Form Data to save
	 * @param   int     $orderId   Order id
	 * @param   string  $itemUid   Unique identifier of the order item
	 * @param   string  $userType  Type of user who is providing the data - requester/approver
	 * @param   bool    $validate  Whether to validate the data from selected fields or not
	 *                             It can be skipped in case it has been validated before
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function saveFormData($context, $formData, $orderId, $itemUid, $userType = 'requester', $validate = true)
	{
		$reqId = $this->loadResult(array(
			'list.select' => 'a.id',
			'context'     => 'order.item.' . $context,
			'order_id'    => $orderId,
			'item_uid'    => $itemUid
		));

		if (!$formData || !$reqId)
		{
			return;
		}

		// Data might or might not be grouped under form group
		$formGrp = $context . 'form';
		$data    = isset($formData[$formGrp]) ? $formData[$formGrp] : $formData;

		// Inner form group
		$formGrp2 = 'O' . $orderId . $itemUid;
		$data     = isset($data[$formGrp2]) ? $data[$formGrp2] : $data;

		// Validate form data, if asked to
		if ($validate)
		{
			$this->validateForm($context, $formData, $orderId, $itemUid, $userType);
		}

		foreach ($data as $fieldId => $value)
		{
			$field = $this->helper->field->getItem($fieldId);

			// Handle uploader field
			if ($field->type == 'uploader')
			{
				$params      = new Registry($field->params);
				$_tableName  = 'rma_requests';
				$_context    = 'field_uploader_' . $fieldId;
				$_recordId   = $reqId;
				$_extensions = $params->get('extensions');
				$_extensions = is_array($_extensions) ? $_extensions : explode(',', (string) $_extensions);
				$_extensions = array_map('trim', array_filter($_extensions));
				$_options    = (array) $value ?: array();

				$uploadedFiles = array();

				// In case RMA request was on whole order, form control would be order-wise
				$_control = 'jform.' . $formGrp . '.O' . $orderId . '.' . $fieldId;
				$uploader = new Uploader($_extensions);

				if (!$uploader->getFiles($_control))
				{
					// Item-wise form control
					$_control = 'jform.' . $formGrp . '.' . $formGrp2 . '.' . $fieldId;
				}

				// In case RMA request was on whole order, same file(s) will be saved for each item's request
				foreach ($uploader->getFiles($_control) as $file)
				{
					if ($file->id)
					{
						$newFile = clone $file;
						$newFile->saveTo($_tableName, $_context, $_recordId);

						$uploadedFiles[] = $newFile;
					}
				}

				if (!$uploadedFiles)
				{
					$form = new UploaderForm;

					$form->setControl($_control)
						->setTableName($_tableName)
						->setContext($_context)
						->setRecordId($_recordId)
						->setExtensions($_extensions)
						->setOptions($_options);

					$uploadedFiles = $form->upload();
				}

				if ($uploadedFiles)
				{
					// Saving parameters as value, which can be used to fetch the files
					$value = array('table_name' => $_tableName, 'record_id' => $_recordId, 'context' => $_context);
				}
			}

			$this->helper->field->setValue('rma_requests', $reqId, $fieldId, $value);
		}
	}

	/**
	 * Save RMA (Request/Exchange) request status
	 *
	 * @param   array  $record  Status record to save
	 *
	 * @return  bool  Whether the request has been fully processed
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function saveStatus(&$record)
	{
		$statusTable = $this->getTable('RmaRequestStatus');
		$orderId     = (int) ArrayHelper::getValue($record, 'order_id');
		$itemUid     = ArrayHelper::getValue($record, 'item_uid');
		$context     = ArrayHelper::getValue($record, 'context', 'order.item.return');
		$partial     = ArrayHelper::getValue($record, 'partial', false);
		$me          = JFactory::getUser();
		$createdBy   = isset($record['created_by']) ? $record['created_by'] : $me->id;
		$isAdmin     = AccessHelper::allow('core.admin', 'com_sellacious', $createdBy);
		$ctx         = $this->cleanContext($context);

		if (!$ctx || !$orderId)
		{
			return false;
		}

		$total    = isset($record['total_amount']) ? $record['total_amount'] : 0;
		$refunded = isset($record['refunded_amount']) ? $record['refunded_amount'] : 0;

		// If extra refund is not supported, then we cannot proceed further
		$keys        = array('context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.created DESC');
		$pyt         = $this->helper->payment->loadObject($keys);
		$extraRefund = $pyt->handler && $this->helper->paymentMethod->isExtraRefundSupported($pyt->handler);

		if ($partial && !$extraRefund && $refunded > 0 && $refunded > $total)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_ORDERS_STATUS_REFUNDED_AMOUNT_EXCEEDS_NOT_SUPPORTED_ERROR'));
		}

		$allowNegative = $isAdmin && !$partial;

		if ($refunded < 0 && !$allowNegative)
		{
			throw new Exception(JText::_('COM_SELLACIOUS_ORDERS_STATUS_REFUNDED_AMOUNT_NEGATIVE_ERROR'));
		}

		// Get the request
		$filters = array(
			'list.select' => 'a.id',
			'order_id'    => $orderId,
			'item_uid'    => $itemUid,
			'context'     => $context,
		);
		$reqId   = $this->loadResult($filters);

		if (!$reqId)
		{
			return false;
		}

		// Save request details if there's any
		$formData = ArrayHelper::getValue($record, $ctx . 'form', array());
		$this->saveFormData($ctx, $formData, $orderId, $itemUid, 'approver', false);

		// Save the request status
		$statusTable->bind($record);
		$statusTable->set('request_id', $reqId);
		$statusTable->set('created', JFactory::getDate()->toSql());

		if (!isset($record['created_by']))
		{
			$statusTable->set('created_by', JFactory::getUser()->id);
		}

		$statusTable->store();

		// Update the order status on RMA request
		$processed     = $this->helper->rmaRequest->isProcessed($orderId, $itemUid, $record, true);
		$requestStatus = $processed['completed'] ? self::REQUEST_STATUS_PROCESSED : self::REQUEST_STATUS_IN_PROCESS;

		$table = $this->getTable();
		$table->load($reqId);
		$table->set('request_status', $requestStatus);
		$table->check();
		$table->store();

		// If approval/decline is only by seller, then auto approve/decline by Super admin if not already done so
		$approval = $this->helper->order->getOrderParam($orderId, 'rma_approval', 'admin_seller');

		if ($approval == 'seller' && !$processed['admin'])
		{
			$otBatch = $context == 'order.item.cancellation' ? new CancellationTransactionBatch($orderId, $itemUid) : new ReturnTransactionsBatch($orderId, $itemUid);
			$otBatch->setTransactions();

			$refunds     = $otBatch->getTotalItemRefunds();
			$superAdmins = UserHelper::getSuperUsers();
			$totalRefund = $refunds[0];

			$record['created_by']      = $superAdmins[0];
			$record['total_amount']    = $totalRefund;
			$record['refunded_amount'] = $record['approval_status'] == 1 ? $totalRefund : 0;
			$record['notes']           = JText::_('COM_SELLACIOUS_ORDERS_STATUS_CHANGE_NOTES_SUPER_ADMIN_AUTOMATIC');
			$record['customer_notes']  = '';

			return $this->saveStatus($record);
		}

		return $processed['completed'];
	}

	/**
	 * Method to fill the form with RMA Request values
	 *
	 * @param   JForm   $form     The form object to process
	 * @param   string  $context  Context of the RMA request
	 * @param   int     $orderId  Order id
	 * @param   string  $itemUid  Unique identifier of the order item
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processFormData($form, $context, $orderId, $itemUid)
	{
		$requestCtx = 'order.item.' . $context;
		$request    = $this->getItem(array('order_id' => $orderId, 'item_uid' => $itemUid, 'context' => $requestCtx));

		if ($request)
		{
			$formData = $this->getFormValues($request);
			$formGrp  = 'O' . $orderId . $itemUid;
			$data     = array('id' => $request->id, $context . 'form' => array($formGrp => array()));

			// Fill form values
			foreach ($formData as $item)
			{
				$data[$context . 'form'][$formGrp][$item->field_id] = $item->value;
			}

			$form->bind($data);
		}
	}

	/**
	 * Method to process order status object with respect to the RMA request, if applicable
	 *
	 * @param   stdClass  $status   The order/item status object to process
	 * @param   int       $orderId  Order id
	 * @param   string    $itemUid  Order item code
	 * @param   stdClass  $request  Request object which can also be processed if required
	 * @param   array     $params   Any additional parameters required to check when processing
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function processOrderStatus($status, $orderId, $itemUid = null, $request = null, $params = array())
	{
		$statusType = $status->s_type;
		$rmaContext = $this->getContextByStatusType($statusType);

		if (!$status->id || !$rmaContext)
		{
			return;
		}

		// If item uid is not provided, then fetch it from the first order item, only if all items are in same status
		if (!$itemUid)
		{
			$items = $this->helper->order->getOrderItems($orderId, 'a.item_uid');

			if (count($items) > 1)
			{
				$itemUids = ArrayHelper::getColumn($items, 'item_uid');
				$itemUid  = $this->helper->order->checkItemsStatusMatch($orderId, $itemUids) ? $itemUids[0] : $itemUid;
			}
			else
			{
				$itemUid = $items[0]->item_uid;
			}
		}

		$request = $request ?: $this->loadObject(array('context' => 'order.item.' . $rmaContext, 'order_id' => $orderId, 'item_uid' => $itemUid));

		if (!$request)
		{
			return;
		}

		$params        = new Registry($params);
		$checkApproval = $params->get('check_approval', false);

		// Initialize data
		$context           = $request->context;
		$ctx               = strtoupper(str_replace('.', '_', $context));
		$processedStatuses = array('returned', 'exchanged', 'return_cancelled', 'exchange_cancelled', 'cancelled', 'cancellation_denied');
		$statusData        = array('context' => $context);
		$processed         = $this->isProcessed($request->order_id, $request->item_uid, $statusData, true);
		$approval          = isset($request->rma_approval) ? $request->rma_approval : $this->helper->order->getOrderParam($request->order_id, 'rma_approval', 'admin_seller');

		// Processed status
		$request->oi_status_type    = isset($request->oi_status_type) ? $request->oi_status_type : $status->s_type;
		$request->request_approved  = in_array($statusType, array('returned', 'exchanged', 'cancelled'));
		$request->request_processed = $request->request_status == SellaciousHelperRmarequest::REQUEST_STATUS_PROCESSED && in_array($request->oi_status_type, $processedStatuses);
		$request->refund_processed  = $request->refund_to_source_status == SellaciousHelperRmarequest::REFUND_PROCESSED;

		// Get Child order if its exchange request
		$request->in_exchange = $context == 'order.item.exchange';
		$request->child_order = null;

		if ($request->in_exchange && $statusType == 'exchanged')
		{
			$request->child_order = $this->helper->order->loadObject(array('list.select' => 'a.id, a.order_number', 'parent_id' => $request->order_id));
		}

		// If Approval is pending
		$request->approval_status       = null;
		$request->approval_status_title = null;

		if ($checkApproval && $approval == 'admin_seller' && in_array(false, $processed, true))
		{
			$isSeller = $request->seller_uid == JFactory::getUser()->id;
			$isAdmin  = AccessHelper::allow('app.admin');
			$statuses = $this->getStatuses($request->order_id, $request->item_uid, $context, true);
			$str      = $request->approval_status ? 'APPROVED' : 'DISAPPROVED';

			$request->approval_status = !empty($statuses);

			// Approval pending from admin
			if (isset($processed['admin']) && !$processed['admin'])
			{
				$request->approval_required     = $isSeller;
				$request->approval_status_title = JText::_('COM_SELLACIOUS_RMAREQUESTS_STATUS_ORDER_ITEM_' . $str . '_BY_SELLER', true);
				$status->s_title                = JText::_('COM_SELLACIOUS_RMAREQUESTS_STATUS_' . $ctx . '_PENDING_APPROVAL_ADMIN');
			}
			// Approval pending from seller
			elseif (isset($processed['seller']) && !$processed['seller'])
			{
				$request->approval_required     = $isAdmin;
				$request->approval_status_title = JText::_('COM_SELLACIOUS_RMAREQUESTS_STATUS_ORDER_ITEM_' . $str . '_BY_ADMIN', true);
				$status->s_title                = JText::_('COM_SELLACIOUS_RMAREQUESTS_STATUS_' . $ctx . '_PENDING_APPROVAL_SELLER');
			}
		}
		// If request is approved but refund is not processed, indicate it on the status
		elseif ($request->request_processed && !$request->refund_processed && $request->request_approved)
		{
			if ($request->in_exchange && $request->child_order && $request->child_order->id > 0)
			{
				$exchange_order_status = $this->helper->order->getStatus($request->child_order->id, $request->item_uid);

				// Mark as completed only when exchanged order is delivered
				if ($exchange_order_status->s_type != 'delivered')
				{
					$status->s_title = JText::_('COM_SELLACIOUS_RMAREQUESTS_STATUS_' . $ctx . '_APPROVED');
				}
			}
			else
			{
				$status->s_title = JText::_('COM_SELLACIOUS_RMAREQUESTS_STATUS_' . $ctx . '_APPROVED');
			}
		}
	}

	/**
	 * Method to check whether any order items are being returned or exchanged
	 *
	 * @param   int    $orderId       Id of the order in question
	 * @param   array  $orderItemIds  Order Item ids in question
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function isOrderInRma($orderId, $orderItemIds)
	{
		if (!$orderItemIds || !$orderId)
		{
			return false;
		}

		$returnTypes   = array('returned', 'return_cancelled', 'refunded', 'refund_cancelled');
		$exchangeTypes = array('exchanged', 'exchange_cancelled');
		$cancelTypes   = array('cancelled');

		$isRma = false;

		foreach ($orderItemIds as $orderItemId)
		{
			$filters   = array(
				'list.select' => 'a.*',
				'list.from'   => '#__sellacious_order_items',
				'id'          => $orderItemId
			);
			$orderItem = $this->loadObject($filters);
			$status    = $this->helper->order->getStatus($orderId, $orderItem->item_uid);

			if (!$status->id)
			{
				continue;
			}

			$context          = 'order.' . $orderItem->product_type;
			$returnStatuses   = $this->helper->order->getStatusIds($returnTypes, null, $context);
			$exchangeStatuses = $this->helper->order->getStatusIds($exchangeTypes, null, $context);
			$cancelStatuses   = $this->helper->order->getStatusIds($cancelTypes, null, $context);

			$productType = $orderItem->product_type;
			$statuses    = $this->helper->order->getStatuses('order.' . $productType, $status->s_id, false, true);
			$statusIds   = ArrayHelper::getColumn($statuses, 'id');
			$isReturn    = array_intersect($statusIds, $returnStatuses) || in_array($status->status, $returnStatuses);
			$isExchange  = array_intersect($statusIds, $exchangeStatuses) || in_array($status->status, $exchangeStatuses);
			$isCancel    = array_intersect($statusIds, $cancelStatuses) || in_array($status->status, $cancelStatuses);

			if ($isReturn || $isExchange || $isCancel)
			{
				$isRma = true;
			}
		}

		return $isRma;
	}

	/**
	 * Method to check whether both seller and admin have processed the order item RMA request (depends on config)
	 *
	 * @param   int     $orderId     Order id
	 * @param   string  $itemUid     Order item code
	 * @param   array   $data        Order status data
	 * @param   bool    $byUserType  Whether to return processing by users in an array, including fully processed status
	 *
	 * @return  bool|array
	 *
	 * @since   2.4.0
	 */
	public function isProcessed($orderId, $itemUid, &$data = null, $byUserType = false)
	{
		$orderItem = $this->helper->order->getOrderItem($orderId, $itemUid);
		$context   = is_array($data) ? ArrayHelper::getValue($data, 'context', 'order.item.return') : 'order.item.return';

		$contextMapping = array(
			'order.item.return'       => 'returned',
			'order.item.exchange'     => 'exchanged',
			'order.item.cancellation' => 'cancelled',
		);

		if (!$orderItem->id)
		{
			return false;
		}

		$bySeller    = false;
		$byAdmin     = false;
		$sellerUid   = $orderItem->seller_uid;
		$rmaStatuses = array();

		/** @var  int  $approval  Setting for who can approve the return request */
		$approval = $this->helper->order->getOrderParam($orderId, 'rma_approval', 'admin_seller');

		// Get Users who approved/declined return request/exchange for the order item
		$statuses = $this->getStatuses($orderId, $itemUid, $context);

		foreach ($statuses as $status)
		{
			// Both seller and super admin should process the request/exchange request
			$userId = $status->created_by;

			if ($userId == $sellerUid)
			{
				$bySeller = true;
			}

			if ($this->helper->access->check('core.admin', null, 'com_sellacious', $userId))
			{
				$byAdmin = true;
			}

			$rmaStatuses[] = $status->approval_status;
		}

		$processed = $approval == 'admin_seller' ? ($bySeller && $byAdmin) : ($approval == 'admin' ? $byAdmin : $bySeller);
		$partial   = in_array(0, $rmaStatuses) && in_array(1, $rmaStatuses);

		// If one of admin or seller has cancelled the RMA request, then order item status should still be approved
		if ($processed && $partial && $data)
		{
			$type           = $contextMapping[$context];
			$approvedStatus = $this->helper->order->getStatusId($type, false, 'order.' . $orderItem->product_type);
			$data['status'] = $approvedStatus;
		}

		if ($byUserType)
		{
			if (empty($statuses))
			{
				return array();
			}

			return array('completed' => $processed, 'seller' => $bySeller, 'admin' => $byAdmin);
		}

		return $processed;
	}

	/**
	 * Get a list of valid RMA status types for orders.
	 *
	 * @param   bool  $assoc  Whether to return an associative array of key and label (true, default) or just the keys
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getRmaStatusTypes($assoc = true)
	{
		$types = array(
			'return_placed'       => 'COM_SELLACIOUS_STATUS_TYPE_RETURN_PLACED',
			'return_cancelled'    => 'COM_SELLACIOUS_STATUS_TYPE_RETURN_CANCELLED',
			'returned'            => 'COM_SELLACIOUS_STATUS_TYPE_RETURNED',
			'refund_placed'       => 'COM_SELLACIOUS_STATUS_TYPE_REFUND_PLACED',
			'refund_cancelled'    => 'COM_SELLACIOUS_STATUS_TYPE_REFUND_CANCELLED',
			'refunded'            => 'COM_SELLACIOUS_STATUS_TYPE_REFUNDED',
			'exchange_placed'     => 'COM_SELLACIOUS_STATUS_TYPE_EXCHANGE_PLACED',
			'exchange_cancelled'  => 'COM_SELLACIOUS_STATUS_TYPE_EXCHANGE_CANCELLED',
			'exchanged'           => 'COM_SELLACIOUS_STATUS_TYPE_EXCHANGED',
			'cancellation'        => 'COM_SELLACIOUS_STATUS_TYPE_CANCELLATION',
			'cancellation_placed' => 'COM_SELLACIOUS_STATUS_TYPE_CANCELLATION_PLACED',
			'cancelled'           => 'COM_SELLACIOUS_STATUS_TYPE_CANCELLED',
			'cancellation_denied' => 'COM_SELLACIOUS_STATUS_TYPE_CANCELLATION_DENIED',
		);

		return $assoc ? $types : array_keys($types);
	}
}
