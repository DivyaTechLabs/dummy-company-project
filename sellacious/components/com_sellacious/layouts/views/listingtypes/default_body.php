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

/** @var  SellaciousViewListingtypes $this */
JHtml::_('behavior.framework');
JHtml::_('jquery.framework');

$i    = $this->current_item;
$item = $this->items[$i];
$user = JFactory::getUser();

$canCreate = $this->helper->access->check('listingtype.create');
$canEdit   = $this->helper->access->check('listingtype.edit', $item->id) ||
             ($item->created_by == $user->id && $this->helper->access->check('listingtype.edit.own'));
$canChange = $this->helper->access->check('listingtype.edit.state', $item->id) ||
              ($item->created_by == $user->id && $this->helper->access->check('listingtype.edit.state.own'));
?>
<td class="nowrap center">
	<span class="btn-round"><?php echo JHtml::_('jgrid.published', $item->state, $i, 'listingtypes.', $canChange); ?></span>
</td>
<td class="nowrap left">
	<?php echo str_repeat('<span class="gi">|&mdash;</span>', $item->level - 1) ?>
	<?php if ($canEdit) : ?>
		<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=listingtype.edit&id=' . $item->id); ?>">
			<?php echo $this->escape($item->title); ?></a>
	<?php else : ?>
		<?php echo $this->escape($item->title); ?>
	<?php endif; ?>
	<span class="small hasTooltip tooltip-left" title="<?php echo $this->escape($item->path); ?>" data-placement="right">
		<?php echo JText::sprintf('JGLOBAL_LIST_ALIAS', $this->escape($item->alias)); ?>
	</span>
</td>
