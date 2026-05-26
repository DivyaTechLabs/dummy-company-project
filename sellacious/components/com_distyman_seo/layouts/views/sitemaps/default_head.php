<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access to this file
defined('_JEXEC') or die('Restricted access');

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

$filterType = $this->state->get('filter.type', 'all_valid');

?>
<tr role="row" style="height: 30px">
	<th class="nowrap center">
		<?php echo JHtml::_('searchtools.sort', 'COM_DISTYMAN_SEO_SITEMAPS_NAME', 'filename', $listDirn, $listOrder, null, 'asc', 'COM_DISTYMAN_SEO_SITEMAPS_NAME_TIP'); ?>
	</th>
	<th class="nowrap center">
		<span class="hasTooltip" title="<?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_TYPE_TIP'); ?>"><?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_TYPE'); ?></span>
	</th>
	<th class="nowrap center">
		<span class="hasTooltip" title="<?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_FREQUENCY_TIP'); ?>"><?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_FREQUENCY'); ?></span>
	</th>
	<th class="nowrap center">
		<span class="hasTooltip" title="<?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_PRIORITY_TIP'); ?>"><?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_PRIORITY'); ?></span>
	</th>
	<th class="nowrap center" style="width: 70px">
		<?php echo JHtml::_('searchtools.sort', 'COM_DISTYMAN_SEO_SITEMAPS_URLS', 'urls_count', $listDirn, $listOrder, null, 'asc', 'COM_DISTYMAN_SEO_SITEMAPS_URLS_TIP'); ?>
	</th>
	<th class="nowrap center" style="width: 60px">
		<span class="hasTooltip" title="<?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_SUBMISSION_STATUS_TIP'); ?>"><?php echo JText::sprintf('COM_DISTYMAN_SEO_SITEMAPS_SUBMISSION_STATUS'); ?></span>
	</th>
	<th class="nowrap center">
		<span class="hasTooltip" title="<?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_SUBMISSION_DATE_TIP'); ?>"><?php echo JText::sprintf('COM_DISTYMAN_SEO_SITEMAPS_SUBMISSION_DATE'); ?></span>
	</th>
	<th class="nowrap center" style="width: 60px">
		<span class="hasTooltip" title="<?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_VALIDATION_STATUS_TIP'); ?>"><?php echo JText::_('COM_DISTYMAN_SEO_SITEMAPS_VALIDATION_STATUS'); ?>
	</th>
	<th class="nowrap center" style="width: 60px">
		<?php echo JHtml::_('searchtools.sort', 'COM_DISTYMAN_SEO_SITEMAPS_FILE_SIZE', 'filesize', $listDirn, $listOrder, null, 'asc', 'COM_DISTYMAN_SEO_SITEMAPS_FILE_SIZE_TIP'); ?>
	</th>
	<th class="nowrap center">
		<?php echo JHtml::_('searchtools.sort', 'COM_DISTYMAN_SEO_SITEMAPS_LAST_MODIFIED', 'modified_at', $listDirn, $listOrder, null, 'asc', 'COM_DISTYMAN_SEO_SITEMAPS_LAST_MODIFIED_TIP'); ?>
	</th>
	<th class="nowrap center" style="width: 60px">
		<span class="hasTooltip" title="<?php echo JText::_('COM_DISTYMAN_SEO_URLS_DOWNLOAD_TIP'); ?>"><?php echo JText::_('COM_DISTYMAN_SEO_URLS_DOWNLOAD'); ?></span>
	</th>
</tr>
