<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\ListView\ListTableFactory;
use Sellacious\Media\File\MediaFileHelper;
use Sellacious\Order\Invoice;
use Sellacious\TestMode\TestModeHelper;

/**
 * Methods supporting a list of Sellacious records.
 *
 * @since  1.0.0
 */
class SellaciousModelOrders extends SellaciousModelList
{
	/**
	 * @var  stdClass[]
	 *
	 * @since   1.0.0
	 */
	protected $items;

	/**
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $orderStatuses;

	/**
	 * Constructor
	 *
	 * @param   array  $config  An array of configuration options (name, state, dbo, table_path, ignore_request).
	 *
	 * @see     JModelList
	 * @since   1.0.0
	 */
	public function __construct(array $config)
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'a.id',
				'a.order_number',
				'a.customer_name',
				'a.st_company',
				'order_items',
				'manufacturers',
				'a.created',
				'ss.title',
				'op.method_name',
				'fulfilment_pending',
				'cu.amount',
				'a.cart_taxes',
				'a.cart_discounts',
				'a.product_subtotal',
				'a.product_shipping',
				'a.grand_total',
			);
		}

		parent::__construct($config);

		$this->setViewStates();
	}

	/**
	 * Set view global/category settings as states
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function setViewStates()
	{
		$config               = ConfigHelper::getInstance('com_sellacious');
		$viewConfig           = $this->helper->order->getViewConfig();
		$this->orderStatuses  = $viewConfig->get('order_view_status', array());

		$dataTable = ListTableFactory::getInstance('orders_config');
		$dataTable->setManifestPath('components/com_sellacious/models/manifests/orders-config-listviewtable.xml');

		$defaultColumns = $dataTable->getDefaultValues();
		$defaultActions = array(
			'history',
			'invoice',
			'transaction',
			'receipt',
			'resend_email_customer',
			'resend_email_seller',
			'resend_email_admin',
			'invoice_customer',
			'invoice_seller',
			'invoice_admin',
		);

		$defaultDeleteOptions = array('delete_with_transaction', 'delete_without_transaction');

		if (!$this->getState('list.columns', ''))
		{
			$cols = $viewConfig->get('order_view_columns', $defaultColumns) ?: $defaultColumns;

			$this->setState('list.columns', $cols);
		}

		if (!$this->getState('filter.status', ''))
		{
			$this->setState('filter.status', $this->orderStatuses);
		}

		$this->setState('list.actions', $viewConfig->get('order_view_actions', $defaultActions));
		$this->setState('list.show_export', $viewConfig->get('show_export_orders', 1));
		$this->setState('list.show_preferred_currency', $viewConfig->get('show_preferred_currency', 1));
		$this->setState('list.show_modify_report', $viewConfig->get('show_modify_report', 1));
		$this->setState('list.delete_order_options', $viewConfig->get('delete_orders', $defaultDeleteOptions));
		$this->setState('list.fulfilment_pending_status', $viewConfig->get('fulfilment_pending_status', array('9', '43', '48')));
		$this->setState('list.badge_click_action', $viewConfig->get('badge_click_action', '1'));
	}

	/**
	 * Get the filter form
	 *
	 * @param   array   $data     data
	 * @param   boolean $loadData load current data
	 *
	 * @return  JForm/false  the JForm object or false
	 *
	 * @since   1.0.0
	 */
	public function getFilterForm($data = array(), $loadData = true)
	{
		$form = parent::getFilterForm($data, $loadData);

		if ($form instanceof JForm)
		{
			if (!$this->helper->access->check('order.list'))
			{
				$form->removeField('seller_uid', 'filter');
			}

			if (count($this->orderStatuses) > 0)
			{
				$statusTypes = $this->helper->order->getStatusTypesById($this->orderStatuses);

				if (count($statusTypes) == 1)
				{
					$form->removeField('status', 'filter');
				}
				else
				{
					$form->setFieldAttribute('status', 'status_type', implode(',', $statusTypes), 'filter');
				}
			}

			// Display only those sortable columns which are from the selected list of columns in the orders report
			$selectedCols = $form->getValue('columns', 'list', array());

			if ($selectedCols)
			{
				$dataTable = ListTableFactory::getInstance('orders_config');
				$dataTable->setManifestPath('components/com_sellacious/models/manifests/orders-config-listviewtable.xml');

				$columns  = $dataTable->getSortableValues();
				$skipCols = array_diff($columns, $selectedCols);

				$form->setFieldAttribute('fullordering', 'exclude', implode(',', $skipCols), 'list');
			}
		}

		return $form;
	}

	/**
	 * Method to preprocess the form
	 *
	 * @param   JForm   $form   A form object.
	 * @param   mixed   $data   The data expected for the form.
	 * @param   string  $group  The name of the plugin group to import (defaults to "content").
	 *
	 * @return  void
	 *
	 * @throws  Exception  if there is an error loading the form.
	 *
	 * @since   2.4.0
	 */
	protected function preprocessForm(\JForm $form, $data, $group = 'sellacious')
	{
		if (!$this->getState('list.show_preferred_currency', 1))
		{
			$form->setFieldAttribute('currency', 'type', 'hidden', 'list');
		}

		if (!$this->getState('list.show_modify_report', 1))
		{
			// Don't show the "Modify Report" filter, if disabled in the config
			$form->removeField('columns', 'list');
		}

		parent::preprocessForm($form, $data, $group);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   1.0.0
	 */
	protected function getListQuery()
	{
		$me    = JFactory::getUser();
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('a.*')
			->from($db->qn('#__sellacious_orders', 'a'));

		if ($this->helper->access->check('order.list'))
		{
			if ($seller_uid = $this->state->get('filter.seller_uid'))
			{
				$query->where('oi.seller_uid = ' . (int) $seller_uid)
					->group('a.id');
			}
		}
		elseif ($this->helper->access->check('order.list.own'))
		{
			$query->where('oi.seller_uid = ' . (int) $me->id)
				->group('a.id');
		}
		else
		{
			// Fallacy
			return $query->where('0 = 1');
		}

		$query->select('COUNT(DISTINCT oi.id) AS order_items, GROUP_CONCAT(DISTINCT CONCAT_WS("-", oi.manufacturer_id, oi.manufacturer_title)) AS manufacturers')
			->join('left', '#__sellacious_order_items AS oi ON oi.order_id = a.id');

		$query->select('cu.amount AS coupon_amount, cu.code AS coupon_code')
			->join('left', '#__sellacious_coupon_usage AS cu ON cu.order_id = a.id');

		$fulfilmentStatuses = $this->getState('list.fulfilment_pending_status');

		if (count($fulfilmentStatuses) > 0)
		{
			$nxtStatusLike = array_map(function ($status) use ($db) {
				return 'ss.allow_change_to LIKE ' . $db->q('%"' . $status . '"%');
			}, $fulfilmentStatuses);
			$nxtStatusLike = implode(' OR ', $nxtStatusLike);

			$query->select(sprintf("CASE WHEN %s THEN (FLOOR(HOUR(TIMEDIFF(NOW(), MIN(os.created))) / 24)) END AS fulfilment_pending", $nxtStatusLike));
		}

		$query->select('os.status AS order_status_id')
			->join('left', '#__sellacious_order_status AS os ON os.order_id = a.id AND os.state = 1 AND (oi.item_uid = os.item_uid OR oi.seller_uid = os.seller_uid)');

		$query->select('ss.title AS order_status, ss.allow_change_to AS allow_change_to')
			->join('left', '#__sellacious_statuses AS ss ON ss.id = os.status');

		// Payment method name
		$query->select('op.method_id as payment_method_id, op.method_name AS payment_method, op.state as payment_status')
			->join('left', '#__sellacious_payments AS op ON op.order_id = a.id AND op.context = ' . $db->q('order') . ' AND op.state > 0');

		if ($search = $this->getState('filter.search'))
		{
			if (stripos($search, 'id:') === 0)
			{
				$query->where('a.id = ' . (int) substr($search, 3));
			}
			else
			{
				$textSearch = $db->quote('%' . str_replace(' ', '%', $db->escape(trim($search), true) . '%'));
				$query->where('(a.order_number = '. $db->q($search) .
					' OR a.customer_name LIKE '. $textSearch .
					' OR a.st_company LIKE '. $textSearch .
					' OR ss.title LIKE '. $textSearch .
					' OR op.method_name LIKE '. $textSearch . ')');
			}
		}

		$os = $this->getState('filter.status');
		$os = is_array($os) ? $os : array_filter(array($os));

		if (count($os) > 0)
		{
			$statusesQuery = $db->getQuery(true);
			$statusesQuery->select('a.id')
				->from($db->qn('#__sellacious_statuses', 'a'))
				->from($db->qn('#__sellacious_statuses', 'b'))
				->where('b.id IN (' . implode(',', $os) . ')')
				->where('a.type = b.type');

			$query->where('os.status IN (' . $statusesQuery . ')');
		}
		else
		{
			// Show all statuses by default, since @2020-01-09@
			// $query->where('ss.type != ' . $db->q('order_placed'));
		}

		// TEST mode
		$query->where('a.test_mode = ' . (int) TestModeHelper::isActive());

		$query->group('a.id');

		$ordering = $this->state->get('list.fullordering', 'a.created DESC');

		if (trim($ordering))
		{
			$query->order($db->escape($ordering));
		}

		return $query;
	}

	/**
	 * Process list to add items and order status in each order record
	 *
	 * @param   stdClass[]  $orders
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.0.0
	 */
	protected function processList($orders)
	{
		if (count($orders) == 0)
		{
			return array();
		}

		/** @var  SellaciousTableOrder  $oTable */
		$me     = JFactory::getUser();
		$oTable = $this->getTable('Order');

		array_walk($orders, array($oTable, 'parseJson'));

		$allowAll = $this->helper->access->check('order.list');
		$allowOwn = $this->helper->access->check('order.list.own');

		$returnTypes      = array('return_placed', 'return_in_process', 'return_more_info_required', 'returned',
			'return_cancelled', 'refund_placed', 'refunded', 'refund_cancelled');
		$returnStatuses   = $this->helper->order->getStatusIds($returnTypes, null, 'order.physical');
		$exchangeInTypes  = array('exchange_placed', 'exchange_in_process', 'exchange_more_info_required', 'exchanged', 'exchange_cancelled');
		$exchangeStatuses = $this->helper->order->getStatusIds($exchangeInTypes, null, 'order.physical');
		$shipHandlers     = $this->helper->shipping->getHandlers();

		// This test is probably not required here coz,
		// If this would be false there would be no items in the first place.
		if ($allowAll || $allowOwn)
		{
			$oid   = ArrayHelper::getColumn($orders, 'id');
			$db    = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->select('a.*')
				->from($db->qn('#__sellacious_order_items', 'a'))
				->where('a.order_id IN (' . implode(', ', $db->q($oid)) . ')');

			$query->select('shipper, tracking_url, tracking_number, ship_date, item_serial, ship_notes')
				->select('source_address, source_district, source_state, source_country, source_zip')
				->join('left', '#__sellacious_order_shipments s USING (order_id, item_uid)')
				->group('a.id, a.order_id, a.item_uid');

			if ($seller_uid = $allowAll ? $this->state->get('filter.seller_uid') : (int) $me->id)
			{
				$query->where('a.seller_uid = ' . (int) $seller_uid);
			}

			try
			{
				$db->setQuery($query);
				$oItemsList  = array();
				$ordersItems = $db->loadObjectList();

				foreach ($ordersItems as $ordersItem)
				{
					$oItemsList[$ordersItem->order_id][] = $ordersItem;
				}

				foreach ($orders as $order)
				{
					$order->params  = new Registry($order->params);
					$selectShipping = $order->params->get('product_select_shipping', 0);
					$manufacturers  = array_filter(explode(',', $order->manufacturers));
					$manufacturers  = array_values(array_filter(array_map(function ($mfr) {
						return trim(explode('-', $mfr)[1]);
					}, $manufacturers)));

					$order->product_select_shipping  = $selectShipping;
					$order->manufacturers            = $manufacturers;
					$order->seller_shipping_rules    = $order->seller_shipping_rules ? (array) $order->seller_shipping_rules : '';
					$order->seller_shipping_rule_ids = $order->seller_shipping_rule_ids ? (array) $order->seller_shipping_rule_ids : '';
					$order->pending_items_count      = 0;

					if (!$selectShipping)
					{
						if (!empty($order->seller_shipping_rules))
						{
							$seller_shipping_rules = array();

							foreach ($order->seller_shipping_rules as $sellerUid => $sellerShippingRule)
							{
								$sellerUid = (int)$sellerUid;
								$seller    = $this->helper->seller->getItem(array('user_id' => $sellerUid));

								$sellerShippingRule->seller_name         = $seller->title;
								$ruleHandler                             = $sellerShippingRule->ruleHandler;
								$sellerShippingRule->label_supported     = $ruleHandler && isset($shipHandlers[$ruleHandler]) && $shipHandlers[$ruleHandler]->printLabelSupported;
								$sellerShippingRule->shipment_label_path = null;

								if ($file = MediaFileHelper::getFile('orders', $order->id, 'seller_shipping_' . $sellerUid))
								{
									$sellerShippingRule->shipment_label_path = $file->getUrl(true);
								}

								$seller_shipping_rules[$sellerUid] = $sellerShippingRule;
							}

							$order->seller_shipping_rules = $seller_shipping_rules;
						}

						if (!empty($order->seller_shipping_rule_ids))
						{
							$seller_shipping_rule_ids = array();

							foreach ($order->seller_shipping_rule_ids as $sellerUid => $sellerShippingRuleId)
							{
								$sellerUid = (int)$sellerUid;
								$seller    = $this->helper->seller->getItem(array('user_id' => $sellerUid));

								$seller_shipping_rule_ids[$sellerUid]                 = new stdClass();
								$seller_shipping_rule_ids[$sellerUid]->rule_id        = $sellerShippingRuleId;
								$seller_shipping_rule_ids[$sellerUid]->seller_name    = $seller->title;
								$seller_shipping_rule_ids[$sellerUid]->shipping_title = $order->seller_shipping_rules[$sellerUid]->ruleTitle;
							}

							$order->seller_shipping_rule_ids = $seller_shipping_rule_ids;
						}
					}
					elseif ($order->seller_shipping_rules)
					{
						foreach ($order->seller_shipping_rules as $sellerUid => $items)
						{
							foreach ($items as $itemUid => $rule)
							{
								$ruleHandler               = $rule->ruleHandler;
								$rule->label_supported     = $ruleHandler && isset($shipHandlers[$ruleHandler]) && $shipHandlers[$ruleHandler]->printLabelSupported;
								$rule->shipment_label_path = null;

								if ($file = MediaFileHelper::getFile('orders', $order->id, 'seller_shipping_' . $sellerUid . '_' . $itemUid))
								{
									$rule->shipment_label_path = $file->getUrl(true);
								}
							}
						}
					}

					$order->items   = ArrayHelper::getValue($oItemsList, $order->id, array());
					$order->sellers = $this->helper->order->getSellers($order->id);

					$config         = ConfigHelper::getInstance('com_sellacious');
					$creditTo       = $config->get('shipping_credit_to', 'seller');
					$statusIds      = array();
					$prodShipping   = 0;
					$prodTaxes      = 0;
					$prodDiscounts  = 0;
					$couponDiscount = 0;
					$itemTotal      = 0;
					$itemSubTotal   = 0;

					foreach ($order->items as $item)
					{
						$item->return_in_process   = false;
						$item->exchange_in_process = false;
						$item->in_return           = false;
						$item->in_exchange         = false;
						$item->status              = $this->helper->order->getStatus($item->order_id, $item->item_uid);

						if ($item->status->id)
						{
							$order->status_edit = 0;
						}
						else
						{
							$order->status_edit = 1;
							$item->status       = $this->helper->order->getStatus($item->order_id, null, $item->seller_uid);
						}

						if ($last_updated = $item->status->created)
						{
							$statuses = $this->helper->order->getStatuses('order.' . $item->product_type, $item->status->status, true);

							if (array_intersect($statuses, $returnStatuses) || in_array($item->status->status, $returnStatuses))
							{
								$item->in_return = true;
							}

							if (array_intersect($statuses, $exchangeStatuses) || in_array($item->status->status, $exchangeStatuses))
							{
								$item->in_exchange = true;
							}

							if (in_array($item->status->status, $returnStatuses))
							{
								$item->return_in_process = true;
							}

							if (in_array($item->status->status, $exchangeStatuses))
							{
								$item->exchange_in_process = true;
							}
						}

						$statusIds[] = $item->status->status;

						$today              = JFactory::getDate();
						$fromDay            = JFactory::getDate($last_updated);
						$dayDiff            = $today->diff($fromDay)->days;
						$fulfilmentStatuses = $this->getState('list.fulfilment_pending_status');

						if (count($fulfilmentStatuses) > 0)
						{
							$nextStatus                   = $item->status->s_allow_change_to ? json_decode($item->status->s_allow_change_to) : array();
							$order->pending_items_count   += array_intersect($nextStatus, $fulfilmentStatuses) ? 1 : 0;
							$order->next_status[]         = array_values(array_intersect($nextStatus, $fulfilmentStatuses));
							$order->fulfilment_item_ids[] = array_intersect($nextStatus, $fulfilmentStatuses) ? $item->id : null;
							$order->fulfilment_pending    = $order->pending_items_count && is_null($order->fulfilment_pending) ? $dayDiff : $order->fulfilment_pending;
						}

						if (!isset($order->is_exchanged))
						{
							// Is it an exchange order?
							$order->is_exchanged = $this->helper->order->isExchangedOrder($order->id, $item->item_uid);
						}

						$prodTaxes     += (float) $item->tax_amount * $item->quantity;
						$prodDiscounts += (float) $item->discount_amount * $item->quantity;
						$itemSubTotal  += (float) $item->basic_price * $item->quantity;

						if ($seller_uid > 0 && $creditTo != 'seller')
						{
							$itemTotal += (float) $item->sub_total;
						}
						else
						{
							$prodShipping += (float) $item->shipping_subtotal;
							$itemTotal    += (float) $item->subtotal_with_shipping;
						}
					}

					$order->next_status = isset($order->next_status) ? array_reduce($order->next_status, 'array_merge', array()) : array();

					if (!empty($order->seller_shipping_rules) && ($creditTo == 'seller' || $seller_uid == 0))
					{
						$sellerRules       = ArrayHelper::fromObject($order->seller_shipping_rules);
						$shippingShopRules = ArrayHelper::fromObject($order->shipping_shoprules);

						if (!empty($seller_uid))
						{
							$sellerRules = [$sellerRules[$seller_uid]];
						}

						foreach ($sellerRules as $key => $sellerWiseRules)
						{
							$index = $seller_uid ? : $key;

							if (is_array($sellerWiseRules) && isset($sellerWiseRules['total']))
							{
								$shippingShopRuleTotal   = 0;
								$sellerShippingShopRules = isset($shippingShopRules[$index]) ? $shippingShopRules[$index] : [];

								foreach ($sellerShippingShopRules as $shoprule)
								{
									$shippingShopRuleTotal += $shoprule['change'];
								}

								$prodShipping += $sellerWiseRules['total'] + $shippingShopRuleTotal;
								$itemTotal    += $sellerWiseRules['total'] + $shippingShopRuleTotal;

								$order->seller_shipping_rules[$sellerUid]->total += $shippingShopRuleTotal;
							}
							else
							{
								foreach ($sellerWiseRules as $productId => $rule)
								{
									$shippingShopRuleTotal   = 0;
									$sellerShippingShopRules = isset($shippingShopRules[$index][$productId]) ? $shippingShopRules[$index][$productId] : [];

									foreach ($sellerShippingShopRules as $shoprule)
									{
										$shippingShopRuleTotal += $shoprule['change'];
									}

									$prodShipping += $rule['total'] + $shippingShopRuleTotal;
									$itemTotal    += $rule['total'] + $shippingShopRuleTotal;

									$order->seller_shipping_rule_ids[$sellerUid]->total += $shippingShopRuleTotal;
								}
							}
						}
					}

					$coupon = $this->helper->order->getCoupon($order->id);
					if ($coupon && (empty($seller_uid) || $seller_uid == $coupon->seller_uid))
					{
						$couponDiscount = $coupon->amount;
						$itemTotal      -= $coupon->amount;
					}

					if (empty($seller_uid))
					{
						$prodTaxes     += $order->cart_taxes;
						$prodDiscounts += $order->cart_discounts;
						$itemTotal     += $order->cart_taxes;
						$itemTotal     -= $order->cart_discounts;

						if (empty($order->seller_shipping_rules))
						{
							$itemTotal    += $order->product_shipping_subtotal - $prodShipping;
							$prodShipping += $order->product_shipping_subtotal - $prodShipping;
						}
					}

					$order->display_product_shipping = $prodShipping;
					$order->display_cart_taxes       = $prodTaxes;
					$order->display_cart_discounts   = $prodDiscounts;
					$order->display_cu_amount        = $couponDiscount;
					$order->display_subtotal         = $itemSubTotal;
					$order->display_grand_total      = $itemTotal;
					$order->status                   = $this->helper->order->getStatus($order->id, null, 0);

					$expandStatus = false;
					$inSameStatus = count(array_unique($statusIds)) == 1;

					if ($order->status_edit)
					{
						if (!$this->helper->access->check('order.item.edit.status') && $this->helper->access->check('order.item.edit.status.own'))
						{
							$order->status       = $this->helper->order->getStatus($order->id, null, $me->id);
							$order->order_status = $order->status->s_title;
						}
						elseif (count($order->sellers) == 1)
						{
							$order->status       = $this->helper->order->getStatus($order->id, null, $order->sellers[0]->seller_uid);
							$order->order_status = $order->status->s_title;
						}
						elseif (!$inSameStatus)
						{
							$order->order_status = JText::_('COM_SELLACIOUS_ORDERS_STATUS_EXPAND');
							$expandStatus        = true;
						}
					}

					// Translate order status
					if ($order->status->status > 0)
					{
						$orderStatus = $order->order_status;
						$this->helper->translation->translateValue($order->status->status, 'sellacious_status', 'title', $orderStatus);

						$order->order_status = $orderStatus;
					}

					// Check if order item is in RMA and status needs to be processed
					$rmaContext = $this->helper->rmaRequest->getContextByStatusType($order->status->s_type);

					if (!$expandStatus && $rmaContext && $inSameStatus)
					{
						$this->helper->rmaRequest->processOrderStatus($order->status, $order->id, $order->items[0]->item_uid);
						$order->order_status = $order->status->s_title;
					}

					$itemTypes = array_unique(ArrayHelper::getColumn($order->items, 'product_type'));
					$context   = count($itemTypes) == 1 ? 'order.' . $itemTypes[0] : 'order';

					$order->item_types = $itemTypes;
					$order->statuses   = $this->helper->order->getStatuses($context, $order->status->s_id, false, true);

					// Translate shipping rule
					if ($order->shipping_rule_id > 0)
					{
						$shippingRule = $order->shipping_rule;
						$this->helper->translation->translateValue($order->shipping_rule_id, 'sellacious_shippingrule', 'title', $shippingRule);

						$order->shipping_rule = $shippingRule;
					}

					// Translate payment method
					if ($order->payment_method_id > 0)
					{
						$paymentMethod = $order->payment_method;
						$this->helper->translation->translateValue($order->payment_method_id, 'sellacious_paymentmethod', 'title', $paymentMethod);

						$order->payment_method = $paymentMethod;
					}

					// Invoices
					$this->processInvoices($order);

					// Shipment label supported?
					$osh                    = $order->shipping_handler;
					$order->label_supported = $osh && isset($shipHandlers[$osh]) && $shipHandlers[$osh]->printLabelSupported;

					$order->shipment_label_path = null;

					if ($file = MediaFileHelper::getFile('orders', $order->id, 'shipping'))
					{
						$order->shipment_label_path = $file->getUrl(true);
					}

					// Whether order is in test mode and restore stock is allowed
					$order->can_restore_test_order_stock = false;

					if ($order->test_mode)
					{
						$this->processTestOrder($order);
					}

					// Is order paid?
					$o_status         = $this->helper->order->getStatus($order->id);
					$order->is_unpaid = $o_status->s_type == 'order_placed' && !$this->helper->payment->isPaid('order', $order->id);

					// Button actions
					$this->processActions($order);
				}
			}
			catch (Exception $e)
			{
				JLog::add($e->getMessage(), JLog::WARNING, 'jerror');
			}
		}

		return parent::processList($orders);
	}

	/**
	 * Process action buttons for the order
	 *
	 * @param   stdClass  $order
	 *
	 * @since   2.4.0
	 */
	protected function processActions($order)
	{
		$allActions = $this->state->get('list.actions');
		$actions    = [];

		if (!$allActions)
		{
			$order->actions = $actions;
			return;
		}

		if ($order->is_exchanged)
		{
			$order->actions = in_array('history', $allActions) ? ['history'] : $actions;
			return;
		}

		$me          = JFactory::getUser();
		$canDo       = AccessHelper::getAllowed('com_sellacious');
		$viewOnlyOwn = !$canDo->get('order.list') && $canDo->get('order.list.own');
		$sellerUid   = $canDo->get('order.list') ? $this->state->get('filter.seller_uid', 0) : (int) $me->id;

		foreach ($allActions as $action)
		{
			switch ($action)
			{
				case 'transaction':
					if ($this->helper->transaction->count(array('order_id' => $order->id)) > 0)
					{
						$actions[] = $action;
					}
					break;
				case 'resend_email_seller':
					if ($order->payment_status >= 1)
					{
						$actions[] = $action;
					}
					break;

				case 'resend_email_admin':
					if ($canDo->get('order.list'))
					{
						$actions[] = $action;
					}
					break;
				case 'invoice_seller':
					if ($viewOnlyOwn ? $order->seller_invoices[$sellerUid] : in_array(true, $order->seller_invoices, true))
					{
						$actions[] = $action;
					}
					break;
				case 'invoice_admin':
				case 'invoice_customer':
					if ($order->order_invoices)
					{
						$actions[] = $action;
					}
					break;
				default:
					$actions[] = $action;
					break;
			}
		}

		$order->actions = $actions;
	}

	/**
	 * Process order invoices
	 *
	 * @param   stdClass  $order  Order object
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function processInvoices($order)
	{
		// Main order invoice
		$orderInvoice = new Invoice($order->id);
		$invoices     = $orderInvoice->getAll();

		$order->order_invoices = count($invoices) > 0;

		// Seller invoices
		$sellers                = $this->helper->order->getSellers($order->id);
		$order->seller_invoices = [];

		foreach ($sellers as $seller)
		{
			$sellerInvoice = new Invoice($order->id, $seller->seller_uid);
			$list          = $sellerInvoice->getAll();

			$order->seller_invoices[$seller->seller_uid] = count($list) > 0;
		}
	}

	/**
	 * Process further if its a test order
	 *
	 * @param   stdClass  $order  Order object to process
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function processTestOrder($order)
	{
		$me     = JFactory::getUser();
		$canDo  = AccessHelper::getAllowed('com_sellacious');
		$canLA  = $canDo->some(array('listing.create', 'listing.edit'));
		$canLPO = $canDo->some(array('listing.create.product.own', 'listing.edit.product.own'));
		$canLO  = $canDo->some(array('listing.create.own', 'listing.edit.own'));

		if ($order->params->get('test_mode.stock_handling', 1))
		{
			$orderItems = $order->items;

			$canRestore = false;

			foreach ($orderItems as $orderItem)
			{
				$oiParams = new Registry($orderItem->params);

				if ($oiParams->get('test_mode.stock_handling', 1))
				{
					$isOwner    = $this->helper->product->isOwner($me->id, $orderItem->product_id);
					$canRestore = $canLA || ($canLPO && $isOwner) || ($canLO && $orderItem->seller_uid == $me->id);
				}
			}

			$order->can_restore_test_order_stock = $canRestore;
		}
	}
}
