<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Sellacious\Form\FormHelper;

defined('_JEXEC') or die;

/** @var  JForm  $form */
$form = $this->filterForm;
?>
<script>
	Joomla.submitbatch = (task, form, validate) => {
		let $ = window.jQuery, i = 0, cb;
		if ($('#batch_owner_type input:checked').val() === '2' && $('#batch_user_id').val() === '') {
			$('#batch_user_id_ui').addClass('invalid');
			alert("<?php echo JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_ACTIONS_SELECT_USER', true) ?>")
			return false;
		}
		while (true) {
			cb = form['cb' + i];
			if (!cb) break;
			if (cb.checked) {
				if (confirm("<?php echo JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_ACTIONS_CONFIRM', true) ?>")) {
					Joomla.submitform(task, form, validate);
				}
				return false;
			}
			i++;
		}
		alert("<?php echo JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_ACTIONS_SELECT_ITEMS', true) ?>")
		return false;
	}
</script>
<br/>
<div class="jarviswidget">
	<header>
		<span class="widget-icon"><i class="fa fa-tasks"></i></span>
		<h2><?php echo JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_ACTIONS') ?></h2>
	</header>
	<div>
		<!-- widget content -->
		<div class="widget-body">
			<fieldset>

				<div class="row clearfix">
					<br/><p class="form-label col-sm-8 col-md-8 col-lg-6"><?php
						echo JText::_('COM_SELLACIOUS_PRODUCTS_BATCH_TIP'); ?></p><br/>
				</div>

				<div class="clearfix"></div><br/>

				<div style="width: 100%; max-width: 540px;">
					<?php FormHelper::renderGroup($form, 'batch', null, array('lblSize' => 'lg')); ?>
				</div>

				<div class="clearfix"></div><br/>

				<div class="btn-group">
					<button type="button" class="btn btn-primary btn-validate"
							onclick="Joomla.submitbatch('product.batch', this.form, true);">
						<?php echo JText::_('COM_SELLACIOUS_BTN_BATCH_PROCESS'); ?>
					</button>
				</div>

			</fieldset>
		</div>
		<!-- end widget content -->
	</div>
</div>
