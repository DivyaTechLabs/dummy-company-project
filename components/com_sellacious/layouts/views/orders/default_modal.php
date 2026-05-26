<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Subhas Chandra Show <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Config\ConfigHelper;

/** @var  SellaciousViewOrders  $this */
/** @var  stdClass  $tplData */
$order = $tplData;

$codeCurrency = $this->helper->currency->current('code_3');
$paid         = $this->helper->order->isPaid($order->id);
$dispatcher   = $this->helper->core->loadPlugins();
$orderUrl     = JRoute::_(sprintf('index.php?option=com_sellacious&view=order&id=%d', $order->id));

$config = ConfigHelper::getInstance('com_sellacious');

$invoiceOrderStatus = $config->get('invoice_order_status', '');
$manufacturers      = array();
$manufacturerTitle  = '';
$orderStatus        = $this->helper->order->getStatus($order->id);
$paidTextClass      = $paid ? 'ctech-text-success' : 'ctech-text-danger';

$manufacturers        = ArrayHelper::getColumn($order->items, 'manufacturer_id');
$manufacturers        = array_unique(array_filter($manufacturers));
$manufacturerTitle    = count($manufacturers) > 1 ? count($manufacturers) : $order->items[0]->manufacturer_title;
$showManufacturerInfo = $config->get('orders_show_manufacturer_info', '1');
$showProductImage     = $config->get('orders_show_product_image', '1');
?>

<div class="ctech-row">
	<div class="ctech-col-6">
		<?php echo JHtml::_("date", $order->created, "D, F d, Y h:i A T"); ?>
	</div>
	<div class="ctech-col-6">
		<a class="ctech-btn ctech-btn-primary ctech-float-right ctech-font-weight-light ctech-text-capitalize"
			href="<?php echo $orderUrl; ?>">
			<?php echo strtolower(JText::_("COM_SELLACIOUS_ORDER_HEADING_DETAILS")); ?>
		</a>
	</div>
</div>

<?php
if ($manufacturerTitle != '' && $showManufacturerInfo == 1)
{
	?>
	<div class="ctech-row">
		<div class="ctech-col-12">
			<strong><?php echo JText::_("COM_SELLACIOUS_TITLE_MANUFACTURERS") . '</strong> : ' . $manufacturerTitle; ?>
		</div>
	</div>
	<?php
}
?>

<div class="order-basic-body ctech-overflow-auto">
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

			$manfTitle = $oi->manufacturer_title;
			if (!$status->id)
			{
				$status = $this->helper->order->getStatus($oi->order_id, null, $oi->seller_uid);
			}

			// Check if its an order item which is in RMA and status needs to be processed
			if ($this->helper->rmaRequest->getContextByStatusType($status->s_type))
			{
				$this->helper->rmaRequest->processOrderStatus($status, $oi->order_id, $oi->item_uid);
			}
			?>
			<div class="order-item ctech-p-0">
				<?php if ($showProductImage == 1): ?>
					<div class="order-item-image">
						<a href="<?php echo $pUrl; ?>">
							<span style="background-image: url(<?php echo reset($images); ?>)"></span>
						</a>
					</div>
				<?php endif; ?>
				<div class="order-item-info <?php echo ($showProductImage == 1) ? '' : "no-image"; ?>">
					<a href="<?php echo $pUrl; ?>" class="order-item-title ctech-text-dark">
						<?php echo $this->escape($title); ?>
					</a>
					<span class="order-quantity-label"><?php echo $oi->quantity_title; ?></span>
					<?php echo $this->helper->product->formatStock($oi->quantity); ?><br/>
					<?php
					if (count($order->items) > 1 && $manfTitle != '' && $showManufacturerInfo == 1)
					{
						?>
						<span>
							<?php echo JText::_("COM_SELLACIOUS_TITLE_MANUFACTURER");?> : <?php echo $manfTitle;?>
						</span>
						<br/>
						<?php
					}
					?>
					<span class="seller-order"><?php echo JText::_('COM_SELLACIOUS_ORDER_PREFIX_ITEM_SELLER'); ?></span>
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
						echo JText::sprintf('COM_SELLACIOUS_ORDER_STATUS_AT_DATE_MESSAGE', $status->s_title, $statusDt);
					}

					$paidTextStatus = $paid ? JText::_("COM_SELLACIOUS_ORDER_STATUS_PAID") :
						JText::_("COM_SELLACIOUS_ORDER_STATUS_UNPAID");
					?>
					</span>
				</div>
				<div class="ctech-clearfix"></div>
				<div class="order-item-status">
					<span class="status-label"><?php echo JText::_("COM_SELLACIOUS_ORDER_STATUS"); ?></span>
					<span class="status-item <?php echo $paidTextClass; ?>"><?php echo $paidTextStatus; ?></span>
				</div>
			</div>
			<?php
		}
	}
	?>
</div>
