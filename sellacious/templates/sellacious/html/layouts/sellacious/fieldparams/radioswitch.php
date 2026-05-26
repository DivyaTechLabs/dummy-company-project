<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Ruchit Parikh (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

use Sellacious\CustomField\CustomField;
use Sellacious\ListView\ListTable\TableFieldParamRadioSwitch;

extract($displayData);

JHtml::_('script', 'com_sellacious/view.field_radioswitch.js', array('version' => S_VERSION_CORE, 'relative' => true));

/**
 * Layout variables
 * ---------------------
 * @var  TableFieldParamRadioSwitch $column  Field parameter column data
 * @var  string                     $value   Value of the column in the cell
 * @var  CustomField                $field   Object containing field information
 */
$helper = SellaciousHelper::getInstance();
$tip    = strlen($value) > 24 ? ' data-title="' . $value . '"' : '';
?>
<td class="nowrap center">
	<div class="field-param hasTooltip"<?php echo $tip; ?>>
		<span class="input-group">
			<span class="onoffswitch onoffswitch-unique">
				<input type="checkbox" class="onoffswitch-checkbox" id="params-<?php echo $column->getValue() . '-' . $field->id ?>"
					<?php echo $value !== 'false' && $value ? ' checked ' : ' ' ?>
					onclick="return radioSwitchTask('params-<?php echo $column->getValue() . '-' . $field->id ?>', '<?php echo ($value ? $column->getToggleOffTask() : $column->getToggleOnTask())['option'] ?>', '<?php echo ($value ? $column->getToggleOffTask() : $column->getToggleOnTask())['task'] ?>', <?php echo $field->id; ?>, 'cb', this.form);">
				<label class="onoffswitch-label" for="params-<?php echo $column->getValue() . '-' . $field->id ?>">
					<span class="onoffswitch-inner" data-swchon-text="SHOW" data-swchoff-text="HIDE"></span>
					<span class="onoffswitch-switch"></span>
				</label>
			</span>
		</span>
	</div>
</td>
