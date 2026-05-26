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

use Sellacious\Access\AccessHelper;

$listOrder   = $this->escape($this->state->get('list.ordering'));
$listDirn    = $this->escape($this->state->get('list.direction'));
$me          = JFactory::getUser();
$canDo       = AccessHelper::getAllowed('com_sellacious');
$canViewList = $canDo->get('shoprule.list');
?>
	<th class="nowrap center" role="columnheader" width="5%">
		<?php echo JHtml::_('searchtools.sort',  'JSTATUS', 'a.state', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap" role="columnheader">
		<?php echo JHtml::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_SHOPRULE_AMOUNT', 'a.amount', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_SHOPRULE_END_DATE', 'a.publish_down', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap" role="columnheader" style="width: 20%;">
		<?php echo JHtml::_('searchtools.sort',  'COM_SELLACIOUS_SHOPRULE_TYPE', 'a.type', $listDirn, $listOrder); ?>
	</th>
	<?php if ($canViewList) : ?>
		<th class="nowrap" role="columnheader">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_SHOPRULE_SELLER_SCOPE_LABEL', 'seller_name', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>
	<th class="nowrap" role="columnheader">
		<?php echo JHtml::_('searchtools.sort',  'COM_SELLACIOUS_SHOPRULE_CALCULATION_METHOD', 'a.sum_method', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap" role="columnheader" style="width: 20%;">
		<?php echo JHtml::_('searchtools.sort',  'COM_SELLACIOUS_SHOPRULE_METHOD_NAME', 'a.method_name', $listDirn, $listOrder); ?>
	</th>
