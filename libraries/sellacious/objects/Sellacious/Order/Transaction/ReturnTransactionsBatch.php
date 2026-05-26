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
use JDatabaseDriver;
use JFactory;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use JText;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Order\Order;
use Sellacious\Transaction\TransactionBatch;
use Sellacious\Transaction\TransactionHelper;
use Sellacious\Transaction\TransactionRecord;
use stdClass;

/**
 * This object is to support a batch transaction of transactions for product returned
 *
 * @package   Sellacious\Order\Transaction
 *
 * @since    2.4.0
 */
class ReturnTransactionsBatch extends AbstractTransactionsBatch
{
	/**
	 * @var   JDatabaseDriver
	 *
	 * @since  2.4.0
	 */
	protected $db;

	/**
	 * @var   string  Context of RMA Request
	 *
	 * @since  2.4.0
	 */
	protected $context = 'order.item.return';

	/**
	 * @var   string  Status type of the order to be set, when the RMA request is approved
	 *
	 * @since  2.4.0
	 */
	protected $approvalStatus = 'returned';

	/**
	 * @var   stdClass
	 *
	 * @since  2.4.0
	 */
	protected $orderItem;

	/**
	 * The order payment record
	 *
	 * @var    stdClass
	 *
	 * @since   2.4.0
	 */
	protected $payment;

	/**
	 * @var   stdClass
	 *
	 * @since  2.4.0
	 */
	protected $rmaRequest;

	/**
	 * @var   float
	 *
	 * @since  2.4.0
	 */
	protected $totalItemRefund = 0.00;

	/**
	 * @var   array
	 *
	 * @since  2.4.0
	 */
	protected $itemRefunds = array();

	/**
	 * @var   array
	 *
	 * @since  2.4.0
	 */
	protected $orderItems = array();

	/**
	 * @var   bool
	 *
	 * @since  2.4.0
	 */
	protected $checkShipping = false;

	/**
	 * Class constructor
	 *
	 * @param   int     $orderId  Order Id
	 * @param   string  $itemUid  Order Item Code
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($orderId, $itemUid)
	{
		parent::__construct();

		$this->db = JFactory::getDbo();

		$this->load($orderId, $itemUid);
	}

	/**
	 * Add transaction records (in pending state) when a order has been placed but not paid/processed for payment.
	 *
	 * @param   int     $orderId  Order Id
	 * @param   string  $itemUid  Order Item Code
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function load($orderId, $itemUid)
	{
		$this->batch      = new TransactionBatch;
		$this->order      = $this->helper->order->getItem($orderId);
		$this->orderItem  = $this->helper->order->getOrderItem($orderId, $itemUid);
		$this->orderItems = $this->helper->order->getOrderItems($orderId, null, array(), 'item_uid');
		$sellerUid        = $this->orderItem->seller_uid;

		$this->rmaRequest = $this->helper->rmaRequest->getItem(array(
			'order_id' => $orderId,
			'item_uid' => $itemUid,
			'context'  => $this->context,
		));

		$this->itemRefunds = array(
			0          => array(),
			$sellerUid => array()
		);

		$keys          = array('context' => 'order', 'order_id' => $orderId, 'list.order' => 'a.created DESC');
		$this->payment = $this->helper->payment->loadObject($keys);
	}

	/**
	 * Setup Refund transactions
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setTransactions()
	{
		$orderId        = $this->order->id;
		$orderShopRules = $this->order->shoprules;

		// Refund Shoprule for cart
		foreach ($orderShopRules as $orderShopRule)
		{
			$this->shopruleTransactions($orderShopRule, $this->order);
		}

		// Refund Shoprule for item
		$itemShopRules = new Registry($this->orderItem->shoprules);

		foreach ($itemShopRules as $itemShopRule)
		{
			$this->shopruleTransactions($itemShopRule, $this->order, $this->orderItem);
		}

		// Now refund from money received to seller for the item sold
		$this->sellerEarningTransaction($this->order, $this->orderItem);

		// Now refund the commission from seller for the item sold
		$this->sellerCommissionTransaction($this->order, $this->orderItem);

		// Debit the shipping amount to sellers/shop if applicable
		$cond      = array(
			'(a.item_uid = ' . $this->db->q($this->orderItem->item_uid) . ' AND a.seller_uid = 0)',
			'(a.item_uid = ' . $this->db->q($this->orderItem->item_uid) . ' AND a.seller_uid = ' . $this->db->q($this->orderItem->seller_uid) . ')',
			'(a.item_uid = ' . $this->db->q('0') . ' AND a.seller_uid = 0)',
			'(a.item_uid = ' . $this->db->q('0') . ' AND a.seller_uid = ' . $this->db->q($this->orderItem->seller_uid) . ')',

		);
		$filter    = array(
			'list.from'  => '#__sellacious_order_shiprates',
			'list.where' => array('(' . implode(' OR ' , $cond) . ')'),
			'order_id'   => (int) $orderId,
		);
		$shipRates = $this->helper->order->loadObjectList($filter);

		foreach ($shipRates as $rate)
		{
			$this->sellerShipmentTransactions($this->order, $rate);
		}

		// Credit back the coupon amount from shop/seller as applicable
		if ($coupon = $this->helper->order->getCoupon($orderId))
		{
			$this->couponTransaction($this->order, $coupon);
		}

		// If any extra or partial amount is being refunded, then adjust the balances through transactions
		$this->finalProcessTransaction($this->order, $this->orderItem);

		if ($this->payment->beneficiary_id > 0)
		{
			// Withdrawing from the seller/beneficiary, the total amount received
			$this->orderPaymentTransaction($this->order, $this->payment);

			if ($this->payment->fee_amount >= CURRENCY_PRECISION)
			{
				$this->paymentMethodFeeTransaction($this->order, $this->payment);
			}
		}

		// Rounding off payment total
		$this->roundingTotalTransaction($this->order, $this->payment);
	}

	/**
	 * Set Manual refund transactions, if applicable
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function setManualTransactions()
	{
		$orderId  = $this->order->id;
		$itemUid  = $this->orderItem->item_uid;
		$returns  = $this->getRmaStatuses($orderId, $itemUid);
		$isManual = $this->rmaRequest->manual_payment == 1;

		$tsNow = JFactory::getDate()->toSql();

		foreach ($returns as $return)
		{
			if (!$return->approval_status || abs($return->refunded_amount) < CURRENCY_PRECISION)
			{
				continue;
			}

			// Withdraw from seller
			$value = array(
				'order_id'   => $orderId,
				'user_id'    => $return->created_by,
				'context'    => 'user.id',
				'context_id' => $return->created_by,
				'reason'     => 'order.item.refund',
				'crdr'       => 'dr',
				'amount'     => $return->refunded_amount,
				'currency'   => $this->order->currency,
				'txn_date'   => $tsNow,
				'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_ORDER_AMOUNT_WITHDRAWN_SELLER', $this->order->order_number, $this->orderItem->item_uid, $this->rmaRequest->id),
				'state'      => TransactionHelper::STATE_APPROVED,
				'test_mode'  => $this->order->test_mode
			);

			/** @var  TransactionRecord  $record */
			$record = ArrayHelper::toObject($value, TransactionRecord::class);

			$this->add($record);

			$this->totalItemRefund = $this->totalItemRefund + $return->refunded_amount;
		}

		// Refund to customer when payment method owner has selected amount to be paid in ewallet
		if (!$isManual)
		{
			$value = array(
				'order_id'   => $orderId,
				'user_id'    => $this->order->customer_uid,
				'context'    => 'user.id',
				'context_id' => $this->order->customer_uid,
				'reason'     => 'order.item.refund',
				'crdr'       => 'cr',
				'amount'     => $this->totalItemRefund,
				'currency'   => $this->order->currency,
				'txn_date'   => $tsNow,
				'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_ORDER_AMOUNT_RECEIVED', $this->order->order_number, $this->orderItem->item_uid, $this->rmaRequest->id),
				'state'      => TransactionHelper::STATE_APPROVED,
				'test_mode'  => $this->order->test_mode
			);

			/** @var  TransactionRecord $record */
			$record = ArrayHelper::toObject($value, TransactionRecord::class);

			$this->add($record);
		}

		// Now refund the commission from seller for the item sold
		$this->sellerCommissionTransaction($this->order, $this->orderItem);
	}

	/**
	 * Method to get all statuses for RMA request of an order item
	 *
	 * @param   int     $orderId  Order id
	 * @param   string  $itemUid  Order item code
	 *
	 * @return  stdClass[]
	 *
	 * @since   2.4.0
	 */
	protected function getRmaStatuses($orderId, $itemUid)
	{
		return $this->helper->rmaRequest->getStatuses($orderId, $itemUid, $this->context);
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
			$reason = 'order.item.shoprule.' . $shoprule->type . '.refund';
			$note   = JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_SHOPRULE_ITEMS_CHARGES', $shoprule->title, $rate, $change, $order->order_number, $item->item_uid, $this->rmaRequest->id);
			$tags   = array('ORDER-ITEM:' . $item->item_uid);
		}
		else
		{
			$change = $shoprule->change;
			$rule   = $this->validateShopRule($shoprule, $order);

			if (!$rule)
			{
				return;
			}
			elseif ($rule instanceof stdClass)
			{
				$change = $shoprule->percent ? $change - $rule->change : $rule->change;
			}

			$amount = abs($change);
			$change = $change . ' ' . $order->currency;
			$reason = 'order.shoprule.' . $shoprule->type . '.refund';
			$note   = JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_SHOPRULE_ITEMS_CHARGES', $shoprule->title, $rate, $change, $order->order_number, $this->orderItem->item_uid, $this->rmaRequest->id);
			$tags   = array();
		}

		$txnData = array(
			'title'  => $shoprule->title,
			'change' => $change
		);

		if ($shoprule->type === 'tax')
		{
			$this->totalItemRefund = $this->totalItemRefund + $amount;

			if (isset($this->itemRefunds[$userId]))
			{
				$txnData['amount']            = $amount;
				$this->itemRefunds[$userId][] = $txnData;
			}
		}
		else
		{
			$this->totalItemRefund = $this->totalItemRefund - $amount;

			if (isset($this->itemRefunds[$userId]))
			{
				$txnData['amount']            = -$amount;
				$this->itemRefunds[$userId][] = $txnData;
			}
		}

		$value = array(
			'order_id'      => $order->id,
			'order_item_id' => $item ? $item->id : 0,
			'user_id'       => $userId,
			'context'       => 'shoprule.id',
			'context_id'    => $shoprule->id,
			'reason'        => $reason,
			'crdr'          => $shoprule->type === 'tax' ? 'dr' : 'cr',
			'amount'        => $amount,
			'currency'      => $order->currency,
			'txn_date'      => $tsNow,
			'notes'         => $note,
			'tags'          => $tags,
			'state'         => TransactionHelper::STATE_APPROVED,
			'test_mode'     => $order->test_mode
		);

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class);

		$this->add($record);
	}

	/**
	 * Get the transaction records to be created based on the sale made by the seller for an order/item
	 *
	 * @param   stdClass  $order  The order object
	 * @param   stdClass  $item   The order item object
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
		$note  = JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_ITEMS_PRICE', $basicPrice, $currency, $orderNum, $itemUid, $this->rmaRequest->id);

		$amount = abs($basicPrice) * $item->quantity;
		$value  = array(
			'order_id'      => $order->id,
			'order_item_id' => $item->id,
			'user_id'       => $item->seller_uid,
			'context'       => 'user.id',
			'context_id'    => $item->seller_uid,
			'reason'        => 'order.sale.refund',
			'crdr'          => 'dr',
			'amount'        => $amount,
			'currency'      => $currency,
			'txn_date'      => $tsNow,
			'notes'         => $note,
			'tags'          => array('ORDER-ITEM:' . $item->item_uid),
			'state'         => TransactionHelper::STATE_APPROVED,
			'test_mode'     => $order->test_mode
		);

		$this->totalItemRefund += $amount;

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class);

		$txnData = array(
			'title'  => $item->product_title . ($item->variant_id > 0 ? ' - ' . $item->variant_title : ''),
			'change' => $amount . ' ' . $order->currency,
			'amount' => $amount
		);

		$this->itemRefunds[$item->seller_uid][] = $txnData;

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
		$isAdmin = AccessHelper::allow('app.admin', 'com_sellacious', JFactory::getUser()->id);

		// Get commission transactions
		$filters      = array(
			'list.select'   => 'a.order_id, a.order_item_id, a.user_id, a.context, a.context_id, a.reason, a.amount, a.currency, a.test_mode',
			'order_id'      => $order->id,
			'order_item_id' => $item->id,
			'reason'        => 'order.item.sales_commission'
		);
		$transactions = $this->helper->transaction->loadAssocList($filters);

		foreach ($transactions as $txn)
		{
			$tsNow   = JFactory::getDate()->toSql();
			$note    = JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_COMMISSION_ITEMS_CHARGES', $txn['amount'] . ' ' . $order->currency, $order->order_number, $item->item_uid, $this->rmaRequest->id);
			$user_id = $txn['user_id'];

			$txn['reason']   .= '.refund';
			$txn['txn_date'] = $tsNow;
			$txn['notes']    = $note;
			$txn['tags']     = array('ORDER-ITEM:' . $item->item_uid);
			$txn['state']    = TransactionHelper::STATE_APPROVED;

			if ($user_id > 0 && $txn['context_id'] > 0)
			{
				$txn['crdr'] = 'cr';
			}
			else
			{
				$txn['crdr'] = 'dr';
			}

			/** @var  TransactionRecord  $record */
			$record = ArrayHelper::toObject($txn, TransactionRecord::class);

			// Add commission in refund summary for admin
			if ($user_id == 0 && $isAdmin)
			{
				$txnData = array(
					'title'  => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_COMMISSION_ITEMS_CHARGES_SUMMARY', $txn['amount'] . ' ' . $order->currency),
					'change' => '',
					'amount' => ''
				);

				$this->itemRefunds[$user_id][] = $txnData;
			}

			$this->add($record);
		}
	}

	/**
	 * Get the transaction records to be created based on the shipment of the order for all sellers involved
	 *
	 * @param   stdClass  $order  The order object
	 * @param   stdClass  $rate   The shipping amount distribution per seller involved
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function sellerShipmentTransactions($order, $rate)
	{
		$tsNow = JFactory::getDate()->toSql();
		$text  = 'COM_SELLACIOUS_NOTES_RETURN_SHIPRULE_CHARGES' . ($rate->item_uid ? '_ITEM' : '');
		$note  = JText::sprintf($text, $rate->rule_title, $order->id, $rate->item_uid, $this->rmaRequest->id);

		$orderItemId = 0;
		$amount      = $rate->amount;

		if ($rate->item_uid)
		{
			$orderItem   = isset($this->orderItems[$rate->item_uid]) ? $this->orderItems[$rate->item_uid] : null;
			$orderItemId = $orderItem ? $orderItem->id : $orderItemId;
		}
		elseif (!$this->validateShippingRule($rate))
		{
			return;
		}

		$amount = abs($amount);
		$value  = array(
			'order_id'      => $order->id,
			'order_item_id' => $orderItemId,
			'user_id'       => $rate->seller_uid,
			'context'       => 'user.id',
			'context_id'    => $rate->seller_uid,
			'reason'        => 'order.shippingrule.' . (int) $rate->rule_id . '.refund',
			'crdr'          => 'dr',
			'amount'        => $amount,
			'currency'      => $order->currency,
			'txn_date'      => $tsNow,
			'notes'         => $note,
			'tags'          => $rate->item_uid ? array('ORDER-ITEM:' . $rate->item_uid) : null,
			'state'         => TransactionHelper::STATE_APPROVED,
			'test_mode'     => $order->test_mode
		);

		$txnData = array(
			'title'  => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_SHIPRULE_TITLE', $rate->rule_title),
			'change' => $amount . ' ' . $order->currency,
			'amount' => $amount
		);

		$this->totalItemRefund += $amount;

		if (isset($this->itemRefunds[$rate->seller_uid]))
		{
			$this->itemRefunds[$rate->seller_uid][] = $txnData;
		}

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class);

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
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function couponTransaction($order, $coupon)
	{
		$cpnRecord  = $this->helper->coupon->getItem(array('coupon_code' => $coupon->code));
		$coupon     = (object) array_merge((array) $coupon, (array) $cpnRecord);
		$amount     = $coupon->amount;
		$percent    = substr($coupon->discount_amount, -1) == '%';
		$userId     = $coupon->seller_uid ?: 0;
		$cpnOnOrder = $this->validateCoupon($coupon, $order);

		if (!$cpnOnOrder)
		{
			return;
		}
		elseif ($cpnOnOrder instanceof stdClass)
		{
			$amount = $percent ? $amount - $cpnOnOrder->value : $cpnOnOrder->value;
		}

		$tsNow  = JFactory::getDate()->toSql();
		$value  = array(
			'order_id'   => $order->id,
			'user_id'    => $userId,
			'context'    => 'user.id',
			'context_id' => $userId,
			'reason'     => 'order.coupon.' . (int) $coupon->coupon_id . '.refund',
			'crdr'       => 'cr',
			'amount'     => abs($amount),
			'currency'   => $order->currency,
			'txn_date'   => $tsNow,
			'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_ORDER_ITEM_COUPON_USED', $order->order_number, $this->orderItem->item_uid, $coupon->code, $this->rmaRequest->id),
			'tags'       => null,
			'state'      => TransactionHelper::STATE_APPROVED,
			'test_mode'  => $order->test_mode
		);

		$txnData = array(
			'title'  => 'COUPON: '. $coupon->code,
			'change' => - abs($amount) . ' ' . $order->currency,
			'amount' => - abs($amount)
		);

		$this->totalItemRefund = $this->totalItemRefund - abs($amount);

		if (isset($this->itemRefunds[$userId]))
		{
			$this->itemRefunds[$userId][] = $txnData;
		}

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class);

		$this->add($record);
	}

	/**
	 * Get the return transaction records to be created based on the sale made by the seller for an order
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
			'reason'     => 'order.payment.refund',
			'crdr'       => 'cr',
			'amount'     => $this->totalItemRefund,
			'currency'   => $order->currency,
			'txn_date'   => $tsNow,
			'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_ORDER_AMOUNT_RECEIVED', $order->order_number, $this->orderItem->item_uid, $this->rmaRequest->id),
			'state'      => TransactionHelper::STATE_APPROVED,
			'test_mode'  => $payment->test_mode
		);

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class);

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
			'reason'     => 'order.payment_fee.' . $payment->handler . '.refund',
			'crdr'       => 'dr',
			'amount'     => abs($payment->fee_amount),
			'currency'   => $order->currency,
			'txn_date'   => JFactory::getDate()->toSql(),
			'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_ORDER_ITEM_PAYMENT_FEE', $order->order_number, $this->orderItem->item_uid, $payment->id, $this->rmaRequest->id),
			'state'      => TransactionHelper::STATE_APPROVED,
			'test_mode'  => $order->test_mode
		);

		/** @var  TransactionRecord  $record */
		$record = ArrayHelper::toObject($value, TransactionRecord::class);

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

		if ((count($this->orderItems) == 1 || $this->hasOrderFinalised()) && abs($roundingDiff) > CURRENCY_PRECISION)
		{
			$value = array(
				'order_id'   => $order->id,
				'user_id'    => $payment->beneficiary_id,
				'context'    => 'user.id',
				'context_id' => $payment->beneficiary_id,
				'reason'     => 'order.payment.rounding',
				'crdr'       => $roundingDiff < 0 ? 'cr' : 'dr',
				'amount'     => abs($roundingDiff),
				'currency'   => $order->currency,
				'txn_date'   => JFactory::getDate()->toSql(),
				'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_ORDER_PAYMENT_ROUNDING_DIFF', $order->order_number, $payment->id),
				'state'      => TransactionHelper::STATE_APPROVED,
				'test_mode'  => $order->test_mode
			);

			$txnData = array(
				'title'  => JText::_('COM_SELLACIOUS_ORDER_REFUND_BREAKDOWN_ROUNDING_DIFF'),
				'change' => $roundingDiff . ' ' . $order->currency,
				'amount' => $roundingDiff
			);

			$this->totalItemRefund = $this->totalItemRefund + $roundingDiff;

			if (isset($this->itemRefunds[$payment->beneficiary_id]))
			{
				$this->itemRefunds[$payment->beneficiary_id][] = $txnData;
			}

			/** @var  TransactionRecord  $record */
			$record = ArrayHelper::toObject($value, TransactionRecord::class, false);

			$this->add($record);
		}
	}

	/**
	 * Method to get total calculated refund
	 *
	 * @return  float
	 *
	 * @since   2.4.0
	 */
	public function getTotalItemRefund()
	{
		return $this->totalItemRefund;
	}

	/**
	 * Method to get total calculated refund separately for seller and admin
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getTotalItemRefunds()
	{
		$refunds          = $this->getItemRefunds(-1);
		$totalItemRefunds = array();

		foreach ($refunds as $userId => $userRefunds)
		{
			$totalItemRefunds[$userId] = array_sum(ArrayHelper::getColumn($userRefunds, 'amount'));
		}

		return $totalItemRefunds;
	}

	/**
	 * Method to get transactions which affect total refund amount
	 *
	 * @param    int    $userId  Id of the user for which transactions will be fetched
	 *                           (-1 = Userwise Refunds, 0 = Super User, null = All Refunds in one array)
	 *
	 * @return   array
	 *
	 * @since   2.4.0
	 */
	public function getItemRefunds($userId = null)
	{
		if (isset($userId) && isset($this->itemRefunds[$userId]))
		{
			return $this->itemRefunds[$userId];
		}

		if ($userId == -1 && isset($this->itemRefunds[$this->orderItem->seller_uid]) && isset($this->itemRefunds[0]))
		{
			return $this->itemRefunds;
		}

		return call_user_func_array('array_merge', $this->itemRefunds);
	}

	/**
	 * Get Current order item
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	public function getOrderItem()
	{
		return $this->orderItem ?: new stdClass();
	}

	/**
	 * Get Order items for the current order
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getOrderItems()
	{
		return $this->orderItems;
	}

	/**
	 * Get order item by id
	 *
	 * @param   int  $itemId  Id of the order item
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	public function getOrderItemById($itemId)
	{
		$found = null;

		foreach ($this->orderItems as $orderItem)
		{
			if ($orderItem->id == $itemId)
			{
				$found = $orderItem;
				break;
			}
		}

		return $found;
	}

	/**
	 * If any extra or partial amount is being refunded, then adjust the balances through transactions
	 *
	 * @param   stdClass  $order  Order object
	 * @param   stdClass  $item   Order item code
	 *
	 * @since   2.4.0
	 */
	protected function finalProcessTransaction($order, $item)
	{
		$orderId = $order->id;
		$itemUid = $item->item_uid;
		$returns = $this->getRmaStatuses($orderId, $itemUid);

		foreach ($returns as $return)
		{
			if ($return->refunded_amount < $return->total_amount)
			{
				// Partial refund
				$tsNow  = JFactory::getDate()->toSql();
				$userId = $return->created_by != $item->seller_uid ? 0 : $return->created_by;
				$diff   = $return->total_amount - $return->refunded_amount;

				$value = array(
					'order_id'   => $order->id,
					'user_id'    => $userId,
					'context'    => 'user.id',
					'context_id' => $userId,
					'reason'     => 'order.item.refund',
					'crdr'       => 'cr',
					'amount'     => $diff,
					'currency'   => $order->currency,
					'txn_date'   => $tsNow,
					'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_PARTIAL_REFUND_ADJUSTED', $order->order_number, $this->orderItem->item_uid, $this->rmaRequest->id),
					'state'      => TransactionHelper::STATE_APPROVED,
					'test_mode'  => $order->test_mode
				);

				/** @var  TransactionRecord  $record */
				$record = ArrayHelper::toObject($value, TransactionRecord::class);

				$this->add($record);

				$this->totalItemRefund = $this->totalItemRefund - $diff;
			}
			elseif ($return->refunded_amount > $return->total_amount)
			{
				// Extra refund
				$tsNow  = JFactory::getDate()->toSql();
				$userId = $return->created_by != $item->seller_uid ? 0 : $return->created_by;
				$diff   = $return->refunded_amount - $return->total_amount;

				$value = array(
					'order_id'   => $order->id,
					'user_id'    => $userId,
					'context'    => 'user.id',
					'context_id' => $userId,
					'reason'     => 'order.item.refund',
					'crdr'       => 'dr',
					'amount'     => $diff,
					'currency'   => $order->currency,
					'txn_date'   => $tsNow,
					'notes'      => JText::sprintf('COM_SELLACIOUS_NOTES_RETURN_EXTRA_REFUND_ADJUSTED', $order->order_number, $this->orderItem->item_uid, $this->rmaRequest->id),
					'state'      => TransactionHelper::STATE_APPROVED,
					'test_mode'  => $order->test_mode
				);

				/** @var  TransactionRecord  $record */
				$record = ArrayHelper::toObject($value, TransactionRecord::class);

				$this->add($record);

				$this->totalItemRefund = $this->totalItemRefund + $diff;
			}
		}
	}

	/**
	 * Whether to check shipping is to be included in totals or not
	 *
	 * @param  bool  $checkShipping
	 *
	 * @since   2.4.0
	 */
	public function setCheckShipping($checkShipping)
	{
		$this->checkShipping = $checkShipping;
	}

	/**
	 * Check whether all order items except the current item, has reached the final status (returned or cancelled)
	 *
	 * @param   int  $sellerUid  If mentioned, look up items of particular seller
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function hasOrderFinalised($sellerUid = null)
	{
		$finalised = array();

		foreach ($this->orderItems as $itemUid => $orderItem)
		{
			// Ignore current item
			if (($sellerUid > 0 && $orderItem->seller_uid != $sellerUid) || $itemUid == $this->orderItem->item_uid)
			{
				continue;
			}

			$new         = $this->helper->order->getStatus($this->order->id, $itemUid);
			$finalised[] = $new->s_type === $this->approvalStatus;
		}

		return !in_array(false, $finalised, true);
	}

	/**
	 * Get validated shop rule after applying it on current order and order item
	 *
	 * @param   stdClass  $shopRule    Object containing information about the shop rule
	 * @param   stdClass  $order       Object containing information about the order
	 * @param   boolean   $forceCheck  Whether to forcefully check that order has finalised or not
	 *
	 * @return  stdClass|boolean  Shop rule object after it is manually applied on order/order item
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function validateShopRule($shopRule, $order, $forceCheck = false)
	{
		if ($shopRule && $order && count($this->orderItems) > 1)
		{
			$notFinalised = !$this->hasOrderFinalised();

			if ($forceCheck && $notFinalised)
			{
				return false;
			}

			// If rule is cart wise and is not a percentage rule, then dont include this transaction until all other order items are returned
			if (!$shopRule->percent && $notFinalised)
			{
				return false;
			}

			$o    = new Order($order->id, array($this->orderItem->item_uid));
			$rule = $o->applyShopRule($shopRule);

			if (!$rule || abs($rule->change) < CURRENCY_PRECISION)
			{
				return false;
			}

			return $rule;
		}

		return true;
	}

	/**
	 * Check whether shipping rule should be included in the batch
	 *
	 * @param   stdClass  $shipRate  Object containing shipping amount information
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function validateShippingRule($shipRate)
	{
		if ($shipRate && !$shipRate->item_uid && count($this->orderItems) > 1)
		{
			// If cart wise shipping, then dont include this transaction until all other order items are returned
			if (!$this->hasOrderFinalised($shipRate->seller_uid))
			{
				return false;
			}

			$config  = ConfigHelper::getInstance('com_sellacious');
			$batch   = $config->get('shipping_calculation_batch', 'cart');
			$include = $config->get('est_refund_include_shipping', true);

			$isCartShipping  = $this->order->shipping_rule_id && $shipRate->rule_id == $this->order->shipping_rule_id;
			$groupedBySeller = $isCartShipping && $batch == 'seller';

			// If Shipping is cart-wise, calculation is grouped by seller,
			// then exclude shipping if all other items are not returned (if configured so)
			if ($this->checkShipping && $groupedBySeller && !$include && !$this->hasOrderFinalised())
			{
				return false;
			}
		}

		return true;
	}

	/**
	 * Get validated coupon after applying it on current order
	 *
	 * @param   stdClass  $coupon  Object containing information about the coupon
	 * @param   stdClass  $order   Object containing information about the order
	 *
	 * @return  boolean|stdClass  Coupon object after it is manually applied on order/order item
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function validateCoupon($coupon, $order)
	{
		if ($coupon && $order)
		{
			$percent = substr($coupon->discount_amount, -1) == '%';
			$userId  = $coupon->seller_uid ?: 0;

			// If its not a percentage rule, then dont include this transaction until all other order items are returned
			if (!$percent && !$this->hasOrderFinalised($userId))
			{
				return false;
			}

			if (count($this->orderItems) > 1)
			{
				$o   = new Order($order->id, array($this->orderItem->item_uid));
				$cpn = $o->applyCoupon($coupon);

				if ($cpn)
				{
					return $cpn;
				}
			}
		}

		return true;
	}
}
