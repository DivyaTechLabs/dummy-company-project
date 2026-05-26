<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

use \Joomla\Registry\Registry;

/** @var array  $displayData */
if (!empty($displayData))
{ ?>
	<table style="font-size: 14px; font-family: helvetica,arial,sans-serif; line-height: 26px; color: #333; margin: 10px 0; font-weight: normal; width: 100%;">
		<tbody>
			<?php foreach ($displayData as $item) :
				$item = new Registry($item);

				if ($item->get('field_type', '') == 'shipper') : ?>
					<tr>
						<td style="vertical-align: top; width: 20%;"><?php echo $item->get('label', ''); ?></td>
						<td style="vertical-align: top; width: 5%;">:</td>
						<td style="vertical-align: top; width: 75%;">
							<?php if (strlen($item->get('value.shipper_name', ''))): ?>
								<strong><u><?php echo JText::_('COM_SELLACIOUS_PRODUCT_FIELD_SHIPPER_NAME'); ?></u></strong> <?php echo $item->get('value.shipper_name');
							endif;
							if (strlen($item->get('value.shipper_type', ''))): ?>
								<br><strong><u><?php echo JText::_('COM_SELLACIOUS_PRODUCT_FIELD_SHIPPER_TYPE'); ?></u></strong> <?php echo $item->get('value.shipper_type');
							endif; ?>
						</td>
					</tr>
				<?php else: ?>
					<tr>
						<td style="vertical-align: top; width: 20%;"><?php echo $item->get('label', ''); ?></td>
						<td style="vertical-align: top; width: 5%;">:</td>
						<td style="vertical-align: top; width: 75%;"><?php echo $item->get('html', ''); ?></td>
					</tr>
				<?php endif;
			endforeach; ?>
			<tr>
			</tr>
		</tbody>
	</table>
<?php }
