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
$item       = $this->item;
$formValues = (array) $item->get('form_values');
$context    = $item->get('context');
?>
<div class="rmarequest">
	<div class="box-toolbar">
		<div class="pull-left">
			<h1 class="page-title">
				<span class="fa fa-lg fa-file"></span>
				<?php echo JText::sprintf('COM_SELLACIOUS_RMAREQUEST_' . strtoupper(str_replace('.', '_', $context)) . '_TITLE', $item->id); ?>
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
			<table class="rma-request-form-table rma-request-details w100p">
				<tbody>
				<?php foreach ($formValues as $formValue): ?>
					<tr>
						<td style="width:30%;"><?php echo $formValue->label; ?></td>
						<td style="width:70%;"><b><?php echo $formValue->html; ?></b></td>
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
