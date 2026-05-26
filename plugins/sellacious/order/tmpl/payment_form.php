<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

/** @var array  $displayData */
if (!empty($displayData))
{
	?>
	<table style="font-size: 14px; font-family: helvetica,arial,sans-serif; line-height: 26px; color: #333; margin: 10px 0; font-weight: normal; width: 100%;">
	<tbody><?php
	foreach ($displayData as $item)
	{
		settype($item, 'object');

		if (isset($item->label) && isset($item->html))
		{
			?>
			<tr>
				<td style="vertical-align: top; width: 20%;"><?php echo $item->label ?></td>
				<td style="vertical-align: top; width: 5%;">:</td>
				<td style="vertical-align: top; width: 75%;"><?php echo $item->html; ?></td>
			</tr><?php
		}
	}
	?>
	<tr>
	</tr>
	</tbody>
	</table><?php
}
