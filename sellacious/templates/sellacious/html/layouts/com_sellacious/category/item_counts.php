<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

/** @var array $displayData */
extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   integer $item_count_active   Total of active items.
 * @var   integer $item_count_inactive Total of inactive items.
 * @var   integer $item_count_trashed  Total of trashed items.
 */


?>
<table class="table">
	<thead>
	<tr>
		<th><?php echo JText::_('COM_SELLACIOUS_CATEGORY_PRODUCT_COUNT_ACTIVE_TOTAL_HEADING') ?></th>
		<th><?php echo JText::_('COM_SELLACIOUS_CATEGORY_PRODUCT_COUNT_INACTIVE_TOTAL_HEADING') ?></th>
		<th><?php echo JText::_('COM_SELLACIOUS_CATEGORY_PRODUCT_COUNT_TRASHED_TOTAL_HEADING') ?></th>
	</tr>
	</thead>
	<tbody>
	<tr>
		<td><?php echo $item_count_active; ?></td>
		<td><?php echo $item_count_inactive; ?></td>
		<td><?php echo $item_count_trashed; ?></td>
	</tr>
	</tbody>
</table>
