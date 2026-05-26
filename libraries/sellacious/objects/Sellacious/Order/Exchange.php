<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

namespace Sellacious\Order;

// no direct access.
defined('_JEXEC') or die;

use Exception;
use JDatabaseDriver;
use JFactory;
use Joomla\Registry\Registry;
use JTable;
use JText;
use Sellacious\Config\ConfigHelper;
use SellaciousHelper;
use SellaciousTable;

/**
 * Sellacious Exchange Order Object.
 *
 * @since   2.4.0
 */
class Exchange
{
	/**
	 * @var  JDatabaseDriver
	 *
	 * @since   2.4.0
	 */
	protected $dbo;

	/**
	 * @var  SellaciousHelper
	 *
	 * @since   2.4.0
	 */
	protected $helper;

	/**
	 * @var  int
	 *
	 * @since   2.4.0
	 */
	protected $parentOrderId;

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $itemUid;

	/**
	 * @var  int
	 *
	 * @since   2.4.0
	 */
	protected $newOrderId;

	/**
	 * Exchange constructor.
	 *
	 * @param   int     $parentOrderId
	 * @param   string  $itemUid
	 *
	 * @since   2.4.0
	 */
	public function __construct($parentOrderId, $itemUid)
	{
		$this->parentOrderId = $parentOrderId;
		$this->itemUid       = $itemUid;
		$this->dbo           = JFactory::getDbo();

		try
		{
			$this->helper = SellaciousHelper::getInstance();
		}
		catch (Exception $e)
		{
		}
	}

	/**
	 * Create new order when exchange is approved, referring the original order
	 *
	 * @return   bool
	 *
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	public function create()
	{
		// Validate first
		if (!$this->parentOrderId || !$this->itemUid || !$this->isExchanged())
		{
			return false;
		}

		// If an exchange order exists for the parent order, then no need to create the order, just add the item
		if ($orderId = $this->getExchangeOrderId())
		{
			$this->newOrderId = $orderId;
			$newOrderItemId   = $this->addOrderItem();

			if (!$newOrderItemId)
			{
				return false;
			}

			$type = $this->helper->order->loadResult(array('list.from' => '#__sellacious_order_items', 'list.select' => 'a.product_type', 'id' => $newOrderItemId));

			// Set the new order item till approved automatically
			$this->helper->order->setStatusByType('order.' . $type, 'order_placed', $this->newOrderId, $this->itemUid, true, null, JText::_('COM_SELLACIOUS_STATUS_TYPE_APPROVED'));
			$this->helper->order->setStatusByType('order.' . $type, 'approved', $this->newOrderId, $this->itemUid, true, null, JText::_('COM_SELLACIOUS_STATUS_TYPE_APPROVED'));

			return true;
		}

		// Create new order and item records
		if (!$this->createOrder())
		{
			return false;
		}

		// Set the new order status till approved so that can be delivered later
		$this->helper->order->setStatusByType('order', 'order_placed', $this->newOrderId, '', true, true, JText::_('COM_SELLACIOUS_STATUS_TYPE_ORDER_PLACED'));
		$this->helper->order->setStatusByType('order', 'approved', $this->newOrderId, '', true, true, JText::_('COM_SELLACIOUS_STATUS_TYPE_APPROVED'));

		$dispatcher = $this->helper->core->loadPlugins();
		$dispatcher->trigger('onExchangeOrderCreate', array('com_sellacious.order', $this->newOrderId, $this->itemUid));

		return true;
	}

	/**
	 * Create new order record for exchange
	 *
	 * @return   bool
	 *
	 * @throws   Exception
	 *
	 * @since   2.4.0
	 */
	protected function createOrder()
	{
		$order = SellaciousTable::getInstance('Order');
		$order->load($this->parentOrderId);

		$orderItem = SellaciousTable::getInstance('OrderItem');
		$orderItem->load(array('order_id' => $this->parentOrderId, 'item_uid' => $this->itemUid));

		$productSubTotal = $orderItem->get('sub_total');

		$order->set('id', 0);
		$order->set('parent_id', $this->parentOrderId);

		// All totals will be zero amount, with no shipping/tax/discounts
		// The cart subtotal amount will be taken from product subtotal which will be fully discount making it a zero value order
		$order->set('parent_id', $this->parentOrderId);
		$order->set('product_total', 0.00);
		$order->set('product_taxes', 0.00);
		$order->set('product_discounts', 0.00);
		$order->set('product_subtotal', $productSubTotal);
		$order->set('product_shipping', 0.00);
		$order->set('product_shipping_taxes', 0.00);
		$order->set('product_shipping_discounts', 0.00);
		$order->set('product_shipping_subtotal', 0.00);
		$order->set('product_ship_tbd', 0.000);
		$order->set('shipping_rule', '');
		$order->set('shipping_rule_id', 0);
		$order->set('shipping_handler', '');
		$order->set('shipping_service', '');
		$order->set('shipping_service_code', '');
		$order->set('shipping_params', '');
		$order->set('seller_shipping_rules', '');
		$order->set('seller_shipping_rule_ids', '');
		$order->set('checkout_forms', '');
		$order->set('cart_total', $productSubTotal);
		$order->set('cart_taxes', 0.00);
		$order->set('cart_discounts', $productSubTotal);
		$order->set('shoprules', '');
		$order->set('shipping_shoprules', '');
		$order->set('params', '');

		// Could've just put 0.00 but still showing the calculation
		$grandTotal = $order->get('cart_total') + $order->get('cart_taxes') - $order->get('cart_discounts');
		$order->set('grand_total', $grandTotal);

		$order->set('created', $this->dbo->getNullDate());
		$order->set('created_by', 0);

		$order->check();
		$order->store();

		// The new exchange order id
		$newOrderId = $order->get('id');

		if (!$newOrderId)
		{
			return false;
		}

		$this->newOrderId = $newOrderId;

		// Create order item
		$this->createOrderItem($orderItem);

		if (!$orderItem->get('id'))
		{
			return false;
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		// Update order with hash code, order_number
		$hash    = $this->getHashCode($order, $orderItem);
		$oNumber = $this->helper->order->genOrderNumber($order->get('customer_uid'), $hash);

		$oShift  = $config->getInt('order_number_shift', 0);
		$oPad    = $config->getInt('order_number_pad', 4);
		$oPad    = max($oPad, 1);
		$oNumber = str_replace('{OID}', str_pad($order->get('id') + $oShift, $oPad, '0', STR_PAD_LEFT), $oNumber);

		$order->set('order_number', $oNumber);
		$order->set('cart_hash', $hash);
		$order->set('modified', $this->dbo->getNullDate());
		$order->set('modified_by', 0);

		$order->store();

		return true;
	}

	/**
	 * Add new item to existing exchange order
	 *
	 * @return  bool|int
	 *
	 * @since   2.4.0
	 */
	protected function addOrderItem()
	{
		if (!$this->newOrderId)
		{
			return false;
		}

		$orderItem = SellaciousTable::getInstance('OrderItem');
		$orderItem->load(array('order_id' => $this->parentOrderId, 'item_uid' => $this->itemUid));

		// Add order item to the existing exchange order
		$this->createOrderItem($orderItem);

		if (!$orderItem->get('id'))
		{
			return false;
		}

		// Update the exchange order totals
		$newOrder = SellaciousTable::getInstance('Order');
		$newOrder->load($this->newOrderId);

		$productSubTotal = $orderItem->get('sub_total');

		$newOrder->set('product_subtotal', $newOrder->get('product_subtotal') + $productSubTotal);
		$newOrder->set('cart_total', $newOrder->get('cart_total') + $productSubTotal);
		$newOrder->set('cart_discounts', $newOrder->get('cart_discounts') + $productSubTotal);

		// Could've just put 0.00 but still showing the calculation
		$grandTotal = $newOrder->get('cart_total') + $newOrder->get('cart_taxes') - $newOrder->get('cart_discounts');
		$newOrder->set('grand_total', $grandTotal);

		$newOrder->check();
		$newOrder->store();

		return $orderItem->get('id');
	}

	/**
	 * Create order item record for exchange order
	 *
	 * @param   JTable  $orderItem
	 *
	 * @since   2.4.0
	 */
	protected function createOrderItem($orderItem)
	{
		$arrayFieldValues = array(
			'features'           => $orderItem->get('features'),
			'dimension'          => $orderItem->get('dimension'),
			'specifications'     => $orderItem->get('specifications'),
			'shipping_rules'     => $orderItem->get('shipping_rules'),
			'shoprules'          => $orderItem->get('shoprules'),
			'shipping_shoprules' => $orderItem->get('shipping_shoprules'),
			'params'             => $orderItem->get('params'),
		);

		$orderItem->bind($arrayFieldValues);

		$orderItem->set('id', 0);
		$orderItem->set('order_id', (int) $this->newOrderId);

		// New order won't be allowed for another return/exchange
		$orderItem->set('return_days', 0);
		$orderItem->set('return_tnc', '');
		$orderItem->set('exchange_days', 0);
		$orderItem->set('exchange_tnc', '');

		$orderItem->check();

		$orderItem->set('modified', $this->dbo->getNullDate());
		$orderItem->set('modified_by', 0);

		$orderItem->store();
	}

	/**
	 * @param   JTable  $order
	 * @param   JTable  $orderItem
	 *
	 * @return  string
	 *
	 * @since   2.4.0
	 */
	protected function getHashCode($order, $orderItem)
	{
		$registry = new Registry;

		$registry->set('order', $order->getProperties(1));
		$registry->set('order_item', $orderItem->getProperties(1));

		return sha1($registry);
	}

	/**
	 * Check if exchange is approved for the order item
	 *
	 * @return  bool
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function isExchanged()
	{
		$new = $this->helper->order->getStatus($this->parentOrderId, $this->itemUid);

		return $new->s_type === 'exchanged';
	}

	/**
	 * Get id of the exchange order if already exists for the parent order
	 *
	 * @return  bool
	 *
	 * @since   2.4.0
	 */
	protected function getExchangeOrderId()
	{
		$order = SellaciousTable::getInstance('Order');
		$order->load(array('parent_id' => $this->parentOrderId));

		return (int) $order->get('id');
	}
}
