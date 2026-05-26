<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// No direct access
defined('_JEXEC') or die;

use Sellacious\Timeline\Payment\PaymentTimelineJourney;

JHtml::_('behavior.framework');
JHtml::_('jquery.framework');
JHtml::_('behavior.formvalidator');
JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.calendar');
JHtml::_('behavior.colorpicker');

// There's no use of mCustomScrollbar here, but we need sellacious-core.js which uses that
JHtml::_('script', JPATH_SELLACIOUS_DIR . '/templates/sellacious/js/jquery.mCustomScrollbar.js', array('version' => S_VERSION_CORE));
JHtml::_('script', JPATH_SELLACIOUS_DIR . '/templates/sellacious/js/sellacious-core.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/util.float-val.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/plugin/select2/select2.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'media/com_sellacious/js/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/view.paymentstatusform.css', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');

/** @var SellaciousViewPaymentStatusForm $this */
$timeline = new PaymentTimelineJourney($this->item->id);
$timeline->addScriptAndStyles();
?>
<form action="<?php echo JUri::getInstance()->toString(); ?>" method="post" class="form-validate form-horizontal"
	name="adminForm" id="adminForm" enctype="multipart/form-data">
	<div class="paymentstatus">
		<div class="box-toolbar">
			<div class="pull-left">
				<h1 class="page-title">
					<span class="fa fa-lg fa-file"></span>
					<?php echo JText::_('COM_SELLACIOUS_PAYMENTSTATUSFORM_TITLE'); ?>
				</h1>
			</div>
			<div class="pull-right">
				<div class="btn-toolbar osf-toolbar" role="toolbar" aria-label="Toolbar" id="toolbar">
					<div class="btn-wrapper btn-group" id="toolbar-save">
						<button type="button" class="button-save btn btn-success btn-small" onclick="Joomla.submitbutton('paymentstatusform.save');">
							<i class="fa fa-save"></i>
							<span class="hidden-xs"> <?php echo JText::_('JTOOLBAR_SAVE') ?></span>
						</button>
					</div>
					<div class="btn-wrapper btn-group" id="toolbar-cancel">
						<button type="button" class="button-cancel btn btn-default btn-small btn-oi-status-close"
							onclick="window.parent.jQuery('.iframe-drawer-close').click();">
							<i class="icon-cancel"></i>
							<span class="hidden-xs"> <?php echo JText::_('COM_SELLACIOUS_CLOSE_DISCARD') ?></span>
						</button>
					</div>
					<div class="clearfix"></div>
				</div>
			</div>
		</div>

		<div class="clearfix"></div>
		<br>
		<div class="paymentstatus-form">
			<article class="col-12">
				<table class="payment-status-form-table w100p">
					<tbody>
						<?php echo JLayoutHelper::render('com_sellacious.order.item.status_form', array('form' => $this->form)); ?>
					</tbody>
				</table>
			</article>
			<div class="clearfix"></div>
		</div>
	</div>

	<div class="clearfix"></div>
	<div class="payment-timeline">
		<h2><?php echo JText::_('COM_SELLACIOUS_PAYMENT_TIMELINE_EVENTS_TITLE'); ?></h2>
		<?php echo $timeline->render(); ?>
	</div>

	<input type="hidden" name="task" value="" />
	<?php echo JHtml::_('form.token'); ?>
</form>
<script>
    jQuery($ => {
        const noValidateHidden = () => {
            $('[data-showon]:hidden').find('input, textarea, select').addClass('novalidate');
            $('[data-showon]:not(:hidden)').find('input, textarea, select').removeClass('novalidate');
        };

        $(document).ready(function () {
            $('.textarea,.inputbox').not('input:checkbox, select').addClass('form-control');
            $('select').select2();
            noValidateHidden();
        });

        Joomla.submitbutton = function (task) {
            noValidateHidden();

            const form = document.getElementById('adminForm');
            const task2 = task.split('.')[1] || '';
            if (task2 === 'setType' || task2 === 'cancel' || document.formvalidator.isValid(form)) {
                Joomla.submitform(task, form);
            } else {
                alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
            }
        }

        if (window.parent !== window) {
			<?php if ($this->app->input->get('layout') === 'close'): ?>
            window.parent.jQuery('.iframe-drawer-close').click();
			<?php endif; ?>
        } else {
			<?php
			$url = 'index.php?option=com_sellacious&view=orders';
			?>
            window.parent.location.href = "<?php echo $url ?>";
        }
    });
</script>
