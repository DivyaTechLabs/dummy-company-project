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

$cCurrency    = $this->helper->currency->current('code_3');
$paid         = $this->helper->order->isPaid($order->id);
$paidIcon     = $paid ? 'paid fa-check ctech-text-success' : 'not-paid fa-times ctech-text-danger';
$paidText     = $paid ? JText::_("COM_SELLACIOUS_ORDER_STATUS_PAID") : JText::_("COM_SELLACIOUS_ORDER_STATUS_UNPAID");

$paidTextClass     = $paid ? 'ctech-text-success' : 'ctech-text-danger';
$orderStatusText   = '';
$orderStatus       = $this->helper->order->getStatus($order->id);
$orderStatusText   = $orderStatus->s_title;
$manufacturers     = array();
$manufacturerTitle = '';

$config = ConfigHelper::getInstance('com_sellacious');

$manufacturers        = ArrayHelper::getColumn($order->items, 'manufacturer_id');
$manufacturers        = array_unique(array_filter($manufacturers));
$manufacturerTitle    = count($manufacturers) > 1 ? count($manufacturers) : $order->items[0]->manufacturer_title;
$invoiceOrderStatus = $config->get('invoice_order_status', '');
$showManufacturerInfo = $config->get('orders_show_manufacturer_info', '1');
?>

<li class="ctech-nav-item ctech-border-bottom">
	<div class="ctech-nav-link ctech-show">
		<div class="order-tab-details">
			<span class="order-date"><?php echo JHtml::_('date', $order->created, 'F d, Y'); ?></span>
			<span class="order-number ctech-float-right"><?php echo $order->order_number; ?></span>
		</div>
		<div class="order-tab-details">
			<span class="order-status"><?php echo JText::_("COM_SELLACIOUS_ORDER_STATUS"); ?></span>
			<span class="order-status <?php echo $paidTextClass; ?>"><?php echo $paidText; ?></span>
			<span class="order-total ctech-float-right">
			<?php
				echo $this->helper->currency->display(
					$order->grand_total,
					$order->currency,
					$cCurrency
				);
			?>
			</span>
		</div>
		<div class="order-tab-details ctech-row">
			<div class="ctech-col-7">
				<?php
				if ($manufacturerTitle != '' && $showManufacturerInfo == 1)
				{
					?>
					<span class="order-manufacturer ctech-float-left">
						<?php
							echo JText::_("COM_SELLACIOUS_TITLE_MANUFACTURERS") . ': '
								. $manufacturerTitle;
						?>
					</span>
					<?php
				}
				?>
			</div>
			<div class="ctech-col-5">
				<span class="order-more-info ctech-float-right">
					<a href="#order-info-block-<?php echo $order->order_number; ?>" role="button"
					   data-toggle="ctech-modal"
					   class="ctech-btn-primary ctech-btn-sm ctech-text-decoration-none">
						<?php echo JText::_("COM_SELLACIOUS_ORDER_MORE_INFO"); ?>
					</a>
				</span>
			</div>
		</div>
	</div>
</li>
<?php
$options = array(
	'backdrop'     => 'static',
	'scrollable'   => true,
	'size'         => 'large',
	'v-centered'   => true,
	'contentClass' => 'ctech-h-100'
);

$body   = $this->loadTemplate('modal', $order);
$footer = $this->loadTemplate('tile_responsive_footer', $order);

$displayPrice = $this->helper->currency->display(
	$order->grand_total,
	$order->currency,
	$cCurrency
);

echo JHtml::_(
	'ctechBootstrap.modal',
	'order-info-block-' . $order->order_number,
	$order->order_number . ' (' . $displayPrice . ')',
	$body,
	$footer,
	$options
);
