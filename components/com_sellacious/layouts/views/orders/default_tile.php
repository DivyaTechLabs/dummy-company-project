<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Izhar Aazmi <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var  SellaciousViewOrders  $this */
/** @var  stdClass  $tplData */
$order = $tplData;

$codeCurrency = $this->helper->currency->current('code_3');
$paid         = $this->helper->order->isPaid($order->id);
$dispatcher   = $this->helper->core->loadPlugins();
$config       = ConfigHelper::getInstance('com_sellacious');

$showProductDetail = $config->get('product_detail_page', 0);
$orderUrl          = JRoute::_(sprintf('index.php?option=com_sellacious&view=order&id=%d', $order->id));

$invoiceOrderStatus   = $config->get('invoice_order_status', '');
$manufacturers        = array();
$manufacturerTitle    = '';
$orderStatus          = $this->helper->order->getStatus($order->id);
$showManufacturerInfo = $config->get('orders_show_manufacturer_info', '1');
$showProductImage     = $config->get('orders_show_product_image', '1');
?>

<div class="order-basic-details">
	<div class="order-basic-head ctech-d-flex ctech-align-items-center">
		<div class="ctech-col-7 ctech-p-0">
			<span><?php echo JHtml::_('date', $order->created, 'D, F d, Y h:i A T') ?></span>
			<i class="fa order-<?php echo $paid ? 'paid fa-check ctech-text-success' :
				'not-paid fa-times ctech-text-danger' ?>"> </i>
		</div>
		<div class="ctech-col-5 ctech-p-0">
			<div class="order-total ctech-float-right">
				<a href="<?php echo $orderUrl; ?>"
				   class="order-detail-button ctech-float-right ctech-text-white ctech-bg-primary
				   ctech-btn-sm ctech-text-capitalize">
					<?php echo strtolower(JText::_("COM_SELLACIOUS_ORDER_HEADING_DETAILS")); ?>
				</a>
				<div class="ctech-clearfix"></div>
				<span class="order-total-label ctech-float-right ctech-mt-1">
					<?php echo JText::_('COM_SELLACIOUS_ORDER_GRAND_TOTAL_LABEL'); ?>:
					<strong>
						<?php
						echo $this->helper->currency->display(
							$order->grand_total,
							$order->currency,
							$codeCurrency
						); ?>
					</strong>
				</span>
			</div>
		</div>

		<div class="ctech-clearfix"></div>
	</div>
	<div class="order-basic-body">
		<?php
		if (!empty($order->items))
		{
			foreach ($order->items as $oi)
			{
				$code   = $this->helper->product->getCode($oi->product_id, $oi->variant_id, $oi->seller_uid);
				$pUrl   = JRoute::_('index.php?option=com_sellacious&view=product&p=' . $code);
				$title  = trim(sprintf('%s - %s', $oi->product_title, $oi->variant_title), '- ');
				$images = $this->helper->product->getImages($oi->product_id, $oi->variant_id);
				$status = $this->helper->order->getStatus($oi->order_id, $oi->item_uid);

				if (!$status->id)
				{
					$status = $this->helper->order->getStatus($oi->order_id, null, $oi->seller_uid);
				}

				$manufacturers[]   = $oi->manufacturer_id;
				$manufacturerTitle = $oi->manufacturer_title;

				// Check if its an order item which is in RMA and status needs to be processed
				if ($this->helper->rmaRequest->getContextByStatusType($status->s_type))
				{
					$this->helper->rmaRequest->processOrderStatus($status, $oi->order_id, $oi->item_uid);
				}
				?>
				<div class="order-item">
					<?php if ($showProductImage == 1): ?>
						<div class="order-item-image">
							<?php if ($showProductDetail == 0): ?>
								<span style="background-image: url('<?php echo reset($images); ?>')"></span>
							<?php else: ?>
								<a href="<?php echo $pUrl; ?>">
									<span style="background-image: url('<?php echo reset($images); ?>')"></span>
								</a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<div class="order-item-info <?php echo ($showProductImage == 1) ? '' : "no-image"; ?>">
						<?php if ($showProductDetail == 0): ?>
							<?php echo $this->escape($title) ?>
						<?php else: ?>
							<a href="<?php echo $pUrl; ?>" class="order-item-title ctech-text-dark"><?php echo $this->escape($title) ?></a>
						<?php endif; ?>

						<span class="order-quantity-label">
								<?php echo $oi->quantity_title; ?></span><?php echo $this->helper->product->formatStock($oi->quantity); ?><br/>
						<span class="seller-order">
								<?php echo JText::_('COM_SELLACIOUS_ORDER_PREFIX_ITEM_SELLER'); ?>
							</span>
						<span class="seller-order"><?php echo $oi->seller_company; ?></span>
					</div>
					<div class="order-item-price ctech-text-right">
						<strong class="item-total-price ctech-text-primary">
							<?php
							echo $this->helper->currency->display(
								$oi->sub_total + $oi->shipping_amount,
								$order->currency,
								$codeCurrency
							);
							?>
						</strong>
						<br/>
						<span class="item-status">
							<?php
							if ($status->s_title)
							{
								$statusDt = JHtml::_('date', $status->created, 'F d, Y (l)');
								echo JText::sprintf(
									'COM_SELLACIOUS_ORDER_STATUS_AT_DATE_MESSAGE',
									$status->s_title,
									$statusDt
								);
							}
							?>
							</span>
					</div>
					<div class="ctech-clearfix"></div>
					<div class="order-item-status">
						<span class="status-label"><?php echo JText::_("COM_SELLACIOUS_ORDER_STATUS");?></span>
						<span class="status-item <?php echo $paid ? 'ctech-text-success' : 'ctech-text-danger' ?>">
								<?php echo $paid ? JText::_("COM_SELLACIOUS_ORDER_STATUS_PAID") :
									JText::_("COM_SELLACIOUS_ORDER_STATUS_UNPAID");?> </span>
					</div>
				</div>
				<?php
			}
		}

		$manufacturers 	   = array_unique(array_filter($manufacturers));
		$manufacturerCount = count($manufacturers);

		if ($manufacturerCount > 1)
		{
			$manufacturerTitle = $manufacturerCount;
		}
		?>
	</div>
	<div class="order-basic-head ctech-d-flex ctech-align-items-center">
		<div class="ctech-col-7 ctech-p-0">
			<?php
			if ($manufacturerCount > 0 && $showManufacturerInfo == 1)
			{
				echo JText::_("COM_SELLACIOUS_TITLE_MANUFACTURERS") . ': ' . $manufacturerTitle;
			}
			?>
		</div>

		<div class="ctech-col-5 ctech-p-0">
			<?php
			if (!$invoiceOrderStatus || $orderStatus->status == $invoiceOrderStatus)
			{
				$invUrl = JRoute::_(
					'index.php?option=com_sellacious&view=order&format=pdf&user_type=customer&id=' . $order->id
				);
				?><a class="order-total ctech-float-right" download
					 href="<?php echo $invUrl; ?>">
				<button type="button" class="ctech-btn-xs ctech-btn-primary btn-save-address">
					<i class="fa fa-save"></i> <?php echo JText::_('COM_SELLACIOUS_ORDER_DOWNLOAD_INVOICE'); ?>
				</button>
				</a>
				<?php
			}
			?>
		</div>
		<div class="ctech-clearfix"></div>
	</div>
</div>


