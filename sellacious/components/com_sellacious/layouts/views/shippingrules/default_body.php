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

use Sellacious\Access\AccessHelper;

/** @var  SellaciousViewShippingRules  $this */

$me        = JFactory::getUser();
$canDo     = AccessHelper::getAllowed('com_sellacious');
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$ordering  = ($listOrder == 'a.ordering');
$saveOrder = ($listOrder == 'a.ordering' && strtolower($listDirn) == 'asc');

foreach ($this->items as $i => $item)
{
	$canChange = $canDo->get('shippingrule.edit.state') || ($canDo->get('shippingrule.edit.state.own') && ($item->owned_by == $me->id));
	$canDelete = $canDo->get('shippingrule.delete');
	$canEdit   = $canDo->get('shippingrule.edit') || (($item->owned_by == $me->id) && $canDo->get('shippingrule.edit.own'));
	?>
	<tr role="row">
		<td class="nowrap text-center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
					   value="<?php echo $item->id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo ($canEdit || $canChange || $canDelete) ? '' : ' disabled="disabled"' ?>/>
				<span></span>
			</label>
		</td>
		<td class="nowrap text-center">
			<span class="btn-round"><?php
				echo JHtml::_('jgrid.published', $item->state, $i, 'shippingrules.', $canChange);?></span>
		</td>
		<td>
			<?php if ($canEdit): ?>
				<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=shippingrule.edit&id=' . $item->id); ?>">
					<?php echo $this->escape($item->title); ?></a>
			<?php else: ?>
				<?php echo $this->escape($item->title); ?>
			<?php endif; ?>
		</td>
		<td class="text-center hidden-phone">
			<span><?php echo (int)$item->id; ?></span>
		</td>
	</tr>
	<?php
}
