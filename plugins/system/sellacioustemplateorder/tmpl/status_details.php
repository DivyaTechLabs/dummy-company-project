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
$statusLogDetails = $displayData;

if (!empty($statusLogDetails))
{
	?>
	<table>
		<tbody>
		<?php
		foreach ($statusLogDetails as $key => $status)
		{
			if ($status->field_type === 'color')
			{
				$statusFieldValue = sprintf('<span style="color: %1$s; font-weight: bold;">%1$s</span>', $status->value);
			}
			elseif ($status->html === '')
			{
				$statusFieldValue = $status->value;
			}
			else
			{
				$statusFieldValue = $status->html;
			}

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
		</tbody>
	</table>
	<?php
}
