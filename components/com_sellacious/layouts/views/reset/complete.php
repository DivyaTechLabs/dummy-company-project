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

/** @var  SellaciousViewReset $this */
JHtml::_('behavior.formvalidator');
JHtml::_('behavior.keepalive');
JHtml::_('bootstrap.tooltip');
JHtml::_('ctech.bootstrap');

JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'com_sellacious/fe.view.reset.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/fe.view.reset.confirm.js', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');
JText::script('COM_SELLACIOUS_USERS_FIELD_RESET_PASSWORD1_MESSAGE');
JText::script('COM_SELLACIOUS_USERS_FIELD_RESET_PASSWORD2_MESSAGE');

$fieldsets = $this->form->getFieldsets();
?>
<div class="ctech-wrapper sellacious-reset-form">
	<form
		action="<?php echo JRoute::_('index.php?option=com_sellacious&view=reset'); ?>"
		method="post" id="reset-complete-form" name="reset-complete-form">

		<?php foreach (array_keys($fieldsets) as $key)
		{
			if ($key != 'captcha')
			{
				try
				{
					$fieldset = $fieldsets[$key];
					$fields   = $this->form->getFieldset($fieldset->name);
					?>
					<div class="ctech-wrapper form-fieldset-wrapper">
						<?php if (isset($fieldset->label)) : ?>
							<p><?php echo JText::_($fieldset->label); ?></p>
						<?php endif; ?>
						<?php echo JLayoutHelper::render('com_sellacious.form.fieldset', $fields, '', ['debug' => 0]); ?>

						<div class="ctech-clearfix"></div>
					</div><?php
				}
				catch (Exception $e)
				{
				}

				unset($fieldsets[$key]);
			}
		}
		?>

		<?php
		$fields = $this->form->getFieldset('captcha');

		foreach ($fields as $field):
			if ($field->hidden):
				echo $field->input;
			else:
				$hiddenLabel = $field->getAttribute('hiddenLabel');
				?>
				<div class="ctech-aside-md">
					<div class="ctech-form-group">
						<?php if ($field->label && !$hiddenLabel): ?>
							<div class="ctech-col-form-label"><?php echo $field->label ?></div>
							<div class="ctech-col-form-input"><?php echo $field->input ?></div>
						<?php else: ?>
							<div class="ctech-col-form-input"><?php echo $field->input ?></div>
						<?php endif; ?>
					</div>
				</div>
				<div class="ctech-clearfix"></div>
			<?php
			endif;
		endforeach;
		?>

		<div class="ctech-aside-md">
			<div class="ctech-form-group text-right">
				<div class="ctech-col-form-input">
					<button type="button" class="ctech-btn ctech-btn-primary"
					        onclick="return Joomla.submitbutton('reset.complete', this.form);"><?php echo JText::_('JSUBMIT') ?></button>
				</div>
			</div>
		</div>

		<input type="hidden" name="task"/>
		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>
