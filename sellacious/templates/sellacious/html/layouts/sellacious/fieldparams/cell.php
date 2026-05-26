<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

use Sellacious\CustomField\CustomField;
use Sellacious\ListView\ListTable\TableFieldParamColumn;

extract($displayData);

/**
 * Layout variables
 * ---------------------
 * @var  TableFieldParamColumn $column Field parameter column data
 * @var  string                $value  Value of the column in the cell
 * @var  CustomField           $field  Object containing field information
 */
$helper = SellaciousHelper::getInstance();
$tip    = strlen($value) > 24 ? ' data-title="' . $value . '"' : '';
?>
<td class="nowrap center">
	<?php if (is_scalar($value)): ?>
		<div class="field-param hasTooltip"<?php echo $tip; ?>>
			<?php
			if ($field->type == 'color' && $value): ?>
				<div class="hasTooltip" data-title="<?php echo $value; ?>">
					<?php echo $helper->field->renderValue($value, $field->type, $field); ?>
				</div>
			<?php
			elseif ($field->type == 'location' && $value): ?>
				<?php echo $helper->field->renderValue($value, $field->type, $field); ?>
			<?php
			else:
				echo $value;
			endif;
			?>
		</div>
	<?php endif; ?>
</td>
