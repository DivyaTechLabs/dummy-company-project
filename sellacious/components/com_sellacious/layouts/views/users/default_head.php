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

use Sellacious\TestMode\TestModeHelper;

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

$profile_type = $this->state->get('filter.profile_type');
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
	<th class="nowrap" width="5%">
		<?php echo JText::sprintf('JSTATUS'); ?>
	</th>
	<th class="nowrap" style="width: 50px;">
		<?php echo JText::_('COM_SELLACIOUS_PROFILE_HEADING_AVATAR'); ?>
	</th>

	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_HEADING_NAME', 'u.name', $listDirn, $listOrder); ?>
	</th>

	<?php if ($profile_type == 'mfr') : ?>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_HEADING_COMPANY', 'mfr.title', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>

	<?php if ($profile_type == 'seller') : ?>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_HEADING_COMPANY', 'seller.title', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>

	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_HEADING_USERNAME', 'u.username', $listDirn, $listOrder); ?>
	</th>

	<?php if ($profile_type != '') : ?>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_HEADING_EMAIL', 'u.email', $listDirn, $listOrder); ?>
	</th>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_HEADING_MOBILE', 'a.mobile', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>

	<?php if ($profile_type == 'client' || $profile_type == '') : ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_FIELD_CLIENT_CATEGORY_LABEL', 'cc.title', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if ($profile_type == 'mfr' || $profile_type == '') : ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_FIELD_MFR_CATEGORY_LABEL', 'mc.title', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if ($profile_type == 'staff' || $profile_type == '') : ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_FIELD_STAFF_CATEGORY_LABEL', 'sc.title', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if ($profile_type == 'seller' || $profile_type == '') : ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_FIELD_SELLER_CATEGORY_LABEL', 'vc.title', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if ($profile_type == 'client') : ?>
		<th class="nowrap" style="width: 100px;">
			<?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_CLIENT_ORDER_COUNT_LABEL'); ?>
		</th>
		<th class="nowrap" style="width: 100px;">
			<?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_CLIENT_ORDER_AMOUNT_LABEL'); ?>
		</th>
	<?php endif; ?>

	<?php if ($profile_type == 'mfr') : ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_FIELD_MFR_PRODUCTS_COUNT_LABEL', 'mfr_products_count', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<?php if ($profile_type == 'seller') : ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_FIELD_SELLER_PRODUCTS_COUNT_LABEL', 'seller_products_count', $listDirn, $listOrder); ?>
		</th>
		<th>
			<?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_SELLER_USERAGREEMENT_LABEL'); ?>
		</th>
	<?php endif; ?>

	<?php if ($profile_type == 'seller') : ?>
		<th class="nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_FIELD_SELLER_ORDERS_COUNT_LABEL', TestModeHelper::isActive() ? 'total_test_orders' : 'total_orders', $listDirn, $listOrder); ?>
		</th>
	<?php endif; ?>

	<th class="nowrap" style="width:5%">
		<?php echo JText::_('COM_SELLACIOUS_PROFILE_FIELD_USER_PROGRESS_LABEL'); ?>
	</th>

	<?php if (in_array($profile_type, ['mfr','seller'])) : ?>
	<th class="nowrap" style="width:5%">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PROFILE_FIELD_REGISTER_DATE_LABEL', 'u.registerDate', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>

	<th class="nowrap hidden-phone" style="width: 1%;">
		<?php echo JHtml::_('searchtools.sort', 'JGRID_HEADING_ID', 'u.id', $listDirn, $listOrder); ?>
	</th>
</tr>
