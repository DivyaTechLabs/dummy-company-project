<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Sellacious\Order;

use Exception;
use JDatabaseDriver;
use JDatabaseQuery;
use Joomla\CMS\Factory;
use Joomla\Event\Event;
use Joomla\Registry\Registry;
use JTable;
use Sellacious\Config\ConfigHelper;
use Sellacious\Template\InvoiceNumberPatternTemplate;
use SellaciousHelper;
use SellaciousTable;

// No direct access.
defined('_JEXEC') or die;

/**
 * Sellacious Invoice Object.
 *
 * @since   1.7.0
 */
class Invoice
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
	 * @since  2.4.0
	 */
	protected $helper;

	/**
	 * @var  integer
	 *
	 * @since   2.4.0
	 */
	protected $invoiceId;

	/**
	 * @var  integer
	 *
	 * @since   1.7.0
	 */
	protected $orderId;

	/**
	 * @var  integer
	 *
	 * @since   1.7.0
	 */
	protected $sellerUid;

	/**
	 * @var  string[]
	 *
	 * @since   2.4.0
	 */
	protected $itemUids;

	/**
	 * @var  Registry
	 *
	 * @since   1.7.0
	 */
	protected $invoiceData;

	/**
	 * @param   int              $orderId    The order id
	 * @param   int              $sellerUid  The seller user id
	 * @param   string|string[]  $itemUids   The item uid
	 * @param   int              $invoiceId  Id of the invoice
	 *
	 * @since   1.7.0
	 */
	public function __construct($orderId, $sellerUid = 0, $itemUids = null, $invoiceId = null)
	{
		$this->dbo = Factory::getDbo();

		try
		{
			$this->helper = SellaciousHelper::getInstance();
		}
		catch (Exception $e)
		{
		}

		$this->orderId   = (int) $orderId;
		$this->sellerUid = (int) $sellerUid;
		$this->itemUids  = is_array($itemUids) ? $itemUids : array_filter(explode(',', $itemUids));
		$this->itemUids  = array_filter($this->itemUids);

		if ($invoiceId > 0)
		{
			$this->invoiceId = (int) $invoiceId;
		}
	}

	/**
	 * Save Invoice data for an order
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function save()
	{
		$orderStatus = $this->helper->order->getStatus($this->orderId);
		$sellerWise  = $orderStatus->seller_uid > 0;

		// Invoice for seller-wise order status
		if ($sellerWise)
		{
			return $this->saveSellerWise();
		}

		// No order status, no invoices
		if (!$orderStatus->s_id)
		{
			return false;
		}

		// Invoice for item-wise order status
		return $this->saveItemWise();
	}

	/**
	 * Method to store invoice data on the database
	 *
	 * @return  JTable
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function store()
	{
		$now            = \JFactory::getDate();
		$returnStatus   = $this->helper->order->getStatusId('return_placed', true, 'order.physical');
		$exchangeStatus = $this->helper->order->getStatusId('exchange_placed', true, 'order.physical');
		$itemUids       = $this->itemUids;
		$dispatcher     = $this->helper->core->loadPlugins();

		$filters = [];

		if ($this->sellerUid)
		{
			$filters[] = 'a.seller_uid = ' . $this->sellerUid;
		}

		if ($itemUids)
		{
			$filters[] = 'a.item_uid IN ("' . implode('","', $itemUids) . '")';
		}

		$item   = $this->helper->order->getItem($this->orderId);
		$oItems = $this->helper->order->getOrderItems($this->orderId, null, $filters);

		// Re-calculate for each seller product
		$item->product_total             = 0;
		$item->product_taxes             = 0;
		$item->product_discounts         = 0;
		$item->product_subtotal          = 0;
		$item->product_shipping_subtotal = 0;

		foreach ($oItems as $oi)
		{
			$productBasic   = $oi->basic_price * $oi->quantity;
			$taxAmount      = $oi->tax_amount * $oi->quantity;
			$discountAmount = $oi->discount_amount * $oi->quantity;

			$item->product_total             += $productBasic;
			$item->product_taxes             += $taxAmount;
			$item->product_discounts         += $discountAmount;
			$item->product_shipping_subtotal += $oi->shipping_subtotal;
			$item->product_subtotal          += $productBasic + $taxAmount - $discountAmount;

			$oi->return_available   = false;
			$oi->exchange_available = false;

			$iStatus = $this->helper->order->getStatus($oi->order_id, $oi->item_uid);

			// Return and exchange is only available after certain status such as 'delivered'. We need to check! Not just last updated!!
			if ($lastUpdated = $iStatus->created)
			{
				$statuses = $this->helper->order->getStatuses('order.' . $oi->product_type, $iStatus->status, true);

				if (in_array($returnStatus, $statuses))
				{
					$oDate                = \JFactory::getDate($lastUpdated);
					$returnDate           = $oDate->add(new \DateInterval('P' . (int) $oi->return_days . 'D'));
					$oi->return_date      = $returnDate->format('Y-m-d H:i:s');
					$oi->return_available = strtotime($returnDate) > strtotime($now);
				}

				if (in_array($exchangeStatus, $statuses))
				{
					$oDate                  = \JFactory::getDate($lastUpdated);
					$exchangeDate           = $oDate->add(new \DateInterval('P' . (int) $oi->exchange_days . 'D'));
					$oi->exchange_date      = $exchangeDate->format('Y-m-d H:i:s');
					$oi->exchange_available = strtotime($exchangeDate) > strtotime($now);
				}
			}
		}

		$item = new Registry($item);

		$item->set('items', $oItems);
		$item->set('status', $this->helper->order->getStatus($this->orderId));
		$item->set('coupon', $this->helper->order->getCoupon($this->orderId, $this->sellerUid));

		$item->set('payment', $this->getPaymentInfo());
		$item->set('eproduct_delivery', $this->helper->order->getEproductDelivery($this->orderId));

		$invoice = SellaciousTable::getInstance('Invoice');

		$dispatcher->trigger('onInvoiceBeforeSave', array('com_sellacious.order', &$item));

		$data    = [
			'order_id'     => $this->orderId,
			'seller_uid'   => $this->sellerUid,
			'item_uid'     => implode(',', $itemUids),
			'invoice_data' => $item->toString(),
		];

		$invoice->bind($data);
		$invoice->check();
		$invoice->store();

		// Generate invoice number
		$invoiceNum = $this->generateNumber($invoice->get('id'));

		$invoice->set('invoice_number', $invoiceNum);
		$invoice->check();
		$invoice->store();

		return $invoice;
	}

	/**
	 * Method to get invoice
	 *
	 * @return  Registry
	 *
	 * @throws  Exception
	 *
	 * @since   1.7.0
	 */
	public function getInvoiceData()
	{
		if (isset($this->invoiceData))
		{
			return $this->invoiceData;
		}

		$invoice = $this->getItem();

		if (!$invoice->get('id'))
		{
			return new Registry;
		}

		$this->invoiceData = new Registry($invoice->get('invoice_data', ''));

		// Make invoice number available in invoice data itself
		$this->invoiceData->set('invoice_number', $invoice->get('invoice_number'));

		if (!$this->invoiceData->get('payment'))
		{
			$this->invoiceData->set('payment', $this->getPaymentInfo());
		}

		// Filter items based on constructor arguments
		$this->filterItems();

		// Sort items seller-wise, if applicable
		$this->sortItems();

		return $this->invoiceData;
	}

	/**
	 * Method to get invoice record
	 *
	 * @return  JTable
	 *
	 * @since   2.4.0
	 */
	public function getItem()
	{
		$invoice = SellaciousTable::getInstance('Invoice');

		if ($this->invoiceId > 0)
		{
			$keys = ['id' => $this->invoiceId];
		}
		else
		{
			$keys = [
				'order_id'   => $this->orderId,
				'seller_uid' => $this->sellerUid ?: 0
			];
		}

		$invoice->load($keys);

		return $invoice;
	}

	/**
	 * Get all invoices for the order
	 *
	 * @return  self[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getAll()
	{
		$invoices = [];
		$query    = $this->getListQuery();

		$this->dbo->setQuery($query);

		$records = $this->dbo->loadObjectList();

		// If no records found with invoice number, then fetch legacy invoices
		if (!$records)
		{
			$legacy = $this->getListQuery(true);

			$this->dbo->setQuery($legacy, 0, 1);

			$records = $this->dbo->loadObjectList();
		}

		// Constructor has multiple arguments, so we have to manually create invoice objects for each record found
		foreach ($records as $record)
		{
			$invoices[] = new self($this->orderId, $this->sellerUid, $this->itemUids, $record->id);
		}

		return $invoices;
	}

	/**
	 * Get content as HTML from data saved for Invoice
	 *
	 * @param   string  $userType  Type of user for whom invoice is being generated
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function getHtml($userType = null)
	{
		$html = '';
		$data = $this->getInvoiceData();

		if ($data->get('id') && $data->get('items'))
		{
			$record    = $this->getItem();
			$invoiceId = $record->get('id');
			$options   = ['invoice_id' => $invoiceId];

			if ($userType)
			{
				$options['user_type'] = $userType;
			}

			if ($this->itemUids)
			{
				$options['item_uid'] = $this->itemUids;
			}

			if ($this->sellerUid)
			{
				$options['seller_uid'] = $this->sellerUid;
			}

			$html = $this->helper->order->renderViewTemplate('pdf', $data, $options);
		}

		return $html;
	}

	/**
	 * Get Invoices list query
	 *
	 * @param   boolean  $legacy  Whether to get invoices with invoice numbers (latest) or the older way (legacy)
	 *
	 * @return  JDatabaseQuery
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function getListQuery($legacy = false)
	{
		$query = $this->dbo->getQuery(true);
		$query->select('a.*')
			->from($this->dbo->qn('#__sellacious_order_invoices', 'a'))
			->where('a.order_id = ' . $this->orderId);

		$sellerClause = 'a.seller_uid = ' . $this->sellerUid ?: 0;
		$itemClause   = 'a.item_uid = ' . $this->dbo->q(implode(',', $this->itemUids));

		if ($legacy)
		{
			$query->where($sellerClause);

			if ($this->itemUids)
			{
				$query->where($itemClause);
			}
		}
		else
		{
			$query->where('a.invoice_number != ' . $this->dbo->q(''));

			// Either filter by items (for itemised status) or seller (for seller-wise status)
			if ($this->itemUids)
			{
				$query->where($itemClause);
			}
			elseif ($this->sellerUid)
			{
				$status = $this->helper->order->getStatus($this->orderId, null, $this->sellerUid);

				if ($status->s_id)
				{
					$query->where($sellerClause);
				}
			}
		}

		return $query;
	}

	/**
	 * Save Invoice data for an order which has item-wise statuses
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function saveItemWise()
	{
		$config     = ConfigHelper::getInstance('com_sellacious');
		$statusIds  = (array) $config->get('invoice_order_status');
		$db         = Factory::getDbo();
		$where      = $this->itemUids ? ['a.item_uid IN (' . implode(',', $db->q($this->itemUids)) . ')'] : [];
		$orderItems = $this->helper->order->getOrderItems($this->orderId, null, $where, 'item_uid');

		$matchingItems = [];
		$filter        = [
			'list.from' => '#__sellacious_statuses',
			'id'        => $statusIds
		];
		$statuses      = $this->helper->order->loadObjectList($filter, 'context');

		foreach ($orderItems as $orderItem)
		{
			$ctx = 'order.' . $orderItem->product_type;

			if (!isset($statuses[$ctx]))
			{
				// If status is not configured, then invoice will be created when order is placed
				$statuses[$ctx] = $this->helper->order->loadObject([
						'list.from'   => '#__sellacious_statuses',
						'list.select' => 'a.id',
						'context'     => $ctx,
						'type'        => 'order_placed'
					]
				);
			}

			$orderStatus = $this->helper->order->getStatus($this->orderId, $orderItem->item_uid);

			// Invoice will be created for items whose status match with the config
			if ($statuses[$ctx] && $orderStatus->s_id == $statuses[$ctx]->id)
			{
				$matchingItems[] = $orderItem->item_uid;
			}
		}

		if (!$matchingItems)
		{
			return false;
		}

		$this->itemUids = $matchingItems;
		$record         = $this->store();

		return $record->get('id') > 0;
	}

	/**
	 * Save Invoice data for an order which has seller-wise statuses
	 *
	 * @return  boolean
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function saveSellerWise()
	{
		$config    = ConfigHelper::getInstance('com_sellacious');
		$statusIds = (array) $config->get('invoice_order_status');
		$matching  = [];

		if ($this->sellerUid)
		{
			$sellerUserIds = [$this->sellerUid];
		}
		else
		{
			$sellers       = $this->helper->order->getSellers($this->orderId, null, 'seller_uid');
			$sellerUserIds = array_keys($sellers);
		}

		if (!$statusIds)
		{
			// If status is not configured, then invoice will be created when order is placed
			$statusIds[] = $this->helper->order->loadResult([
					'list.from'   => '#__sellacious_statuses',
					'list.select' => 'a.id',
					'context'     => 'order',
					'type'        => 'order_placed'
				]
			);
		}

		foreach ($sellerUserIds as $sellerUserId)
		{
			$orderStatus = $this->helper->order->getStatus($this->orderId, null, $sellerUserId);

			// Store invoice data on particular status
			if (in_array($orderStatus->s_id, $statusIds))
			{
				$matching[] = $sellerUserId;
			}
		}

		if (!$matching)
		{
			return false;
		}

		$invoiceIds = [];

		foreach ($matching as $sellerUid)
		{
			$this->sellerUid = $sellerUid;
			$record          = $this->store();

			if ($id = $record->get('id'))
			{
				$invoiceIds[] = $id;
			}
		}

		return count($invoiceIds) > 0;
	}

	/**
	 * Build an invoice number for the given order/invoice
	 *
	 * @param   int  $invoiceId  Invoice Id
	 *
	 * @return  string
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function generateNumber($invoiceId)
	{
		$config  = ConfigHelper::getInstance('com_sellacious');
		$pattern = strtoupper($config->get('invoice_number_pattern', 'INV{USERID}-{HASH}{YY}{M}{D}-{INVID}'));
		$order   = $this->helper->order->getItem($this->orderId);
		$order   = new Registry($order);

		$event = new Event('');
		$event->setArgument('order', $order);
		$event->setArgument('invoice_id', $invoiceId);

		$template = new InvoiceNumberPatternTemplate($event);

		return $template->parse($pattern);
	}

	/**
	 * Filter out invoice items based on set conditions
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function filterItems()
	{
		// If there is no filtering, then we have nothing to do
		if (!$this->invoiceData instanceof Registry || (!$this->sellerUid && !$this->itemUids))
		{
			return;
		}

		$items    = $this->invoiceData->get('items');
		$filtered = [];

		foreach ($items as $item)
		{
			$sellerNotMatch = $this->sellerUid && $item->seller_uid != $this->sellerUid;
			$itemNotMatch   = $this->itemUids && !in_array($item->item_uid, $this->itemUids);

			if (!$sellerNotMatch && !$itemNotMatch)
			{
				$filtered[] = $item;
			}
		}

		$this->invoiceData->set('items', $filtered);
	}

	/**
	 * If there are items of more than one seller, then sort them seller-wise
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function sortItems()
	{
		$items = $this->invoiceData->get('items');

		if (count($items) > 1)
		{
			$sorted = [];

			// Group items by seller and sort them accordingly
			foreach ($items as $item)
			{
				if (!$this->helper->product->parseCode($item->item_uid, $pId, $vId, $sUid))
				{
					continue;
				}

				$sorted[$sUid][] = $item;
			}

			// If there's only items of one seller, then there's no point of sorting
			if (count(array_keys($sorted)) == 1)
			{
				return;
			}

			$sorted = array_reduce($sorted, 'array_merge', []);

			if ($sorted)
			{
				$this->invoiceData->set('items', $sorted);
			}
		}
	}

	/**
	 * Get information of payment.
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	protected function getPaymentInfo()
	{
		$keys = [
			'context'    => 'order',
			'order_id'   => $this->orderId,
			'list.where' => 'a.state > 0',
		];

		$paymentInfo = $this->helper->payment->loadObject($keys);

		return $paymentInfo;
	}
}
