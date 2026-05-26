<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  $this  SellaciousViewOrder */
JHtml::_('stylesheet', 'com_sellacious/view.order.history.css', array('version' => S_VERSION_CORE, 'relative' => true));

$order              = $this->item;
$hasShippingAddress = $this->helper->order->hasShippingAddress($order->get('id'));
?>
<div class="jarviswidget">
	<header>
		<span class="widget-icon"> <i class="fa fa-check"></i> </span>
		<h2><?php echo $this->item->get('order_number'); ?></h2>
	</header>
	<div class="widget-body">
		<div class="col-sm-12">
			<div class="fieldset">

				<div class="pull-right">
					<h1 class="font-300"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_ORDER_LOG'); ?></h1>
				</div>
				<div class="clearfix"></div>
				<br>
				<div class="row">
					<div class="col-sm-4">
						<div id="address-viewer">
							<h5><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_BT'); ?></h5>
							<h4 class="semi-bold"><?php echo $order->get('bt_name') ?></h4>
							<address id="address-billing-text">
								<?php
									$billingAddress = $this->helper->order->getOrderAddress($order);
									echo $this->helper->addressPreset->getFormatHtml($billingAddress, true);
								?>
							</address>
						</div>
					</div>
					<div class="col-sm-1">&nbsp;</div>
					<?php if ($hasShippingAddress) : ?>
					<div class="col-sm-4">
						<div id="address-viewer">
							<h5><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_ST'); ?></h5>
							<h4 class="semi-bold"><?php echo $order->get('st_name') ?></h4>
							<address id="address-shipping-text">
								<?php
									$shippingAddress = $this->helper->order->getOrderAddress($order, 'st');
									echo $this->helper->addressPreset->getFormatHtml($shippingAddress, true);
								?>
							</address>
						</div>
					</div>
					<?php endif; ?>
					<ul class="padding-10 pull-right" style="list-style: none">
						<li class="font-md nowrap">
							<strong><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_NUMBER'); ?></strong>
							<span class="pull-right"><strong><?php echo $order->get('order_number') ?></strong></span>
						</li>
						<li class="font-md nowrap">
							<strong><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_DATE'); ?></strong>
							<span class="pull-right"><?php echo JHtml::_('date', $order->get('created'), 'D, F d, Y'); ?></span>
						</li>
					</ul>
				</div>
				<?php $order = $this->item; ?>
				<div class="table-responsive">
				<table class="w100p table-bordered table">
					<thead>
					<tr>
						<th><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_PRODUCT_NAME'); ?></th>
						<th><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_PRODUCT_SKU'); ?></th>
						<th><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_SELLER'); ?></th>
						<th style="width:180px;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_STATUS'); ?></th>
						<th style="width:140px;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_DATE'); ?> </th>
						<?php if (in_array('notes', $this->activeCols)): ?>
							<th><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_INTERNAL_NOTE'); ?></th>
						<?php endif; ?>
						<?php if (in_array('customer_notes', $this->activeCols)): ?>
							<th><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_CUSTOMER_NOTE'); ?></th>
						<?php endif; ?>
						<th><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_DETAILS'); ?></th>
						<th style="width:180px;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_UPDATED_BY'); ?></th>
					</tr>
					</thead>
					<tbody>
					<?php echo $this->loadTemplate('order'); ?>
					<?php echo $this->loadTemplate('items'); ?>
					</tbody>
				</table>
				</div>
			</div>
		</div>
	</div>
</div>


