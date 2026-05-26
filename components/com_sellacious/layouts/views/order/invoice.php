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

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigHelper;
use Sellacious\Order\Invoice;

/** @var SellaciousViewOrder $this */
$order              = new Registry($this->item);
$items              = $order->get('items');
$c_currency         = $this->helper->currency->current('code_3');
$hasShippingAddress = $this->helper->order->hasShippingAddress($order->get('id'));
$app                = JFactory::getApplication();

if ($app->input->get('format') == 'pdf')
{
	?>
	<style>
		<?php
		echo file_get_contents(JPATH_SITE . '/media/com_sellacious/css/fe.component.css');
		echo file_get_contents(JPATH_SITE . '/media/com_sellacious/css/fe.view.order.invoice.css');
		?>
	</style>
	<?php
}
else
{
	JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
	JHtml::_('stylesheet', 'com_sellacious/fe.view.order.invoice.css', array('version' => S_VERSION_CORE, 'relative' => true));
}

$config = ConfigHelper::getInstance('com_sellacious');

$seller_separate_invoice = $config->getInt('seller_separate_invoice');

if ($seller_separate_invoice == 1):
	$sellers = $this->helper->order->getSellers($order->get('id'));

	foreach ($sellers as $seller)
	{
		$orderInvoice = new Invoice($order->get('id'), $seller->seller_uid);
		$invoice      = $orderInvoice->getInvoiceData();
		?>
		<div class="invoice-page">
			<?php echo $this->helper->order->renderViewTemplate('invoice', $invoice, array('seller_uid' => $seller->seller_uid)); ?>
			<div class="clearfix"></div>
		</div>
		<hr>
		<div style="page-break-before: always;"></div>
		<?php
	}
else:
	$orderInvoice = new Invoice($order->get('id'));
	$invoice      = $orderInvoice->getInvoiceData();
	?>
	<div class="invoice-page">
		<?php echo $this->helper->order->renderViewTemplate('invoice', $invoice); ?>
		<div class="clearfix"></div>
	</div>
<?php endif; ?>
