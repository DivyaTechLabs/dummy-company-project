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
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var $this SellaciousViewListings */

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));

$config = ConfigHelper::getInstance('com_sellacious');

$multi_seller         = $config->get('multi_seller', 0);
$multi_variant        = $config->get('multi_variant', 0);
$stock_in_catalogue   = $config->get('show_stock_in_catalogue', 1);
$ratings_in_catalogue = $config->get('show_ratings_in_catalogue', 1);
$orders_in_catalogue  = $config->get('show_orders_in_catalogue', 1);
$show_button_code     = $config->get('show_btn_code_in_catalogue', 1);
$free_listing         = $config->get('free_listing');
?>
<tr role="row">
	<th style="width: 10px;">
		<label class="checkbox style-0">
			<input type="checkbox" name="checkall-toggle" value="" class="hasTooltip checkbox style-3"
				   title="<?php echo JHtml::tooltipText('JGLOBAL_CHECK_ALL') ?>" onclick="Joomla.checkAll(this);"/>
			<span></span>
		</label>
	</th>

	<th class="nowrap" style="width: 50px;">
		<?php echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_IMAGE'); ?>
	</th>
	<th class="nowrap">
		<?php echo JHtml::_('searchtools.sort', 'JGLOBAL_TITLE', 'product_title', $listDirn, $listOrder); ?>
	</th>

	<?php if ($multi_variant <> 0): ?>
	<th class="text-center nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_VARIANT_COUNT', 'variant_count', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>

	<?php if ($this->hasSplCategories): ?>
	<th class="text-center nowrap">
	</th>
	<?php endif; ?>

	<th class="text-center nowrap" style="width: 130px;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_LISTING_START', 'listing_start', $listDirn, $listOrder); ?>
	</th>
	<?php if ($multi_seller && !$free_listing): ?>
	<th class="text-center nowrap" style="width: 130px;">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_LISTING_EXPIRY', 'listing_end', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>
	<?php if ($stock_in_catalogue): ?>
	<th class="text-center nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_STOCK', 'stock', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>
	<?php if ($ratings_in_catalogue): ?>
	<th class="text-center nowrap" style="width: 90px;">
		<?php echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_RATINGS'); ?>
	</th>
	<?php endif; ?>
	<?php if ($orders_in_catalogue): ?>
	<th class="text-center nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_ORDER_COUNT', 'order_count', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>
	<th class="text-center nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_SALES_PRICE', 'product_price', $listDirn, $listOrder); ?>
	</th>
	<?php if ($multi_seller): ?>
		<th class="text-center nowrap">
			<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_SELLER_COMPANY', 'seller_company', $listDirn, $listOrder); ?>
		</th>
		<th class="text-center nowrap" style="width: 1%;">
			<?php echo JText::_('COM_SELLACIOUS_PRODUCT_FIELD_SELLING_STATE_LABEL'); ?>
		</th>
	<?php endif; ?>
	<?php if (!empty($this->languages)): ?>
	<th class="text-center nowrap">
		<?php echo JHtml::_('searchtools.sort', 'COM_SELLACIOUS_PRODUCT_HEADING_LANGUAGE', 'language', $listDirn, $listOrder); ?>
	</th>
	<?php endif; ?>
	<?php if ($show_button_code): ?>
	<th class="text-center nowrap" style="width: 40px;">
		<?php echo JText::_('COM_SELLACIOUS_PRODUCT_HEADING_COPY_CODE') ?>
	</th>
	<?php endif; ?>
	<th class="nowrap hidden-phone" style="width: 1%;">
		<?php echo JHtml::_('searchtools.sort', 'JGRID_HEADING_ID', 'product_id', $listDirn, $listOrder); ?>
	</th>
</tr>
