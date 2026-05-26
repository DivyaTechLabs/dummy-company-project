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

$class     = !empty($class) ? ' class="btn-group ' . $class . '"' : ' class="btn-group"';
$required  = $required ? ' required aria-required="true"' : '';
$autofocus = $autofocus ? ' autofocus' : '';
$disabled  = $disabled ? ' disabled' : '';
$readonly  = $readonly ? ' disabled' : '';
$oClass    = $multiple ? ' class="checkbox style-0"' : ' class="radio"';
$inputType = $multiple ? 'checkbox' : 'radio';

if ($multiple)
{
	if ($value)
	{
		$fieldValue = is_array($value) ? $value : array_filter(explode(',', $value));
	}
	else
	{
		$fieldValue = $defaultValues;
	}
}
else
{
	$fieldValue = $value ?: ($defaultValues ? $defaultValues[0] : '');
}
?>
<div id="<?php echo $id ?>" <?php echo $class . $required . $autofocus . $disabled ?>>
	<div class="checklistfield">
		<a href="javascript:void(0)" class="toggle-dropdown">
			<?php echo JText::_($label); ?>
			<span class="arrowbtn"><i class="fa fa-angle-down"></i></span>
		</a>
		<div class="dropdown-menu">
			<ul class="checklist-options">
				<?php
				$i = 0;

				foreach ($elements as $element)
				{
					// Initialize some option attributes.
					$colValue = $element->getValue();

					if ($multiple)
					{
						$checked = isset($fieldValue[$colValue]) && $fieldValue[$colValue] === '1' ? ' checked' : '';
					}
					else
					{
						$checked = $fieldValue == $colValue ? ' checked' : '';
					}

					$colValue = htmlspecialchars($colValue, ENT_COMPAT, 'UTF-8');
					?>
					<li>
						<label for="<?php echo $id . '_' . $i ?>" class="<?php echo $inputType; ?>">
							<input type="<?php echo $inputType; ?>" id="<?php echo $id . '_' . $i ?>"
								name="<?php echo $name ?>"
								value="<?php echo $colValue ?>" <?php echo $oClass . $checked . $disabled . $readonly ?>/>
							<span><?php echo JText::alt($element->getLabel(), preg_replace('/[^a-zA-Z0-9_\-]/', '_', $field->fieldname)) ?></span>
						</label>
					</li>
					<?php

					$i++;
				}
				?>
			</ul>
			<button type="button" class="checklistbtn" id="<?php echo $id ?>_btn"
					onclick="<?php echo $onchange ?>">
				<i class="fa fa-check"></i> <?php echo JText::_('JSUBMIT'); ?></button>
		</div>
	</div>
</div>
<script>
    jQuery('.checklistfield .toggle-dropdown').click(function (event) {
        jQuery('.checklistfield').toggleClass('open');
    });
</script>
