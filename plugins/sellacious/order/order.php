<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\Event\Event;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Cart;
use Sellacious\Communication\CommunicationHelper;
use Sellacious\Communication\Exception\InvalidTemplateException;
use Sellacious\Config\ConfigHelper;
use Sellacious\Template\CancellationApprovedNotificationTemplate;
use Sellacious\Template\CancellationRefundedNotificationTemplate;
use Sellacious\Template\CancellationRequestNotificationTemplate;
use Sellacious\Template\ExchangeApprovedNotificationTemplate;
use Sellacious\Template\ExchangeRequestNotificationTemplate;
use Sellacious\Template\OrderNotificationTemplate;
use Sellacious\Template\OrderPaymentCancelledNotificationTemplate;
use Sellacious\Template\OrderPaymentFailureNotificationTemplate;
use Sellacious\Template\OrderPaymentSuccessNotificationTemplate;
use Sellacious\Template\OrderShippedNotificationTemplate;
use Sellacious\Template\OrderStatusNotificationTemplate;
use Sellacious\Template\ReturnRefundedNotificationTemplate;
use Sellacious\Template\ReturnApprovedNotificationTemplate;
use Sellacious\Template\ReturnRequestNotificationTemplate;
use Sellacious\Template\TemplateFactory;

/**
 * Class plgSellaciousOrder
 *
 * @since   1.0.0
 */
class plgSellaciousOrder extends JPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 * @since  3.1
	 */
	protected $autoloadLanguage = true;

	/**
	 * Register library for template classes
	 *
	 * @since   2.4.0
	 */
	public function onAfterInitialise()
	{
		JLoader::registerNamespace('Sellacious', __DIR__ . '/libraries/src', false, false, 'psr4');
	}

	/**
	 * Trigger called when loading handlers
	 *
	 * @param   string   $context  The calling context.
	 *
	 * @since   2.4.0
	 */
	public function onLoadHandlers($context)
	{
		if ($context == 'com_sellacious.template')
		{
			// Register Template classes
			TemplateFactory::register('com_sellacious.order.notification.shipped', OrderShippedNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.order_shipped', OrderShippedNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.return_approved', ReturnApprovedNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.returned', ReturnApprovedNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.return_refunded', ReturnRefundedNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.return_placed', ReturnRequestNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.return_requested', ReturnRequestNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.exchange_approved', ExchangeApprovedNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.exchange_requested', ExchangeRequestNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.exchange_placed', ExchangeRequestNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.cancellation_requested', CancellationRequestNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.cancellation_placed', CancellationRequestNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.cancellation_approved', CancellationApprovedNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.cancelled', CancellationApprovedNotificationTemplate::class);
			TemplateFactory::register('com_sellacious.order.notification.cancellation_refunded', CancellationRefundedNotificationTemplate::class);
		}
	}

	/**
	 * Adds order email template fields to the sellacious form for creating email templates
	 *
	 * @param   JForm  $form  The form to be altered.
	 * @param   array  $data  The associated data for the form.
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function onContentPrepareForm($form, $data)
	{
		if (!$form instanceof JForm)
		{
			$this->_subject->setError('JERROR_NOT_A_FORM');

			return false;
		}

		if ($form->getName() != 'com_sellacious.emailtemplate')
		{
			return true;
		}

		$contexts = array();

		$this->onFetchEmailContext('com_sellacious.emailtemplate', $contexts);

		if (!empty($contexts))
		{
			$array   = is_object($data) ? ArrayHelper::fromObject($data) : (array) $data;
			$context = $array['context'];

			if (array_key_exists($context, $contexts))
			{
				list($cKey) = explode('.', $context);

				try
				{
					$class = TemplateFactory::getTemplateClass('com_sellacious.order.notification.' . $cKey);
				}
				catch (InvalidTemplateException $e)
				{
					$class = OrderNotificationTemplate::class;
				}

				$form->loadFile(__DIR__ . '/forms/order.xml', false);
				$form->setFieldAttribute('short_codes', 'template_class', $class);

				$config            = ConfigHelper::getInstance('com_sellacious');
				$orderStatusChange = $config->get('order_status_change', '0');

				if ($orderStatusChange)
				{
					$form->setFieldAttribute('log_status_types', 'context', 'order', 'params');
				}

				$attachmentContexts = array('order_payment_success.self', 'order_payment_success.seller', 'order_payment_success.admin', 'order_shipped.self');

				if (!in_array($array['context'], $attachmentContexts))
				{
					$form->removeField('send_attachment');
				}
			}
		}

		return true;
	}

	/**
	 * Fetch the available context of email template
	 *
	 * @param   string    $context   The calling context
	 * @param   string[]  $contexts  The list of email context the should be populated
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 */
	public function onFetchEmailContext($context, array &$contexts = array())
	{
		if ($context == 'com_sellacious.emailtemplate')
		{
			$contexts['order_initiated.self']           = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_INITIATED_USER');
			$contexts['order_initiated.seller']         = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_INITIATED_SELLER');
			$contexts['order_initiated.admin']          = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_INITIATED_ADMIN');
			$contexts['order_payment_success.self']     = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_PAYMENT_SUCCESS_USER');
			$contexts['order_payment_success.seller']   = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_PAYMENT_SUCCESS_SELLER');
			$contexts['order_payment_success.admin']    = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_PAYMENT_SUCCESS_ADMIN');
			$contexts['order_payment_failure.self']     = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_PAYMENT_FAILURE_USER');
			$contexts['order_payment_failure.admin']    = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_PAYMENT_FAILURE_ADMIN');
			$contexts['order_payment_cancelled.self']   = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_PAYMENT_CANCELLED_USER');
			$contexts['order_payment_cancelled.seller'] = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_PAYMENT_CANCELLED_SELLER');
			$contexts['order_payment_cancelled.admin']  = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_PAYMENT_CANCELLED_ADMIN');
			$contexts['order_status.self']              = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_STATUS_USER');
			$contexts['order_status.seller']            = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_STATUS_SELLER');
			$contexts['order_status.admin']             = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_STATUS_ADMIN');
			$contexts['order_shipped.self']             = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_SHIPPED_USER');
			$contexts['order_shipped.seller']           = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_SHIPPED_SELLER');
			$contexts['order_shipped.admin']            = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_ORDER_SHIPPED_ADMIN');
			$contexts['return_requested.self']          = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_RETURN_REQUESTED_USER');
			$contexts['return_requested.seller']        = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_RETURN_REQUESTED_SELLER');
			$contexts['return_requested.admin']         = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_RETURN_REQUESTED_ADMIN');
			$contexts['return_approved.self']           = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_RETURN_APPROVED_USER');
			$contexts['return_refunded.self']           = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_RETURN_REFUNDED_USER');
			$contexts['exchange_requested.self']        = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_EXCHANGE_REQUESTED_USER');
			$contexts['exchange_requested.seller']      = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_EXCHANGE_REQUESTED_SELLER');
			$contexts['exchange_requested.admin']       = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_EXCHANGE_REQUESTED_ADMIN');
			$contexts['exchange_approved.self']         = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_EXCHANGE_APPROVED_USER');
			$contexts['exchange_approved.seller']       = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_EXCHANGE_APPROVED_SELLER');
			$contexts['exchange_approved.admin']        = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_EXCHANGE_APPROVED_ADMIN');
			$contexts['cancellation_requested.self']    = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_CANCELLATION_REQUESTED_USER');
			$contexts['cancellation_requested.seller']  = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_CANCELLATION_REQUESTED_SELLER');
			$contexts['cancellation_requested.admin']   = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_CANCELLATION_REQUESTED_ADMIN');
			$contexts['cancellation_approved.self']     = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_CANCELLATION_APPROVED_USER');
			$contexts['cancellation_refunded.self']     = JText::_('PLG_SELLACIOUS_EMAILTEMPLATE_CONTEXT_CANCELLATION_REFUNDED_USER');
		}
	}

	/**
	 * This method sends a registration email when a order payment finishes on both failure or success.
	 *
	 * @param   string  $context  The calling context
	 * @param   object  $payment  Holds the payment object from the payments table for the target order
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function onAfterOrderPayment($context, $payment)
	{
		jimport('sellacious.loader');

		if ($context == 'com_sellacious.order' && class_exists('SellaciousHelper'))
		{
			if ($payment->context === 'order' && !empty($payment->order_id))
			{
				$helper = SellaciousHelper::getInstance();
				$order  = $this->getOrder($payment->order_id);

				$event = new Event('onAfterOrderPayment');
				$event->setArgument('order', $order);
				$event->setArgument('test_mode', (bool) $order->get('test_mode', false));

				$sellers       = $helper->order->getSellers($payment->order_id);
				$paymentStatus = (int) $order->get('payment.state');

				if ($paymentStatus >= SellaciousPluginPayment::STATUS_APPROVAL_HOLD)
				{
					// Payment success
					CommunicationHelper::eventNotification($event, OrderPaymentSuccessNotificationTemplate::class, array('self', 'admin'));

					foreach ($sellers as $seller)
					{
						$event->setArgument('seller', $seller);
						CommunicationHelper::eventNotification($event, OrderPaymentSuccessNotificationTemplate::class, array('seller'));
					}
				}
				elseif ($paymentStatus === SellaciousPluginPayment::STATUS_ABORTED)
				{
					// Payment aborted / cancelled
					CommunicationHelper::eventNotification($event, OrderPaymentCancelledNotificationTemplate::class, array('self', 'admin'));

					foreach ($sellers as $seller)
					{
						$event->setArgument('seller', $seller);
						CommunicationHelper::eventNotification($event, OrderPaymentCancelledNotificationTemplate::class, array('seller'));
					}
				}
				else
				{
					// Payment failure
					CommunicationHelper::eventNotification($event, OrderPaymentFailureNotificationTemplate::class, array('self', 'admin'));
				}
			}
		}
	}

	/**
	 * This method sends a registration email when a order payment finishes on both failure or success.
	 *
	 * @param   string           $context     The calling context
	 * @param   int              $order_id    The concerned order id
	 * @param   string|string[]  $item_uid    The concerned order item code
	 * @param   int              $seller_uid  The concerned seller
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.0.0
	 */
	public function onAfterOrderChange($context, $order_id, $item_uid = null, $seller_uid = null)
	{
		jimport('sellacious.loader');

		if ($context == 'com_sellacious.order' && class_exists('SellaciousHelper') && $order_id)
		{
			$helper     = SellaciousHelper::getInstance();
			$order      = $this->getOrder($order_id, $item_uid);
			$sellers    = $helper->order->getSellers($order_id, $item_uid);
			$statusType = $item_uid ? $order->get('item_status_new_type') : $order->get('status_new_type');

			if ($statusType == 'exchanged')
			{
				// Send exchange approved notifications
				$childOrderId = $helper->order->loadResult(array('list.select' => 'a.id', 'parent_id' => $order_id));

				if ($childOrderId > 0)
				{
					$childOrder = $this->getOrder($childOrderId, $item_uid);
					$childOrder->set('parent_order', $order);

					$class = ExchangeApprovedNotificationTemplate::class;
					$event = new Event('onAfterOrderChange');
					$event->setArgument('order', $childOrder);
					$event->setArgument('test_mode', (bool) $childOrder->get('test_mode', false));

					CommunicationHelper::eventNotification($event, $class, array('self', 'admin'));

					foreach ($sellers as $seller)
					{
						$event->setArgument('seller', $seller);
						CommunicationHelper::eventNotification($event, $class, array('seller'));
					}
				}

				return;
			}

			// If order item uid not passed, then send notification for each item
			if (!$item_uid)
			{
				$orderItems = $helper->order->getOrderItems($order_id, 'a.item_uid', array(), 'item_uid');
				$itemUids   = array_keys($orderItems);
			}
			else
			{
				$itemUids = !is_array($item_uid) ? array($item_uid) : $item_uid;
			}

			try
			{
				// If template class is found
				$class = TemplateFactory::getTemplateClass('com_sellacious.order.notification.' . $statusType);

				if ($statusType != 'shipped')
				{
					foreach ($itemUids as $itemUid)
					{
						$sellers = $helper->order->getSellers($order_id, $itemUid);
						$order->set('item_uid', $itemUid);

						$event = new Event('onAfterOrderChange');
						$event->setArgument('order', $order);
						$event->setArgument('test_mode', (bool) $order->get('test_mode', false));

						if (in_array($statusType, array('returned', 'cancelled')))
						{
							CommunicationHelper::eventNotification($event, $class, array('self'));
						}
						else
						{
							CommunicationHelper::eventNotification($event, $class, array('self', 'admin'));

							foreach ($sellers as $seller)
							{
								$event->setArgument('seller', $seller);
								CommunicationHelper::eventNotification($event, $class, array('seller'));
							}
						}
					}

					return;
				}
			}
			catch (InvalidTemplateException $e)
			{
				// If not found, then send notification from default order template
				$class = OrderStatusNotificationTemplate::class;
			}

			$filters = array(
				'list.select' => 'a.seller_uid, a.seller_name, a.seller_company, a.seller_email',
				'list.from'   => '#__sellacious_order_items',
				'order_id'    => $order_id,
				'list.group'  => 'a.seller_uid'
			);

			if (count($itemUids) > 0)
			{
				$filters['list.where'][] = 'a.item_uid IN ("' . implode('","', $itemUids) .  '")';
			}

			if (!is_null($seller_uid))
			{
				$filters['list.where'][] = 'a.seller_uid = ' . $seller_uid;
			}

			$filters['list.where'] = implode(' AND ' , $filters['list.where']);

			$sellers = $helper->order->loadObjectList($filters);
			$order->set('item_uid', $itemUids);

			$event = new Event('onAfterOrderChange');
			$event->setArgument('order', $order);
			$event->setArgument('test_mode', (bool) $order->get('test_mode', false));

			if (!is_null($seller_uid))
			{
				$event->setArgument('seller', $sellers[0]);
				CommunicationHelper::eventNotification($event, $class, array('self', 'admin', 'seller'));
			}
			else
			{
				CommunicationHelper::eventNotification($event, $class, array('self', 'admin'));

				foreach ($sellers as $seller)
				{
					$event->setArgument('seller', $seller);
					CommunicationHelper::eventNotification($event, $class, array('seller'));
				}
			}
		}
	}

	/**
	 * This method sends a registration email when a order placed.
	 *
	 * @param   string  $context
	 * @param   object  $order
	 * @param   array   $products
	 * @param   Cart    $cart
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 */
	public function onAfterPlaceOrder($context, $order, $products, $cart)
	{
		jimport('sellacious.loader');

		if ($context == 'com_sellacious.cart' && class_exists('SellaciousHelper'))
		{
			$helper    = SellaciousHelper::getInstance();
			$orderData = $this->getOrder($order->id);

			$event = new Event('onAfterPlaceOrder');
			$event->setArgument('order', $orderData);
			$event->setArgument('test_mode', (bool) $orderData->get('test_mode', false));

			$sellers = $helper->order->getSellers($order->id);

			CommunicationHelper::eventNotification($event, OrderNotificationTemplate::class, array('self', 'admin'));

			foreach ($sellers as $seller)
			{
				$event->setArgument('seller', $seller);
				CommunicationHelper::eventNotification($event, OrderNotificationTemplate::class, array('seller'));
			}
		}
	}

	/**
	 * Called when order item is being refunded
	 *
	 * @param   string  $rmaContext   Context of the RMA reqest
	 * @param   int     $orderId      Id of the order
	 * @param   string  $itemUid      Code of the order item
	 * @param   float   $totalRefund  Total amount to be refunded
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onOrderItemRefundSuccess($rmaContext, $orderId, $itemUid, $totalRefund)
	{
		$rmaContexts = array('order.item.return', 'order.item.cancellation');

		if (in_array($rmaContext, $rmaContexts))
		{
			$order = $this->getOrder($orderId, $itemUid);

			$event = new Event('onOrderItemRefundSuccess');
			$event->setArgument('order', $order);
			$event->setArgument('rma_context', $rmaContext);
			$event->setArgument('total_refunded_amount', $totalRefund);
			$event->setArgument('test_mode', (bool) $order->get('test_mode', false));

			$class = ReturnRefundedNotificationTemplate::class;

			if ($rmaContext == 'order.item.cancellation')
			{
				$class = CancellationRefundedNotificationTemplate::class;
			}

			CommunicationHelper::eventNotification($event, $class, array('self'));
		}
	}

	/**
	 * Method to send notifications
	 *
	 * @param   string  $context     Calling context
	 * @param   int     $recordId    Id of the record related to the context
	 * @param   array   $recipients  Users to send the notification to
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function onSendNotification($context, $recordId, $recipients = array())
	{
		jimport('sellacious.loader');

		if (strpos($context, 'com_sellacious.order') !== false && $recordId > 0 && $recipients)
		{
			$parts = explode('.', $context);
			$split = explode('_', $parts[2]);

			if ($split[0] == 'payment')
			{
				$me     = JFactory::getUser();
				$helper = SellaciousHelper::getInstance();

				if ($split[1] == 'success')
				{
					$class = OrderPaymentSuccessNotificationTemplate::class;
				}
				elseif ($split[1] == 'fail')
				{
					$class = OrderPaymentFailureNotificationTemplate::class;
				}
				else
				{
					return;
				}

				$recipients = (array) $recipients;
				$order      = $this->getOrder($recordId);
				$event      = new Event('onAfterOrderPayment');

				$event->setArgument('order', $order);
				$event->setArgument('test_mode', (bool) $order->get('test_mode', false));

				if (in_array('seller', $recipients))
				{
					$canDo   = AccessHelper::getAllowed('com_sellacious');
					$sellers = $helper->order->getSellers($recordId);

					foreach ($sellers as $seller)
					{
						// If seller has permission to view only own products, then resend to only himself
						if (!$canDo->get('order.list') && $canDo->get('order.list.own') && $seller->seller_uid != $me->id)
						{
							continue;
						}

						$event->setArgument('seller', $seller);
						CommunicationHelper::eventNotification($event, $class, $recipients);
					}
				}
				else
				{
					CommunicationHelper::eventNotification($event, $class, $recipients);
				}
			}
		}
	}

	/**
	 * Method to get order object
	 *
	 * @param   int              $orderId  The id of the order
	 * @param   string|string[]  $itemUid  Code of the order item
	 *
	 * @return  Registry
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getOrder($orderId, $itemUid = null)
	{
		$db     = JFactory::getDbo();
		$helper = SellaciousHelper::getInstance();
		$order  = $helper->order->getItem($orderId);
		$where  = array();

		if (is_array($itemUid))
		{
			if (count($itemUid) > 0)
			{
				$where   = array('a.item_uid IN (' . implode(',', $db->q($itemUid)) . ')');
				$itemUid = $itemUid[0];
			}
			else
			{
				$itemUid = null;
			}
		}

		$items = $helper->order->getOrderItems($orderId, null, $where);
		$order = new Registry($order);

		$order->set('items', $items);

		if ($itemUid && !is_array($itemUid))
		{
			$order->set('item_uid', $itemUid);
		}

		/*
		 * Get the latest (and possibly successful) payment record of this order, no matter failed or success
		 *
		 * State descending (2, 1, 0, -1): so that successful comes at top just in case response inserted in random order
		 * Id descending: so that for any specific state the latest one is prioritized
		 */
		$keys    = array('context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.state DESC, a.id DESC');
		$payment = $helper->payment->loadObject($keys);

		$order->set('payment', $payment);

		// Coupon
		$coupon = $helper->order->getCoupon($orderId);
		$order->set('coupon', $coupon);

		// Order status Log
		$log = $helper->order->getStatusLog($orderId);

		$order->set('status_old_type', '');
		$order->set('status_new_type', '');
		$order->set('item_status_new_type', '');

		if (count($log) == 0)
		{
			$order->set('status_old', 'NA');
			$order->set('status_new', 'NA');
		}
		elseif (count($log) == 1)
		{
			$order->set('status_old', 'NA');
			$order->set('status_new', $log[0]->s_title);
			$order->set('status_new_type', $log[0]->s_type);
			$order->set('status_new_notes', $log[0]->notes);
			$order->set('status_new_customer_notes', $log[0]->customer_notes);
		}
		else
		{
			$order->set('status_old', $log[1]->s_title);
			$order->set('status_old_type', $log[1]->s_type);
			$order->set('status_old_notes', $log[1]->notes);
			$order->set('status_old_customer_notes', $log[1]->customer_notes);
			$order->set('status_new', $log[0]->s_title);
			$order->set('status_new_type', $log[0]->s_type);
			$order->set('status_new_notes', $log[0]->notes);
			$order->set('status_new_customer_notes', $log[0]->customer_notes);
		}

		if ($itemUid && !is_array($itemUid))
		{
			// Order item status log
			$itemLog = $helper->order->getStatusLog($orderId, $itemUid);

			if (count($itemLog) > 0)
			{
				$order->set('item_status_new_type', $itemLog[0]->s_type);
			}
		}

		return $order;
	}
}
