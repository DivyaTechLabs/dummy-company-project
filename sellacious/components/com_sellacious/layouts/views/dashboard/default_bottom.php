<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

/** @var $this SellaciousViewDashboard */
$allowed       = AccessHelper::getAllowed('com_sellacious');
$canViewOrders = $allowed->some(array('order.list', 'order.list.own'));

$cache = JFactory::getCache('com_sellacious.dashboard');
?>
<ul id="sparks" class="row sellacious-stats">
	<?php
	$overall = reset($this->orderStats);
	$daily   = array_slice($this->orderStats, 1);
	$dailyC  = ArrayHelper::getColumn($daily, 'count');
	$dailyA  = ArrayHelper::getColumn($daily, 'value');

	$showSiteOrders                = $this->dashboard_widgets->get('show_site_orders', 1) || !$this->helper->access->isSubscribed();
	$showOrdersValue               = $this->dashboard_widgets->get('show_orders_value', 1) || !$this->helper->access->isSubscribed();
	$showOrdersToday               = $this->dashboard_widgets->get('show_orders_today', 1) || !$this->helper->access->isSubscribed();
	$showRevenueToday              = $this->dashboard_widgets->get('show_revenue_today', 1) || !$this->helper->access->isSubscribed();
	$showProducts                  = $this->dashboard_widgets->get('show_products', 1) || !$this->helper->access->isSubscribed();
	$showUsers                     = $this->dashboard_widgets->get('show_users', 1) || !$this->helper->access->isSubscribed();
	$showRmaRequests               = $this->dashboard_widgets->get('show_rma_requests', 1) || !$this->helper->access->isSubscribed();
	$showRmaRequestsToday          = $this->dashboard_widgets->get('show_rma_requests_today', 1) || !$this->helper->access->isSubscribed();
	$showCancellationRequests      = $this->dashboard_widgets->get('show_cancellation_requests', 1) || !$this->helper->access->isSubscribed();
	$showCancellationRequestsToday = $this->dashboard_widgets->get('show_cancellation_requests_today', 1) || !$this->helper->access->isSubscribed();
	?>
	<?php if($showSiteOrders && $canViewOrders): ?>
		<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #088ce2;">
			<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_SITE_ORDERS_LABEL'); ?></label>
			<div class="stat-value"><?php echo $overall->count ?></div>
			<div class="stat-icon"><i class="fa fa-gavel"></i></div>
		</li>
	<?php endif; ?>

	<?php if($showOrdersValue && $canViewOrders): ?>
		<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #07a207;">
			<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_ORDERS_VALUE_LABEL'); ?></label>
			<div class="stat-value"><?php echo $overall->amount ?></div>
			<div class="stat-icon"><i class="fa fa-cart-arrow-down"></i></div>
		</li>
	<?php endif; ?>

	<?php $stat_count  = isset($daily[0]) ? $daily[0]->count : 0; ?>
	<?php $stat_amount = isset($daily[0]) ? $daily[0]->amount : 0; ?>

	<?php if($showOrdersToday && $canViewOrders): ?>
		<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #00aff0;">
			<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_ORDERS_TODAY_LABEL'); ?></label>
			<div class="stat-value">&nbsp;<?php echo $stat_count ?></div>
			<div class="stat-icon"><i class="fa fa-money"></i></div>
		</li>
	<?php endif; ?>

	<?php if($showRevenueToday): ?>
		<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #f19c19;">
			<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_REVENUE_TODAY_LABEL'); ?></label>
			<div class="stat-value"><?php echo $stat_amount; ?></div>
			<div class="stat-icon"><i class="fa fa-bank"></i></div>
		</li>
	<?php endif; ?>

	<?php if ($allowed->some(array('product.list', 'product.list.own'))): ?>
		<?php $counts = $cache->call([$this->helper->report, 'getProductCount']); ?>
		<?php if($showProducts): ?>
			<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #1688d2;">
				<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_PRODUCTS_LABEL'); ?></label>
				<div class="stat-value"><?php echo $counts->product ?> / <small> <?php echo $counts->product + $counts->variant ?></small></div>
				<div class="stat-icon"><i class="fa fa-cubes"></i></div>
			</li>
		<?php endif; ?>
	<?php endif; ?>

	<?php $userCount = $this->helper->access->check('user.list') ? $this->helper->user->count(array('list.from' => '#__users', 'block' => '0')) : '0'; ?>

	<?php if($showUsers): ?>
		<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #f4402c">
			<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_USERS_LABEL'); ?></label>
			<div class="stat-value"><?php echo $userCount; ?></div>
			<div class="stat-icon"><i class="fa fa-users"></i></div>
		</li>
	<?php endif; ?>

	<?php
	$config = ConfigHelper::getInstance('com_sellacious');

	$allow_return       = $config->get('purchase_return', 0);
	$allow_exchange     = $config->get('purchase_exchange', 0);
	$allow_cancellation = $config->get('purchase_cancellation', 1);

	$counts = $this->helper->report->getRmaRequestCounts();

	if ($allow_return || $allow_exchange):
	?>
		<?php if($showRmaRequests): ?>
			<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #55af61;">
				<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_RMA_VALUE_LABEL'); ?></label>
				<div class="stat-value"><?php echo $counts['total_open'] ?> / <small> <?php echo $counts['total_requests'] ?></small></div>
				<div class="stat-icon"><i class="fa fa-exchange"></i></div>
			</li>
		<?php endif; ?>

		<?php if($showRmaRequestsToday): ?>
			<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #465f46;">
				<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_RMA_TODAY_VALUE_LABEL'); ?></label>
				<div class="stat-value"><?php echo $counts['today_requests']; ?></div>
				<div class="stat-icon"><i class="fa fa-exchange"></i></div>
			</li>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ($allow_cancellation): ?>
		<?php if($showCancellationRequests): ?>
			<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #f4402c;">
				<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_CANCELLATION_VALUE_LABEL'); ?></label>
				<div class="stat-value"><?php echo $counts['total_open_cancellation'] ?> / <small> <?php echo $counts['total_cancellation_requests'] ?></small></div>
				<div class="stat-icon"><i class="fa fa-close"></i></div>
			</li>
		<?php endif; ?>

		<?php if($showCancellationRequestsToday): ?>
			<li class="sparks-info stats-block visible col-lg-2 col-md-4 col-sm-6 col-xs-12" style="background: #f10909;">
				<label><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_CANCELLATION_TODAY_VALUE_LABEL'); ?></label>
				<div class="stat-value" style="margin-top: 0;"><?php echo $counts['today_cancellation_requests']; ?></div>
				<div class="stat-icon"><i class="fa fa-close"></i></div>
			</li>
		<?php endif; ?>
	<?php endif; ?>
</ul>
<div class="clearfix"></div>
