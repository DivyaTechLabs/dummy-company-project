<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
namespace Sellacious\Order\Transaction;

use Exception;
use JFactory;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JText;
use Sellacious\Config\ConfigHelper;
use Sellacious\Transaction\TransactionBatch;
use Sellacious\Transaction\TransactionHelper;
use Sellacious\Transaction\TransactionRecord;
use stdClass;

/**
 * This object is to support a batch transaction of transactions for an order
 *
 * @package   Sellacious\Order\Transaction
 *
 * @since    2.4.0
 */
class TransactionsBatch extends AbstractTransactionsBatch
{
	/**
	 * Class constructor
	 *
	 * @param   int  $orderId  Order Id
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($orderId)
	{
		parent::__construct();

		$this->load($orderId);
	}

	/**
	 * Add transaction records (in pending state) when a order has been placed but not paid/processed for payment.
	 *
	 * @param   int  $orderId  Order Id
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function load($orderId)
	{
		$this->batch = new TransactionBatch;
		$this->order = $this->helper->order->getItem($orderId);
		$this->items = $this->helper->order->getOrderItems($orderId);

		$shoprules = $this->order->shoprules;

		// Shoprule for cart
		foreach ($shoprules as $shoprule)
		{
			$this->shopruleTransactions($shoprule, $this->order);
		}

		// Shoprule for cart items
		foreach ($this->items as $item)
		{
			$shoprules = new Registry($item->shoprules);

			foreach ($shoprules as $shoprule)
			{
				$this->shopruleTransactions($shoprule, $this->order, $item);
			}
		}

		foreach ($this->items as $item)
		{
			// Now Pay the seller his money for the item sold
			$this->sellerEarningTransaction($this->order, $item);
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		if ($config->get('multi_seller'))
		{
			foreach ($this->items as $item)
			{
				// Now charge the commission from seller for the item sold
				$this->sellerCommissionTransaction($this->order, $item);
			}
		}

		// Credit the shipping amount to sellers/shop if applicable
		$filter    = array(
			'list.from' => '#__sellacious_order_shiprates',
			'order_id'  => (int) $orderId,
		);
		$shipRates = $this->helper->order->loadObjectList($filter);

		foreach ($shipRates as $rate)
		{
			$this->sellerShipmentTransactions($this->order, $rate);
		}

		// Debit the coupon amount from shop/seller as applicable
		if ($coupon = $this->helper->order->getCoupon($orderId))
		{
			$this->couponTransaction($this->order, $coupon);
		}

		$keys    = array('context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.created DESC');
		$payment = $this->helper->payment->loadObject($keys);

		if ($payment->beneficiary_id > 0)
		{
			// Withdrawing from the seller/beneficiary, the total amount received
			$this->orderPaymentTransaction($this->order, $payment);

			if ($payment->fee_amount >= CURRENCY_PRECISION)
			{
				$this->paymentMethodFeeTransaction($this->order, $payment);
			}
		}

		// Rounding off payment total
		$this->roundingTotalTransaction($this->order, $payment);
	}

	/**
	 * Get the transaction records to be created based on the shoprules applied to an order
	 *
	 * @param   stdClass  $shoprule  The shoprule object
	 * @param   stdClass  $order     The order object
	 * @param   stdClass  $item      The order item object (optional, if processing cart shoprules)
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function shopruleTransactions($shoprule, $order, $item = null)
	{
		if (abs($shoprule->change) < CURRENCY_PRECISION || ($shoprule->type !== 'tax' && $shoprule->type !== 'discount'))
		{
			return;
		}

		$tsNow  = JFactory::getDate()->toSql();
		$rate   = $shoprule->amount . ($shoprule->percent ? '%' : ' ' . $order->currency);
		$userId = $this->helper->transaction->getContextUser('shoprule.id', $shoprule->id);

		if ($item)
		{
			$change = ($shoprule->change * $item->quantity) . ' ' . $order->currency;
			$amount = abs($shoprule->change) * $item->quantity;
			$reason = 'order.item.shoprule.' . $shoprule->type;
			$note   = JText::sprintf('COM_SELLACIOUS_NOTES_SHOPRULE_ITEMS_CHARGES', $shoprule->title, $rate, $change, $order->order_number, $item->item_uid);
			$tags   = array('ORDER-ITEM:' . $item->item_uid);
		}
		else
		{
			$amount = abs($shoprule->change);
			$change = $shoprule->change . ' ' . $order->currency;
			$reason = 'order.shoprule.' . $shoprule->type;
			$note   = JText::sprintf('COM_SELLACIOUS_NOTES_SHOPRULE_CHARGES', $shoprule->title, $rate, $change, $order->order_number);
			$tags   = array();
		}

		$value = array(
			'order_id'      => $order->id,
			'order_item_id' => $item ? $item->id : 0,
			'user_id'       => $userId,
			'context'       => 'shoprule.id',
			'context_id'    => $shoprule->id,
			'reason'        => $reason,
			'crdr'          => $shoprule->type === 'tax' ? 'cr' : 'dr',
			'amount'        => $amount,
			'currency'      => $order->currency,
			'txn_date'      => $tsNow,
			'notes'         => $note,
			'tags'          => $tags,
			'state'         => TransactionHelper::STATE_APPROVED,
			'test_mode'     => $order->test_mode
		);

		// Lock transaction if required
		$this->setLock($value, $order, $item);

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class, false);

		$this->add($record);
	}

	/**
	 * Get the transaction records to be created based on the seller commission applied to an order/item
	 *
	 * @param   stdClass  $order  The order object
	 * @param   stdClass  $item   The order item object (optional, if processing cart shoprules)
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function sellerCommissionTransaction($order, $item)
	{
		list($commAmount, $commRate, $isPercent) = $this->helper->order->getSellerCommission($item, $order->id);

		if (abs($commAmount) >= CURRENCY_PRECISION)
		{
			$currency      = $this->helper->currency->getItem($order->currency);
			$decimalPlaces = (int) $currency->decimal_places;

			$tsNow  = JFactory::getDate()->toSql();
			$rate   = $isPercent ? $commRate . '%' : $commRate . ' ' . $order->currency;
			$amount = abs(round($commAmount * $item->quantity, $decimalPlaces));
			$note   = JText::sprintf('COM_SELLACIOUS_NOTES_COMMISSION_ITEMS_CHARGES', $rate, $amount . ' ' . $order->currency, $order->order_number, $item->item_uid);

			$value1 = array(
				'order_id'      => $order->id,
				'order_item_id' => $item->id,
				'user_id'       => 0,
				'context'       => 'user.id',
				'context_id'    => 0,
				'reason'        => 'order.item.sales_commission',
				'crdr'          => 'cr',
				'amount'        => $amount,
				'currency'      => $order->currency,
				'txn_date'      => $tsNow,
				'notes'         => $note,
				'tags'          => array('ORDER-ITEM:' . $item->item_uid),
				'state'         => TransactionHelper::STATE_APPROVED,
				'test_mode'     => $order->test_mode
			);

			$value2 = array(
				'order_id'      => $order->id,
				'order_item_id' => $item->id,
				'user_id'       => $item->seller_uid,
				'context'       => 'user.id',
				'context_id'    => $item->seller_uid,
				'reason'        => 'order.item.sales_commission',
				'crdr'          => 'dr',
				'amount'        => $amount,
				'currency'      => $order->currency,
				'txn_date'      => $tsNow,
				'notes'         => $note,
				'tags'          => array('ORDER-ITEM:' . $item->item_uid),
				'state'         => TransactionHelper::STATE_APPROVED,
				'test_mode'     => $order->test_mode
			);

			// Lock transaction if required
			$this->setLock($value1, $order, $item);
			$this->setLock($value2, $order, $item);

			/** @var  TransactionRecord  $record1 */
			$record1 = ArrayHelper::toObject($value1, TransactionRecord::class, false);

			/** @var  TransactionRecord  $record2 */
			$record2 = ArrayHelper::toObject($value2, TransactionRecord::class, false);

			$this->add($record1);
			$this->add($record2);
		}
	}

	/**
	 * Get the transaction records to be created based on the sale made by the seller for an order/item
	 *
	 * @param   stdClass  $order  The order object
	 * @param   stdClass  $item   The order item object (optional, if processing cart shoprules)
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function sellerEarningTransaction($order, $item)
	{
		$basicPrice = $item->basic_price;
		$currency   = $order->currency;
		$orderNum   = $order->order_number;
		$itemUid    = $item->item_uid;

		$tsNow = JFactory::getDate()->toSql();
		$note  = JText::sprintf('COM_SELLACIOUS_NOTES_SOLD_ITEMS_PRICE', $basicPrice, $currency, $orderNum, $itemUid);

		$value = array(
			'order_id'      => $order->id,
			'order_item_id' => $item->id,
			'user_id'       => $item->seller_uid,
			'context'       => 'user.id',
			'context_id'    => $item->seller_uid,
			'reason'        => 'order.sale',
			'crdr'          => 'cr',
			'amount'        => abs($basicPrice) * $item->quantity,
			'currency'      => $currency,
			'txn_date'      => $tsNow,
			'notes'         => $note,
			'tags'          => array('ORDER-ITEM:' . $item->item_uid),
			'state'         => TransactionHelper::STATE_APPROVED,
			'test_mode'     => $order->test_mode
		);

		// Lock transaction if required
		$this->setLock($value, $order, $item);

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class, false);

		$this->add($record);
	}

	/**
	 * Get the transaction records to be created based on the shipment of the order for all sellers involved
	 *
	 * @param   stdClass  $order  The order object
	 * @param   stdClass  $rate   The shipping amount distribution per seller involved
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function sellerShipmentTransactions($order, $rate)
	{
		$tsNow = JFactory::getDate()->toSql();
		$text  = 'COM_SELLACIOUS_NOTES_SHIPRULE_CHARGES' . ($rate->item_uid ? '_ITEM' : '');
		$note  = JText::sprintf($text, $rate->rule_title, $order->id, $rate->item_uid);

		$orderItem   = null;
		$orderItemId = 0;

		if ($rate->item_uid)
		{
			$db          = JFactory::getDbo();
			$orderItems  = $this->helper->order->getOrderItems($order->id, null, array('a.item_uid = ' . $db->q($rate->item_uid)));
			$orderItem   = $orderItems ? $orderItems[0] : null;
			$orderItemId = $orderItem ? $orderItem->id : $orderItemId;
		}

		$value = array(
			'order_id'      => $order->id,
			'order_item_id' => $orderItemId,
			'user_id'       => $rate->seller_uid,
			'context'       => 'user.id',
			'context_id'    => $rate->seller_uid,
			'reason'        => 'order.shippingrule.' . (int) $rate->rule_id,
			'crdr'          => 'cr',
			'amount'        => abs($rate->amount),
			'currency'      => $order->currency,
			'txn_date'      => $tsNow,
			'notes'         => $note,
			'tags'          => $rate->item_uid ? array('ORDER-ITEM:' . $rate->item_uid) : null,
			'state'         => TransactionHelper::STATE_APPROVED,
			'test_mode'     => $order->test_mode
		);

		// Lock transaction if required
		$this->setLock($value, $order, $orderItem);

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class, false);

		$this->add($record);
	}

	/**
	 * Get the transaction records to be created based on the coupon used for the order
	 *
	 * @param   stdClass  $order   The order object
	 * @param   stdClass  $coupon  The coupon object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function couponTransaction($order, $coupon)
	{
		$tsNow = JFactory::getDate()->toSql();
		$value = array(
			'order_id'   => $order->id,
			'user_id'    => $coupon->seller_uid ?: 0,
			'context'    => 'user.id',
			'context_id' => $coupon->seller_uid ?: 0,
			'reason'     => 'order.coupon.' . (int) $coupon->coupon_id,
			'crdr'       => 'dr',
			'amount'     => abs($coupon->amount),
			'currency'   => $order->currency,
			'txn_date'   => $tsNow,
			'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_ORDER_COUPON_USED', $order->order_number, $coupon->code),
			'tags'       => null,
			'state'      => TransactionHelper::STATE_APPROVED,
			'test_mode'  => $order->test_mode
		);

		// Lock transaction if required
		$this->setLock($value, $order);

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class, false);

		$this->add($record);
	}

	/**
	 * Get the withdrawal transaction records to be created based on the sale made by the seller for an order
	 *
	 * @param   stdClass  $order    The order object
	 * @param   stdClass  $payment  The payment object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function orderPaymentTransaction($order, $payment)
	{
		if ($payment->handler === 'ewallet')
		{
			return;
		}

		$tsNow = JFactory::getDate()->toSql();

		$value = array(
			'order_id'   => $order->id,
			'user_id'    => $payment->beneficiary_id,
			'context'    => 'user.id',
			'context_id' => $payment->beneficiary_id,
			'reason'     => 'order.payment',
			'crdr'       => 'dr',
			'amount'     => $payment->amount_payable,
			'currency'   => $order->currency,
			'txn_date'   => $tsNow,
			'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_ORDER_AMOUNT_RECEIVED', $order->order_number),
			'state'      => TransactionHelper::STATE_APPROVED,
			'test_mode'  => $payment->test_mode
		);

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class, false);

		$this->add($record);
	}

	/**
	 * Get the transaction records to be created for the payment method fee
	 *
	 * @param   stdClass  $order    The order object
	 * @param   stdClass  $payment  The payment object
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function paymentMethodFeeTransaction($order, $payment)
	{
		$value = array(
			'order_id'   => $order->id,
			'user_id'    => $payment->beneficiary_id,
			'context'    => 'paymentmethod.id',
			'context_id' => $payment->beneficiary_id,
			'reason'     => 'order.payment_fee.' . $payment->handler,
			'crdr'       => 'cr',
			'amount'     => abs($payment->fee_amount),
			'currency'   => $order->currency,
			'txn_date'   => JFactory::getDate()->toSql(),
			'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_ORDER_PAYMENT_FEE', $order->order_number, $payment->id),
			'state'      => TransactionHelper::STATE_APPROVED,
			'test_mode'  => $payment->test_mode
		);

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class, false);

		$this->add($record);
	}

	/**
	 * Transaction for difference after rounding order total
	 *
	 * @param   stdClass  $order
	 * @param   stdClass  $payment
	 *
	 * @since   2.4.0
	 */
	protected function roundingTotalTransaction($order, $payment)
	{
		$params       = new Registry($order->params);
		$roundingDiff = $params->get('grand_total_rounding_diff', 0);

		if (abs($roundingDiff) > CURRENCY_PRECISION)
		{
			$value = array(
				'order_id'   => $order->id,
				'user_id'    => $payment->beneficiary_id,
				'context'    => 'user.id',
				'context_id' => $payment->beneficiary_id,
				'reason'     => 'order.payment.rounding',
				'crdr'       => $roundingDiff < 0 ? 'dr' : 'cr',
				'amount'     => abs($roundingDiff),
				'currency'   => $order->currency,
				'txn_date'   => JFactory::getDate()->toSql(),
				'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_ORDER_PAYMENT_ROUNDING_DIFF', $order->order_number, $payment->id),
				'state'      => TransactionHelper::STATE_APPROVED,
				'test_mode'  => $order->test_mode
			);

			/** @var  TransactionRecord  $record */
			$record = ArrayHelper::toObject($value, TransactionRecord::class, false);

			$this->add($record);
		}
	}

	/**
	 * Method to lock transaction if applicable
	 *
	 * @param   stdClass  $order
	 * @param   stdClass  $item
	 * @param   array     $transaction
	 *
	 * @since   2.4.0
	 */
	protected function setLock(&$transaction, $order, $item = null)
	{
		$lockUntil = $this->helper->order->getTxnLockedUntilDays($order, $item);

		if ($lockUntil > 0)
		{
			$transaction['state']         = TransactionHelper::STATE_LOCKED;
			$transaction['locked_reason'] = JText::sprintf('COM_SELLACIOUS_NOTES_ORDER_TRANSACTION_LOCKED', $order->order_number);
		}
	}
}
