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

use Joomla\Registry\Registry;
use Sellacious\Config\ConfigForm\FrequentBuyerProgramme;
use Sellacious\Form\FormHelper;

JHtml::_('jquery.framework');

JHtml::_('behavior.keepalive');
JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.formvalidator');

JHtml::_('script', 'media/com_sellacious/js/plugin/select2/select2.min.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'media/com_sellacious/js/plugin/cookie/jquery.cookie.js', array('version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/util.tabstate.js', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');
JText::script('COM_SELLACIOUS_ACCOUNT_REQUEST_DELETE_CONFIRM');

/** @var SellaciousViewAccountRequest $this */
$item   = $this->item;
$data   = (object) $item->getProperties(1);
$config = new FrequentBuyerProgramme;
$fields = new Registry($config->getFieldsConfig());
$ignore = array('user_id', 'processed_by', 'processed_date');
$prefix = 'COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_HEADING_';
?>
<style>
    .acc-detail {
        padding: 10px;
        margin-left: 15px;
    }
</style>
<script type="text/javascript">
    jQuery(document).ready(function ($) {
        $('select').css('width', '100%').select2();
    });

    Joomla.submitbutton = function (task) {
        var form = document.getElementById('adminForm');
        var task2 = task.split('.')[1] || '';

        if (!document.formvalidator.isValid(form)) {
            alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED'));
            return false;
        }

        if (task2 == 'delete' && !confirm(Joomla.JText._('COM_SELLACIOUS_ACCOUNT_REQUEST_DELETE_CONFIRM'))) {
            return false;
        }

        Joomla.submitform(task, form);
        return true;
    }
</script>
<div class="row">
	<form action="<?php echo JUri::getInstance()->toString(); ?>" method="post" name="adminForm" id="adminForm" class="form-validate form-horizontal">
		<!-- NEW WIDGET START -->
		<article class="col-sm-12 col-md-6 col-lg-6">
			<div class="acc-detail">
				<fieldset>
					<legend><?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_FIELDSET_REQUEST_DETAILS_LABEL')?></legend>
					<?php foreach ($data as $key => $value): ?>
						<?php if (in_array($key, $ignore) || $fields->get($key . '.show', 1) == 0) continue; ?>
						<div class="row input-row">
							<div class="form-label col-sm-3 col-md-3 col-lg-2">
								<label>
									<?php echo JText::_($fields->get($key . '.label', $prefix . strtoupper($key) . '_LABEL')); ?>
								</label>
							</div>
							<div class="controls col-sm-9 col-md-9 col-lg-10 margin-top-5 field_<?php echo $key; ?>">
								<?php
								if ($key == 'status'):
									echo JLayoutHelper::render('com_sellacious.list.account_request.status', ['status' => $value]);
								else:
									echo $value ?: '-';
								endif;
								?>
							</div>
						</div>
					<?php endforeach; ?>
				</fieldset>
			</div>
		</article>

		<?php if ($data->status == -1):
			/** @var JForm $form */
			$form           = $this->getForm();
			$approvalFields = $form->getFieldset();
			?>
			<article class="col-sm-12 col-md-6 col-lg-6">
				<div class="acc-detail">
					<fieldset>
						<legend><?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_FIELDSET_APPROVAL_FORM_LABEL')?></legend>
						<small><?php echo JText::_('COM_SELLACIOUS_FBP_ACCOUNT_FIELDSET_APPROVAL_FORM_DESC'); ?></small><br><br>
						<?php FormHelper::renderFieldset($this->form, 'basic');?>
					</fieldset>
				</div>
			</article>
		<?php endif; ?>

		<input type="hidden" name="cid[]" value="<?php echo (int) $item->id; ?>" />
		<input type="hidden" name="task" value="" />
		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>
