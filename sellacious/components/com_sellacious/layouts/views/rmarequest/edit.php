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
JHtml::_('behavior.core');
JHtml::_('behavior.formvalidator');
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');

JHtml::_('script', JPATH_SELLACIOUS . '/templates/sellacious/js/sellacious-core.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.rmarequest.css', array('version' => S_VERSION_CORE, 'relative' => true));

/** @var SellaciousViewRmarequest $this */
$item   = $this->item;
$form   = $this->form;
$fields = $form->getFieldset();

$manualRefund = $item->get('manual_refund_supported');

if (!$manualRefund)
{
	JFactory::getApplication()->enqueueMessage(JText::_('COM_SELLACIOUS_RMAREQUEST_MANUAL_REFUND_NOT_SUPPORTED'), 'error');
}
?>
<form action="<?php echo JUri::getInstance()->toString(); ?>" method="post" class="form-validate form-horizontal"
      name="adminForm" id="adminForm" enctype="multipart/form-data">
	<div class="rmarequest">
		<div class="box-toolbar">
			<div class="pull-left">
				<h1 class="page-title">
					<span class="fa fa-lg fa-file"></span>
					<?php echo JText::sprintf('COM_SELLACIOUS_RMAREQUEST_RETURN_PAYMENT_TITLE', $item->id); ?>
				</h1>
			</div>
			<div class="pull-right">
				<div class="btn-toolbar osf-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
					<?php if ($manualRefund): ?>
					<div class="btn-wrapper btn-group" id="toolbar-save">
						<button type="button" class="button-save btn btn-success btn-small btn-save"
						        onclick="Joomla.submitbutton('rmarequest.apply');">
							<i class="fa fa-save"></i>
							<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_SAVE') ?></span>
						</button>
					</div>
					<?php endif; ?>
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

		<?php
		if ($manualRefund)
		{
			echo $this->loadTemplate('manual_refund');
		}
		?>
	</div>
	<input type="hidden" name="task" value="" />
	<?php echo JHtml::_('form.token'); ?>
</form>
<script>
    Joomla.submitbutton = function (task) {
        const form = document.getElementById('adminForm');
        const task2 = task.split('.')[1] || '';
        if (task2 === 'cancel') {
            Joomla.submitform(task, form);
        } else if (document.formvalidator.isValid(form)) {
            Joomla.loadingLayer("show");
            Joomla.submitform(task, form);
        } else {
            alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
        }
    }
    jQuery($ => {
        if (window.parent !== window) {
			<?php if ($this->app->input->get('layout') === 'close' || $this->app->input->get('close') == 1): ?>
            Joomla.loadingLayer("show");
            setTimeout(function () {
                // Redirect to RMA Requests page as the parent page will always be that.
	            // This is done instead of reload in order to avoid "Resend information" popup on Firefox
                window.parent.location.href = "index.php?option=com_sellacious&view=rmarequests";
            }, 3000);
			<?php endif; ?>
        } else {
            window.parent.location.href = "index.php?option=com_sellacious&view=rmarequests";
        }
    });
</script>
