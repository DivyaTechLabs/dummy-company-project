<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  SellaciousViewRelatedProductGroups  $this */
foreach ($this->items as $i => $item)
{
	?>
	<tr role="row">
		<td class="nowrap center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
				       value="<?php echo $item->id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo ($item->can_edit || $item->can_change || $item->can_delete) ? '' : ' disabled="disabled"' ?> />
				<span></span>
			</label>
		</td>
		<td class="nowrap center">
			<span class="btn-round"><?php
				echo JHtml::_('jgrid.published', $item->state, $i, 'relatedproductgroups.', $item->can_change); ?></span>
		</td>
		<td class="nowrap">
			<?php if ($item->can_edit) : ?>
				<a data-drawer-url="<?php echo JRoute::_('index.php?option=com_sellacious&task=relatedproductgroup.edit&id=' . $item->id); ?>" href="javascript:void">
					<?php echo $this->escape($item->title); ?></a>
			<?php else : ?>
				<?php echo $this->escape($item->title); ?>
			<?php endif; ?>
			<span class="small"><?php echo JText::sprintf('JGLOBAL_LIST_ALIAS', $this->escape($item->alias)); ?></span>
			<?php if ($item->protected): ?>
				<a class="hasTooltip locked-record" title="<?php echo JText::_('COM_SELLACIOUS_PROTECTED_TOOLTIP'); ?>" href="javascript:void"><i class="fa fa-lock"></i></a>
			<?php endif; ?>
		</td>
		<td class="nowrap">
			<?php echo $item->scope; ?>
		</td>
		<td class="nowrap">
			<?php echo $item->is_collection; ?>
		</td>
		<td class="nowrap">
			<?php echo $item->created_by_name; ?>
		</td>
		<td class="nowrap">
			<?php echo $item->id; ?>
		</td>
	</tr><?php
}
