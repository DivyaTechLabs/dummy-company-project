<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Order\InvoiceHelper;

/**
 * Orders list controller class
 *
 * @since  1.0.0
 */
class SellaciousControllerOrders extends SellaciousControllerAdmin
{
	/**
	 * @var	 string  The prefix to use with controller messages.
	 *
	 * @since   1.0.0
	 */
	protected $text_prefix = 'COM_SELLACIOUS_ORDERS';

	/**
	 * Constructor.
	 *
	 * @param   array $config An optional associative array of configuration settings.
	 *
	 * @see     JControllerForm
	 *
	 * @since   1.6.0
	 */
	public function __construct($config = array())
	{
		parent::__construct($config);

		$this->registerTask('deletewot', 'delete');
		$this->registerTask('resendPaymentEmail', 'resendEmail');
	}

	/**
	 * Proxy for getModel.
	 *
	 * @param   string  $name    The model name
	 * @param   string  $prefix  The model prefix
	 * @param   null    $config  The configuration options for the model instance
	 *
	 * @since   1.6.0
	 *
	 * @return  JModelLegacy
	 */
	public function getModel($name = 'Order', $prefix = 'SellaciousModel', $config = null)
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}
	/**
	 * Load form for the status update of an item in orders list
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function getItemStatusFormAjax()
	{
		$me  = JFactory::getUser();

		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			if ($me->guest)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$post = $this->input->get('jform', array(), 'array');

			$order_id   = ArrayHelper::getValue($post, 'order_id');
			$item_uid   = ArrayHelper::getValue($post, 'item_uid', null);
			$status_id  = ArrayHelper::getValue($post, 'status');
			$seller_uid = ArrayHelper::getValue($post, 'seller_uid', null);
			$partial    = ArrayHelper::getValue($post, 'partial', null);

			$status      = $this->helper->order->getStatus($order_id, $item_uid, $seller_uid);
			$status_id   = $status_id ?: $status->s_id;
			$status_type = $this->helper->order->getStatusTypesById($status_id);

			if (is_array($item_uid) && $item_uid)
			{
				// Check if all items have same status
				if (!$this->helper->order->checkItemsStatusMatch($order_id, $item_uid))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUS_ITEM_STATUS_NOT_MATCH'));
				}

				$sameShippingRuleItems = $this->helper->order->hasSameShippingRuleItems($order_id, $item_uid);
				$shipRelatedStatuses   = array('shipped', 'packaged', 'waiting_pickup', 'cancellation_placed');

				if (in_array($status_type[0], $shipRelatedStatuses) && !$sameShippingRuleItems)
				{
					throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUS_ITEM_SHIPPING_RULE_NOT_MATCH'));
				}

				// Use the first item uid, since all items have same status
				$item_uid = $item_uid[0];
			}

			// We don't want notes to be auto-populated
			$status->notes          = null;
			$status->customer_notes = null;

			if (empty($item_uid))
			{
				$status_id = $this->helper->order->getStatusId($status_type[0], null, 'order');
			}

			if ($partial !== null)
			{
				$status->partial = $partial;
			}

			$shippedStatuses = $this->helper->order->loadColumn(array(
				'list.select' => 'id',
				'list.from'   => '#__sellacious_statuses',
				'type'        => 'shipped'
			));

			$html = '';

			$orderItems  = $this->helper->order->getOrderItems($order_id, 'item_uid');
			$orderStatus = $this->helper->order->getStatus($order_id);

			if (in_array($status_id, $shippedStatuses))
			{
				if ($orderStatus->seller_uid)
				{
					$item_uids = ArrayHelper::getColumn($orderItems, 'item_uid');
				}
				else
				{
					$item_uids = ArrayHelper::getValue($post, 'item_uid', null);
				}

				$html .= $this->helper->order->getShippingMethodForms($order_id, $item_uids);
			}

			$form  = $this->helper->order->getStatusForm($status_id, $status);
			$args  = array('form' => $form, 'full' => false);
			$html .= JLayoutHelper::render('com_sellacious.order.item.status_form', $args);

			$data = array(
				'message' => '',
				'data'    => $html,
				'status'  => 1,
			);
		}
		catch (Exception $e)
		{
			$data = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($data);

		$this->app->close();
	}

	/**
	 * Get list of statuses for seller in order
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function getSellerStatusesAjax()
	{
		$me = JFactory::getUser();

		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			if ($me->guest)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$post       = $this->input->get('jform', array(), 'array');
			$order_id   = ArrayHelper::getValue($post, 'order_id', 0);
			$seller_uid = ArrayHelper::getValue($post, 'seller_uid', 0);

			$sellerStatus = $this->helper->order->getStatus($order_id, null, $seller_uid);
			$statuses     = $this->helper->order->getStatuses($sellerStatus->s_context, $sellerStatus->s_id);

			$html = '<select name="jform[status]" title="" class="w100p order-status-list">
				<option value="">' . JText::_('COM_SELLACIOUS_ORDER_STATUS_KEEP_CURRENT') . '</option>';

			$params = array(
				'option.key'  => 'id',
				'option.text' => 'title',
			);
			$html .= JHtml::_('select.options', $statuses, $params);

			$html .= '</select>';

			echo new JResponseJson(preg_replace('|[\r\n\t]+|', '', $html));
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Load a log of the status updates of an item in orders list
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function getItemStatusLogAjax()
	{
		$me  = JFactory::getUser();

		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			if ($me->guest)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$post = $this->input->get('jform', array(), 'array');

			$orderId       = ArrayHelper::getValue($post, 'order_id');
			$itemUid       = ArrayHelper::getValue($post, 'item_uid');
			$sellerUid     = ArrayHelper::getValue($post, 'seller_uid');
			$shippingRules = array_filter(ArrayHelper::getValue($post, 'shipping_rule', array()));

			$itemCount  = 0;
			$viewConfig = $this->helper->order->getViewConfig();
			$statusIds  = $viewConfig->get('order_view_status', array());

			if ($itemUid)
			{
				$filter    = array(
					'list.select' => 'COUNT(*)',
					'list.from'   => '#__sellacious_order_items',
					'order_id'    => $orderId,
					'item_uid'    => $itemUid
				);
				$itemCount = (int) $this->helper->order->loadResult($filter);

				if (count($statusIds) > 0)
				{
					$statusTypes      = $this->helper->order->getStatusTypesById($statusIds);
					$itemWiseStatuses = $this->helper->order->getStatusIds($statusTypes, null, 'product', false);
					$statusIds        = $itemWiseStatuses;
				}
			}

			$order = $this->helper->order->getItem($orderId);
			$log   = $this->helper->order->getStatusLog($orderId, $itemUid, $sellerUid, $statusIds);

			$data = array(
				'order'         => $order,
				'itemCount'     => $itemCount,
				'log'           => $log,
				'viewConfig'    => $viewConfig,
				'shippingRules' => $shippingRules
			);
			$html = JLayoutHelper::render('com_sellacious.order.item.status_log', $data);

			$data = array(
				'message' => '',
				'data'    => preg_replace('|[\r\n\t]+|', '', $html),
				'status'  => 1,
			);
		}
		catch (Exception $e)
		{
			ob_end_clean();
			$data = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($data);

		$this->app->close();
	}

	/**
	 * Update status information for an order item
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function setItemStatusAjax()
	{
		$me  = JFactory::getUser();

		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			if ($me->guest)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$dispatcher = JEventDispatcher::getInstance();
			JPluginHelper::importPlugin('sellacious');

			$post   = $this->input->post->get('jform', array(), 'array');
			$return = $this->input->get('return', null, 'base64');
			$return = $return ? base64_decode($return) : $return;

			$getNextStatuses = $this->input->getInt('get_next_statuses', 0);

			$order_id  = ArrayHelper::getValue($post, 'order_id');
			$item_uid  = ArrayHelper::getValue($post, 'item_uid');
			$statusId  = ArrayHelper::getValue($post, 'status', 0);
			$item_uids = array();

			if (!$statusId)
			{
				$currentStatus = $this->helper->order->getStatus($order_id, $item_uid[0]);
				$statusId      = $currentStatus->status;
			}

			$statusType = $this->helper->order->getStatusTypesById($statusId);

			if (is_array($item_uid) && $item_uid)
			{
				// Check if all items have same status
				if (!$this->helper->order->checkItemsStatusMatch($order_id, $item_uid))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUS_ITEM_STATUS_NOT_MATCH'));
				}

				$sameShippingRuleItems = $this->helper->order->hasSameShippingRuleItems($order_id, $item_uid);
				$shipRelatedStatuses   = array('shipped', 'packaged', 'waiting_pickup', 'cancellation_placed');

				if (in_array($statusType[0], $shipRelatedStatuses) && !$sameShippingRuleItems)
				{
					throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUS_ITEM_SHIPPING_RULE_NOT_MATCH'));
				}

				// Use the first item uid, since all items have same status
				$item_uids = $item_uid;
				$item_uid  = $item_uid[0];
			}

			$table = $this->helper->order->getTable('OrderItem');
			$table->load(array('order_id' => $order_id, 'item_uid' => $item_uid));

			if (!$order_id || !$item_uid || !$table->get('id'))
			{
				throw new Exception(JText::_($this->text_prefix . '_ORDER_ITEM_INVALID'));
			}

			$old_status = $this->helper->order->getStatus($order_id, $item_uid);
			$canChange  = $this->helper->access->check('order.item.edit.status') ||
			              ($this->helper->access->check('order.item.edit.status.own') && $table->get('seller_uid') == $me->id);

			if (!$canChange)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$rmaContext  = ArrayHelper::getValue($post, 'context', '');
			$rmaCtx      = $this->helper->rmaRequest->cleanContext($rmaContext);
			$rmaUserType = '';
			$rmaFormData = array();

			if ($rmaCtx)
			{
				$rmaUserType = $this->helper->rmaRequest->getUserTypeByStatusType($statusType[0]);
				$rmaFormData = ArrayHelper::getValue($post, $rmaCtx . 'form', array());
			}

			$shippingMethods = $this->input->post->get('shippingmethod', array(), 'array');

			foreach ($shippingMethods as $item)
			{
				$shipmentFields = $this->helper->field->buildData($item['shipmentform']);

				foreach ($shipmentFields as $field)
				{
					$key                    = str_replace('-', '_', $field->alias);
					$post['shipment'][$key] = $field->value;
				}
			}

			if ($item_uids)
			{
				foreach ($item_uids as $itemUid)
				{
					// If status change is for a RMA request, validate form as well
					if ($rmaCtx)
					{
						$this->helper->rmaRequest->validateForm($rmaCtx, $rmaFormData, $order_id, $itemUid, $rmaUserType);
					}

					$post['item_uid'] = $itemUid;
					$response         = $dispatcher->trigger('onBeforeOrderChange', array('com_sellacious.order', $order_id, $itemUid, null, &$post));

					if (in_array(false, $response, true))
					{
						throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUS_CHANGE_ERROR'));
					}

					$this->helper->order->setStatus($post);
				}
			}
			else
			{
				// If status change is for a RMA request, validate form as well
				if ($rmaCtx)
				{
					$this->helper->rmaRequest->validateForm($rmaCtx, $rmaFormData, $order_id, null, $rmaUserType);
				}

				$response = $dispatcher->trigger('onBeforeOrderChange', array('com_sellacious.order', $order_id, $item_uid, null, &$post));

				if (in_array(false, $response, true))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUS_CHANGE_ERROR'));
				}

				$this->helper->order->setStatus($post);
			}

			// Generate invoice on order status, if applicable
			$codes = $item_uids ?: ($item_uid ? array($item_uid) : null);
			InvoiceHelper::save($order_id, $codes);

			$new_status = $this->helper->order->getStatus($order_id, $item_uid);

			if ($new_status->s_type == 'shipped')
			{
				if ($shippingMethods)
				{
					$this->helper->order->saveShippingMethodFields($shippingMethods, $order_id, $item_uids);
				}
			}

			if ($new_status->status != $old_status->status)
			{
				try
				{
					$dispatcher->trigger('onAfterOrderChange', array('com_sellacious.order', $order_id, $item_uids ?: $item_uid));
				}
				catch (Exception $e)
				{
					// Email sending failed. Ignore for now
					JLog::add(JText::sprintf('COM_SELLACIOUS_ORDERS_SHIPMENT_ORDER_STATUS_TRIGGER_ERROR', $e->getMessage()), JLog::WARNING);
				}
			}

			$returnTypes      = array('returned', 'return_cancelled', 'refunded', 'refund_cancelled');
			$returnStatuses   = $this->helper->order->getStatusIds($returnTypes, null, 'order.physical');
			$exchangeTypes    = array('exchanged', 'exchange_cancelled');
			$exchangeStatuses = $this->helper->order->getStatusIds($exchangeTypes, null, 'order.physical');

			$new_status->next_status = $this->helper->order->getStatuses(null, $new_status->status, false, true);
			$statuses                = ArrayHelper::getColumn($new_status->next_status, 'id');
			$new_status->is_return   = false;
			$new_status->is_exchange = false;

			if (array_intersect($statuses, $returnStatuses) || in_array($statuses, $returnStatuses))
			{
				$new_status->is_return = true;
			}

			if (array_intersect($statuses, $exchangeStatuses) || in_array($statuses, $exchangeStatuses))
			{
				$new_status->is_exchange = true;
			}

			if ($getNextStatuses)
			{
				$option        = new stdClass();
				$option->id    = $new_status->s_id;
				$option->title = JText::_('COM_SELLACIOUS_ORDER_STATUS_KEEP_CURRENT');

				// Exchange order cannot go beyond delivered
				if ($new_status->s_type == 'delivered' && $this->helper->order->isExchangedOrder($order_id, $item_uid))
				{
					$statuses = array();
				}
				else
				{
					$orderItem = $this->helper->order->getOrderItem($order_id, $item_uid);
					$statuses  = $this->helper->order->getStatuses('order.' . $orderItem->product_type, $new_status->s_id, false, true);
				}

				array_unshift($statuses, $option);

				$new_status->statuses = JHtml::_('select.genericlist', $statuses, 'jform[status]', 'class="w100p oi-status-list"', 'id', 'title', $new_status->s_id);
			}

			$filter          = array('item_uid IN ("' . implode('","', $item_uids) . '")');
			$oItems          = $this->helper->order->getOrderItems($order_id, null, $filter);
			$shippingDetails = $this->helper->order->getShippingMethodFormDetails($this->helper->order->getItem($order_id), $oItems);
			$itemDetails     = array('orderItems' => $oItems, 'status' => $new_status, 'shippingDetails' => $shippingDetails);
			$html            = JLayoutHelper::render('com_sellacious.orderstatusform.item_details', $itemDetails);

			$data = array(
				'message'      => JText::_($this->text_prefix . '_SHIPMENT_ORDER_ITEM_UPDATE_SUCCESS'),
				'data'         => $new_status,
				'item_details' => preg_replace('|[\r\n\t]+|', '', $html),
				'status'       => 1,
				'return'       => $return,
			);
		}
		catch (Exception $e)
		{
			$data = array(
				'message' => $e->getMessage(),
				'data'    => null,
				'status'  => 0,
			);
		}

		echo json_encode($data);

		$this->app->close();
	}

	/**
	 * Update status information for an order
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	public function setOrderStatusAjax()
	{
		$me  = JFactory::getUser();

		try
		{
			if (!JSession::checkToken())
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			if ($me->guest)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$post   = $this->input->post->get('jform', array(), 'array');
			$return = $this->input->get('return', null, 'base64');
			$return = $return ? base64_decode($return) : $return;

			$order_id   = ArrayHelper::getValue($post, 'order_id');
			$seller_uid = ArrayHelper::getValue($post, 'seller_uid');

			if (!$order_id)
			{
				throw new Exception(JText::_($this->text_prefix . '_ORDER_INVALID'));
			}

			$dispatcher = JEventDispatcher::getInstance();

			if ($this->helper->access->check('order.item.edit.status') ||
			    $this->helper->access->check('order.item.edit.status.own'))
			{
				$response = $dispatcher->trigger('onBeforeOrderChange', array('com_sellacious.order', $order_id, null, $seller_uid, &$post));

				if (in_array(false, $response, true))
				{
					throw new Exception(JText::_('COM_SELLACIOUS_ORDER_STATUS_CHANGE_ERROR'));
				}

				$this->helper->order->setStatus($post, false);

				// Generate invoice on order status, if applicable
				InvoiceHelper::save($order_id, null, $seller_uid);

				$status = $this->helper->order->getStatus($order_id, null, $seller_uid);

				try
				{
					JPluginHelper::importPlugin('sellacious');
					$dispatcher->trigger('onAfterOrderChange', array('com_sellacious.order', $order_id, null, $seller_uid));
				}
				catch (Exception $e)
				{
					// Email sending failed. Ignore for now
					JLog::add('Order status change trigger error: ' . $e->getMessage(), JLog::WARNING);
				}
			}
			else
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$status->next_status = $this->helper->order->getStatuses(null, $status->status, false, true);

			$sellers   = $this->helper->order->getSellers($order_id);
			$statusIds = array();

			foreach ($sellers as $seller)
			{
				$sellerStatus = $this->helper->order->getStatus($order_id, null, $seller->seller_uid);
				$statusIds[]  = $sellerStatus->status;
			}

			$items = $this->helper->order->getOrderItems($order_id, array('item_uid', 'seller_uid'));

			foreach ($items as $item)
			{
				$item->status = $this->helper->order->getStatus($order_id, null, $item->seller_uid);
			}

			if (count(array_unique($statusIds)) > 1)
			{
				$status->s_title = JText::_('COM_SELLACIOUS_ORDERS_STATUS_EXPAND');
			}

			$status->seller_exclusive = 1;

			echo new JResponseJson(array('order_status' => $status, 'items' => $items, 'return'  => $return), JText::_($this->text_prefix . '_ORDER_UPDATE_SUCCESS'));
		}
		catch (Exception $e)
		{
			echo new JResponseJson($e);
		}

		$this->app->close();
	}

	/**
	 * Download the shipment label for the selected order or the items in the order.
	 *
	 * @return  bool
	 *
	 * @since   1.0.0
	 */
	public function getShipmentLabel()
	{
		$me  = JFactory::getUser();

		try
		{
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=orders', false));

			if (!JSession::checkToken('request'))
			{
				throw new Exception(JText::_('JINVALID_TOKEN'));
			}

			if ($me->guest)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$cid = $this->input->post->get('cid', array(), 'array');
			$cid = array_filter(array_map('intval', $cid));
			$cid = reset($cid);

			$oId = $this->helper->order->loadResult(array('list.select' => 'a.id', 'id' => $cid));

			if (!$oId)
			{
				throw new Exception(JText::_($this->text_prefix . '_ORDER_INVALID'));
			}

			$canDo = AccessHelper::getAllowed('com_sellacious');

			// Todo: check more suitable access
			if (!$canDo->some(array('order.item.edit', 'order.item.edit.own')))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_ACCESS_NOT_ALLOWED'));
			}

			$allowAll   = $canDo->get('order.item.edit');
			$labelsPath = $this->helper->shipping->getLabels($oId, $allowAll ? null : $me->id);

			if (!$labelsPath || headers_sent())
			{
				throw new Exception(JText::_($this->text_prefix . '_SHIPMENT_ORDER_LABEL_DOWNLOAD_FAILED'));
			}

			header('Content-type: application/octet-stream');
			header('Content-disposition: attachment; filename="' . basename($labelsPath) . '"');
			readfile($labelsPath);
			$this->app->close();

			$this->setMessage('Generated ' . $labelsPath, 'success');

			return true;
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');

			return false;
		}
	}

	/**
	 * Create export of products
	 *
	 * @return  bool
	 *
	 * @since   1.5.0
	 */
	public function export()
	{
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		try
		{
			if (!$this->helper->access->check('order.list') && !$this->helper->access->check('order.list.own'))
			{
				throw new Exception(JText::_('COM_SELLACIOUS_EXPORT_NOT_ALLOWED'));
			}

			$tmpPath  = $this->app->get('tmp_path');
			$filename = $tmpPath . '/orders-' . JHtml::_('date', 'now', 'Y-m-d-H-i-s-T') . '.csv';

			$dispatcher = $this->helper->core->loadPlugins();
			$dispatcher->trigger('onRequestExport', array('com_sellacious.orders', $filename));

			if (!is_file($filename) || filesize($filename) <= 10)
			{
				throw new Exception(JText::_('COM_SELLACIOUS_EXPORT_NO_HANDLER_FOUND'));
			}

			header('content-type: application/csv');
			header('content-disposition: attachment;filename="' . basename($filename) . '"');
			readfile($filename);

			JLoader::import('joomla.filesytem.file');
			JFile::delete($filename);
			jexit();
		}
		catch (Exception $e)
		{
			$this->setMessage($e->getMessage(), 'error');
			$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=orders', false));

			return false;
		}

		return true;
	}

	/**
	 * Method to resend order emails
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	public function resendEmail()
	{
		// Check for request forgeries
		JSession::checkToken('get') or die(JText::_('JINVALID_TOKEN'));

		$orderId    = $this->input->getInt('id', 0);
		$user       = $this->input->getString('user', '');
		$task       = $this->getTask();
		$dispatcher = $this->helper->core->loadPlugins();

		$this->setRedirect(JRoute::_('index.php?option=com_sellacious&view=orders', false));

		if (!$orderId)
		{
			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_ORDER_RESEND_EMAIL_INVALID_ORDER'), 'warning');
			return false;
		}

		if (!$user)
		{
			$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_ORDER_RESEND_EMAIL_INVALID_USER'), 'warning');
			return false;
		}

		try
		{
			switch ($task)
			{
				case 'resendPaymentEmail':
					$keys    = array('context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.state DESC, a.id DESC');
					$payment = $this->helper->payment->loadObject($keys);
					$context = $payment->state >= 1 ? 'com_sellacious.order.payment_success' : 'com_sellacious.order.payment_fail';

					$dispatcher->trigger('onSendNotification', array($context, $orderId, array($user)));

					break;
				default:
					throw new Exception(JText::_('COM_SELLACIOUS_ORDER_RESEND_EMAIL_INVALID_TASK'));
			}
		}
		catch (Exception $e)
		{
			$this->app->enqueueMessage(JText::sprintf('COM_SELLACIOUS_ORDER_RESEND_EMAIL_FAILED', $e->getMessage()), 'warning');
			return false;
		}

		$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_ORDER_RESEND_EMAIL_SUCCESS'));

		return true;
	}

	/**
	 * Method to delete a list of items
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	public function delete()
	{
		// Check for request forgeries
		JSession::checkToken() or die(JText::_('JINVALID_TOKEN'));

		$cid = $this->input->get('cid', array(), 'array');
		$data = array('delete' => 1, 'deletewot' => 0);
		$task = $this->getTask();
		$value = ArrayHelper::getValue($data, $task, 0, 'int');

		if (empty($cid))
		{
			try
			{
				$this->app->enqueueMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), JLog::WARNING, 'jerror');
			}
			catch (RuntimeException $exception)
			{
				$this->app->enqueueMessage(JText::_($this->text_prefix . '_NO_ITEM_SELECTED'), 'warning');
			}
		}
		else
		{
			// Get the model.
			$model = $this->getModel();

			// Make sure the item ids are integers
			$cid = ArrayHelper::toInteger($cid);

			// Publish the items.
			try
			{
				$model->delete($cid, $value);
				$errors      = $model->getErrors();
				$messageType = 'message';

				if ($value == 1)
				{
					if ($errors)
					{
						$messageType = 'error';
						$ntext       = $this->text_prefix . '_N_ITEMS_FAILED_DELETING_ALL';
					}
					else
					{
						$ntext = $this->text_prefix . '_N_ITEMS_DELETED_ALL';
					}
				}
				else
				{
					if ($errors)
					{
						$messageType = 'error';
						$ntext       = $this->text_prefix . '_N_ITEMS_FAILED_DELETING';
					}
					else
					{
						$ntext = $this->text_prefix . '_N_ITEMS_DELETED';
					}
				}

				$this->setMessage(JText::plural($ntext, count($cid)), $messageType);
			}
			catch (Exception $e)
			{
				$this->setMessage($e->getMessage(), 'error');
			}
		}

		$this->setRedirect(JRoute::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));
	}

	/**
	 * Restore/Reverse stock changes for the items in the order
	 *
	 * @return  boolean
	 *
	 * @since   2.4.0
	 */
	public function restoreStock()
	{
		// Check for request forgeries
		JSession::checkToken() or die(JText::_('JINVALID_TOKEN'));

		$cids     = $this->input->get('cid', array(), 'array');
		$itemUids = explode('_', $this->input->get('restoreItemUids'));

		$redirect = JRoute::_('index.php?option=com_sellacious&view=orders', false);

		if (count($cids) == 0)
		{
			$this->setMessage(JText::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');
			$this->setRedirect($redirect);

			return false;
		}

		$me     = JFactory::getUser();
		$canDo  = AccessHelper::getAllowed('com_sellacious');
		$canLA  = $canDo->some(array('listing.create', 'listing.edit'));
		$canLPO = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
		$canLO  = $canDo->some(array('listing.create.own', 'listing.edit.own'));
		$errors = [];

		foreach ($cids as $orderId)
		{
			$orderErrs  = [];
			$canRestore = 0;

			foreach ($itemUids as $itemUid)
			{
				$orderItem   = $this->helper->order->loadObject(
					array(
						'list.from' => '#__sellacious_order_items',
						'order_id'  => $orderId,
						'item_uid'  => $itemUid
					)
				);
				$oiParams    = new Registry($orderItem->params);
				$handleStock = $oiParams->get('test_mode.stock_handling', 1);
				$isOwner     = $this->helper->product->isOwner($me->id, $orderItem->product_id);
				$canEditPsx  = $canLA || ($canLPO && $isOwner) || ($canLO && $orderItem->seller_uid == $me->id);
				$canRestore  += (int) ($canEditPsx && $handleStock);
			}

			if (count($itemUids) !== $canRestore)
			{
				$denied = JText::_('COM_SELLACIOUS_ORDER_RESTORE_STOCK_PERMISSION_DENIED');
				$this->app->enqueueMessage(JText::sprintf('COM_SELLACIOUS_ORDER_RESTORE_STOCK_FAILED', $denied), 'warning');
				$this->setRedirect(JRoute::_($redirect, false));

				return false;
			}

			$restored = $this->helper->order->restoreTestOrderStock($orderId, $itemUids, $orderErrs);

			if (!$restored)
			{
				foreach ($orderErrs as $error)
				{
					$this->app->enqueueMessage(JText::sprintf('COM_SELLACIOUS_ORDER_RESTORE_STOCK_FAILED', $error), 'error');
				}

				$errors = array_merge($errors, $orderErrs);
			}
			else
			{
				foreach ($orderErrs as $error)
				{
					$this->app->enqueueMessage($error, 'warning');
				}
			}
		}

		if (!count($errors))
		{
			$this->setMessage(JText::_('COM_SELLACIOUS_ORDER_RESTORE_STOCK_SUCCESS', 'success'));
		}

		$this->setRedirect(JRoute::_($redirect, false));

		return true;
	}
}
