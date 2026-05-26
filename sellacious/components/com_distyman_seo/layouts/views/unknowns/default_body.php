<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

foreach ($this->items as $i => $item)
{
	$url = JUri::root(true) . $item->url;
	?>
	<tr role="row">
		<td>
			<span data-clipboardjs="text" data-copy-text="<?php echo $url; ?>">
				<i class="fa fa-clipboard"></i>
			</span>
			<a target="_blank" href="<?php echo $url; ?>"><?php echo $item->url ?></a>
		</td>

		<td class="nowrap center">
			<?php echo (int) $item->access_count; ?>
		</td>

		<td class="nowrap center">
			<span class="hasTooltip" title="<?php echo JHtml::_('date', $item->last_updated_at, 'l h:i A'); ?>">
				<?php echo JHtml::_('date', $item->last_updated_at, 'M d, Y'); ?>
			</span>
		</td>

		<td class="nowrap center">
			<?php echo $item->id; ?>
		</td>
	</tr>
	<?php
}
