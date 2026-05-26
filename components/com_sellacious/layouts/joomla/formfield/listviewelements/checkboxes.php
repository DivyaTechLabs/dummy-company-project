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

use Sellacious\ListView\ListTable\TableElement;

extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   string                     $autocomplete   Autocomplete attribute for the field.
 * @var   boolean                    $autofocus      Is autofocus enabled?
 * @var   string                     $class          Classes for the input.
 * @var   string                     $description    Description of the field.
 * @var   boolean                    $disabled       Is this field disabled?
 * @var   JFormFieldListViewElements $field          The field object
 * @var   string                     $group          Group the field belongs to. <fields> section in form XML.
 * @var   boolean                    $hidden         Is this field hidden in the form?
 * @var   string                     $hint           Placeholder for the field.
 * @var   string                     $id             DOM id of the field.
 * @var   string                     $label          Label of the field.
 * @var   string                     $labelclass     Classes to apply to the label.
 * @var   boolean                    $multiple       Does this field support multiple values?
 * @var   string                     $name           Name of the input field.
 * @var   string                     $onchange       Onchange attribute for the field.
 * @var   string                     $onclick        Onclick attribute for the field.
 * @var   string                     $pattern        Pattern (Reg Ex) of value of the form field.
 * @var   string                     $validationtext The validation text of invalid value of the form field.
 * @var   boolean                    $readonly       Is this field read only?
 * @var   boolean                    $repeat         Allows extensions to duplicate elements.
 * @var   boolean                    $required       Is this field required?
 * @var   integer                    $size           Size attribute of the input.
 * @var   boolean                    $spellcheck     Spellcheck state for the form field.
 * @var   string                     $validate       Validation rules to apply.
 * @var   string                     $value          Value attribute of the field.
 * @var   TableElement[]             $elements       Columns to show as options on the field.
 * @var   array                      $defaultValues  Default values of the field.
 * @var   boolean                    $inline         Whether to show options in inline or vertical layout.
 */

// Including fallback code for HTML5 non supported browsers.
JHtml::_('jquery.framework');
JHtml::_('script', 'system/html5fallback.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/util.render-messages.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/field.listviewelements.checkboxes.js', array('version' => S_VERSION_CORE, 'relative' => true));

$values    = $value && is_array($value) ? $value : $defaultValues;
$oDisabled = $disabled ? ' disabled' : '';
$oClass    = ' class="checkbox style-0"';
$fClass    = ' class="listviewtable-elements checkboxes' . ($class ? ' ' . $class : '') . '"';

if ($validationtext):
	JText::script($validationtext);
endif;
?>
<fieldset id="<?php echo $id ?>" <?php echo $fClass . $required ?> data-validationtext="<?php echo $validationtext; ?>">
	<?php
	$i = 0;

	foreach ($elements as $element)
	{
		$colValue = $element->getValue();
		$checked  = isset($values[$colValue]) && $values[$colValue] == 1 ? ' checked' : '';
		$colValue = htmlspecialchars($colValue, ENT_COMPAT, 'UTF-8');
		$colName  = str_replace('[]', '[' . $colValue . ']', $name);
		?>
		<label for="<?php echo $id . $i ?>" class="<?php echo $inline ? 'checkbox-inline' : 'w100p'; ?>">
			<input type="checkbox" id="<?php echo $id . $i ?>"
					value="<?php echo $colValue ?>" <?php echo $oClass . $checked . $oDisabled ?>/>
			<span>
				<?php echo JText::alt($element->getLabel(), preg_replace('/[^a-zA-Z0-9_\-]/', '_', $field->fieldname)) ?>
			</span>
			<input type="hidden" name="<?php echo $colName ?>" id="<?php echo $id . $i ?>"
					value="<?php echo $checked ? '1' : '0' ?>" <?php echo $onchange . $disabled ?>/>
		</label>
		<?php
		$i++;
	}
	?>
</fieldset>
