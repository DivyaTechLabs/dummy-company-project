<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */

// no direct access.
defined('_JEXEC') or die;

/** @var  object  $field */
$value = is_array($field->value) ? $field->value : (array) $field->value;

if ($value):
	if ($value['shipper_name']): ?>
		<b><?php echo JText::_('PLG_SELLACIOUS_FIELDTYPEFORMS_ATTRIBUTE_SHIPPER_FIELD_NAME'); ?></b>&nbsp;
		<span style="font-weight: normal;"><?php echo $value['shipper_name']; ?></span><br>
	<?php endif;
	if ($value['shipper_type']): ?>
		<b> <?php echo JText::_('PLG_SELLACIOUS_FIELDTYPEFORMS_ATTRIBUTE_SHIPPER_FIELD_TYPE'); ?></b>&nbsp;
		<span style="font-weight: normal;"><?php echo $value['shipper_type']; ?></span>
	<?php endif;
endif;
