<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */
// no direct access
defined('_JEXEC') or die;

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<tr role="row">
	<th class="nowrap center">
		<?php echo JText::_('COM_SELLACIOUS_INVENTORYLOG_HEADING_CHANGED_PRODUCTS'); ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_SELLACIOUS_INVENTORYLOG_HEADING_TOTAL_PRODUCTS'); ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_SELLACIOUS_INVENTORYLOG_HEADING_CHANGED_VARIANTS'); ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_SELLACIOUS_INVENTORYLOG_HEADING_TOTAL_VARIANTS'); ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_SELLACIOUS_INVENTORYLOG_HEADING_CHANGED_LISTINGS'); ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_SELLACIOUS_INVENTORYLOG_HEADING_TOTAL_LISTINGS'); ?>
	</th>
	<th class="nowrap center" style="width:120px;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_INVENTORYLOG_HEADING_CREATED', 'a.created', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap hidden-phone" style="width: 1%;">
		<?php echo JHtml::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
	</th>
</tr>
