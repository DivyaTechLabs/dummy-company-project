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
 * Layout for return and exchange modal request data.
 *
 * @usage  com_sellacious.order.request_data
 */

/** @var object $displayData */
$values = (array) $displayData->form_values;

?>
<table class="w100p">
	<tbody>
	<?php foreach ($values as $value):?>
	<tr>
		<td><?php echo $value->label; ?></td>
		<td><strong><?php echo $value->html; ?></strong></td>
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
