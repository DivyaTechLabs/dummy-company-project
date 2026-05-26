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

use Joomla\Registry\Registry;
use Sellacious\Form\FormHelper;

/** @var  SellaciousViewOrder $this */
JHtml::_('jquery.framework');
JHtml::_('behavior.formvalidator');
JHtml::_('ctech.bootstrap');
JHtml::_('ctech.select2');
JHtml::_('bootstrap.tooltip', '.hasTooltip');

JHtml::_('stylesheet', 'com_sellacious/font-awesome.min.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.view.order.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.modal.css', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/fe.view.custom-attributes.css', array('relative' => true, 'version' => S_VERSION_CORE));

$app      = JFactory::getApplication();
$order    = new Registry($this->item);
$context  = $app->input->getString('context', 'return');
$item_uid = $app->input->getString('item_uid');
$close    = $app->input->getInt('close');
$form     = $this->helper->rmaRequest->getForm($context, $order->get('id'), $item_uid);
$task     = 'order.place' . ucfirst($context);
$label    = JText::_('COM_SELLACIOUS_ORDER_PLACE_' . strtoupper($context) . '_BUTTON' . ($item_uid ? '' : '_ORDER') . '_LABEL');
$btnClass = $context == 'cancellation' ? 'ctech-btn ctech-btn-sm ctech-btn-danger ctech-float-right' : 'ctech-btn ctech-btn-sm ctech-btn-primary ctech-float-right';

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');
?>
<script>
    Joomla.submitbutton = function (task, form) {
        form = form || document.getElementById('adminForm');

        if (document.formvalidator.isValid(form)) {
            Joomla.loadingLayer('show');
            Joomla.submitform(task, form);
        } else {
            alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
        }
    }

    jQuery($ => {
        if (window.parent !== window) {
		    <?php if ($close === 1): ?>
            window.parent.location.href = '<?php echo JRoute::_('index.php?option=com_sellacious&view=rmarequests', false); ?>';
		    <?php endif; ?>
        }
    });
</script>
<div class="ctech-wrapper custom-attributes-container rma-request-form">
	<form action="index.php" method="post" class="form-validate form-vertical" enctype="multipart/form-data">
		<div class="w100p">
			<div class="form-section">
				<?php
				$fieldsets = $form->getFieldsets();

				foreach ($fieldsets as $fieldset)
				{
					FormHelper::renderFieldset($form, $fieldset->name);
				}
				?>
				<div class="actions">
					<button type="button" class="<?php echo $btnClass; ?>" <?php echo $close === 1 ? 'disabled' : ''?>
					        onclick="Joomla.submitbutton('<?php echo $task ?>', this.form);"><?php echo $label; ?></button>
					<div class="ctech-clearfix"></div>
				</div>
			</div>
		</div>

		<input type="hidden" name="option" value="com_sellacious"/>
		<input type="hidden" name="task" value=""/>
		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>
