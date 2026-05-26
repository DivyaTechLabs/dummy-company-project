<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

$listOrder  = $this->escape($this->state->get('list.ordering'));
$listDirn   = $this->escape($this->state->get('list.direction'));
$filterType = $this->state->get('filter.type', 'all_valid');
?>
<tr role="row" style="height: 30px">
	<th class="nowrap center">
		<?php echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_EXTENSION_NAME_LABEL'); ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_TABLE_NAME_LABEL'); ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_PROBLEM_LABEL'); ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_FIELD_NAME_LABEL') ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_ATTRIBUTE_NAME_LABEL') ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_EXPECTED_VALUE_LABEL') ?>
	</th>
	<th class="nowrap center">
		<?php echo JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_ACTUAL_VALUE_LABEL') ?>
	</th>
</tr>
