<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  SellaciousViewOrders  $this */
/** @var  stdClass  $tplData */
$item = $tplData;

$c_currency   = $this->helper->currency->current('code_3');
$o_currency   = $item->order_currency;
$transactions = array();
$est_refunds  = $this->helper->order->getItemRefundAmount($item->order_id, $item->item_uid, $item->context, $transactions, array('get_all' => true));
?>
<table class="ctech-table ctech-table-borderless refund-breakdown-table">
	<?php foreach ($transactions as $transaction):
		if (abs($transaction['amount']) < CURRENCY_PRECISION)
		{
			continue;
		}

		$amount = abs($transaction['amount']);
		$sign   = $transaction['amount'] < 0 ? '(-)' : '(+)';
		$class  = $transaction['amount'] < 0 ? 'ctech-text-danger' : '';
		?>
		<tr>
			<td class="rbd-item ctech-text-left"><span><?php echo $transaction['title']; ?></span></td>
			<td class="rbd-value ctech-text-right <?php echo $class; ?>"><b><?php echo $sign . $this->helper->currency->display($amount, $o_currency, $c_currency); ?></b></td>
		</tr>
	<?php endforeach; ?>
	<?php if ($est_refunds['total'] != $item->total_refunded_amount): ?>
		<tr>
			<td class="rbd-item ctech-text-left"><?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_ORDER_ITEM_TOTAL_ESTIMATED_REFUND');?></td>
			<td class="rbd-value ctech-text-right refund-total"><b><?php echo $this->helper->currency->display($est_refunds['total'], $o_currency, $c_currency); ?></b></td>
		</tr>
	<?php endif; ?>
	<tr>
		<td class="rbd-item ctech-text-left"><?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_ORDER_ITEM_TOTAL_REFUNDED_AMOUNT');?></td>
		<td class="rbd-value ctech-text-right ctech-text-success refund-total"><b><?php echo $this->helper->currency->display($item->total_refunded_amount, $o_currency, $c_currency); ?></b></td>
	</tr>
</table>
