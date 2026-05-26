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

/** @var SellaciousViewProduct $this */

if ($this->form)
{
	JHtml::_('jquery.framework');
	JHtml::_('ctech.bootstrap');
	JHtml::_('behavior.formvalidator');
	JHtml::_('bootstrap.tooltip', '.hasTooltip');

	JHtml::_('ctech.select2');
	JHtml::_('stylesheet', 'com_sellacious/fe.component.css', array('version' => S_VERSION_CORE, 'relative' => true));
	JHtml::_('stylesheet', 'com_sellacious/fe.view.product.coq.css', array('version' => S_VERSION_CORE, 'relative' => true));
	JHtml::_('script', 'com_sellacious/fe.view.product.coq.js', array('version' => S_VERSION_CORE, 'relative' => true));

	JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');
	JText::script('COM_SELLACIOUS_PRODUCT_CHECKOUT_QUESTIONS_FORM_SUBMIT');
	JText::script('COM_SELLACIOUS_PRODUCT_CHECKOUT_QUESTIONS_FORM_SUBMIT_PROCESSING');

	$app  = JFactory::getApplication();
	$form = $this->form;
	?>
	<form action="<?php echo JUri::getInstance()->toString(array('path', 'query', 'fragment')) ?>" method="post"
		  id="coqForm" name="coqForm" class="ctech-form-horizontal">
		<div class="w100p">
			<div class="margin-top-10">
				<div class="coq_form_wrapper">
					<p><?php echo JText::_('COM_SELLACIOUS_PRODUCT_CHECKOUT_QUESTIONS_FORM_NOTE'); ?></p>
					<?php echo JLayoutHelper::render('sellacious.product.forms.checkout_questions_inline_form', array('form' => $form)); ?>
				</div>
				<div class="ctech-clearfix"></div>
				<div class="ctech-wrapper">
				<button type="button" class="ctech-btn ctech-btn-small ctech-btn-primary ctech-pull-right btn-coq-submit">
					<?php echo JText::_('COM_SELLACIOUS_PRODUCT_CHECKOUT_QUESTIONS_FORM_SUBMIT'); ?>
				</button>
				</div>
			</div>
		</div>

		<input type="hidden" name="p" id="product_code" value="<?php echo $this->state->get('product.code') ?>" />

		<input type="hidden" name="option" value="com_sellacious" />
		<input type="hidden" name="view" value="product" />
		<input type="hidden" name="layout" value="coq" />
		<input type="hidden" name="tmpl" value="component" />
		<input type="hidden" name="task" value="<?php echo $app->input->getString('returnTask', ''); ?>" />
		<?php echo JHtml::_('form.token'); ?>
	</form>
	<?php
}
