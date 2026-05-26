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

use Sellacious\ListView\FieldParamsListTable;
use Sellacious\ListView\ListTableFactory;

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$context   = $this->escape($this->state->get('filter.context'));
?>
	<th class="nowrap center" role="columnheader" style="width:1%;">
		<?php echo JHtml::_('searchtools.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap center" role="columnheader">
		<?php echo JHtml::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?>
	</th>
	<?php if ($context == 'product'): ?>
		<th class="nowrap text-center">
			<?php echo JText::_('COM_SELLACIOUS_FIELD_HEADING_FIELD_CONNECTED_CATEGORIES'); ?>
		</th>
	<?php endif; ?>
	<th class="nowrap center" role="columnheader">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_FIELD_FIELD_CONTEXT_LABEL', 'a.context', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap center" role="columnheader" style="width: 20%;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_FIELD_HEADING_FIELD_TYPE', 'a.type', $listDirn, $listOrder); ?>
	</th>
	<?php if ($context == 'shippingmethod'): ?>
	<th class="nowrap text-center">
		<?php echo JText::_('COM_SELLACIOUS_FIELD_HEADING_FIELD_FILLED_BY'); ?>
	</th>
	<?php endif; ?>
	<th class="nowrap text-center">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_FIELD_HEADING_FIELD_GLOBAL', 'a.global', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap text-center">
		<?php echo JText::_('COM_SELLACIOUS_FIELD_HEADING_FIELD_REQUIRED'); ?>
	</th>
	<?php if ($context == 'product'): ?>
	<th class="nowrap text-center">
		<?php echo JText::_('COM_SELLACIOUS_FIELD_HEADING_FIELD_FILTERABLE'); ?>
	</th>
	<th class="nowrap text-center">
		<?php echo JText::_('COM_SELLACIOUS_FIELD_HEADING_FIELD_SORTABLE'); ?>
	</th>
	<th class="nowrap text-center">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_FIELD_HEADING_FIELD_UNIQUE_WITHIN_CONTEXT', 'a.unique_within_context', $listDirn, $listOrder); ?>
	</th>
	<?php
		/** @var FieldParamsListTable $paramElements */
		$paramElements = ListTableFactory::getInstance('field_params');

		echo $paramElements->renderHeaders();
	?>
	<?php endif; ?>
