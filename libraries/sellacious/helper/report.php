<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access

defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Cache\Reader\ProductsCacheReader;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Field\SelectField;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\TestMode\TestModeHelper;

/**
 * Sellacious cart helper.
 *
 * @since  1.1.0
 */
class SellaciousHelperReport extends SellaciousHelperBase
{
	/**
	 * @var   bool
	 *
	 * @since  1.1.0
	 */
	protected $hasTable = false;

	/**
	 * Get orders count for last <var>$days</var> days
	 *
	 * @param   int     $days     Number of days to go in past
	 * @param   string  $from     The UTC date string from where to start
	 * @param   bool    $overall  Whether to get a stat for the entire lifetime as well.
	 *                            This will be the first element of the return array
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.1.0
	 */
	public function getOrderStats($days = 15, $from = 'now', $overall = true)
	{
		$stats    = array();
		$me       = JFactory::getUser();
		$config   = ConfigHelper::getInstance('com_sellacious');
		$currency = $this->helper->currency->current('code_3');
		$now      = $this->helper->core->fixDate($from, 'UTC', null);

		$viewConfig    = $this->helper->order->getViewConfig();
		$orderStatuses = $viewConfig->get('order_view_status', array());

		$now->setTime(0, 0, 0);

		$t0 = $now->format('Y-m-d 00:00:00', true);
		$t1 = $now->format('Y-m-d 23:59:59', true);

		$today      = clone $now;
		$mid_night0 = $this->helper->core->fixDate($t0, null, 'UTC');
		$mid_night1 = $this->helper->core->fixDate($t1, null, 'UTC');

		$orderItemJoin = array('inner', '#__sellacious_order_items AS oi ON oi.order_id = a.id');

		$filterC = array('list.group' => 'a.id', 'list.join' => array($orderItemJoin));
		$forex   = '(CASE WHEN a.currency = ' . $this->db->q($currency) . ' THEN 1.0 ELSE IFNULL(fx.x_factor, 0.0) END)';
		$filterA = array(
			'list.select' => "(a.grand_total * $forex) AS order_total",
			'list.join'   => array(
				$orderItemJoin,
				array('left', '#__sellacious_forex AS fx ON fx.x_from = a.currency AND fx.x_to = ' . $this->db->q($currency)),
			),
			'list.group'  => 'a.id'
		);

		if ($this->helper->access->check('order.list'))
		{
			$where = array();
		}
		elseif ($this->helper->access->check('order.list.own'))
		{
			$or = array('oi.seller_uid = ' . $this->db->q($me->id));

			if ($config->getBool('manufacturer_allow_manage'))
			{
				$or[] = 'oi.manufacturer_id = ' . (int) $me->id;
			}

			$where = array('(' . implode(' OR ', $or) . ')');
		}
		else
		{
			$where = array('0');
		}

		// TEST mode
		$where[] = 'a.test_mode = ' . (int) TestModeHelper::isActive();

		if (count($orderStatuses) > 0)
		{
			$statusesQuery = $this->db->getQuery(true);
			$statusesQuery->select('a.id')
				->from($this->db->qn('#__sellacious_statuses', 'a'))
				->from($this->db->qn('#__sellacious_statuses', 'b'))
				->where('b.id IN (' . implode(',', $orderStatuses) . ')')
				->where('a.type = b.type');

			$statusJoin = array('left', '#__sellacious_order_status AS os ON os.order_id = a.id AND os.state = 1 AND (oi.item_uid = os.item_uid OR oi.seller_uid = os.seller_uid)');

			$filterA['list.join'][] = $statusJoin;
			$filterC['list.join'][] = $statusJoin;

			$where[] = 'os.status IN (' . $statusesQuery . ')';
		}

		// Get overall stats of the entire lifetime if requested
		if ($overall)
		{
			if (count($where))
			{
				$filterA['list.where'] = $where;
				$filterC['list.where'] = $where;
			}

			$values = $this->helper->order->loadColumn($filterA);
			$value  = $values ? array_sum($values) : 0;

			$stat         = new stdClass;
			$stat->range  = null;
			$stat->date   = $today->format('Y-m-d', true);
			$stat->ts     = $today->toUnix() + $today->getOffsetFromGmt();
			$stat->count  = $this->helper->order->count($filterC);
			$stat->value  = $this->helper->currency->convert($value, $currency, null, 5);
			$stat->amount = $this->helper->currency->display($stat->value, $currency, null, null, 2);

			$stats[] = $stat;
		}

		// Get daily stats
		for ($i = 1; $i <= (int) $days; $i++)
		{
			$whereDt = array(
				'a.created >= ' . $this->db->q($mid_night0),
				'a.created <= ' . $this->db->q($mid_night1),
			);

			$filterC['list.where'] = array_merge($where, $whereDt);
			$filterA['list.where'] = array_merge($where, $whereDt);

			$values = $this->helper->order->loadColumn($filterA);
			$value  = $values ? array_sum($values) : 0;

			$stat         = new stdClass;
			$stat->range  = "$mid_night0 - $mid_night1";
			$stat->date   = $today->format('Y-m-d', true);
			$stat->ts     = $today->toUnix() + $today->getOffsetFromGmt();
			$stat->count  = $this->helper->order->count($filterC);
			$stat->value  = $this->helper->currency->convert($value, $currency, null, 5);
			$stat->amount = $this->helper->currency->display($stat->value, $currency, null, null, 2);

			$stats[] = $stat;

			// Go to previous day
			$today->modify('-1 day');
			$mid_night0->modify('-1 day');
			$mid_night1->modify('-1 day');
		}

		return $stats;
	}

	/**
	 * Get page views count for last <var>$days</var> days
	 *
	 * @param   int     $days     Number of days to go in past
	 * @param   string  $from     The UTC date string from where to start
	 * @param   bool    $overall  Whether to get a stat for the entire lifetime as well.
	 *                            This will be the first element of the return array
	 *
	 * @return  stdClass[]
	 *
	 * @throws  Exception
	 *
	 * @since   1.1.0
	 *
	 * @deprecated  No longer supported
	 */
	public function getPageViewStats($days = 15, $from = 'now', $overall = true)
	{
		return [];
	}

	/**
	 * Get page view count day wise for the given date interval
	 *
	 * @param   JDate  $start
	 * @param   JDate  $end
	 *
	 * @return  array
	 *
	 * @since   1.1.0
	 *
	 * @deprecated  No longer supported
	 */
	public function getDailyPageViews($start, $end)
	{
		return [];
	}

	/**
	 * Get the product stats for the shop/seller based on access granted
	 *
	 * @return  stdClass
	 *
	 * @throws  Exception
	 *
	 * @since   1.1.0
	 */
	public function getProductCount()
	{
		try
		{
			$loaderP = new ProductsCacheReader;
			$loaderV = new ProductsCacheReader;

			$loaderP->addSelect(new SelectField('COUNT(DISTINCT product_id)', 'total_products'), true);
			$loaderP->filterValue('product_active', 1);

			$loaderV->addSelect(new SelectField('COUNT(DISTINCT variant_id)', 'total_variants'), true);
			$loaderV->filterValue('product_active', 1);
			$loaderV->filterValue('variant_active', 1);

			// Filter by seller
			if ($this->helper->access->check('product.list'))
			{
				// Do nothing
			}
			elseif ($this->helper->access->check('product.list.own'))
			{
				$uid    = (int) JFactory::getUser()->id;
				$config = ConfigHelper::getInstance('com_sellacious');
				$or     = new FilterSet('or');

				$or->addElement(new FilterElement('=', 'owner_uid', $uid));
				$loaderV->addFilter(new FilterElement('=', 'owner_uid', $uid));

				if ($config->getBool('manufacturer_allow_manage'))
				{
					$or->addElement(new FilterElement('=', 'manufacturer_id', $uid));
				}

				$loaderP->addFilter($or);
			}
			else
			{
				$loaderP->fallacy();
				$loaderV->fallacy();
			}

			$productStats = $loaderP->getItem();
			$variantStats = $loaderV->getItem();

			$stat          = new stdClass;
			$stat->product = $productStats->total_products;
			$stat->variant = $variantStats->total_variants;
		}
		catch (Exception $e)
		{
			$stat          = new stdClass;
			$stat->product = 0;
			$stat->variant = 0;

			JFactory::getApplication()->enqueueMessage($e->getMessage(), 'warning');
		}

		return $stat;
	}

	/**
	 * Get aggregate balance for the selected transaction heads/contexts
	 *
	 * @return  stdClass[]
	 *
	 * @since   1.2.0
	 */
	public function getWalletStats()
	{
		$sub = $this->db->getQuery(true);
		$sub->select('a.currency')
			->select('CASE a.crdr WHEN ' . $this->db->q('cr') . ' THEN a.amount ELSE 0 END AS ' . $this->db->qn('cr_amount'))
			->select('CASE a.crdr WHEN ' . $this->db->q('dr') . ' THEN a.amount ELSE 0 END AS ' . $this->db->qn('dr_amount'))
			->from($this->db->qn('#__sellacious_transactions', 'a'))
			// Approved-any or locked-dr
			->where("(a.state = 1 OR (a.state = 2 AND a.crdr = 'dr'))");

		if (!AccessHelper::allow('app.manage'))
		{
			$me     = JFactory::getUser();
			$filter = sprintf(
				'((%s AND %s) OR %s)',
				'a.context = ' . $this->db->q('user.id'),
				'a.context_id = ' . (int) $me->id,
				'a.user_id = ' . (int) $me->id
			);
			$sub->where($filter);
		}

		// TEST mode
		$sub->where('a.test_mode = ' . (int) TestModeHelper::isActive());

		$query = $this->db->getQuery(true);
		$query->select('SUM(a.cr_amount) AS cr_amount')
			->select('SUM(a.dr_amount) AS dr_amount')
			->select('SUM(a.cr_amount) - SUM(a.dr_amount) AS diff_amount')
			->select('a.currency')
			->from($sub, 'a')
			->group('a.currency');

		try
		{
			$balances = $this->db->setQuery($query)->loadObjectList();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			$balances = array();
		}

		return $balances;
	}

	/**
	 * Get the total order conversion rate since given time
	 *
	 * @param   string  $from_utc  From this date time
	 * @param   string  $to_utc    Up to this date time
	 *
	 * @return  stdClass  object($visits, $orders, $percentage)
	 *
	 * @since   1.2.0
	 *
	 * @deprecated   Not supported anymore
	 */
	public function getConversionRatio($from_utc = null, $to_utc = null)
	{
		return (object) ['visits' => 0, 'orders' => 0, 'percentage' => 0];
	}

	/**
	 * Get Sales count Product wise Or seller Wise
	 *
	 * @param   int     $record_id  Record Id (product_id/seller_uid)
	 * @param   string  $context    Context (product/seller)
	 *
	 * @return  int
	 *
	 * @since   1.6.0
	 */
	public function getSalesCount($record_id, $context)
	{
		$filters = array(
			'list.join'   => array(
				array('inner', '#__sellacious_payments AS py ON py.context = ' . $this->db->q('order') . ' AND py.order_id = a.id AND py.state > 0'),
			),
			'list.group' => 'a.id'
		);

		$filters['list.join'][] = array('inner', '#__sellacious_order_items AS oi ON oi.order_id = a.id');

		if ($context == 'seller')
		{
			$filters['list.where'] = array('oi.seller_uid = ' . $this->db->q($record_id));
		}
		elseif ($context == 'product')
		{
			$filters['list.where'] = array('oi.product_id = ' . $this->db->q($record_id));
		}
		else
		{
			$filters['list.where'] = array('0');
		}

		$result  = (int) $this->helper->order->count($filters);

		return $result;
	}

	/**
	 * Get RMA Request counts
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	public function getRmaRequestCounts()
	{
		$db     = $this->db;
		$me     = JFactory::getUser();
		$counts = array();

		$processedTypes = array('exchanged', 'exchange_cancelled', 'returned', 'return_cancelled', 'cancelled', 'cancellation_denied');
		$processedTypes = $this->helper->order->getStatusIds($processedTypes, null, 'order.physical');

		// Total Requests
		$query = $db->getQuery(true);
		$query->select('a.context, COUNT(a.id) as total')
			->from($db->qn('#__sellacious_rma_requests', 'a'))
			->join('inner', $db->qn('#__sellacious_order_items', 'c') . ' ON c.order_id = a.order_id AND c.item_uid = a.item_uid')
			->join('inner', $db->qn('#__sellacious_orders', 'o') . ' ON o.id = a.order_id')
			->where('a.order_id > 0')
			->where('a.item_uid != ' . $db->q(''))
			->group('a.context');

		$canList    = AccessHelper::allow('rmarequest.list', 'com_sellacious', $me->id);
		$canListOwn = AccessHelper::allow('rmarequest.list.own', 'com_sellacious', $me->id);

		if ($canList)
		{
			// Do nothing
		}
		elseif ($canListOwn)
		{
			$query->where('c.seller_uid = ' . (int) $me->id);
		}
		else
		{
			// Fallacy
			$query->where('0 = 1');
		}

		// TEST mode
		$query->where('o.test_mode = ' . (int) TestModeHelper::isActive());

		$db->setQuery($query);

		$results = $db->loadAssocList('context', 'total');

		$totalReturn       = ArrayHelper::getValue($results, 'order.item.return', 0);
		$totalExchange     = ArrayHelper::getValue($results, 'order.item.exchange', 0);
		$totalCancellation = ArrayHelper::getValue($results, 'order.item.cancellation', 0);

		$counts['total_requests']              = $totalReturn + $totalExchange;
		$counts['total_cancellation_requests'] = $totalCancellation;

		// Total processed
		$query = $db->getQuery(true);
		$query->select('a.status, COUNT(DISTINCT a.order_id, a.item_uid) as total')
			->from($db->qn('#__sellacious_order_status', 'a'))
			->join('left', $db->qn('#__sellacious_order_items', 'c') . ' ON c.order_id = a.order_id AND c.item_uid = a.item_uid')
			->join('inner', $db->qn('#__sellacious_orders', 'o') . ' ON o.id = a.order_id')
			->where('a.status IN (' . implode(',', $processedTypes) . ')')
			->where('a.item_uid != ' . $db->q(''))
			->group('a.status');

		if ($canList)
		{
			// Do nothing
		}
		elseif ($canListOwn)
		{
			$query->where('c.seller_uid = ' . (int) $me->id);
		}
		else
		{
			// Fallacy
			$query->where('0 = 1');
		}

		$query->where('o.test_mode = ' . (int) TestModeHelper::isActive());

		$db->setQuery($query);

		$results = $db->loadAssocList('status', 'total');
		$results = $results + array_fill_keys(array_values($processedTypes), 0);
		ksort($results);
		$results = array_combine(array_flip($processedTypes), $results);

		$totalProcessed        = $results['returned'] + $results['return_cancelled'] + $results['exchanged'] + $results['exchange_cancelled'];
		$processedCancellation = $results['cancelled'] + $results['cancellation_denied'];

		// Open requests
		$counts['total_open']              = $counts['total_requests'] - $totalProcessed;
		$counts['total_open_cancellation'] = $counts['total_cancellation_requests'] - $processedCancellation;

		// Today's requests
		$results = $this->getRmaCountsToday();

		$totalReturnToday       = ArrayHelper::getValue($results, 'order.item.return', 0);
		$totalExchangeToday     = ArrayHelper::getValue($results, 'order.item.exchange', 0);
		$totalCancellationToday = ArrayHelper::getValue($results, 'order.item.cancellation', 0);

		$counts['today_requests']              = $totalReturnToday + $totalExchangeToday;
		$counts['today_cancellation_requests'] = $totalCancellationToday;

		return $counts;
	}

	/**
	 * Get RMA request totals for today
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getRmaCountsToday()
	{
		$db  = $this->db;
		$now = JFactory::getDate();
		$me  = JFactory::getUser();

		$canList    = AccessHelper::allow('rmarequest.list', 'com_sellacious', $me->id);
		$canListOwn = AccessHelper::allow('rmarequest.list.own', 'com_sellacious', $me->id);

		$query = $db->getQuery(true);
		$query->select('a.context, COUNT(a.id) as total')
			->from($db->qn('#__sellacious_rma_requests', 'a'))
			->join('inner', $db->qn('#__sellacious_order_items', 'c') . ' ON c.order_id = a.order_id AND c.item_uid = a.item_uid')
			->join('inner', $db->qn('#__sellacious_orders', 'o') . ' ON o.id = a.order_id')
			->where('a.order_id > 0')
			->where('a.item_uid != ' . $db->q(''))
			->where('DATE_FORMAT(a.created, \'%Y-%m-%d\') = ' . $db->q($now->format('Y-m-d')))
			->group('a.context');

		if ($canList)
		{
			// Do nothing
		}
		elseif ($canListOwn)
		{
			$query->where('c.seller_uid = ' . (int) $me->id);
		}
		else
		{
			// Fallacy
			$query->where('0 = 1');
		}

		// TEST mode
		$query->where('o.test_mode = ' . (int) TestModeHelper::isActive());

		$db->setQuery($query);

		return $db->loadAssocList('context', 'total');
	}
}
