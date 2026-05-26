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

$listOrder	= $this->escape($this->state->get('list.ordering'));
$listDirn	= $this->escape($this->state->get('list.direction'));
?>
<tr role="row">
	<th width="1%" class="nowrap center hidden-phone">
		<?php echo JHtml::_('searchtools.sort', '', 'a.ordering', $listDirn, $listOrder, null, 'asc', 'JGRID_HEADING_ORDERING', 'icon-menu-2'); ?>
	</th>
	<th style="width: 10px;">
		<label class="checkbox style-0">
			<input type="checkbox" name="checkall-toggle" value="" class="hasTooltip checkbox style-3"
				   title="<?php echo JHtml::tooltipText('JGLOBAL_CHECK_ALL') ?>" onclick="Joomla.checkAll(this);" />
			<span></span>
		</label>
	</th>
	<th class="nowrap center" style="width:1%;">
		<?php echo JHtml::_('searchtools.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PAYMENTMETHOD_FIELD_TITLE_LABEL', 'a.title', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap center" style="width:120px;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PAYMENTMETHOD_FIELD_HANDLER_LABEL', 'a.handler', $listDirn, $listOrder); ?>
	</th>
	<?php if ($this->helper->access->check('paymentmethod.list')) : ?>
        <th class="nowrap center" style="width:120px;">
            <?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PAYMENTMETHOD_FIELD_CONTEXTS_LABEL', 'a.handler', $listDirn, $listOrder); ?>
        </th>
	<?php endif; ?>
	<th class="nowrap center" style="width:120px;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PAYMENTMETHOD_FIELD_SUCCESS_STATUS_LABEL', 'a.success_status', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap center" style="width:120px;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PAYMENTMETHOD_FIELD_PERCENT_FEE_LABEL', 'a.percent_fee', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap center" style="width:120px;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PAYMENTMETHOD_FIELD_FLAT_FEE_LABEL', 'a.flat_fee', $listDirn, $listOrder); ?>
	</th>

	<th class="nowrap hidden-phone" style="width:1%;">
		<?php echo JHtml::_('searchtools.sort',  'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
	</th>
</tr>

