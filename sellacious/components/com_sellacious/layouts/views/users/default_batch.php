<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

use Sellacious\Form\FormHelper;

/** @var  JForm  $form */
$form   = $this->filterForm;
$fields = $this->filterForm->getGroup('batch');
?>
<script>
	Joomla.submitbatch = (task, form, validate) => {
		let i = 0, cb;

		while (true) {
			cb = form['cb' + i];
			if (!cb) break;
			if (cb.checked) {
				Joomla.submitform(task, form, validate);

				return false;
			}
			i++;
		}

		alert("<?php echo JText::_('COM_SELLACIOUS_USERS_BATCH_ACTIONS_SELECT_ITEMS', true) ?>")
		return false;
	}
</script>
<br />
<div class="jarviswidget">
	<header>
		<span class="widget-icon"><i class="fa fa-tasks"></i></span>
		<h2><?php echo JText::_('COM_SELLACIOUS_USERS_BATCH_OPTIONS') ?></h2>
	</header>
	<div>
		<!-- widget content -->
		<div class="widget-body">
			<fieldset>

				<div class="row clearfix">
					<br/><p class="form-label col-sm-8 col-md-8 col-lg-6"><?php
						echo JText::_('COM_SELLACIOUS_USERS_BATCH_TIP'); ?></p><br/>
				</div>

				<div class="clearfix"></div><br/>

				<div style="width: 100%;">
					<?php FormHelper::renderGroup($form, 'batch', null, array('lblSize' => 'lg')); ?>
				</div>

				<div class="clearfix"></div><br/>

				<div class="btn-group">
					<button type="button" class="btn btn-primary btn-validate"
							onclick="Joomla.submitbatch('user.batch', this.form, true);">
						<?php echo JText::_('COM_SELLACIOUS_BTN_BATCH_PROCESS'); ?>
					</button>
				</div>

			</fieldset>
		</div>
		<!-- end widget content -->
	</div>
</div>
