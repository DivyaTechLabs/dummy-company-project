<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use Sellacious\Media\File\MediaFileHelper;
use Sellacious\User\UserHelper;

defined('_JEXEC') or die;

/**
 * Methods supporting a list of order items
 *
 * @since  2.4.0
 */
class SellaciousModelOrderItems extends SellaciousModelList
{
	/**
	 * @var    bool
	 *
	 * @since  2.4.0
	 */
	protected $allow_status_edit = true;

	/**
	 * Constructor
	 *
	 * @param   array  $config  An optional associative array of configuration settings
	 *
	 * @see     JControllerLegacy
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'a.product_title',
				'a.product_listing_type',
				'a.quantity',
				'list_price',
				'a.basic_price',
				'a.shipping_rule',
				'a.shipping_amount',
				'a.tax_amount',
				'a.discount_amount',
				'a.sub_total',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Method to auto-populate the model state.
	 *
	 * @param   string  $ordering   An optional ordering field.
	 * @param   string  $direction  An optional direction (asc|desc).
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		parent::populateState($ordering, $direction);

		$orderId = $this->app->input->getInt('order_id');
		$this->setState('com_sellacious.orderstatusform.order_id', $orderId);

		$fulfilmentStatuses = $this->app->input->get('fulfilment_statuses');
		$this->setState('com_sellacious.orderitems.fulfilment_statuses', $fulfilmentStatuses);

		// Show all items, no limit
		$this->setState('list.limit', 0);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   2.4.0
	 */
	protected function getListQuery()
	{
		$me    = JFactory::getUser();
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$model    = SellaciousModel::getInstance('Orders', 'SellaciousModel');
		$allowAll = $this->helper->access->check('order.list');

		$query->select('a.*, (a.list_price + a.variant_price) as list_price')
			->from($db->qn('#__sellacious_order_items', 'a'));

		$query->select('shipper, tracking_url, tracking_number, ship_date, item_serial, ship_notes')
			->select('source_address, source_district, source_state, source_country, source_zip')
			->join('left', '#__sellacious_order_shipments s USING (order_id, item_uid)')
			->group('a.id, a.order_id, a.item_uid');

		$fulfilmentStatuses = $this->getState('com_sellacious.orderitems.fulfilment_statuses');
		$fulfilmentStatuses = array_filter(explode('.', $fulfilmentStatuses));

		if (count($fulfilmentStatuses) > 0)
		{
			$nxtStatusLike = array_map(function ($status) use ($db) {
				return 'ss.allow_change_to LIKE ' . $db->q('%"' . $status . '"%');
			}, $fulfilmentStatuses);
			$nxtStatusLike = implode(' OR ', $nxtStatusLike);

			$query->select(sprintf("CASE WHEN %s THEN (FLOOR(HOUR(TIMEDIFF(NOW(), os.created)) / 24)) END AS last_updated", $nxtStatusLike))
				->join('left', '#__sellacious_order_status AS os ON os.order_id = a.order_id AND os.state = 1 AND (a.item_uid = os.item_uid OR a.seller_uid = os.seller_uid)')
				->join('left', '#__sellacious_statuses AS ss ON ss.id = os.status');
		}

		if ($seller_uid = $allowAll ? $model->getState('filter.seller_uid') : (int) $me->id)
		{
			$query->where('a.seller_uid = ' . (int) $seller_uid);
		}

		if ($search = $this->getState('filter.search'))
		{
			$textSearch = $db->quote('%' . str_replace(' ', '%', $db->escape(trim($search), true) . '%'));
			$query->where('(a.product_title = '. $db->q($search) .
			              ' OR a.seller_company LIKE '. $textSearch .
			              ' OR a.seller_name LIKE '. $textSearch . ')');
		}

		$orderId = (int) $this->getState('com_sellacious.orderstatusform.order_id');

		if ($orderId)
		{
			$query->where('a.order_id = ' . $orderId);
		}
		else
		{
			// Fallacy if order id is not present
			$query->where('0 = 1');
		}

		$ordering = $this->state->get('list.fullordering', 'a.product_title ASC');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

		return $query;
	}

	/**
	 * Method to get order details
	 *
	 * @param   int  $orderId
	 *
	 * @return  stdClass
	 *
	 * @since   2.4.0
	 */
	public function getOrderDetails($orderId)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);
		$query->select('a.id, a.order_number, a.currency as order_currency, a.cart_taxes, a.cart_discounts, a.test_mode, a.params, a.checkout_forms')
			->from($db->qn('#__sellacious_orders', 'a'))
			->where('a.id = ' . (int) $orderId);

		$db->setQuery($query);

		$order                 = $db->loadObject();
		$order->params         = new Registry($order->params);
		$order->checkout_forms = json_decode($order->checkout_forms);

		return $order;
	}

	/**
	 * Process order items
	 *
	 * @param   stdClass[]  $items
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processList($items)
	{
		if (count($items) == 0)
		{
			return array();
		}

		/** @var  SellaciousTableOrderItem  $oiTable */
		$oiTable = $this->getTable('OrderItem');

		$shipHandlers = $this->helper->shipping->getHandlers();

		foreach ($items as $item)
		{
			$oiTable->parseJson($item);

			$item->package_items = null;

			if ($item->product_type == 'package')
			{
				$filters = array(
					'list.select' => 'a.*',
					'list.from'   => '#__sellacious_order_package_items',
					'list.where'  => 'a.order_item_id = ' . (int) $item->id,
				);

				$item->package_items = (array) $this->helper->order->loadObjectList($filters);
			}

			$params   = new Registry($item->params);
			$qtyTitle = $params->get('quantity_title');
			$qtyTitle = $qtyTitle ? ' (' . $qtyTitle . ')' : $qtyTitle;

			$item->quantity_title = $qtyTitle;

			$item->title  = trim(sprintf('%s - %s', $item->product_title, $item->variant_title), ' -');
			$item->status = $this->helper->order->getStatus($item->order_id, $item->item_uid);


			// If status change is order wise, then do not allow to change status
			if (!$item->status->id)
			{
				$item->status = $this->helper->order->getStatus($item->order_id, null, $item->seller_uid);
			}

			// Process status and set the relevant status title
			$this->helper->rmaRequest->processOrderStatus($item->status, $item->order_id, $item->item_uid);

			// Shipment label supported?
			$handler               = $item->shipping_handler;
			$item->label_supported = $handler && isset($shipHandlers[$handler]) && $shipHandlers[$handler]->printLabelSupported;

			$item->shipment_label_path = null;

			if ($file = MediaFileHelper::getFile('order_items', $item->id, 'shipping'))
			{
				$item->shipment_label_path = $file->getUrl(true);
			}
		}

		$viewConfig    = $this->helper->order->getViewConfig();
		$orderStatuses = $viewConfig->get('order_view_status', array());

		if (count($orderStatuses) > 0)
		{
			$orderStatusTypes = $this->helper->order->getStatusTypesById($orderStatuses);
			$items            = array_filter($items, function ($item) use ($orderStatusTypes) {
				return in_array($item->status->s_type, $orderStatusTypes);
			});
		}

		$orderId     = (int) $this->getState('com_sellacious.orderstatusform.order_id');
		$orderStatus = $this->helper->order->getStatus($orderId);

		if ($orderStatus->s_type == 'order_placed')
		{
			$this->allow_status_edit = false;
		}

		return parent::processList($items);
	}
}
