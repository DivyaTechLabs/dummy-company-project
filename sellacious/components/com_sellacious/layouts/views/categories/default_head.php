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

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$canPerm   = AccessHelper::allow('permissions.edit');

$type = $this->state->get('filter.type');
?>
	<th class="nowrap center" style="width:1%;">
		<?php echo JHtml::_('searchtools.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap category-title">
		<?php echo JHtml::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap" style="width: 20%;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_CATEGORY_TYPE', 'a.type', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap" style="width: 5%;">
		<?php if (strpos($type, 'product/') !== false):
			echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_CATEGORY_PRODUCT_COUNT_ACTIVE', 'a.itemcount_order_asc', $listDirn, $listOrder);
		else:
			echo JText::_('COM_SELLACIOUS_CATEGORY_ITEM_COUNT');
		endif; ?>
	</th>
	<?php if (strpos($type, 'product/') !== false): ?>
	<th class="nowrap" style="width: 5%;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_CATEGORY_PRODUCT_COUNT_TOTAL', 'a.item_count_total', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>
	<th class="nowrap" style="width: 5%;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_CATEGORY_DEFAULT', 'a.is_default', $listDirn, $listOrder); ?>
	</th>
	<?php if ($canPerm && ($type == 'seller' || $type == 'manufacturer' || $type == 'staff' || $type == 'client')): ?>
	<th class="nowrap" style="width: 5%;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_CATEGORY_HEADING_PERMISSION', 'a.is_default', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>
