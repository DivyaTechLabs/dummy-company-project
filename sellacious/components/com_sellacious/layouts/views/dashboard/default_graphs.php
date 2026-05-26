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
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var  $this SellaciousViewDashboard */
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.keepalive');

$doc    = JFactory::getDocument();
$config = ConfigHelper::getInstance('com_sellacious');

$doc->addScriptVersion('templates/sellacious/js/plugin/flot/jquery.flot.cust.js');
$doc->addScriptVersion('templates/sellacious/js/plugin/flot/jquery.flot.resize.min.js');
$doc->addScriptVersion('templates/sellacious/js/plugin/flot/jquery.flot.fillbetween.min.js');
$doc->addScriptVersion('templates/sellacious/js/plugin/flot/jquery.flot.orderBar.min.js');
$doc->addScriptVersion('templates/sellacious/js/plugin/flot/jquery.flot.pie.min.js');
$doc->addScriptVersion('templates/sellacious/js/plugin/flot/jquery.flot.tooltip.js');
$doc->addScriptVersion('templates/sellacious/js/plugin/moment/moment.js');
$doc->addScriptVersion('templates/sellacious/js/plugin/moment/moment-timezone-with-data.min.js');
$doc->addScriptVersion('templates/sellacious/js/plugin/ion-slider/ion.rangeSlider.js');

JHtml::_('stylesheet', 'com_sellacious/view.dashboard.graph.css', array('version' => S_VERSION_CORE, 'relative' => true));

/** @var  JDate  $start */
/** @var  JDate  $end */
$start = $this->helper->core->fixDate('now', 'UTC', null)->setTime(0, 0, 0)->modify('-29 day');
$end   = $this->helper->core->fixDate('now', 'UTC', null)->setTime(23, 59, 59);
$min   = $start->toUnix() + $start->getOffsetFromGmt();
$max   = $end->toUnix() + $end->getOffsetFromGmt();

$chartC = array();
$chartA = array();

$stats = array_slice($this->orderStats, 1);

foreach ($stats as $row)
{
	$chartC[] = array($row->ts * 1000, (int) $row->count, $row->date);
	$chartA[] = array($row->ts * 1000, (float) $row->value, $row->date);
}

$isAdmin       = AccessHelper::allow('app.manage');
$canDo         = AccessHelper::getAllowed('com_sellacious');
$canViewOrders = $canDo->some(array('order.list', 'order.list.own'));

$showQuickLinks   = $this->dashboard_widgets->get('show_quick_links', 1) || !$this->helper->access->isSubscribed();
$showOrderCount   = $this->dashboard_widgets->get('show_daily_order_count', 1) || !$this->helper->access->isSubscribed();
$showOrderRevenue = $this->dashboard_widgets->get('show_daily_order_revenue', 1) || !$this->helper->access->isSubscribed();
$showWidgets      = $showQuickLinks || $showOrderCount || $showOrderRevenue;
$visibleTabs      = [
	"s3" => $showQuickLinks,
	"s0" => $showOrderCount && $canViewOrders,
	"s1" => $showOrderRevenue && $canViewOrders,
];

?>
<script>
	jQuery(function ($) {
		$(document).ready(function () {
			<?php
			foreach ($visibleTabs as $tabId => $val)
			{
				if ($val)
				{
					echo '$(\'.nav-tabs a[href="#' . $tabId . '"]\').tab("show")';
					break;
				}
			}
			?>

			<?php if($showOrderCount): ?>
				var dashboardC = new SellaciousDashboard();
				dashboardC.init({
						min: <?php echo $min; ?>,
						max: <?php echo $max; ?>,
						range: 'm'
					},
					'#stats-chart0',
					'#range-slider0',
					<?php echo json_encode($chartC); ?>
				);
			<?php endif; ?>

			<?php if ($showOrderRevenue): ?>
				var dashboardA = new SellaciousDashboard;
				dashboardA.init({
						min: <?php echo $min; ?>,
						max: <?php echo $max; ?>,
						range: 'm'
					},
					'#stats-chart1',
					'#range-slider1',
					<?php echo json_encode($chartA); ?>
				);
			<?php endif; ?>
		});
	});
</script>
<?php if ($showWidgets): ?>
	<section id="widget-grid">
		<!-- row -->
		<div class="row">
			<article class="col-sm-12">
				<!-- new widget -->
				<div class="jarviswidget">

					<header>
						<ul class="nav nav-tabs pull-right in" id="myTab">
							<?php if ($showQuickLinks): ?>
								<li class="quick-links-tab">
									<a data-toggle="tab" href="#s3"><i class="fa fa-link"></i>
										<span class="hidden-mobile hidden-tablet">
										<?php echo JText::_('COM_SELLACIOUS_DASHBOARD_QUICK_LINKS'); ?>
									</span>
									</a>
								</li>
							<?php endif; ?>

							<?php if ($showOrderCount && $canViewOrders): ?>
								<li class="order-count-tab">
									<a data-toggle="tab" href="#s0"><i class="fa fa-clock-o"></i>
										<span class="hidden-mobile hidden-tablet">
										<?php echo JText::_('COM_SELLACIOUS_DASHBOARD_DAILY_ORDERS_COUNT'); ?>
									</span>
									</a>
								</li>
							<?php endif; ?>

							<?php if ($showOrderRevenue && $canViewOrders): ?>
								<li class="order-revenue-tab">
									<a data-toggle="tab" href="#s1"><i class="fa fa-money"></i>
										<span class="hidden-mobile hidden-tablet">
									<?php echo JText::_('COM_SELLACIOUS_DASHBOARD_DAILY_ORDERS_REVENUE'); ?>
								</span>
									</a>
								</li>
							<?php endif; ?>
						</ul>
					</header>

					<!-- widget div-->
					<div class="widget-body">
						<!-- content -->
						<div id="myTabContent" class="tab-content">
							<?php if ($showQuickLinks): ?>
							<div class="tab-pane fade in no-padding-bottom" id="s3">
								<?php require JModuleHelper::getLayoutPath('mod_smartymenu', 'dashboard'); ?>
							</div>
							<?php endif; ?>

							<?php if ($showOrderCount && $canViewOrders): ?>
								<div class="tab-pane fade in no-padding-bottom" id="s0">
									<div class="chart-area w100p">
										<input id="range-slider0" type="hidden" title="">
										<div id="stats-chart0" class="chart-large txt-color-blue"><!-- Graph / chart would appear here --></div>
										<div id="axis-label-y0" class="axis-label-y"><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_ORDERS_COUNT'); ?></div>
									</div>
								</div>
							<?php endif; ?>

							<?php if ($showOrderRevenue && $canViewOrders): ?>
								<div class="tab-pane fade in no-padding-bottom" id="s1">
									<div class="chart-area w100p">
										<input id="range-slider1" type="hidden" title="">
										<div id="stats-chart1" class="chart-large txt-color-blue"><!-- Graph / chart would appear here --></div>
										<div id="axis-label-y1" class="axis-label-y"><?php echo JText::_('COM_SELLACIOUS_DASHBOARD_ORDERS_REVENUE'); ?>
											(<?php echo $this->helper->currency->forUser(null, 'code_3'); ?>)</div>
									</div>
								</div>
							<?php endif; ?>
						</div>
						<!-- end content -->
					</div>
					<!-- end widget div -->
				</div>
				<!-- end widget -->
			</article>
		</div>
		<!-- end row -->
	</section>
<?php endif; ?>
