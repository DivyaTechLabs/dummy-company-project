<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Template;

// no access
defined('_JEXEC') or die;

use Exception;
use JFactory;
use JHtml;
use Joomla\Event\AbstractEvent;
use Joomla\Registry\Registry;
use JText;
use Sellacious\Media\Attachment;
use Sellacious\Media\File\MediaFileHelper;
use stdClass;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class CancellationRefundedNotificationTemplate extends CancellationApprovedNotificationTemplate
{
	/**
	 * @var   float
	 *
	 * @since   2.4.0
	 */
	protected $total_refunded_amount = 0.00;

	/**
	 * Constructor
	 *
	 * @param   AbstractEvent  $event
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct(AbstractEvent $event)
	{
		$this->context               = $event->getArgument('rma_context') ?: $this->context;
		$this->total_refunded_amount = $event->getArgument('total_refunded_amount');

		parent::__construct($event);
	}

	/**
	 * Method to get the name of this template object. Must be unique for each context
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	public function getName()
	{
		return 'cancellation_refunded';
	}

	/**
	 * Add attachments
	 *
	 * @param   string  $type  The recipient type so that we have the flexibility to
	 *                         support different attachment for different recipient type on same event
	 *
	 * @return  Attachment[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getAttachments($type = null)
	{
		$attachments = array();

		if ($this->rmaRequest && $this->rmaRequest->id)
		{
			$file = MediaFileHelper::getFile('rma_request', $this->rmaRequest->id, 'manual_refund');

			if ($file)
			{
				$attachments[] = new Attachment($file->getPath(), $file->getName());
			}
		}

		return $attachments;
	}

	/**
	 * Build an SQL query to load the list data
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function loadObject()
	{
		$object = parent::loadObject();

		$db        = JFactory::getDbo();
		$nullDate  = $db->getNullDate();
		$orderId   = $this->order->get('id');
		$sellerUid = $this->seller ? $this->seller->seller_uid : null;
		$itemUid   = $this->order->get('item_uid');

		if ($itemUid && $this->rmaRequest && $this->rmaRequest->id)
		{
			$payment    = $this->order->get('payment');
			$autoRefund = $this->helper->paymentMethod->isAutoRefundSupported($payment->handler);
			$pytOwner   = $payment->beneficiary_id;
			$adminPyt   = $pytOwner == 0;
			$statuses   = $this->helper->rmaRequest->getStatuses($orderId, $itemUid, $this->context);
			$return     = null;

			$response = new Registry($this->rmaRequest->refund_source_response);
			$refTxnId = $response->get('refund_transaction_id');

			foreach ($statuses as $status)
			{
				if (!$status->approval_status)
				{
					continue;
				}

				// If seller owned payment is used, then get that status record
				// Otherwise, get the status record approved by admin
				if ((!$adminPyt && $status->created_by == $pytOwner) || ($adminPyt && $status->created_by != $sellerUid))
				{
					$return = $status;
				}
			}

			if ($return)
			{
				if ($autoRefund)
				{
					$object->cancellation_refund_type = $payment->method_name;
				}
				else
				{
					$object->cancellation_refund_type = $this->rmaRequest->manual_payment ? JText::_('COM_SELLACIOUS_EMAILTEMPLATE_ORDER_REFUND_TYPE_MANUAL') : JText::_('COM_SELLACIOUS_EMAILTEMPLATE_ORDER_REFUND_TYPE_EWALLET');

					if (!$this->rmaRequest->manual_payment)
					{
						$balance                          = $this->helper->transaction->getBalance($this->order->get('customer_uid'), $this->order->get('payment.currency'));
						$object->cancellation_refund_type .= ' ' . JText::sprintf('COM_SELLACIOUS_EMAILTEMPLATE_ORDER_REFUND_TYPE_EWALLET_BALANCE', $this->helper->currency->display($balance->amount, $this->order->get('payment.currency'), null));
					}
				}

				$object->cancellation_refund_customer_notes   = $return->customer_notes;
				$object->cancellation_refund_payment_mode     = $this->rmaRequest->payment_mode;
				$object->cancellation_refund_payment_comments = $this->rmaRequest->payment_comments;
				$object->cancellation_refund_payment_date     = $this->rmaRequest->payment_date != $nullDate ? JHtml::_('date', $this->rmaRequest->payment_date, 'F d, Y h:i A T') : '';
				$object->cancellation_refund_approval_date    = JHtml::_('date', $this->rmaRequest->modified, 'F d, Y h:i A T');
			}

			$object->total_refunded_amount = $this->helper->currency->display($this->total_refunded_amount, $this->order->get('payment.currency'), null);

			$object->cancellation_refund_transaction_id = $refTxnId;
		}

		return $object;
	}

	/**
	 * Set default variables and sample
	 *
	 * @since   2.4.0
	 */
	protected function loadVariables()
	{
		$this->addVariable(new TemplateVariable('total_refunded_amount', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_TOTAL_REFUNDED_AMOUNT'), ''));
		$this->addVariable(new TemplateVariable('cancellation_refund_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_REFUND_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cancellation_refund_type', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_REFUND_TYPE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_refund_payment_mode', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_REFUND_PAYMENT_MODE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_refund_payment_comments', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_REFUND_PAYMENT_COMMENTS'), ''));
		$this->addVariable(new TemplateVariable('cancellation_refund_payment_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_REFUND_PAYMENT_DATE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_refund_approval_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_REFUND_APPROVAL_DATE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_refund_transaction_id', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_REFUND_TRANSACTION_ID'), ''));

		parent::loadVariables();
	}
}
