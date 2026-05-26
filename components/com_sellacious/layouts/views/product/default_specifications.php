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
defined('_JEXEC') or die;

use \Joomla\Registry\Registry;
use Sellacious\CustomField\CustomField;

/** @var SellaciousViewProduct $this */
?>

<div class="specification-box sell-infobox">
	<h5><?php echo JText::_('COM_SELLACIOUS_PRODUCT_SPECIFICATIONS'); ?></h5>
	<div class="ctech-info-inner">
		<?php
		$specs          = array();
		$specifications = $this->item->get('specifications');

		// Rearrange group wise
		foreach ($specifications as $field)
		{
			if (!isset($specs[$field->parent_id]))
			{
				$specs[$field->parent_id] = array(
					'group_id'    => $field->parent_id,
					'group_title' => $field->group_title,
					'fields'      => array(),
				);
			}

			$specs[$field->parent_id]['fields'][$field->field_id] = $field;
		}

		foreach ($specs as $group)
		{
			?>
			<table class="ctech-table ctech-table-bordered tbl-specifications">
				<?php if ($group['group_title'] != 'ROOT'): ?>
				<thead>
				<tr>
					<th colspan="2"><?php echo $group['group_title'] ?></th>
				</tr>
				</thead>
				<?php endif; ?>
				<tbody>
				<?php
				/** @var CustomField $field */
				foreach ($group['fields'] as $field)
				{
					?>
					<tr>
						<th style="width:30%;"><?php echo $this->escape($field->title) ?></th>
						<td class="product-specification"><?php echo $field->getFormattedValue() ; ?></td>
					</tr>
					<?php
				}
				?>
				</tbody>
			</table>
			<?php
		} ?>
	</div>
</div>

