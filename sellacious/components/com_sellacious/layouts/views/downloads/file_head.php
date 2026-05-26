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

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

if (count($this->items)):
	?>
	<tr>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_DOWNLOADS_HEADING_FILE_NAME_LABEL', 'file_name', $listDirn, $listOrder); ?>
		</th>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_DOWNLOADS_HEADING_SELLER_LABEL', 'seller_company', $listDirn, $listOrder); ?>
		</th>
		<th class="nowrap center">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_DOWNLOADS_HEADING_ITEM_UID_LABEL', 'item_uid', $listDirn, $listOrder); ?>
		</th>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_DOWNLOADS_HEADING_PRODUCT_TITLE_LABEL', 'product_title', $listDirn, $listOrder); ?>
		</th>
		<th class="nowrap center" style="width: 140px;">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_DOWNLOADS_HEADING_DL_COUNT_LABEL', 'dl_count', $listDirn, $listOrder); ?>
		</th>
		<th class="nowrap center">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_DOWNLOADS_HEADING_FILE_ID_LABEL', 'file_id', $listDirn, $listOrder); ?>
		</th>
	</tr>
	<?php
endif;
