<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;

/** @var SellaciousViewUserAgreement $this */
JHtml::_('jquery.framework');
JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.formvalidator');

JHtml::_('stylesheet', 'com_sellacious/view.useragreement.css', array('version' => S_VERSION_CORE, 'relative' => true));

$canDo     = AccessHelper::getAllowed('com_sellacious');
$doc       = $this->getTermsDocument();
$terms     = $this->getTerms();
$agreement = $this->getAgreement();
$agreed    = $this->hasAgreed();

JText::script('COM_SELLACIOUS_VALIDATION_FORM_FAILED');
?>
<script type="text/javascript">
    Joomla.submitbutton = function (task) {
        var form = document.getElementById('adminForm');
        var task2 = task.split('.')[1] || '';
        if (task2 === 'setType' || task2 === 'cancel' || document.formvalidator.isValid(form)) {
            Joomla.submitform(task, form);
        } else {
            alert(Joomla.JText._('COM_SELLACIOUS_VALIDATION_FORM_FAILED', 'Invalid form'));
        }
    }
</script>
<div class="row">
	<form action="<?php echo JUri::getInstance()->toString(); ?>" method="post" name="adminForm" id="adminForm"
	      class="form-validate form-horizontal">
		<article class="col-md-12">
			<div class="terms-n-conditions">
				<?php echo $terms; ?>
			</div>
			<div class="agreement">
				<?php if ($agreed): ?>
					<b><i><?php echo JText::sprintf('COM_SELLACIOUS_USERAGREEMENT_USER_AGREED', $agreement->getAgreedAt(), $agreement->getLocation(), $agreement->getIp()); ?></i></b>
				<?php else: ?>
					<label for="user_agreement" class="checkbox">
						<input type="checkbox" required name="user_agreement" id="user_agreement" value="1"
						       class="inputbox">
						<span><?php echo JText::_('COM_SELLACIOUS_USERAGREEMENT_CHECKBOX_AGREE_LABEL'); ?></span>
					</label>

					<?php if ($canDo->some(array('user.edit', 'user.edit.own'))): ?>
						<div class="btn-wrapper btn-group user-agree">
							<button type="button" class="btn btn-success btn-small hasTooltip"
							        onclick="Joomla.submitbutton('useragreement.save');">
								<i class="icon-save"></i>
								<span class="hidden-xs"><?php echo JText::_('COM_SELLACIOUS_USERAGREEMENT_TOOLBAR_SAVE'); ?></span>
							</button>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</article>

		<input type="hidden" name="document_id" value="<?php echo $doc->getId(); ?>"/>
		<input type="hidden" name="task" value=""/>
		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>
