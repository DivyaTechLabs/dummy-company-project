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
defined('_JEXEC') or die;

/**
 * Layout for return and exchange modal request statuuses data.
 *
 * @usage  com_sellacious.order.request_statuses
 */

/** @var object $displayData */
$statuses = (array) $displayData->statuses;

?>
<table class="w100p">
	<tbody>
	<?php foreach ($statuses as $status):?>
	<tr>
		<td><?php echo JFactory::getUser($status->created_by)->name; ?></td>
		<td><strong><?php echo $status->customer_notes; ?></strong></td>
	</tr>
	<?php endforeach; ?>
	</tbody>
	<tfoot>
	<tr>
		<td class="text-right" colspan="2">
			<hr class="simple">
			<button type="button" class="btn btn-primary" data-dismiss="ctech-modal" aria-label="close">
				<?php echo JText::_('COM_SELLACIOUS_RMAREQUEST_CLOSE_DISCARD')?>
			</button>
		</td>
	</tr>
	</tfoot>
</table>
