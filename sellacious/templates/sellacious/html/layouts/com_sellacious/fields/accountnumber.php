<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
defined('_JEXEC') or die;

extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   string $input  Text field input.
 * @var   int    $userId User id for whom account number could be generated.
 */

JHtml::_('jquery.framework');
JHtml::_('script', 'com_sellacious/field.accountnumber.js', array('version' => 'auto', 'relative' => true));
?>
<div class="field-accountnumber">
	<div class="acc-input">
		<?php echo $input; ?>
		<a href="#" class="generate_accnum btn btn-success" data-user-id="<?php echo $userId; ?>">
			<i class="fa fa-user"></i>&nbsp;
			<?php echo JText::_('COM_SELLACIOUS_FIELDS_ACCOUNTNUMBER_CONTROLS_GENERATE_ACCOUNT_NUMBER'); ?>
		</a>
		<div class="clearfix"></div>
	</div>
	<div class="acc-hint margin-top-5">
		<small><?php echo JText::_('COM_SELLACIOUS_FIELDS_ACCOUNTNUMBER_GUIDANCE'); ?></small>
	</div>
</div>
