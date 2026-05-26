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
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/** @var  stdClass  $tplData */
$log     = $tplData;
$records = $log->items;

/** @var  $this  SellaciousViewOrder */
?>
<!-- Widget ID (each widget will need unique ID)-->
<div class="jarviswidget">
	<header>
		<span class="widget-icon"> <i class="fa fa-check"></i> </span>
		<h2><?php echo $log->title ? $log->title : $this->item->get('order_number'); ?></h2>
	</header>
	<div class="widget-body">
		<div class="col-sm-12">
			<div class="tab-content">
				<div class="tab-pane active">
					<div class="fieldset">
						<?php $order = $this->item; ?>
						<table class="w100p table-bordered table">
							<thead>
							<tr>
								<th style="width:10%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_DATE'); ?> </th>
								<th style="width:10%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_STATUS'); ?></th>
								<?php if (in_array('customer_notes', $this->activeCols)): ?>
									<th style="width:20%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_CUSTOMER_NOTE'); ?></th>
								<?php endif; ?>
								<?php if (in_array('notes', $this->activeCols)): ?>
									<th style="width:20%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_NOTE'); ?></th>
								<?php endif; ?>
								<th style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_DETAILS'); ?></th>
								<th style="width:10%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_UPDATED_BY'); ?></th>
							</tr>
							</thead>
							<tbody>
							<?php
							foreach ($records as $record)
							{
								?>
								<tr>
									<td>
										<?php echo JHtml::_('date', $record->created, 'F d, Y'); ?><br>
										<?php echo JHtml::_('date', $record->created, 'H:i A'); ?>
									</td>
									<td><?php echo htmlspecialchars($record->s_title); ?></td>
									<?php if (in_array('customer_notes', $this->activeCols)): ?>
										<td><?php echo htmlspecialchars($record->customer_notes); ?></td>
									<?php endif; ?>
									<?php if (in_array('notes', $this->activeCols)): ?>
										<td><?php echo htmlspecialchars($record->notes); ?></td>
									<?php endif; ?>
									<td style="padding: 0; border: 0;">
										<table class="table table-bordered table-hover" style="margin: -1px; width: 100%;">
											<?php
											if (!empty($record->shipment))
											{
												$info = array();

												foreach ($record->shipment as $shipment => $shippingInfo)
												{
													$shippingFieldValue = $shippingInfo->html ?: $shippingInfo->value;

													if (is_string($shippingFieldValue) && (trim($shippingFieldValue) !== '' && trim($shippingFieldValue) !== '–'))
													{
														$shippingFieldValue = $shippingInfo->field_type == 'color' || $shippingInfo->field_type == 'shipper'
															? $shippingFieldValue : htmlspecialchars($shippingFieldValue);

														$info[] = sprintf('<tr><th style="width:20%%;" class="nowrap">%s:</th><td>%s</td></tr>', $shippingInfo->label, $shippingFieldValue);
													}
												}

												echo implode($info);
											}
											?>
										</table>
									</td>
									<td>
										<?php
										$user     = JFactory::getUser($record->created_by);
										$userType = '';
										$name     = $user->name ?: 'N/A';

										if (AccessHelper::allow('app.manage', null, $user->id))
										{
											$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_ADMIN');
										}
										elseif ($this->helper->manufacturer->getCategory($record->created_by))
										{
											$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_MANUFACTURER');
										}
										elseif ($this->helper->staff->getCategory($record->created_by))
										{
											$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_STAFF');
										}
										elseif ($this->helper->seller->getCategory($record->created_by))
										{
											$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_SELLER');
										}
										elseif ($record->created_by == $order->get('customer_uid'))
										{
											$userType = JText::_('COM_SELLACIOUS_ORDER_USERTYPE_CUSTOMER');

											if (!$order->get('customer_uid'))
											{
												$name = $order->get('customer_name');
											}
										}
										else
										{
											$userType = JText::sprintf('COM_SELLACIOUS_ORDER_USERTYPE_UNKNOWN', $name);
										}

										echo $name . ' (' . $userType . ')';
										?>
									</td>
								</tr>
								<?php
							}
							?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
<!-- end widget -->
