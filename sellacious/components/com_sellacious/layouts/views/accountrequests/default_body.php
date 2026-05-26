<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;

/** @var  SellaciousViewAccountRequests  $this */
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$ordering  = ($listOrder == 'a.ordering');
$saveOrder = ($listOrder == 'a.ordering' && strtolower($listDirn) == 'asc');
$me        = JFactory::getUser();
$nullDate  = JFactory::getDbo()->getNullDate();
$canDo     = AccessHelper::getAllowed('com_sellacious');

foreach ($this->items as $i => $item)
{
	$canView = $canDo->get('fbp.accountrequest.view');
	?>
	<tr role="row">
		<td class="nowrap center hidden-phone">
			<label>
				<input type="checkbox" name="cid[]" id="cb<?php echo $i ?>" class="checkbox style-0"
				       value="<?php echo $item->id ?>" onclick="Joomla.isChecked(this.checked);"
					<?php echo ($canView) ? '' : ' disabled="disabled"' ?> />
				<span></span>
			</label>
		</td>
		<td class="nowrap">
			<?php echo $item->company_name; ?>
		</td>
		<td class="left">
			<?php if ($canView) : ?>
				<a href="<?php echo JRoute::_('index.php?option=com_sellacious&task=accountrequest.edit&id=' . $item->id); ?>">
					<?php echo $this->escape($item->name); ?></a>
			<?php else : ?>
				<?php echo $this->escape($item->name); ?>
			<?php endif; ?>
		</td>
		<td class="nowrap">
			<?php echo $item->email; ?>
		</td>
		<td class="nowrap">
			<?php echo $item->phone; ?>
		</td>
		<td class="nowrap">
			<?php echo JLayoutHelper::render('com_sellacious.list.account_request.status', ['status' => $item->status]); ?>
		</td>
		<td class="nowrap">
			<?php echo $item->account_number ?: '-'; ?>
		</td>
		<td class="nowrap">
			<?php
			$time = JHtml::_('date', $item->submission_date, 'h:i A'); ?>
			<span class="hasTooltip" title="<?php echo $time ?>"><?php
				echo JHtml::_('date', $item->submission_date, 'M d, Y'); ?></span>
		</td>
		<td class="nowrap">
			<?php
			if ($item->approved_date != $nullDate):
				$time = JHtml::_('date', $item->approved_date, 'h:i A'); ?>
				<span class="hasTooltip" title="<?php echo $time ?>"><?php
					echo JHtml::_('date', $item->approved_date, 'M d, Y'); ?></span><?php
			else:
				echo '-';
			endif;
			?>
		</td>
		<td class="nowrap">
			<?php
			if ($item->rejected_date != $nullDate):
				$time = JHtml::_('date', $item->rejected_date, 'h:i A'); ?>
				<span class="hasTooltip" title="<?php echo $time ?>"><?php
					echo JHtml::_('date', $item->rejected_date, 'M d, Y'); ?></span><?php
			else:
				echo '-';
			endif;
			?>
		</td>
		<td class="center hidden-phone">
			<span><?php echo (int) $item->id; ?></span>
		</td>
	</tr><?php
}
