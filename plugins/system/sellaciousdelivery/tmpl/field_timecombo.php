<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  array  $displayData */
$field = (object) $displayData;
JHtml::_('script', 'com_sellacious/util.float-val.js', array('relative' => true, 'version' => S_VERSION_CORE));

$js = <<<JS
	jQuery(document).ready(function($) {
	  $('select#{$field->id}').select2();
	});
JS;
JFactory::getDocument()->addScriptDeclaration($js);

?>
<div class="input-group">
	<input type="number" min="0" name="<?php echo $field->name ?>[m]" id="<?php echo $field->id ?>_m" <?php echo $field->dirname ?>
		   class="<?php echo $field->class ?> form-control combobox-input-sm"  style="margin-right: -1px;text-align: left !important;"
		   data-float="0"
		   value="<?php echo htmlspecialchars($field->value['m'], ENT_COMPAT, 'UTF-8') ?>" title=""
		<?php echo $field->size . $field->disabled . $field->readonly . $field->hint . $field->onchange . $field->maxLength .
			$field->required . $field->autocomplete . $field->autofocus . $field->spellcheck . $field->inputmode . $field->pattern ?>
	/><?php echo JHtml::_('select.genericlist', $field->options, $field->name.'[u]', 'class="'.$field->class.' combobox-list-md margin-5" ' .
		$field->disabled . $field->readonly .$field->onchange . $field->required, 'id', 'title', $field->value['u'], $field->id); ?>
</div>
