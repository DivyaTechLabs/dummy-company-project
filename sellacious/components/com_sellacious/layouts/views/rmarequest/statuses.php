<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.rmarequest.css', array('version' => S_VERSION_CORE, 'relative' => true));

/** @var SellaciousViewRmarequest $this */
$item      = $this->item;
$orderItem = $item->get('order_item');
$statuses  = (array) $item->get('statuses');
$o_url     = JRoute::_('index.php?option=com_sellacious&view=orders&filter[search]=id:' . $item->get('order_id'), false);

$c_state    = $this->state->get('list.currency', 'current');
$c_currency = $c_state == 'current' ? '' : ($c_state == 'original' ? null : $this->helper->currency->getGlobal('code_3'));
?>
<div class="rmarequest">
	<div class="box-toolbar">
		<div class="pull-left">
			<h1 class="page-title">
				<span class="fa fa-lg fa-file"></span>
				<?php echo $item->context == 'order.item.return' ? JText::sprintf('COM_SELLACIOUS_RMAREQUEST_RETURN_STATUSES_TITLE', $item->id) : JText::sprintf('COM_SELLACIOUS_RMAREQUEST_EXCHANGE_STATUSES_TITLE', $item->id); ?>
			</h1>
		</div>
		<div class="pull-right">
			<div class="btn-toolbar osf-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
				<div class="btn-wrapper btn-group" id="toolbar-cancel">
					<button type="button" class="button-cancel btn btn-default btn-small btn-req-close"
					        onclick="window.parent && window.parent.jQuery('.iframe-drawer-close').click();">
						<i class="icon-cancel"></i>
						<span class="hidden-xs"> <?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_CLOSE_DISCARD') ?></span>
					</button>
				</div>
				<div class="clearfix"></div>
			</div>
		</div>
	</div>

	<div class="clearfix"></div>
	<br>
	<div class="rma-item-box">
		<article class="col-lg-12">
			<table class="rma-request-form-table w100p">
				<thead>
				<tr>
					<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ORDER_NUMBER'); ?></td>
					<td style="width:70%;"><a href="<?php echo $o_url; ?>" target="_blank"><b><?php echo $item->get('order_number'); ?></b></a></td>
				</tr>
				<tr>
					<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_PRODUCT'); ?></td>
					<td style="width:70%;"><b><?php echo $item->get('product_title'); ?></b></td>
				</tr>
				<tr>
					<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_OLD_STATUS'); ?></td>
					<td style="width:70%;"><span class="<?php echo str_replace('.', '_', $item->get('context'));?>"><b><?php echo $item->get('oi_status'); ?></b></span></td>
				</tr>
				</thead>
				<tbody>
				<?php foreach ($statuses as $status):
					$isSeller = $status->created_by == $orderItem->seller_uid;
					$user     = JFactory::getUser($status->created_by);
					?>
					<tr>
						<td colspan="2" style="width:100%;">
							<div class="response_title"><?php echo $isSeller ? JText::_('COM_SELLACIOUS_RMAREQUEST_STATUSES_SELLER_RESPONSE') : JText::_('COM_SELLACIOUS_RMAREQUEST_STATUSES_ADMIN_RESPONSE'); ?></div>
						</td>
					</tr>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_STATUSES_USER'); ?></td>
						<td style="width:70%;"><b><?php echo $user->name; ?></b></td>
					</tr>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_STATUSES_APPROVED'); ?></td>
						<td style="width:70%;<?php echo $status->approval_status ? 'color:green;' : 'color:red;'; ?>"><b><?php echo $status->approval_status ? JText::_('JYES') : JText::_('JNO'); ?></b></td>
					</tr>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_STATUSES_TOTAL_APPROVED_REFUND_AMOUNT'); ?></td>
						<td style="width:70%;">
							<b><?php echo $this->helper->currency->display($status->refunded_amount, $item->get('order_currency'), $c_currency); ?></b>
						</td>
					</tr>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_STATUSES_CUSTOMER_NOTES'); ?></td>
						<td style="width:70%;"><b><?php echo $status->customer_notes; ?></b></td>
					</tr>
					<tr>
						<td style="width:30%;"><?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_STATUSES_INTERNAL_NOTES'); ?></td>
						<td style="width:70%;"><b><?php echo $status->notes; ?></b></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</article>
		<div class="clearfix"></div>
	</div>
</div>
<script>
    jQuery($ => {
        if (window.parent !== window) {
			<?php if ($this->app->input->get('layout') === 'close'): ?>
            window.parent.jQuery('.iframe-drawer-close').click();
			<?php endif; ?>
        } else {
			<?php
			$url = 'index.php?option=com_sellacious&view=rmarequests';
			?>
            window.parent.location.href = "<?php echo $url ?>";
        }
    });
</script>
