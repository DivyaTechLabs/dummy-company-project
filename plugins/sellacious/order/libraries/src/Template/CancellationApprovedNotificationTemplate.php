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
use JText;
use Sellacious\Media\Attachment;
use stdClass;

/**
 * @package  Sellacious\Template
 *
 * @since    2.4.0
 */
class CancellationApprovedNotificationTemplate extends CancellationRequestNotificationTemplate
{
	/**
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $context = 'order.item.cancellation';

	/**
	 * @var   stdClass
	 *
	 * @since  2.4.0
	 */
	protected $rmaRequest;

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
		parent::__construct($event);

		if ($this->order)
		{
			$orderId = (int) $this->order->get('id');
			$itemUid = $this->order->get('item_uid');

			$this->rmaRequest = $this->helper->rmaRequest->getItem(array(
				'order_id' => $orderId,
				'item_uid' => $itemUid,
				'context'  => $this->context,
			));
		}
	}

	/**
	 * Attachments to be sent with email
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
		return array();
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
		return 'cancellation_approved';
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

		$orderId = $this->order->get('id');
		$itemUid = $this->order->get('item_uid');

		if ($itemUid && $this->rmaRequest && $this->rmaRequest->id)
		{
			$orderItem   = $this->helper->order->getOrderItem($orderId, $itemUid);
			$statuses    = $this->helper->rmaRequest->getStatuses($orderId, $itemUid, $this->context);
			$totalRefund = 0;

			foreach ($statuses as $status)
			{
				$totalRefund += $status->refunded_amount;
				$isSeller    = $status->created_by == $orderItem->seller_uid;
				$user        = JFactory::getUser($status->created_by);

				if ($isSeller)
				{
					// Seller response
					$object->cancellation_seller_response_user                  = $user->name;
					$object->cancellation_seller_response_approval_status       = $status->approval_status ? JText::_('COM_SELLACIOUS_EMAILTEMPLATE_ORDER_CANCELLATION_APPROVAL_STATUS_APPROVED') : JText::_('COM_SELLACIOUS_EMAILTEMPLATE_ORDER_CANCELLATION_APPROVAL_STATUS_DISAPPROVED');
					$object->cancellation_seller_response_total_approved_refund = $this->helper->currency->display($status->refunded_amount, $this->order->get('payment.currency'), null);
					$object->cancellation_seller_response_customer_notes        = $status->customer_notes;
					$object->cancellation_seller_response_internal_notes        = $status->notes;
					$object->cancellation_seller_response_created_date          = JHtml::_('date', $status->created, 'F d, Y h:i A T');
				}
				else
				{
					// Admin response
					$object->cancellation_admin_response_user                  = $user->name;
					$object->cancellation_admin_response_approval_status       = $status->approval_status ? JText::_('COM_SELLACIOUS_EMAILTEMPLATE_ORDER_CANCELLATION_APPROVAL_STATUS_APPROVED') : JText::_('COM_SELLACIOUS_EMAILTEMPLATE_ORDER_CANCELLATION_APPROVAL_STATUS_DISAPPROVED');
					$object->cancellation_admin_response_total_approved_refund = $this->helper->currency->display($status->refunded_amount, $this->order->get('payment.currency'), null);
					$object->cancellation_admin_response_customer_notes        = $status->customer_notes;
					$object->cancellation_admin_response_internal_notes        = $status->notes;
					$object->cancellation_admin_response_created_date          = JHtml::_('date', $status->created, 'F d, Y h:i A T');
				}
			}

			$object->total_refunded_amount = $this->helper->currency->display($totalRefund, $this->order->get('payment.currency'), null);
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
		$this->addVariable(new TemplateVariable('cancellation_admin_response_user', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_ADMIN_RESPONSE_USER'), ''));
		$this->addVariable(new TemplateVariable('cancellation_admin_response_approval_status', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_ADMIN_RESPONSE_APPROVAL_STATUS'), ''));
		$this->addVariable(new TemplateVariable('cancellation_admin_response_total_approved_refund', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_ADMIN_RESPONSE_TOTAL_APPROVED_REFUND'), ''));
		$this->addVariable(new TemplateVariable('cancellation_admin_response_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_ADMIN_RESPONSE_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cancellation_admin_response_internal_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_ADMIN_RESPONSE_INTERNAL_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cancellation_admin_response_created_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_ADMIN_RESPONSE_CREATED_DATE'), ''));
		$this->addVariable(new TemplateVariable('cancellation_seller_response_user', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_SELLER_RESPONSE_USER'), ''));
		$this->addVariable(new TemplateVariable('cancellation_seller_response_approval_status', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_SELLER_RESPONSE_APPROVAL_STATUS'), ''));
		$this->addVariable(new TemplateVariable('cancellation_seller_response_total_approved_refund', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_SELLER_RESPONSE_TOTAL_APPROVED_REFUND'), ''));
		$this->addVariable(new TemplateVariable('cancellation_seller_response_customer_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_SELLER_RESPONSE_CUSTOMER_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cancellation_seller_response_internal_notes', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_SELLER_RESPONSE_INTERNAL_NOTES'), ''));
		$this->addVariable(new TemplateVariable('cancellation_seller_response_created_date', JText::_('COM_SELLACIOUS_EMAILTEMPLATE_SHORTCODE_ORDER_CANCELLATION_SELLER_RESPONSE_CREATED_DATE'), ''));

		parent::loadVariables();
	}
}
