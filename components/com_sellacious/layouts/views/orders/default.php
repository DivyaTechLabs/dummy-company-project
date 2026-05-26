<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var SellaciousViewOrders $this */
$app = JFactory::getApplication();

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

// Load the behaviors.
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');

JHtml::_('ctech.bootstrap');

JHtml::_('behavior.formvalidator');
JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE, 'relative' => false));
JHtml::_('script', 'com_sellacious/fe.view.orders.tile.js', array('version' => S_VERSION_CORE, 'relative' => true));

JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.orders.tile.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));

$config = ConfigHelper::getInstance('com_sellacious');
$orders = $this->items;

$invoiceOrderStatus = $config->get('invoice_order_status', '');
?>
<div class="ctech-wrapper">
	<script>
		Joomla.submitbutton = function (task, form1) {
			var form = form1 || document.getElementById('adminForm');

			if (document.formvalidator.isValid(form)) {
				Joomla.submitform(task, form);
			} else {
				form1 && Joomla.removeMessages();
				alert('<?php echo JText::_('COM_SELLACIOUS_ORDER_FORM_VALIDATION') ?>');
			}
		};

		jQuery( window ).scroll(function() {
			if ((parseInt(jQuery('#pagination-footer-block').offset().top) - parseInt(window.scrollY)) > screen.height)
			{
				 jQuery(".pagination-footer").addClass("pagination-footer-affix");
			}
			else
			{
				jQuery(".pagination-footer").removeClass("pagination-footer-affix");
			}
		});

	</script>

	<form action="<?php echo JUri::getInstance()->toString(array('path', 'query', 'fragment')) ?>"
		method="post" name="adminForm" id="adminForm">
		<?php echo $this->loadTemplate('bar'); ?>
		<div class="order-tabs ctech-d-none ctech-d-md-block">
			<?php

			if ($orders)
			{
				echo JHtml::_('ctechBootstrap.startTabs',
					'orders_tabs',
					array('vertical' => true,
						'active' => 'tab_' . $orders[0]->order_number
					)
				);

				foreach ($orders as $order)
				{
					$cCurrency = $this->helper->currency->current('code_3');
					$paid 	   = $this->helper->order->isPaid($order->id);
					$paidIcon  = $paid ? 'paid fa-check ctech-text-success' : 'not-paid fa-times ctech-text-danger';

					$tabTitle = '<div class="order-tab-details">
								<span class="order-number">' . $order->order_number . '</span>
								<span class="order-total ctech-float-right"><span>'
						. $this->helper->currency->display($order->grand_total, $order->currency, $cCurrency)
						. '</span>&nbsp; <i class="fa order-' . $paidIcon . '"> </i></span></div>';

					echo JHtml::_('ctechBootstrap.addTab', 'tab_' . $order->order_number, $tabTitle, 'orders_tabs');
					echo $this->loadTemplate('tile', $order);
					echo JHtml::_('ctechBootstrap.endTab');
				}

				echo JHtml::_('ctechBootstrap.endTabs');
			}
			?>
			<?php echo JHtml::_('form.token'); ?>
		</div>

		<div class="order-tabs ctech-d-md-none">
			<div class="ctech-wrapper">
				<div class="ctech-row">
					<div class="ctech-col-sm-4">
						<ul class="ctech-nav ctech-nav-tabs">
							<?php
							foreach ($orders as $order)
							{
								echo $this->loadTemplate('tile_responsive', $order);
							}
							?>
						</ul>
					</div>
				</div>
			</div>
		</div>

		<?php echo JLayoutHelper::render('com_sellacious.pagination.links', ['pagination' => $this->pagination]); ?>

		<input type="hidden" name="task" value=""/>
		<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>"/>
		<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>"/>

		<?php
		if ($tmpl = $app->input->get('tmpl'))
		{
			?><input type="hidden" name="tmpl" value="<?php echo $tmpl ?>"/><?php
		}

		if ($layout = $app->input->get('layout'))
		{
			?><input type="hidden" name="layout" value="<?php echo $layout ?>"/><?php
		}

		echo JHtml::_('form.token');
		?>
	</form>
	<div class="ctech-clearfix"></div>
</div>
