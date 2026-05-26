<?php
/**
 * @version     2.6.2
 * @package     Ssellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<tr role="row">
	<th>
		<?php echo JHtml::_('searchtools.sort', 'COM_DISTYMAN_SEO_UNKNOWN_URL_LINK', 'a.url', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap center" style="width: 120px">
		<?php echo JHtml::_('searchtools.sort', 'COM_DISTYMAN_SEO_UNKNOWN_URL_ACCESS_COUNT', 'a.access_count', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap center" style="width: 180px">
		<?php echo JHtml::_('searchtools.sort', 'COM_DISTYMAN_SEO_UNKNOWN_URL_LAST_ACCESS_DATE', 'a.last_updated_at', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap center" style="width: 20px">
		<?php echo JHtml::_('searchtools.sort', 'COM_DISTYMAN_SEO_UNKNOWN_URL_ID', 'a.id', $listDirn, $listOrder); ?>
	</th>
</tr>
