<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die('Restricted access');

$listOrder  = $this->escape($this->state->get('list.ordering'));
$listDirn   = $this->escape($this->state->get('list.direction'));
$filterType = $this->state->get('filter.type', 'all_valid');
?>
<tr role="row" style="height: 30px">
	<th class="center">
		<?php echo JText::_('COM_DISTYMAN_SEO_URLS_LIVE_URL'); ?>
	</th>
    <th class="nowrap center" style="width: 60px">
		<?php echo JHtml::_('searchtools.sort', 'COM_DISTYMAN_SEO_URLS_EXPIRED_AT', 'expired_at', $listDirn, $listOrder); ?>
	</th>
    <th class="nowrap center" style="width: 10px">
		<?php echo JHtml::_('searchtools.sort', 'JGLOBAL_FIELD_ID_LABEL', 'id', $listDirn, $listOrder); ?>
	</th>
</tr>
