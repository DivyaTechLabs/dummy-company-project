<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Sellacious\Form\FormHelper;

/**
 * Layout for return and exchange modal views. This renders the form object with a submit button with given task/label
 *
 * @usage  com_sellacious.order.request_modal
 */

/** @var object $displayData */
$task     = $displayData->task;
$label    = $displayData->label;
$btnClass = isset($displayData->btn_class) ? $displayData->btn_class : 'ctech-btn ctech-btn-sm ctech-btn-primary ctech-float-right';

/** @var JForm $form */
$form      = $displayData->form;
$return    = isset($displayData->return) ? base64_encode($displayData->return) : '';
$fieldsets = $form->getFieldsets();
?>
<div class="ctech-wrapper custom-attributes-container">
	<form action="index.php" method="post" class="form-validate form-vertical">
		<div class="w100p">
			<div class="margin-top-10">
				<?php
				foreach ($fieldsets as $fieldset)
				{
					FormHelper::renderFieldset($form, $fieldset->name);
				}
				?>
				<div class="actions">
					<button type="button" class="<?php echo $btnClass; ?>"
				        onclick="Joomla.submitbutton('<?php echo $task ?>', this.form);"><?php echo $label; ?></button>
					<div class="ctech-clearfix"></div>
				</div>
			</div>
		</div>

		<input type="hidden" name="option" value="com_sellacious"/>
		<input type="hidden" name="task" value=""/>
		<input type="hidden" name="return" value="<?php echo $return; ?>"/>
		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>
