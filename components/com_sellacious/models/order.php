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
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Order\Invoice;
use Sellacious\Order\Order;
use Sellacious\Shipping\ShippingParam;
use Sellacious\Shipping\ShippingParamList;

defined('_JEXEC') or die;

/**
 * Sellacious model.
 */
class SellaciousModelOrder extends SellaciousModelAdmin
{
	/**
	 * Abstract method for getting the form from the model.
	 *
	 * @param   array    $data      Data for the form.
	 * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
	 *
	 * @return  mixed  A JForm object on success, false on failure
	 *
	 * @since   12.2
	 */
	public function getForm($data = array(), $loadData = true)
	{
		return false;
	}

	/**
	 * Method to return a single record. Joomla model doesn't use caching, we use.
	 *
	 * @param   int  $pk  (optional) The record id of desired item.
	 *
	 * @return  JObject
	 */
	public function getItem($pk = null)
	{
		$item = parent::getItem($pk);
		$now  = JFactory::getDate();

		$dispatcher = $this->helper->core->loadPlugins();

		if ($item)
		{
			$order_id     = $item->get('id');
			$order_status = $this->helper->order->getStatus($order_id);
			$o_params     = new Registry($item->get('params'));
			$seller_wise  = false;

			// If order+seller status exists, then use seller wise status
			if ($order_status->seller_uid)
			{
				$seller_wise = true;
			}

			$oItems             = $this->helper->order->getOrderItems($order_id);
			$allow_cancellation = $o_params->get('allow_cancellation', 1);

			foreach ($oItems as $oi)
			{
				$oi->return_available   = false;
				$oi->exchange_available = false;

				if ($seller_wise)
				{
					$i_status = $this->helper->order->getStatus($oi->order_id, null, $oi->seller_uid);
				}
				else
				{
					$i_status = $this->helper->order->getStatus($oi->order_id, $oi->item_uid);
				}

				// Return and exchange is only available after certain status such as 'delivered'. We need to check! Not just last updated!!
				if ($last_updated = $i_status->created)
				{
					$item_context = $seller_wise ? 'order' : 'order.' . $oi->product_type;
					$statuses     = $this->helper->order->getStatuses($item_context, $i_status->status, true);

					$return_status       = $this->helper->order->getStatusId('return_placed', null, $item_context);
					$exchange_status     = $this->helper->order->getStatusId('exchange_placed', null, $item_context);
					$cancellation_status = $this->helper->order->getStatusId('cancellation_placed', null, $item_context);

					if (in_array($return_status, $statuses))
					{
						$o_date               = JFactory::getDate($last_updated);
						$return_date          = $o_date->add(new DateInterval('P' . (int) $oi->return_days . 'D'));
						$oi->return_date      = $return_date->format('Y-m-d H:i:s');
						$oi->return_available = strtotime($return_date) > strtotime($now);
					}

					if (in_array($exchange_status, $statuses))
					{
						$o_date                 = JFactory::getDate($last_updated);
						$exchange_date          = $o_date->add(new DateInterval('P' . (int) $oi->exchange_days . 'D'));
						$oi->exchange_date      = $exchange_date->format('Y-m-d H:i:s');
						$oi->exchange_available = strtotime($exchange_date) > strtotime($now);
					}

					$oi->cancellation_available = $allow_cancellation && in_array($cancellation_status, $statuses);
				}

				// Custom Quantity Title
				$params   = new Registry($oi->params);
				$qtyTitle = $params->get('quantity_title');
				$qtyTitle = !$qtyTitle ? JText::_('COM_SELLACIOUS_ORDER_PREFIX_ITEM_QUANTITY_N') : $qtyTitle . ':';

				$oi->quantity_title = $qtyTitle;

				$moreInfo = array();
				$dispatcher->trigger('onRenderOrderItem', array('com_sellacious.order', $oi, &$moreInfo));
				$oi->more_info = $moreInfo;
			}

			$oi_return_available          = ArrayHelper::getColumn($oItems, 'return_available');
			$oi_exchange_available        = ArrayHelper::getColumn($oItems, 'exchange_available');
			$oi_cancellation_available    = ArrayHelper::getColumn($oItems, 'cancellation_available');
			$order_return_available       = !in_array(false, $oi_return_available, true);
			$order_exchange_available     = !in_array(false, $oi_exchange_available, true);
			$order_cancellation_available = !in_array(false, $oi_cancellation_available, true);

			$item->set('order_return_available', $order_return_available);
			$item->set('order_exchange_available', $order_exchange_available);
			$item->set('order_cancellation_available', $order_cancellation_available);

			$item->set('items', $oItems);
			$item->set('status', $this->helper->order->getStatus($order_id));
			$item->set('coupon', $this->helper->order->getCoupon($order_id));

			$keys = array(
				'context'    => 'order',
				'order_id'   => $order_id,
				'list.where' => 'a.state > 0',
			);

			$item->set('payment', $this->helper->payment->loadObject($keys));

			$item->set('eproduct_delivery', $this->helper->order->getEproductDelivery($order_id));

			// Translate shipping
			if ($item->get('shipping_rule_id') > 0)
			{
				$shippingRule = $item->get('shipping_rule');
				$this->helper->translation->translateValue($item->get('shipping_rule_id'), 'sellacious_shippingrule', 'title', $shippingRule);

				$item->set('shipping_rule', $shippingRule);
			}

			// Invoices
			$config                  = ConfigHelper::getInstance('com_sellacious');
			$seller_separate_invoice = $config->get('seller_separate_invoice', 0);
			$invoiceIds              = array();

			if ($seller_separate_invoice == 1)
			{
				$sellers = $this->helper->order->getSellers($order_id);

				foreach ($sellers as $seller)
				{
					$orderInvoice = new Invoice($order_id, $seller->seller_uid);
					$invoice      = $orderInvoice->getItem();

					if ($invoice->get('id'))
					{
						$invoiceIds[] = $invoice->get('id');
					}
				}
			}
			else
			{
				$orderInvoice = new Invoice($order_id);
				$invoice      = $orderInvoice->getItem();

				if ($invoice->get('id'))
				{
					$invoiceIds[] = $invoice->get('id');
				}
			}

			$item->set('invoice_ids', $invoiceIds);

			if ($checkoutForms = $item->get('checkout_forms'))
			{
				foreach ($checkoutForms as &$checkoutForm)
				{
					$checkoutForm = (object) $checkoutForm;

					if (isset($checkoutForm->field_id) && $checkoutForm->value)
					{
						$field               = $this->helper->field->getItem($checkoutForm->field_id);
						$checkoutForm->value = $this->helper->field->renderValue($checkoutForm->value, $field->type, $field);
					}
				}
			}

			$billing_address  = $this->helper->order->getOrderAddress($item);
			$shipping_address = $this->helper->order->getOrderAddress($item, 'st');

			$item->set('billing_address', $billing_address);
			$item->set('shipping_address', $shipping_address);
			$item->set('shipping_params', $this->getShippingParams($item));
		}

		return $item;
	}

	/**
	 * Method to remove an item from an order
	 *
	 * @param   int  $orderId  The order id
	 * @param   int  $itemUid  The item uid
	 *
	 * @return  boolean
	 *
	 * @throws Exception
	 *
	 * @since   2.4.0
	 */
	public function removeItem($orderId, $itemUid)
	{
		$me   = JFactory::getUser();
		$data = $this->helper->order->loadObject(array('list.select' => 'a.*', 'id' => $orderId, 'customer_uid' => $me->id));

		if (is_null($data))
		{
			return false;
		}

		$db    = $this->_db;
		$query = $db->getQuery(true);

		$query->select('a.*')->from($db->qn('#__sellacious_order_items', 'a'))
			->where($db->qn('order_id') . ' = ' . $orderId)
			->where($db->qn('item_uid') . ' = ' . $db->q($itemUid));

		$db->setQuery($query);

		try
		{
			$orderItem = $db->loadObject();
			$status    = $this->helper->order->getStatus($orderId, $itemUid);

			if (is_null($status->id))
			{
				$status = $this->helper->order->getStatus($orderId, null, $orderItem->seller_uid);
			}

			if (!in_array($status->s_type, array('order_placed', 'payment_failed')))
			{
				return false;
			}

			$query = $db->getQuery(true);
			$query->delete($db->qn('#__sellacious_order_items'))
				->where('id = ' . (int) $orderItem->id);
			$db->setQuery($query)->execute();

			$order = new Order($orderId, array($itemUid));
			$order->setupPrices();

			if ($data->shoprules)
			{
				$data->shoprules = $order->recalculateShopRules();
			}

			$sellerShippingRules = json_decode($data->seller_shipping_rules);
			$sellerShippingRules = ArrayHelper::fromObject($sellerShippingRules, false);
			$shippingParamList   = new ShippingParamList($data->shipping_params);
			$orderShipping       = $order->getShipping();

			if (strlen($data->shipping_rule))
			{
				$data->shipping_shoprules = $orderShipping->getShoprules();
			}
			elseif (count($sellerShippingRules) > 0)
			{
				$sellerShippingRuleIds = $orderShipping->getRuleIds()['rule_ids'];
				$sellerShippingRules   = $orderShipping->getRuleDetails();
				$shippingShopRules     = $orderShipping->getShoprules();
				$params                = new Registry($data->params);
				$productSelectShipping = $params->get('product_select_shipping', '0');

				if ($productSelectShipping)
				{
					$shippingParamList->filter(function (ShippingParam $param) use ($itemUid, $orderItem) {
						$hasSellerAndItem = $param->hasItem($itemUid) && $param->hasSeller($orderItem->seller_uid);

						return !$hasSellerAndItem;
					});
				}

				if (!isset($sellerShippingRules[$orderItem->seller_uid]))
				{
					unset($sellerShippingRuleIds[$orderItem->seller_uid]);

					$shippingParamList->filter(function (ShippingParam $param) use ($orderItem) {
						return !$param->hasSeller($orderItem->seller_uid);
					});
					unset($shippingShopRules[$orderItem->seller_uid]);
				}

				$data->seller_shipping_rule_ids = json_encode($sellerShippingRuleIds);
				$data->seller_shipping_rules    = json_encode($sellerShippingRules);
				$data->shipping_params          = $shippingParamList->toArray();
				$data->shipping_shoprules       = $shippingShopRules;
			}
			else
			{
				$data->shipping_params = $shippingParamList->filter(function (ShippingParam $param) use ($itemUid) {
					return !$param->hasItem($itemUid);
				})->toArray();
			}

			$itemTotal          = $order->itemTotal;
			$cartTotal          = $order->cartTotal;
			$shipAmount         = $orderShipping->getTotal();
			$shipTaxAmount      = $orderShipping->getTaxTotal();
			$shipDiscountAmount = $orderShipping->getDiscountTotal();

			$data->product_subtotal           = $itemTotal->get('sub_total', 0);
			$data->product_shipping           = $shipAmount;
			$data->product_shipping_taxes     = $shipTaxAmount;
			$data->product_shipping_discounts = $shipDiscountAmount;
			$data->product_shipping_subtotal  = $shipAmount + $shipTaxAmount - $shipDiscountAmount;
			$data->product_taxes              = $itemTotal->get('tax_amount', 0);
			$data->product_discounts          = $itemTotal->get('discount_amount', 0);
			$data->cart_total                 = $itemTotal->get('sub_total', 0) + $shipAmount;
			$data->cart_taxes                 = $cartTotal->get('tax_amount', 0);
			$data->cart_discounts             = $cartTotal->get('discount_amount', 0);
			$couponDiscount                   = 0;

			if ($couponUsed = $this->helper->order->getCoupon($orderId))
			{
				$coupon         = $this->helper->coupon->loadObject(array('list.select' => 'a.*', 'id' => $couponUsed->coupon_id));
				$couponApplied  = $order->applyCoupon($coupon);
				$couponDiscount = $couponApplied->value;

				$query->clear()->update($db->qn('#__sellacious_coupon_usage'))
					->set($db->qn('amount') . ' = ' . $couponApplied->value)
					->where($db->qn('order_id') . ' = ' . $orderId)
					->where($db->qn('coupon_id') . ' = ' . $couponApplied->id);

				$db->setQuery($query)->execute();
			}

			$data->grand_total = max(0, $cartTotal->get('sub_total', 0) + $shipAmount + $shipTaxAmount - $shipDiscountAmount - $couponDiscount);

			$table = $this->getTable();

			if (!$table->bind($data) || !$table->store())
			{
				throw new Exception($table->getError());
			}

			return true;
		}
		catch (Exception $e)
		{
			throw new Exception($e->getMessage());
		}
	}

	/**
	 * Get processed shipping params
	 *
	 * @param   JObject  $order  Order for which to get and process the shipping params
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getShippingParams($order)
	{
		$shippingParamList = new ShippingParamList($order->get('shipping_params'));

		$shippingParamList->filter(function (ShippingParam $param) {
			return $param->getUserRole() === 'customer';
		});

		if ($order->get('shipping_rule'))
		{
			return $shippingParamList->toArray();
		}

		if ($order->get('seller_shipping_rules'))
		{
			return $this->getSellerWiseShippingParams($shippingParamList, $order);
		}

		return $this->getProductWiseShippingParams($shippingParamList);
	}

	/**
	 * Get seller-wise processed shipping params
	 *
	 * @param   ShippingParamList  $shippingParamList  Shipping Param list object to modify
	 * @param   JObject            $order              Order details
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getSellerWiseShippingParams($shippingParamList, $order)
	{
		$orderParams      = $order->get('params');
		$itemisedShipping = isset($orderParams['product_select_shipping']) ? $orderParams['product_select_shipping'] : 0;
		$shippingParams   = array();

		foreach ($shippingParamList->getAll() as $shippingParam)
		{
			$items   = $shippingParam->getItems();
			$sellers = $shippingParam->getSellers();

			if ($itemisedShipping)
			{
				$shippingParams[$sellers[0]][$items[0]][] = $shippingParam->getField();
			}
			else
			{
				$shippingParams[$sellers[0]][] = $shippingParam->getField();
			}
		}

		return $shippingParams;
	}

	/**
	 * Get product-wise processed shipping params
	 *
	 * @param   ShippingParamList  $shippingParamList  Shipping Param list object to modify
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getProductWiseShippingParams($shippingParamList)
	{
		$fields = [];

		foreach ($shippingParamList->getAll() as $shippingParam)
		{
			$items               = $shippingParam->getItems();
			$fields[$items[0]][] = $shippingParam->getField();
		}

		return $fields;
	}
}
