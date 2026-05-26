<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;

/**
 * Sellacious model to load payment status form and perform related actions
 *
 * @since   2.4.0
 */
class SellaciousModelPaymentStatusForm extends SellaciousModelAdmin
{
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
	public function getTable($name = 'Order', $prefix = 'SellaciousTable', $options = [])
	{
		return parent::getTable($name, $prefix, $options);
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   array  $data  The form data.
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function save($data)
	{
		$orderId       = ArrayHelper::getValue($data, 'id', 0);
		$orderStatusId = ArrayHelper::getValue($data, 'payment_status', 0);
		$paymentData   = ArrayHelper::getValue($data, 'payment', 0);
		$statusData    = ArrayHelper::getValue($data, $orderStatusId, []);
		$notes         = ArrayHelper::getValue($statusData, 'notes', '');

		// Capture user information
		$userIp = $this->app->input->server->getString('REMOTE_ADDR');
		$params = [
			'created_user_ip' => $userIp,
			'device_details'  => $_SERVER['HTTP_USER_AGENT']
		];

		$statusData['params'] = $params;

		// Copy notes to payment record as well
		$paymentData['notes']          = $notes;
		$paymentData['customer_notes'] = ArrayHelper::getValue($statusData, 'customer_notes', '');

		$status = $this->getTable('Status');
		$status->load($orderStatusId);

		$statusType  = $status->get('type');
		$orderStatus = $this->getOrderStatus($orderId);
		$sellerWise  = $orderStatus->get('seller_uid') > 0;

		try
		{
			// Save Payment record
			$this->savePayment($orderId, $paymentData, $statusType);

			if ($sellerWise)
			{
				$this->helper->order->setStatusForSellers('order', $statusType, $orderId, null, $notes, $statusData, true);
			}
			else
			{
				$this->helper->order->setStatusByType('order', $statusType, $orderId, '', true, null, $notes, 0, $statusData, true);
			}

			// Update payment record with new status
			$this->updatePaymentStatus($orderId, $statusType);

			$dispatcher = $this->helper->core->loadPlugins();
			$pyt        = $this->getPaymentRecord($orderId);
			$dispatcher->trigger('onAfterOrderPayment', ['com_sellacious.order', $pyt]);
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		return true;
	}

	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param   object  $record  A record object.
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
	 * @param   JForm   $form   A JForm object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  Exception if there is an error in the form event.
	 *
	 * @see     JFormField
	 *
	 * @since   2.4.0
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'sellacious')
	{
		/** @var JFormFieldRadio $statusField */
		$statusField  = $form->getField('payment_status');
		$nextStatuses = $this->getStatuses();

		foreach ($nextStatuses as $nextStatusType => $nextStatusId)
		{
			$this->addStatusOption($statusField, $nextStatusType, $nextStatusId);
			$this->setStatusFields($form, $data, $nextStatusType, $nextStatusId);
		}

		// If there are no next statuses to select, payment record will only be updated not created
		if (!$nextStatuses)
		{
			$form->setFieldAttribute('method_id', 'type', 'hidden', 'payment');
			$form->setFieldAttribute('payment_status', 'type', 'hidden');
			$form->removeField('method_name', 'payment');

			$this->setStatusFields($form, $data);
		}
		else
		{
			$this->processPaymentFields($form, $nextStatuses);
		}

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * @param   string  $context  The context identifier.
	 * @param   mixed   $data     The data to be processed. It gets altered directly.
	 * @param   string  $group    The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function preprocessData($context, &$data, $group = 'content')
	{
		if (is_object($data) && isset($data->id))
		{
			$cCurrency         = $this->helper->currency->current('code_3');
			$data->grand_total = $this->helper->currency->display($data->grand_total, $data->currency, $cCurrency);

			$payment      = $this->getPaymentRecord($data->id);
			$nextStatuses = $this->getStatuses();

			if (!isset($data->payment))
			{
				$data->payment = new stdClass;
			}

			if ($nextStatuses)
			{
				// Select approved as default status
				if (isset($nextStatuses['approved']))
				{
					$data->payment_status      = $nextStatuses['approved'];
					$data->payment_status_type = 'approved';
				}

				// If not available, select the 1st available status
				if (!isset($data->payment_status) && count($nextStatuses) > 0)
				{
					$nextStatus                = reset($nextStatuses);
					$data->payment_status      = $nextStatus;
					$data->payment_status_type = array_key_first($nextStatuses);
				}
			}
			else
			{
				// If there are no statuses to select, just set details from the current order status
				$oStatus                   = $this->getOrderStatus();
				$statusId                  = $oStatus->get('s_id', 0);
				$data->payment_status      = $statusId;
				$data->payment_status_type = $oStatus->get('s_type');

				$data->$statusId = (object) ['customer_notes' => $oStatus->get('customer_notes'), 'notes' => $oStatus->get('notes')];

				// Set Transaction details from payment record
				$data->payment->created   = $payment->created;
				$data->payment->method_id = $payment->method_id;

				$hasCoreTxn = is_numeric($payment->transaction_id) && $this->helper->transaction->loadObject(['id' => $payment->transaction_id]);

				// If its a Sellacious Transaction, then no need to set it on the form
				if (!$hasCoreTxn)
				{
					$data->payment->transaction_id = $payment->transaction_id;
				}
			}

			// Set the payment method that was attempted, as the default method
			if (!isset($data->payment->method_id))
			{
				$data->payment->method_id = (int) $payment->method_id;
			}
		}

		parent::preprocessData($context, $data, $group);
	}

	/**
	 * Set fields on the form for a status
	 *
	 * @param   JForm    $form        The Form object
	 * @param   mixed    $data        The data expected for the form
	 * @param   string   $statusType  Type of the status
	 * @param   integer  $statusId    Id of the status for which the fields are being loaded
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function setStatusFields(JForm $form, $data, $statusType = null, $statusId = null)
	{
		$registry = new Registry($data);
		$status   = $registry->get('payment_status');

		if (!$statusType || !$statusId)
		{
			$statusId   = $registry->get('payment_status');
			$statusType = $registry->get('payment_status_type');
		}

		// Set a field group for the status
		$element = new SimpleXMLElement('<fields name="' . $statusId . '"></fields>');
		$form->setField($element);

		// Load the status form
		$statusForm = $this->helper->order->getStatusForm($statusId);
		$fields     = $statusForm->getFieldset();

		foreach ($fields as $field)
		{
			// Show fields only if their respective status is selected
			$name = $field->getAttribute('name');

			$statusForm->setFieldAttribute($name, 'showon', '.payment_status:' . $statusId);
			$statusForm->setFieldAttribute($name, 'labelclass', 'status-' . $statusType);

			// No fields should be required for all statuses except the selected one (only for submitted form data)
			if (is_array($data) && $statusId != $status)
			{
				$statusForm->setFieldAttribute($name, 'required', 'false');
			}
		}

		$form->setField($statusForm->getXml(), $statusId);
	}

	/**
	 * Setup payment detail fields
	 *
	 * @param   JForm  $form      Form object
	 * @param   array  $statuses  List of available statuses
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function processPaymentFields($form, $statuses)
	{
		$shownOns = [
			'method_id'      => [],
			'method_name'    => [],
			'transaction_id' => [],
			'created'        => []
		];

		foreach ($statuses as $statusType => $statusId)
		{
			// Payment detail fields will not be shown for failed status
			if ($statusType == 'payment_failed')
			{
				continue;
			}

			$shownOns['method_id'][]      = '.payment_status:' . $statusId;
			$shownOns['method_name'][]    = '.payment_status:' . $statusId;
			$shownOns['transaction_id'][] = '.payment_status:' . $statusId;
			$shownOns['created'][]        = '.payment_status:' . $statusId;
		}

		foreach ($form->getGroup('payment') as $field)
		{
			$fieldName = $field->getAttribute('name');

			if (isset($shownOns[$fieldName]) && $shownOns[$fieldName])
			{
				$showOn = implode('[OR]', $shownOns[$fieldName]);

				// Other payment method field
				if ($fieldName == 'method_name')
				{
					$showOn .= '[AND]method_id:0';
				}

				$form->setFieldAttribute($fieldName, 'showon', $showOn, 'payment');
			}
		}
	}

	/**
	 * Add option to payment status field
	 *
	 * @param   JFormFieldRadio  $statusField  Status field object
	 * @param   string           $statusType   Type of payment/order status
	 * @param   int              $statusId     Id of the status
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function addStatusOption($statusField, $statusType, $statusId)
	{
		switch ($statusType)
		{
			case 'paid':
				$class = 'btn-warning btn-payment-status btn-paid';
				break;
			case 'approved':
				$class = 'btn-success btn-payment-status btn-approved';
				break;
			case 'payment_failed':
				$class = 'btn-danger btn-payment-status btn-failed';
				break;
			default:
				$class = 'btn-default btn-payment-status';
				break;
		}

		$optionLabel = JText::_('COM_SELLACIOUS_PAYMENTSTATUSFORM_FIELD_PAYMENT_STATUS_OPTION_' . strtoupper($statusType));
		$statusField->addOption($optionLabel, ['value' => $statusId, 'class' => $class]);
	}

	/**
	 * Save payment record for the order
	 *
	 * @param   int     $orderId     Order id
	 * @param   array   $data        Payment data object, which can be manipulated as required
	 * @param   string  $statusType  Type of order status
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function savePayment($orderId, $data, $statusType)
	{
		if ($statusType == 'approved' || $statusType == 'paid')
		{
			$orderStatus = $this->getOrderStatus($orderId);
			$noChange    = $orderStatus->get('s_type') == $statusType;

			// If payment was already approved, then only update last payment record and exit early
			if ($noChange)
			{
				$pytTable = $this->helper->payment->getTable();
				$payment  = $this->getPaymentRecord($orderId);
				$payment  = (object) array_merge((array) $payment, $data);

				unset($payment->created);

				return $this->_db->updateObject($pytTable->getTableName(), $payment, array('id'));
			}

			// If no transaction id is given, then payment will not be accepted from the selected method but instead from custom method
			$txnId = ArrayHelper::getValue($data, 'transaction_id');

			if (!$txnId)
			{
				$data['method_id']   = null;
				$data['method_name'] = '';
			}
		}
		else
		{
			// For statuses any other than approved, method
			$lastPayment       = $this->getPaymentRecord($orderId);
			$data['method_id'] = $lastPayment->method_id;
		}

		// Let's avoid empty date
		if (!$data['created'])
		{
			unset($data['created']);
		}

		// Create new payment record
		$paymentId = $this->createPayment($orderId, $data);

		return $paymentId > 0;
	}

	/**
	 * Update status of the current payment record of the order
	 *
	 * @param   integer  $orderId     Order Id
	 * @param   string   $statusType  Type of order status
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	protected function updatePaymentStatus($orderId, $statusType)
	{
		$pyt       = $this->getPaymentRecord($orderId);
		$pytStatus = $this->getPaymentStatusByType($statusType);

		// If payment is already set to the intended state, then we exit
		if (!$pyt || $pyt->state == $pytStatus)
		{
			return true;
		}

		$pytTable = $this->helper->payment->getTable();

		$obj        = new stdClass;
		$obj->id    = $pyt->id;
		$obj->state = $pytStatus;

		return $this->_db->updateObject($pytTable->getTableName(), $obj, ['id']);
	}

	/**
	 * Create new payment record for the order
	 *
	 * @param   int    $orderId  Order id
	 * @param   array  $data     Payment data object, which can be manipulated as required
	 *
	 * @return  integer  Id of the new payment record
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function createPayment($orderId, $data)
	{
		$order    = $this->getItem($orderId);
		$pytTable = $this->helper->payment->getTable();
		$methodId = ArrayHelper::getValue($data, 'method_id');

		if (is_null($methodId))
		{
			$methodId = (int) $this->helper->paymentMethod->loadResult(['list.select' => 'a.id', 'handler' => 'custom']);
		}

		$obj            = (object) $data;
		$obj->method_id = $methodId;

		if ($methodId > 0)
		{
			$pytId   = $this->helper->payment->create('order', $orderId, $methodId, $order->get('grand_total'), $order->get('currency'), null, true);
			$obj->id = $pytId;
		}
		else
		{
			// If "Other" payment method was selected or custom method doesn't exist, then create from empty method
			$pytId = $this->helper->payment->createEmpty('order', $orderId, true);

			// Update payment details as well
			$obj->id           = $pytId;
			$obj->currency     = $order->get('currency');
			$obj->order_amount = $order->get('grand_total');

			$cCurrency = $this->helper->currency->loadObject(['code_3' => $obj->currency]);
			$precision = $cCurrency ? $cCurrency->decimal_places : $this->helper->currency->getGlobal('decimal_places');

			$obj->amount_payable = round($obj->order_amount, $precision);
		}

		$this->_db->updateObject($pytTable->getTableName(), $obj, array('id'));

		return $pytId;
	}

	/**
	 * Get available statuses for the current order
	 *
	 * @return  int[]   List of status ids with status types as keys
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getStatuses()
	{
		static $statuses = [];

		if (!$statuses)
		{
			// We're using this hardcoded mapping of possible next statuses for current order status
			// As opposed to using next statuses set for any status in DB
			$orderStatusMapping = $this->getStatusMapping();

			$oStatus    = $this->getOrderStatus();
			$statusType = $oStatus->get('s_type');

			if (!isset($orderStatusMapping[$statusType]))
			{
				return $statuses;
			}

			$nextStatusTypes = $orderStatusMapping[$statusType];
			$orderBy         = 'FIELD(a.type,' . implode(',', $this->_db->q($nextStatusTypes)) . ')';
			$statuses        = $this->helper->order->getStatusIds($nextStatusTypes, null, 'order', true, $orderBy);
		}

		return $statuses;
	}

	/**
	 * Get current status of the order, but only if its one of the specific status types
	 *
	 * @param   integer  $orderId  Order id (optional)
	 *
	 * @return  Registry
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getOrderStatus($orderId = null)
	{
		static $status;

		$orderId = (int) $orderId;

		if (!isset($status[$orderId]))
		{
			if (!$orderId)
			{
				$orderId = (int) $this->state->get('paymentstatusform.id');
			}

			$allowedTypes = $this->getStatusMapping(true);
			$statusIds    = $this->helper->order->getStatusIds($allowedTypes, null);
			$log          = $this->helper->order->getStatusLog($orderId, null, null, $statusIds);

			$latest           = reset($log);
			$status[$orderId] = new Registry($latest);
		}

		return $status[$orderId];
	}

	/**
	 * Get latest payment record for the order
	 *
	 * @param   int  $orderId  Order Id
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function getPaymentRecord($orderId)
	{
		$keys = ['context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.created DESC'];

		return $this->helper->payment->loadObject($keys);
	}

	/**
	 * Get status to set for the payment record, from order status type
	 *
	 * @param   string  $type  Order/Payment status type
	 *
	 * @return  integer
	 *
	 * @since   2.4.0
	 */
	protected function getPaymentStatusByType($type)
	{
		$mapping = [
			'paid'           => SellaciousPluginPayment::STATUS_APPROVAL_HOLD,
			'approved'       => SellaciousPluginPayment::STATUS_APPROVED,
			'payment_failed' => SellaciousPluginPayment::STATUS_DECLINED,
		];

		return isset($mapping[$type]) ? $mapping[$type] : SellaciousPluginPayment::STATUS_PENDING;
	}

	/**
	 * Get (hardcoded) possible next statuses for a specific set of status types
	 *
	 * @param   bool  $typesOnly  Whether to only return the set of status types
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getStatusMapping($typesOnly = false)
	{
		$orderStatusMapping = [
			'order_placed'   => ['paid', 'approved', 'payment_failed'],
			'paid'           => ['approved', 'payment_failed'],
			'approved'       => [],
			'payment_failed' => ['paid', 'approved']
		];

		return $typesOnly ? array_keys($orderStatusMapping) : $orderStatusMapping;
	}
}
