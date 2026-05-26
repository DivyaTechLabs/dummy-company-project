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
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

$user   = JFactory::getUser();
$cIndex = $this->current_item;
$item   = $this->items[$cIndex];

$app      = JFactory::getApplication();
$menuType = $app->getUserState('com_menus.items.menutype', '');

/** @var  \SellaciousViewList  $this */
$orderKey   = array_search($item->id, $this->ordering[$item->parent_id]);

$access     = AccessHelper::getAllowed('com_menus');
$canCreate  = $access->get('core.create');
$canEdit    = $access->get('core.edit');
$canChange  = $access->get('core.edit.state');
?>
<td class="center">
	<span class="btn-round">
	<?php
	// Show protected items as published always. We don't allow state change for them. Show/Hide is the module's job.
	$published = $item->protected ? 3 : $item->published;
	echo JHtml::_('MenusHtml.Menus.state', $published, $cIndex, $canChange && !$item->protected); ?></span>
</td>
<td>
	<?php $prefix = JLayoutHelper::render('joomla.html.treeprefix', array('level' => $item->level)); ?>
	<?php echo $prefix; ?>

	<?php if ($canEdit && !$item->protected) : ?>
		<a class="hasTooltip" href="<?php echo JRoute::_('index.php?option=com_menus&task=item.edit&id=' . (int) $item->id); ?>"
		   title="<?php echo JText::_('JACTION_EDIT'); ?>"><?php echo $this->escape(JText::_($item->title)); ?></a>
	<?php else : ?>
		<?php echo $this->escape(JText::_($item->title)); ?>
	<?php endif; ?>

	<span class="small">
		<?php if ($item->type != 'url') : ?>
			<?php if (empty($item->note)) : ?>
				<?php echo JText::sprintf('JGLOBAL_LIST_ALIAS', $this->escape($item->alias)); ?>
			<?php else : ?>
				<?php echo JText::sprintf('JGLOBAL_LIST_ALIAS_NOTE', $this->escape($item->alias), $this->escape($item->note)); ?>
			<?php endif; ?>
		<?php elseif ($item->type == 'url' && $item->note) : ?>
			<?php echo JText::sprintf('JGLOBAL_LIST_NOTE', $this->escape($item->note)); ?>
		<?php endif; ?>
	</span>

	<?php echo JHtml::_('MenusHtml.Menus.visibility', $item->params); ?>

	<div class="label label-info" title="<?php echo $this->escape($item->path); ?>" style="margin-left: 10px;">
		<span class="small" title="<?php
				echo isset($item->item_type_desc) ? htmlspecialchars($this->escape($item->item_type_desc), ENT_COMPAT, 'UTF-8') : ''; ?>">
			<?php echo $this->escape(str_replace('&amp;', '&', $item->item_type)); ?></span>
	</div>
</td>
<td class="small hidden-phone">
	<?php echo $this->escape($item->menutype_title ?: ucwords($item->menutype)); ?>
</td>

