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

use Sellacious\Access\AccessHelper;

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$saveOrder = $listOrder === 'a.ordering' && strtolower($listDirn) === 'asc';
$uid       = (int) $this->state->get('manufacturer.alias_uid');

$canDo = AccessHelper::getAllowed('com_sellacious');
?>
<tr role="row">
	<th class="nowrap text-center" style="width: 40px; padding: 6px">
		<?php echo JText::_('COM_SELLACIOUS_MANUFACTURER_LOGO'); ?>
	</th>
	<th class="nowrap text-center" style="width: 40%;">
		<?php echo JHtml::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-center">
		<?php
		echo JText::_('COM_SELLACIOUS_MANUFACTURER_NAMES');

		if ($canDo->get('manufacturer.alias')):
			echo ' – ';
			echo $this->state->get('manufacturer.alias_user', JText::_('COM_SELLACIOUS_MANUFACTURERS_ALIAS_GLOBAL'));
		endif;
		?>
	</th>
	<?php if ($uid): ?>
		<th class="text-center">
			<?php echo JText::_('COM_SELLACIOUS_MANUFACTURERS_SELLER_IS_SELLING') ?>
		</th>
		<th class="text-center">
			<?php echo JText::_('COM_SELLACIOUS_MANUFACTURERS_SELLER_IS_AUTHORISED') ?>
		</th>
	<?php endif; ?>
	<th class="nowrap hidden-phone" style="width: 1%; padding: 6px">
		<?php echo JHtml::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
	</th>
</tr>
