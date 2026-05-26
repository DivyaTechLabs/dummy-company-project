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
use Joomla\Utilities\ArrayHelper;
use Sellacious\Media\Upload\UploaderForm;
use Sellacious\Order\Transaction\CancellationTransactionBatch;
use Sellacious\Order\Transaction\ReturnTransactionsBatch;

defined('_JEXEC') or die;

/**
 * Sellacious model.
 *
 * @since   2.4.0
 */
class SellaciousModelRmarequest extends SellaciousModelAdmin
{
	/**
	 * Method to test whether a record can be deleted.
	 *
	 * @param object $record A record object.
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
	 * Returns a reference to the a Table object, always creating it.
	 *
	 * @param   string  $type    Table name
	 * @param   string  $prefix  A prefix for the table class name. Optional.
	 * @param   array   $config  Configuration array for table. Optional.
	 *
	 * @return  JTable
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getTable($type = 'RmaRequest', $prefix = 'SellaciousTable', $config = array())
	{
		return parent::getTable($type, $prefix, $config);
	}

	/**
	 * Method to preprocess the form.
	 *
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
		$form->loadFile('rmarequest/manual_refund');

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Method to return a single record. Joomla model does not use caching, we use.
	 *
	 * @param   int  $pk  (optional) The record id of desired item.
	 *
	 * @return  JObject
	 *
	 * @since   2.4.0
	 */
	public function getItem($pk = null)
	{
		$item = parent::getItem($pk);

		if ($item)
		{
			$context = $item->get('context');
			$orderId = $item->get('order_id');
			$itemUid = $item->get('item_uid');

			$formValues = $this->helper->rmaRequest->getFormValues($item);
			$item->set('form_values', $formValues);

			// Request statuses
			$statuses = $this->helper->rmaRequest->getStatuses($orderId, $itemUid, $context);
			$item->set('statuses', $statuses);

			$o_currency = $this->helper->order->loadResult(array('list.select' => 'a.currency', 'id' => $orderId));
			$item->set('order_currency', $o_currency);

			$orderItem = $this->helper->order->getOrderItem($orderId, $itemUid);
			$item->set('order_item', $orderItem);

			// If manual refund is supported
			$isRefundManual = $this->isManualRefundAllowed($orderId);
			$item->set('manual_refund_supported', $isRefundManual);

			$oNumber = $this->helper->order->loadResult(array('list.select' => 'a.order_number', 'id' => $orderId));
			$item->set('order_number', $oNumber);

			$orderItem = $this->helper->order->getOrderItem($orderId, $itemUid);
			$item->set('product_title', $orderItem->product_title);

			$status = $this->helper->order->getStatus($orderId, $itemUid);
			$item->set('oi_status', isset($status->s_title) ? $status->s_title : 'NA');
		}

		return $item;
	}

	/**
	 * Method to save refund payment details manually.
	 *
	 * @param   array  $data  The form data.
	 *
	 * @return  boolean  True on success.
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function save($data)
	{
		$dispatcher = $this->helper->core->loadPlugins();

		/** @var SellaciousTableShopRule $table */
		$table = $this->getTable();
		$pk    = (!empty($data['id'])) ? $data['id'] : (int)$this->getState($this->getName() . '.id');
		$isNew = true;

		// Include the plugins for the on save events.
		JPluginHelper::importPlugin('sellacious');

		// Load the row if saving an existing category.
		if ($pk > 0)
		{
			$table->load($pk);

			$isNew = false;
		}

		$orderId = $table->get('order_id');
		$itemUid = $table->get('item_uid');

		// New records not allowed
		if ($isNew || !$this->isManualRefundAllowed($orderId))
		{
			return false;
		}

		// Bind the data.
		$table->bind($data);

		// Check the data.
		$table->check();

		// Store the data.
		$table->store();

		// Save attachment in case of manual refund
		try
		{
			$form     = new UploaderForm;
			$_options = ArrayHelper::getValue($data, 'payment_attachments', array(), 'array');

			$form->setControl('jform.payment_attachments')
				->setTableName('rma_request')
				->setContext('manual_refund')
				->setRecordId($table->get('id'))
				->setExtensions(array('jpg', 'png', 'jpeg', 'gif', 'pdf'))
				->setOptions($_options);

			$form->upload();
		}
		catch (Exception $e)
		{
			throw new Exception($e->getMessage());
		}

		// Create manual payment transactions
		try
		{
			$rmaContext = $table->get('context');

			if ($rmaContext == 'order.item.cancellation')
			{
				$otBatch = new CancellationTransactionBatch($orderId, $itemUid);
			}
			else
			{
				$otBatch = new ReturnTransactionsBatch($orderId, $itemUid);
			}

			$otBatch->setManualTransactions();

			$done   = $otBatch->executeBatch();
			$refund = $otBatch->getTotalItemRefund();

			// Update rma request with refund status
			if ($done)
			{
				$isManual = $data['manual_payment'] == 1;

				$table->set('refunded_to_source', $isManual ? JText::sprintf('COM_SELLACIOUS_RMAREQUEST_REFUNDED_TO_SOURCE_MANUAL') : JText::_('COM_SELLACIOUS_RMAREQUEST_REFUNDED_TO_SOURCE_EWALLET'));
				$table->set('refund_to_source_status', SellaciousHelperRmarequest::REFUND_PROCESSED);
				$table->check();
				$table->store();
			}
		}
		catch (Exception $e)
		{
			$this->setError($e->getMessage());
			return false;
		}

		// Trigger the event for processing refund payment.
		$dispatcher->trigger('onOrderItemRefund', array('com_sellacious.order', $orderId, $itemUid, $refund));

		// For cancellation, check if refund payment is complete, then release locked transactions for the order item
		$refund_to_source_status = $table->get('refund_to_source_status');
		$contexts                = array('order.item.return', 'order.item.cancellation');

		if (in_array($rmaContext, $contexts) && $refund_to_source_status == SellaciousHelperRmarequest::REFUND_PROCESSED)
		{
			$orderItem = $this->helper->order->getOrderItem($orderId, $itemUid);

			$this->helper->order->releaseLockedTransactions($orderId, $orderItem, $rmaContext);

			// Trigger the event for successful refund payment.
			$dispatcher->trigger('onOrderItemRefundSuccess', array($rmaContext, $orderId, $itemUid, $refund));
		}

		$this->setState($this->getName() . '.id', $table->get('id'));

		return true;
	}

	/**
	 * Check whether manual payment is allowed for the order
	 *
	 * @param   $orderId
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function isManualRefundAllowed($orderId)
	{
		$userId   = JFactory::getUser()->id;
		$keys     = array('context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.created DESC');
		$pyt      = $this->helper->payment->loadObject($keys);
		$pytOwner = (int) $pyt->beneficiary_id;
		$isAdmin  = $this->helper->access->check('core.admin');
		$isOwner  = ($pytOwner > 0 && $pytOwner == $userId) || ($pytOwner == 0 && $isAdmin);

		return $pyt->handler && $isOwner && !$this->helper->paymentMethod->isAutoRefundSupported($pyt->handler);
	}
}
