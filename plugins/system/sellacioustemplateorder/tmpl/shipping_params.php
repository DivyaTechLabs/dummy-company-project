<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Joomla\Registry\Registry;

defined('_JEXEC') or die('Restricted access');

/** @var array  $displayData */
$shippingParams = new Registry($displayData);

if ($values = array_filter((array) $shippingParams->toObject(), 'is_object')): ?>
	<br>
	<table class="w100p shoprule-info">
		<thead>
		<tr>
			<th colspan="4">
				<?php echo JText::_('COM_SELLACIOUS_ORDER_HEADING_SHIPPING_PARAMS_VALUES') ?>
			</th>
		</tr>
		</thead>
		<tbody>
		<?php foreach ($values as $record):
			$record = new Registry($record);

			if ($record->get('field_type', '') == 'shipper'): ?>
				<tr>
					<td style="width: 180px;" class="nowrap"><?php echo $record->get('label', '') ?></td>
					<td>
						<?php if (strlen($record->get('value.shipper_name', ''))): ?>
							<strong><u><?php echo JText::_('COM_SELLACIOUS_PRODUCT_FIELD_SHIPPER_NAME'); ?></u></strong> <?php echo $record->get('value.shipper_name');
						endif;
						if (strlen($record->get('value.shipper_type', ''))): ?>
							<br><strong><u><?php echo JText::_('COM_SELLACIOUS_PRODUCT_FIELD_SHIPPER_TYPE'); ?></u></strong> <?php echo $record->get('value.shipper_type');
						endif; ?>
					</td>
				</tr>
			<?php elseif ($record->get('html', '')): ?>
				<tr>
					<td style="width: 180px;" class="nowrap"><?php echo $record->get('label', ''); ?></td>
					<td><?php echo $record->get('html');  ?></td>
				</tr>
			<?php endif; ?>
		<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
