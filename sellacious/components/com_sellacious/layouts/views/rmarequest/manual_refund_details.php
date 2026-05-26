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
use Sellacious\Media\File\MediaFileHelper;

defined('_JEXEC') or die;

JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.rmarequest.css', array('version' => S_VERSION_CORE, 'relative' => true));

/** @var SellaciousViewRmarequest $this */
$item    = $this->item;
$form    = $this->form;
$context = $item->get('context');
$fields  = $form->getFieldset();
$o_url   = JRoute::_('index.php?option=com_sellacious&view=orders&filter[search]=id:' . $item->get('order_id'), false);

$attachment = MediaFileHelper::getFile('rma_request', $item->get('id'), 'manual_refund');
?>
<div class="rmarequest">
	<div class="box-toolbar">
		<div class="pull-left">
			<h1 class="page-title">
				<span class="fa fa-lg fa-file"></span>
				<?php echo JText::sprintf('COM_SELLACIOUS_RMAREQUEST_' . strtoupper(str_replace('.', '_', $context)) . '_MANUAL_REFUND_TITLE', $item->id); ?>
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
		<article class="col-sm-7 col-md-7 col-lg-12">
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
					<td style="width:70%;"><span class="<?php echo str_replace('.', '_', $item->get('context'));?>"><b><?php echo $item->get('oi_status'); ?></b</span></td>
				</tr>
				</thead>
				<tbody>
				<?php $field = $form->getField('manual_payment'); ?>
				<tr>
					<td style="width:30%;"><?php echo JText::_($field->getAttribute('label')); ?></td>
					<td style="width:70%;"><b><?php echo $item->get('manual_payment') ? JText::_('COM_SELLACIOUS_ORDERSTATUS_FIELD_MANUAL_PAYMENT_OPTION_MANUAL') : JText::_('COM_SELLACIOUS_ORDERSTATUS_FIELD_MANUAL_PAYMENT_OPTION_EWALLET'); ?></b></td>
				</tr>
				<?php if ($item->get('manual_payment')): ?>
					<?php $field = $form->getField('payment_mode'); ?>
					<tr>
						<td style="width:30%;"><?php echo JText::_($field->getAttribute('label')); ?></td>
						<td style="width:70%;"><b><?php echo $item->get('payment_mode'); ?></b></td>
					</tr>
					<?php $field = $form->getField('payment_comments'); ?>
					<tr>
						<td style="width:30%;"><?php echo JText::_($field->getAttribute('label')); ?></td>
						<td style="width:70%;"><b><?php echo $item->get('payment_comments'); ?></b></td>
					</tr>
					<?php $field = $form->getField('payment_date'); ?>
					<tr>
						<td style="width:30%;"><?php echo JText::_($field->getAttribute('label')); ?></td>
						<td style="width:70%;"><b><?php echo $item->get('payment_date') != '0000-00-00 00:00:00' ? JHtml::_('date', $item->get('payment_date'), 'M d, Y h:i A') : ''; ?></b></td>
					</tr>
					<?php
					if ($attachment):
					$field = $form->getField('payment_attachments'); ?>
					<tr>
						<td style="width:30%;"><?php echo JText::_($field->getAttribute('label')); ?></td>
						<td style="width:70%;">
							<a href="<?php echo $attachment->getUrl(); ?>" target="_blank">
								<i class="fa fa-file"></i>
								<?php echo $attachment->getName(); ?>
							</a>
						</td>
					</tr>
					<?php endif; ?>
				<?php endif; ?>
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
