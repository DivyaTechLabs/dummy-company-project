<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Order\InvoiceHelper;

/**
 * list controller class
 *
 * @since  1.1.0
 */
class SellaciousControllerOrder extends SellaciousControllerBase
{
	/**
	 * The prefix to use with controller messages.
	 *
	 * @var  string
	 *
	 * @since   1.1.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_ORDER';

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @throws  Exception
	 *
	 * @since   3.0
	 *
	 * @see     JControllerLegacy
	 */
	public function __construct(array $config)
	{
		parent::__construct($config);

		$this->registerTask('placeReturn', 'placeRequest');
		$this->registerTask('placeExchange', 'placeRequest');
		$this->registerTask('placeCancellation', 'placeRequest');
	}

	/**
	 * Place a return or exchange request for an order item
	 *
	 * @return  bool
	 *
	 * @since   1.2.0
	 */
	public function placeRequest()
	{
		JSession::checkToken('request') or jexit(JText::_('JINVALID_TOKEN'));

		$data   = $this->input->get('jform', array(), 'array');
		$return = $this->input->getString('return');
		$task   = $this->getTask();

		$request_context = ArrayHelper::getValue($data, 'context');
		$parts           = explode('.', $request_context);
		$rmaCtx          = $parts[2];

		$order_id = ArrayHelper::getValue($data, 'order_id');
		$item_uid = ArrayHelper::getValue($data, 'item_uid');

		$url = $return ? base64_decode($return) : 'index.php?option=com_sellacious&view=order&layout=rmarequest&context=' . $rmaCtx . '&id=' . $order_id . '&item_uid=' . $item_uid . '&tmpl=component';
		$this->setRedirect($url);

		if (empty($order_id))
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ORDER_SELECTED'));

			return false;
		}

		$context = 'order';

		if ($item_uid)
		{
			$orderItem = $this->helper->order->getOrderItem($order_id, $item_uid);
			$context   = 'order.' . $orderItem->product_type;
		}

		try
		{
			if (strcasecmp($task, 'place' . ucfirst($rmaCtx)) == 0)
			{
				$form = $this->helper->rmaRequest->getForm($rmaCtx, $order_id, $item_uid);

				if (!$form->validate($data))
				{
					throw new Exception(JText::_($this->text_prefix . '_ITEM_' . strtoupper($rmaCtx) . '_PLACED_FORM_INVALID'));
				}

				$data['status'] = $this->helper->order->getStatusId($rmaCtx . '_placed', null, $context);

				$message = JText::_($this->text_prefix . '_ITEM_' . strtoupper($rmaCtx) . '_PLACED_SUCCESS');
			}
			else
			{
				return false;
			}

			// todo: May be validate at some point, and access check
			if ($item_uid)
			{
				$data['item_uid'] = $item_uid;
			}

			// Re-arrange form data
			$formGrp  = 'O' . $order_id . $item_uid;
			$formData = ArrayHelper::getValue($data, $rmaCtx . 'form', array());

			if ($formData && $formData[$formGrp])
			{
				$data[$rmaCtx . 'form'] = $formData[$formGrp];
			}

			$dispatcher = JEventDispatcher::getInstance();
			$response   = $dispatcher->trigger('onBeforeOrderChange', array('com_sellacious.order', $order_id, $item_uid, null, &$data));

			if (in_array(false, $response, true))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUS_CHANGE_ERROR'));
			}

			$this->helper->order->setStatus($data);

			try
			{
				JPluginHelper::importPlugin('sellacious');
				$dispatcher->trigger('onAfterOrderChange', array('com_sellacious.order', $order_id, $item_uid));
			}
			catch (Exception $e)
			{
				// Email sending failed. Ignore for now
			}

			$this->setMessage($message);
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}

		$url = $return ? base64_decode($return) : 'index.php?option=com_sellacious&view=order&layout=rmarequest&context=' . $rmaCtx . '&id=' . $order_id . '&item_uid=' . $item_uid . '&close=1&tmpl=component';
		$this->setRedirect($url);

		return true;
	}

	/**
	 * Set payment info to an existing order
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function setPaymentAjax()
	{
		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			// Values are: [method_id, handler, [params]];
			$orderId  = $this->input->post->getInt('id');
			$formData = $this->input->post->get('jform', array(), 'array');

			// We can get "handler" from method object
			$methodId = ArrayHelper::getValue($formData, 'method_id');

			// Validate order id selection first
			$order = $this->helper->order->getTable();
			$order->load($orderId);

			if (!$order->get('id'))
			{
				throw new Exception(JText::_($this->text_prefix . '_INVALID_ITEM'));
			}

			$me         = JFactory::getUser();
			$myOrderIds = $this->app->getUserState('com_sellacious.order.view.authorised', array());

			$placedForMe     = !$me->guest && $order->get('customer_uid') == $me->id;
			$placedByMe      = !$me->guest && $order->get('created_by') == $me->id;
			$authorizedForMe = in_array($order->get('id'), $myOrderIds);
			$isAdmin         = AccessHelper::getAllowed('com_sellacious')->get('core.admin');

			if (!$placedForMe && !$placedByMe && !$authorizedForMe && !$isAdmin)
			{
				throw new Exception(JText::_($this->text_prefix . '_NO_ACCESS'));
			}

			$dispatcher = $this->helper->core->loadPlugins();

			// Check whether this is a Free Order
			if (abs($order->get('grand_total')) < CURRENCY_PRECISION)
			{
				$formData = new stdClass;

				$dispatcher->trigger('onContentBeforeSave', array('com_sellacious.payment', &$formData, true));

				// Set payment parameters
				$paymentId = $this->helper->payment->createEmpty('order', $order->get('id'));

				$formData->payment_id = $paymentId;

				$dispatcher->trigger('onContentAfterSave', array('com_sellacious.payment', $formData, true));

				$token    = JSession::getFormToken();
				$link     = 'index.php?option=com_sellacious&task=order.onPayment&status=success&payment_id=' . $paymentId . '&' . $token . '=1';
				$response = array(
					'message'  => '',
					'data'     => $order->get('id'),
					'redirect' => $link,
					'status'   => 1,
				);
			}
			else
			{
				if (empty($methodId))
				{
					throw new Exception(JText::_($this->text_prefix . '_PAYMENT_INFO_INVALID_METHOD'));
				}

				$method = $this->helper->paymentMethod->getMethod($methodId);

				if (!$method)
				{
					throw new Exception(JText::_($this->text_prefix . '_PAYMENT_INFO_INVALID_METHOD'));
				}

				$form = $this->helper->paymentMethod->getForm($methodId);

				if (!$form instanceof JForm)
				{
					throw new Exception(JText::_($this->text_prefix . '_PAYMENT_INFO_INVALID_METHOD_FORM'));
				}

				if (isset($method->credit_limit) && (abs($method->credit_limit - $order->get('grand_total')) < CURRENCY_PRECISION))
				{
					throw new Exception(JText::_($this->text_prefix . '_PAYMENT_INFO_INSUFFICIENT_CREDIT_LIMIT'));
				}

				if (!$form->validate($formData))
				{
					$messages = array();
					$errors   = $form->getErrors();

					foreach ($errors as $error)
					{
						$messages[] = $error instanceof Exception ? $error->getMessage() : $error;
					}

					throw new Exception(JText::sprintf($this->text_prefix . '_PAYMENT_INFO_INVALID_FORM_PARAMS', implode('<br>', $messages)));
				}

				$params = ArrayHelper::getValue($formData, $method->handler, array(), 'array');

				if (empty($params))
				{
					// B/C for release before 1.5.3
					$params = ArrayHelper::getValue($formData, 'params', array(), 'array');
				}

				$formData = (object) $formData;

				$dispatcher->trigger('onContentBeforeSave', array('com_sellacious.payment', &$formData, true));

				$grandTotal = $this->helper->cart->getRoundedTotal($order->get('grand_total'));

				// Set payment parameters
				$paymentId = $this->helper->payment->create('order', $order->get('id'), $methodId, $grandTotal, $order->get('currency'));

				$formData->payment_id = $paymentId;

				$dispatcher->trigger('onContentAfterSave', array('com_sellacious.payment', $formData, true));

				// These URL success parameters are for quick context identification only.
				// Actual response can't be faked as we check the payment response back here again.
				$token = JSession::getFormToken();

				$successLink = 'index.php?option=com_sellacious&task=order.onPayment&status=success&payment_id=' . $paymentId;
				$failureLink = 'index.php?option=com_sellacious&task=order.onPayment&status=failure&payment_id=' . $paymentId;
				$cancelLink  = 'index.php?option=com_sellacious&task=order.onPayment&status=cancel&payment_id=' . $paymentId;

				$this->app->setUserState('com_sellacious.payment.execution.id', $paymentId);
				$this->app->setUserState('com_sellacious.payment.execution.params', $params);
				$this->app->setUserState('com_sellacious.payment.execution.success', $successLink . '&' . $token . '=1');
				$this->app->setUserState('com_sellacious.payment.execution.failure', $failureLink . '&' . $token . '=1');
				$this->app->setUserState('com_sellacious.payment.execution.cancel', $cancelLink . '&' . $token . '=1');

				$response = array(
					'message'  => '',
					'data'     => $order->get('id'),
					'redirect' => 'index.php?option=com_sellacious&task=payment.initialize&' . $token . '=1',
					'status'   => 1,
				);
			}
		}
		catch (Exception $e)
		{
			$this->app->setUserState('com_sellacious.payment.execution', null);

			$response = array(
				'message'  => JText::sprintf($this->text_prefix . '_PAYMENT_CONFIGURATION_FAILED', $e->getMessage()),
				'data'     => null,
				'status'   => 0,
			);

			if (isset($orderId))
			{
				$redirectUrl = 'index.php?option=com_sellacious&view=order&id=' . $orderId;

				if ($order->get('customer_uid') != JFactory::getUser()->id)
				{
					$redirectUrl .= '&secret=' . $order->get('cart_hash');
				}

				$response['redirect'] = JRoute::_($redirectUrl, false);
			}
			else
			{
				$response['redirect'] = JRoute::_('index.php?option=com_sellacious&view=orders', false);
			}
		}

		echo json_encode($response);

		$this->app->close();
	}

	/**
	 * Post process the order payment. The order status will be updated and the user will be notified according to the payment status.
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function onPayment()
	{
		JSession::checkToken('request') or jexit(JText::_('JINVALID_TOKEN'));

		$payment_id = $this->input->getInt('payment_id');
		// $state   = $this->input->getCmd('status');

		$payment  = $this->helper->payment->getItem($payment_id);
		$order_id = $payment->order_id;

		$config           = ConfigHelper::getInstance('com_sellacious');
		$status_change    = $config->get('order_status_change', 0);
		$seller_recursive = $status_change == 1;

		if ($payment->context != 'order' || !$order_id)
		{
			$this->setMessage(JText::_($this->text_prefix . '_INVALID_PAYMENT_RESPONSE'), 'warning');
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=orders', false));

			return false;
		}

		$orderCompleteUrl = $config->get('shopping_complete_redirect', '');

		if (empty($orderCompleteUrl))
		{
			// Validate order id selection first
			$order = $this->helper->order->getTable();
			$order->load($order_id);

			$orderCompleteUrl = 'index.php?option=com_sellacious&view=order&id=' . $order_id;

			if ($order->get('customer_uid') != JFactory::getUser()->id)
			{
				$orderCompleteUrl .= '&secret=' . $order->get('cart_hash');
			}
		}

		$this->app->setUserState('com_sellacious.call_script_flag', 1);
		$this->app->setUserState('com_sellacious.call_script_payment_state', $payment->state == 0 || $payment->state == -1 ? 'failure' : 'success' );

		if ($payment->state == 3)
		{
			// Set payment Authorised
			if ($seller_recursive)
			{
				$this->helper->order->setStatusForSellers('order', 'authorized', $order_id, true, 'Payment Authorized');
			}
			else
			{
				$this->helper->order->setStatusByType('order', 'authorized', $order_id, '', true, true, 'Payment Authorized');
			}

			$this->setRedirect(JRoute::_($orderCompleteUrl, false));
		}
		if ($payment->state == 2)
		{
			// Set payment Approved
			if ($seller_recursive)
			{
				$this->helper->order->setStatusForSellers('order', 'approved', $order_id, true, 'Payment Approved');
			}
			else
			{
				$this->helper->order->setStatusByType('order', 'approved', $order_id, '', true, true, 'Payment Approved');
			}

			$this->setRedirect(JRoute::_($orderCompleteUrl, false));
		}
		elseif ($payment->state == 1)
		{
			// Set payment Approval pending
			if ($seller_recursive)
			{
				$this->helper->order->setStatusForSellers('order', 'paid', $order_id, true, 'Payment Approval Pending');
			}
			else
			{
				$this->helper->order->setStatusByType('order', 'paid', $order_id, '', true, true, 'Payment Approval Pending');
			}

			// Don't execute any transactions yet
			$this->setRedirect(JRoute::_($orderCompleteUrl, false));
		}
		else
		{
			// We leave the order status to "pending" status in case payment "failed" or was "aborted" by the customer.
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=order&id=' . $order_id, false));
		}

		// Generate invoice on order status, if applicable
		InvoiceHelper::save($order_id);

		try
		{
			// Call plugins
			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onAfterOrderPayment', array('com_sellacious.order', $payment));
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'warning');
		}

		return true;
	}

	/**
	 * Track an order/item by source id or transaction id or cart id,
	 * The response is a JSON string.
	 *
	 * @since  1.4.5
	 */
	public function trackExternal()
	{
		$cartId = $this->input->getString('cart_id');
		$txnId  = $this->input->getString('transaction_id');
		$srcId  = $this->input->get('source_id');
		$fields = $this->input->getString('fields');

		try
		{
			$items = array();

			if ($cartId != '' || $txnId != '' || $srcId != '')
			{
				$items = $this->helper->order->trackOrder($cartId, $txnId, $srcId);
			}

			if ($fields && $items)
			{
				$fields = array_filter(explode(',', $fields));

				foreach ($items as $index => $item)
				{
					$tmp = new stdClass;

					foreach ($fields as $field)
					{
						if (isset($item->$field))
						{
							$tmp->$field = $item->$field;
						}
					}

					$items[$index] = $tmp;
				}
			}

			$response = array(
				'state'   => 1,
				'message' => '',
				'data'    => $items,
			);
		}
		catch (Exception $e)
		{
			$response = array(
				'state'   => 0,
				'message' => sprintf('%s at %s:%d', $e->getMessage(), $e->getFile(), $e->getLine()),
				'data'    => null,
			);
		}

		echo json_encode($response);

		$this->app->close();
	}

	/**
	 * Remove an item from an order
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function removeItem()
	{
		JSession::checkToken('request') or jexit(JText::_('JINVALID_TOKEN'));

		$data     = $this->input->get('jform', array(), 'array');
		$orderId  = ArrayHelper::getValue($data, 'order_id' , 0, 'INT');
		$itemUid  = ArrayHelper::getValue($data, 'item_uid');
		$referrer = $this->input->server->getString('HTTP_REFERER');

		if (!JUri::isInternal($referrer))
		{
			$referrer = JRoute::_('index.php?option=com_sellacious&view=order&id=' . $orderId, false);
		}

		$this->setRedirect($referrer);

		if (is_null($orderId) || $orderId < 1)
		{
			$this->setMessage(JText::_($this->text_prefix . '_NO_ORDER_SELECTED'), 'error');

			return false;
		}

		$config     = ConfigHelper::getInstance('com_sellacious');
		$allowed    = $config->getBool('allow_delete_item_from_unpaid_order', false);
		$orderItems = $this->helper->order->getOrderItems($orderId);

		if (!$allowed || count($orderItems) <= 1)
		{
			$this->setMessage(JText::_($this->text_prefix . '_ITEM_DELETE_NOT_ALLOWED'), 'error');

			return false;
		}

		/** @var  SellaciousModelOrder  $model */
		$model  = $this->getModel('Order');
		$result = $model->removeItem($orderId, $itemUid);

		if ($result)
		{
			$this->setMessage(JText::_($this->text_prefix . '_ITEM_DELETE_SUCCESS'));

			return true;
		}
		else
		{
			$this->setMessage(JText::_($this->text_prefix . '_ITEM_DELETE_FAILED'), 'error');

			return false;
		}
	}
}
