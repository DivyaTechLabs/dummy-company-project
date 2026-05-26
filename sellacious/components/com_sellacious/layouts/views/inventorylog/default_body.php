<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @author      Ruchit Parikh <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */
// no direct access
defined('_JEXEC') or die;

/** @var  SellaciousViewInventorylog $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');

foreach ($this->items as $i => $item)
{
	?>
	<tr role="row">
		<td class="nowrap center">
			<?php echo $item->changed_products >= 0 ? $item->changed_products : ('<span class="text-danger">(' . abs($item->changed_products) . ')</span>'); ?>
		</td>
		<td class="nowrap center">
			<?php echo $item->total_products; ?>
		</td>
		<td class="nowrap center">
			<?php echo $item->changed_variants >= 0 ? $item->changed_variants : ('<span class="text-danger">(' . abs($item->changed_variants) . ')</span>'); ?>
		</td>
		<td class="nowrap center">
			<?php echo $item->total_variants; ?>
		</td>
		<td class="nowrap center">
			<?php echo $item->changed_listings >= 0 ? $item->changed_listings : ('<span class="text-danger">(' . abs($item->changed_listings) . ')</span>'); ?>
		</td>
		<td class="nowrap center">
			<?php echo $item->total_listings; ?>
		</td>
		<td class="nowrap center">
			<?php echo JHtml::_('date', $item->created, 'M d, Y h:i A'); ?>
		</td>
		<td class="center hidden-phone">
			<?php echo (int) $item->id; ?>
		</td>
	</tr>
	<?php
}
