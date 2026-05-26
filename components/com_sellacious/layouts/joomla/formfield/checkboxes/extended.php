<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Sounak Biswas <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;

JHtml::_('script', 'com_sellacious/field.checkboxes.extended.js', array('relative' => true, 'version' => S_VERSION_CORE));

/** @var  array  $displayData */
$field                 = (object) $displayData;
$class                 = strlen($field->class) > 0 ? ' class="checkboxes btn-group ' . $field->class . '"' : ' class="checkboxes btn-group"';
$required              = $field->required ? ' required aria-required="true"' : '';
$autofocus             = $field->autofocus ? ' autofocus' : '';
$inline                = (string) $field->element['vertical'] !== 'true';
$fieldValue            = new Registry($field->value);
$fieldValue->separator = ',';
?>
<div id="<?php echo $field->id ?>" <?php echo $class . $field->required . $field->autofocus . $field->disabled ?>>
	<?php
	foreach ($field->options as $i => $option)
	{
		$default = (in_array((string) $option->value, (array) $field->checkedOptions) ? '1' : '0');
		$checked = $fieldValue->get($option->value, $default) === '1' ? ' checked' : '';
		$checked = strlen($checked) === 0 && strlen($option->checked) > 0 ? ' checked' : $checked;

		$oClass   = strlen($option->class) > 0 ? ' class="checkbox checkbox-extended-ui ' . $option->class . '"' : ' class="checkbox checkbox-extended-ui style-0"';
		$disabled = strlen($option->disable) > 0 || $field->disabled ? ' disabled' : '';

		$onclick  = strlen($option->onclick) > 0 ? ' onclick="' . $option->onclick . '"' : '';
		$onchange = strlen($option->onchange) > 0 ? ' onchange="' . $option->onchange . '"' : '';

		$value = htmlspecialchars($option->value, ENT_COMPAT, 'UTF-8');
		$name  = str_replace('[]', '[' . $value . ']', $field->name);
		?>
			<div class="checkbox-extended <?php echo $inline ? 'checkbox-inline' : 'w100p'; ?>">
				<label for="<?php echo $field->id . $i ?>" >
					<input type="checkbox" id="<?php echo $field->id . $i ?>"
						value="<?php echo $value ?>" <?php echo $oClass . $checked . $onclick . $onchange . $disabled ?>/>
					<span><?php echo JText::alt($option->text, preg_replace('/[^a-zA-Z0-9_\-]/', '_', $field->fieldname)) ?></span>
				</label>
				<input type="hidden" name="<?php echo $name ?>" id="<?php echo $field->id . $i ?>"
					value="<?php echo $checked ? '1' : '0' ?>" <?php echo $onchange . $disabled ?>/>
			</div>

		<?php
	}
	?>
</div>
