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
use Joomla\Utilities\ArrayHelper;

defined('_JEXEC') or die;

JHtml::_('jquery.framework');

/** @var JFormFieldShipper $displayData */
$field          = $displayData;
$defaultValue   = $field->getAttribute('default');
$shipperOptions = $field->shipper_options;
$shipperNames   = (array) ArrayHelper::getColumn($shipperOptions, 'shipper_name');
$shipperTypes   = (array) ArrayHelper::getColumn($shipperOptions, 'shipper_type');
$value          = (array) $field->value;
$shipperNameVal = isset($value['shipper_name']) ? $value['shipper_name'] : null;
$shipperTypeVal = isset($value['shipper_type']) ? $value['shipper_type'] : null;
$emptyOption    = '-- ' . JText::sprintf('JSELECT') . ' --';

$readonly = $field->readonly ? ' readonly' : '';
$disabled = $field->disabled ? ' disabled' : '';
$required = $field->required ? ' required aria-required="true"' : '';
$onchange = !empty($field->onchange) ? ' onchange="' . $field->onchange . '"' : '';

$options   = array();
$options[] = JHtml::_('select.option', '', $emptyOption);
$selected  = null;

if ($shipperNames):
	foreach ($shipperNames as $key => $shipperName):
		if ((is_null($shipperNameVal) && $defaultValue && $shipperName == $defaultValue) || $shipperName == $shipperNameVal)
		{
			$selected = $shipperName;
		}

		$types     = isset($shipperTypes[$key]) ? $shipperTypes[$key] : '';
		$types     = json_encode(explode(',', $types));
		$options[] = JHtml::_('select.option', $shipperName, $shipperName, array('option.attr' => 'shipper_type', 'attr' => 'data-shipper-type="' . htmlspecialchars($types) . '"'));
	endforeach;
endif;

$attribs = array('list.attr' => array('class' => 'field-shipper-name'), 'option.attr' => 'shipper_type', 'id' => $field->id . '_shipper_name', 'list.select' => $selected);
?>
<div class="field-shipper" id="<?php echo $field->id; ?>">
	<div class="ctech-form-group">
		<div class="ctech-col-form-label">
			<label>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_FIELD_SHIPPER_NAME') ?>
				<?php if ($field->required): ?><span class="star">&#160;*</span><?php endif; ?>
			</label>
		</div>
		<div class="ctech-col-form-input">
			<?php echo JHtml::_('select.genericlist', $options, $field->name . '[shipper_name]', $attribs); ?>
		</div>
		<div class="ctech-clearfix"></div>
	</div>
	<div class="ctech-form-group <?php echo is_null($shipperNameVal) ? 'hidden' : '' ?>">
		<div class="ctech-col-form-label">
			<label for="<?php echo $field->id . '_shipper_type'; ?>">
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_FIELD_SHIPPER_TYPE'); ?>
				<?php if ($field->required): ?><span class="star">&#160;*</span><?php endif; ?>
			</label>
		</div>
		<div class="ctech-col-form-input">
			<select id="<?php echo $field->id . '_shipper_type'; ?>"
			        name="<?php echo $field->name . '[shipper_type]'; ?>"
			        class="<?php echo $field->class . ' shipper-type'; ?>" <?php echo $required; ?>
					data-value="<?php echo $shipperTypeVal; ?>">
			</select>
		</div>
		<div class="ctech-clearfix"></div>
	</div>
</div>
<script>
	jQuery(document).ready($ => {
		var updateShipper = function ($element) {
			var shipperTypes              = $element.find('option:checked').data('shipper-type');
			var field                     = $element.closest('.field-shipper');
			var fieldId                   = field.attr('id');
			var shipperTypeField          = field.find('#' + fieldId + '_shipper_type');
			var shipperTypeFieldFormGroup = shipperTypeField.closest('.ctech-form-group')

			// Empty the shipper type dropdown first and add an empty option
			$(shipperTypeField).empty();
			$(shipperTypeField).append(new Option('<?php echo $emptyOption ?>', '', true)).select2();

			if (shipperTypes && shipperTypeField !== undefined) {
				shipperTypeFieldFormGroup.removeClass('hidden')
				for (let i = 0; i < shipperTypes.length; ++i) {
					$(shipperTypeField).append(new Option(shipperTypes[i], shipperTypes[i]));

					if (shipperTypeField.data('value') == shipperTypes[i])
					{
						$(shipperTypeField).val(shipperTypeField.data('value'));
					}
				}
				$(shipperTypeField).select2();
			} else {
				shipperTypeFieldFormGroup.addClass('hidden')
			}
		};

		$(document).on('change', '.field-shipper-name', function () {
			updateShipper($(this));
		});

		$('.field-shipper-name').each(function() {
			updateShipper($(this));
		});
	});
</script>
