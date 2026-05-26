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
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/** @var  SellaciousViewAddressPresets  $this */
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$ordering  = ($listOrder == 'a.ordering');
$saveOrder = ($listOrder == 'a.ordering' && strtolower($listDirn) == 'asc');
$me        = JFactory::getUser();
$nullDate  = JFactory::getDbo()->getNullDate();
$canDo     = AccessHelper::getAllowed('com_sellacious');

foreach ($this->items as $i => $item)
{
	$canChange = $canDo->get('addresspreset.edit.state') || ($canDo->get('addresspreset.edit.state.own') && $item->created_by == $me->id);
	$canDelete = $canDo->get('addresspreset.delete') || ($canDo->get('addresspreset.delete.own') && $item->created_by == $me->id);
	$canEdit   = $canDo->get('addresspreset.edit') || ($canDo->get('addresspreset.edit.own') && $item->created_by == $me->id);
	?>
	<tr role="row">
		<td class="nowrap center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
					value="<?php echo $item->id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo ($canEdit || $canChange || $canDelete) ? '' : ' disabled="disabled"' ?> />
				<span></span>
			</label>
		</td>
		<td class="nowrap center">
			<span class="btn-round"><?php
				echo JHtml::_('jgrid.published', $item->state, $i, 'addresspresets.', $canChange); ?></span>
		</td>
		<td class="left">
			<?php if ($canEdit) : ?>
				<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=addresspreset.edit&id=' . $item->id); ?>">
					<?php echo $this->escape($item->title); ?></a>
			<?php else : ?>
				<?php echo $this->escape($item->title); ?>
			<?php endif; ?>
		</td>
		<td class="hidden-phone">
			<span class="countries"><?php echo $item->countries; ?></span>
		</td>
		<td class="nowrap">
			<?php
			$date = $item->modified != $nullDate ? $item->modified : $item->created;
			$time = JHtml::_('date', $date, 'h:i A'); ?>
			<span class="hasTooltip" title="<?php echo $time ?>"><?php
				echo JHtml::_('date', $date, 'M d, Y'); ?></span>
		</td>
		<td class="center hidden-phone">
			<span><?php echo (int) $item->id; ?></span>
		</td>
	</tr>
	<?php
}
