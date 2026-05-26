<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;

$i    = $this->current_item;
$item = $this->items[$i];

$canCreate = $this->helper->access->check('category.create');
$canEdit   = $this->helper->access->check('category.edit', $item->id);
$canChange = $this->helper->access->check('category.edit.state', $item->id);
$canPerm   = AccessHelper::allow('permissions.edit');

$type     = $this->state->get('filter.type');
$site_url = JRoute::link('site', 'index.php?option=com_sellacious&view=products&category_id=' . $item->id, false)
?>
	<td class="nowrap center">
		<span class="btn-round"><?php echo JHtml::_('jgrid.published', $item->state, $i, 'categories.', $canChange && $item->is_default != '1');?></span>
	</td>

	<td class="nowrap left category-title">
		<?php echo str_repeat('<span class="gi">|&mdash;</span>', $item->level - 1) ?>
		<?php if ($canEdit) : ?>
			<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=category.edit&id='.$item->id);?>">
				<?php echo $this->escape($item->title); ?></a>
		<?php else : ?>
			<?php echo $this->escape($item->title); ?>
		<?php endif; ?>
		<span class="small" title="<?php echo $this->escape($item->path); ?>">
		<?php if (empty($item->note)) : ?>
			<?php echo JText::sprintf('JGLOBAL_LIST_ALIAS', $this->escape($item->alias)); ?>
		<?php else : ?>
			<?php echo JText::sprintf('JGLOBAL_LIST_ALIAS_NOTE', $this->escape($item->alias), $this->escape($item->note)); ?>
		<?php endif; ?>
		</span>
		<?php if (substr($this->state->get('filter.type'), 0, 8) == 'product/'): ?>
		<span class="txt-color-red">&nbsp;<a target="_blank" class="hasTooltip" data-placement="right"
			 title="<?php echo JText::_('COM_SELLACIOUS_PRODUCT_LINK_FRONTEND_TIP'); ?>"
			 href="<?php echo isset($siteRoute) ? $siteRoute : $site_url; ?>"><i class="fa fa-external-link-square"></i></a>&nbsp;</span>
		<?php endif; ?>
	</td>

	<td class="nowrap center">
		<?php echo $this->escape(ArrayHelper::getValue($this->types, $item->type)); ?>
	</td>

	<td class="nowrap center" style="width: 100px;">
		<?php echo $item->item_count; ?>
	</td>

	<?php if (strpos($type, 'product/') !== false):
		$counts = [
			'item_count_active'   => $item->item_count_active,
			'item_count_inactive' => $item->item_count_inactive,
			'item_count_trashed'  => $item->item_count_trashed
		];
		?>
		<td class="nowrap center" style="width: 100px;">
			<a href="javascript:void(0)" class="item_count_total"
			     title="<?php echo htmlspecialchars(JLayoutHelper::render('com_sellacious.category.item_counts', $counts)) ?>">
				<?php echo $item->item_count_total; ?>
			</a>
		</td>
	<?php endif; ?>

	<td class="nowrap center">
		<span class="btn-round"><?php
			$b = $canChange && $item->is_default != '1' && $item->state == '1';
			echo JHtml::_('jgrid.isdefault', $item->is_default == '1', $i, 'categories.', $b); ?></span>
	</td>
	<?php if ($canPerm && ($type == 'seller' || $type == 'manufacturer' || $type == 'staff' || $type == 'client')): ?>
		<td class="nowrap center">
			<a class="btn btn-default btn-xs" href="<?php
				echo JRoute::_('index.php?option=com_sellacious&view=permissions&catid=' . $item->id); ?>"><i class="fa fa-key"></i> <?php
				echo JText::_('COM_SELLACIOUS_CATEGORY_PERMISSION_LINK_TITLE') ?></a>
		</td>
	<?php endif; ?>
