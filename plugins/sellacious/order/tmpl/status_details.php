<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

/** @var array $displayData */
if (!empty($displayData))
{
	?>
	<table
		style="font-size: 14px; font-family: helvetica,arial,sans-serif; line-height: 26px; color: #333; margin: 10px 0; font-weight: normal; width: 100%;">
		<tbody><?php
		foreach ($displayData as $key => $status)
		{
			$statusFieldValue = $status->html ?: $status->value;

			if (is_string($statusFieldValue) && (trim($statusFieldValue) !== '' && trim($statusFieldValue) !== '–'))
			{
				?>
				<tr>
				<td style="vertical-align: top; width: 20%;"><?php echo $status->label ?></td>
				<td style="vertical-align: top; width: 5%;">:</td>
				<td style="vertical-align: top; width: 75%;">
					<?php echo $status->field_type === 'color' || $status->field_type === 'shipper'
						? $statusFieldValue : htmlspecialchars($statusFieldValue) ?>
				</td>
				</tr><?php
			}
		}
		?>
		<tr>
		</tr>
		</tbody>
	</table><?php
}
