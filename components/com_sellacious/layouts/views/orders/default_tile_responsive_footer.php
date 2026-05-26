<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Subhas Chandra Show <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var  SellaciousViewOrders  $this */
/** @var  stdClass  $tplData */
$order = $tplData;

$cCurrency    = $this->helper->currency->current('code_3');
$paid         = $this->helper->order->isPaid($order->id);
$paidText     = $paid ? JText::_("COM_SELLACIOUS_ORDER_STATUS_PAID") : JText::_("COM_SELLACIOUS_ORDER_STATUS_UNPAID");

$config             = ConfigHelper::getInstance('com_sellacious');
$paidTextClass      = $paid ? 'ctech-text-success' : 'ctech-text-danger';
$orderStatusText    = '';
$orderStatus        = $this->helper->order->getStatus($order->id);
$invoiceOrderStatus = $config->get('invoice_order_status', '');
?>

<div class="ctech-col-5">
	<span class="status-label"><?php echo JText::_("COM_SELLACIOUS_ORDER_STATUS"); ?></span>
	<span class="status-item <?php echo $paidTextClass; ?>"><?php echo $paidText; ?></span>
</div>

<div class="ctech-col-7 ctech-text-right ctech-pr-0">
	<?php

	if (!$invoiceOrderStatus || $orderStatus->status == $invoiceOrderStatus)
	{
		$downloadUrl = 'index.php?option=com_sellacious&view=order&layout=invoice&tmpl=component&id='
		. $order->id . '&tmpl=component&id=' . $order->id;
		?>
		<a download href="<?php echo JRoute::_($downloadUrl); ?>">
			<button type="button" class="ctech-btn ctech-btn-primary btn-save-address">
				<i class="fa fa-save"></i> <?php echo JText::_('COM_SELLACIOUS_ORDER_DOWNLOAD_INVOICE'); ?>
			</button>
		</a>
		<?php
	}
	?>
</div>
