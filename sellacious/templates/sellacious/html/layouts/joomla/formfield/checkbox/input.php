<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

/** @var  array  $displayData */
$field = (object) $displayData;
?>
<label for="<?php echo $field->id ?>" class="checkbox">
	<input type="checkbox" name="<?php echo $field->name ?>" id="<?php echo $field->id ?>"
		   value="<?php echo htmlspecialchars($field->value, ENT_COMPAT, 'UTF-8') ?>" title=""
	<?php echo $field->class . $field->checked . $field->disabled . $field->onclick . $field->onchange . $field->required . $field->autofocus ?>/>
	<span> <?php echo JText::_('JYES') ?></span>
</label>
