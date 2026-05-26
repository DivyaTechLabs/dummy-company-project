<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Ruchit Parikh <hello@codeacious.tech>
 */
// no direct access
use Sellacious\Config\ConfigHelper;

defined('_JEXEC') or die;

/** @var  SellaciousViewProducts $this */

$config               = ConfigHelper::getInstance('com_sellacious');
$isMultiVariant       = $config->get('multi_variant', 0);
$tooltipLangKey       = $isMultiVariant? 'COM_SELLACIOUS_PRODUCT_SUMMARY_VARIANTS_TOOLTIP' : 'COM_SELLACIOUS_PRODUCT_SUMMARY_PRODUCT_TOOLTIP';
$trashIncludedLangKey = $isMultiVariant? 'COM_SELLACIOUS_PRODUCT_SUMMARY_TOTAL_VARIANTS_TOOLTIP' : 'COM_SELLACIOUS_PRODUCT_SUMMARY_TOTAL_PRODUCT_TOOLTIP';
?>
<script type="text/javascript">
  Joomla.submitTask = function (filter) {
    let form = this.form || document.getElementById('adminForm');
    let node = document.createElement('input');
    node.type = 'hidden';
    node.name = 'filter[visibility]';
    node.value = filter;

    form.appendChild(node)

    node = document.createElement('input');
    node.type = 'hidden';
    node.name = 'filter[manufacturer]';
    node.value = '';

    if (filter === 'no_mfr') {
      node.value = 0;
    }

    form.appendChild(node)

    node = document.createElement('input');
    node.type = 'hidden';
    node.name = 'filter[state]';
    node.value = '';

    if (filter === '' || filter === 'hidden') {
      node.value = '*';
    }

    form.appendChild(node)

    form.submit();
  };
</script>
<hr class="thin-line">
<ul id="sparks" class="pull-right products-summary">
	<li class="sparks-info span-0">
		<a href="javascript:void(0)" class="hasTooltip" onclick="Joomla.submitTask('');" title="<?php echo JText::sprintf($trashIncludedLangKey, $this->get('total_products'), $this->get('trashed'), $this->get('total_variants'), $this->get('trashed_variants')); ?>">
			<h5>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_SUMMARY_TOTAL_PRODUCTS'); ?>
				<span class="txt-color-greenDark">
					<i class="fa fa-book"></i>&nbsp;<?php echo $this->get('total_products') . ($isMultiVariant ? ' / ' . $this->get('total_variants') : ''); ?>
				</span>
			</h5>
		</a>
	</li>
	<li class="sparks-info span-0">
		<a href="javascript:void(0)" onclick="Joomla.submitTask('no_mfr');" class="hasTooltip" title="<?php echo JText::sprintf('COM_SELLACIOUS_PRODUCT_SUMMARY_PRODUCT_TOOLTIP', $this->get('without_mfr')); ?>">
			<h5>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_SUMMARY_TOTAL_NO_MFR_PRODUCTS'); ?>
				<span class="txt-color-red">
					<i class="fa fa-link"></i>&nbsp;<?php echo $this->get('without_mfr'); ?>
				</span>
			</h5>
		</a>
	</li>
	<?php if (count($config->getArray('product_unique_fields')) > 0): ?>
	<li class="sparks-info span-0">
		<a href="javascript:void(0)" onclick="Joomla.submitTask('hidden_duplicates');" class="hasTooltip" title="<?php echo JText::sprintf('COM_SELLACIOUS_PRODUCT_SUMMARY_PRODUCT_TOOLTIP', $this->get('duplicates')); ?>">
			<h5>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_SUMMARY_TOTAL_DUPLICATE_PRODUCTS'); ?>
				<span class="txt-color-yellow">
					<i class="fa fa-copy"></i>&nbsp;<?php echo $this->get('duplicates'); ?>
				</span>
			</h5>
		</a>
	</li>
	<?php endif; ?>
	<li class="sparks-info span-0">
		<a href="javascript:void(0)" onclick="Joomla.submitTask('hidden_out_of_stock');" class="hasTooltip" title="<?php echo JText::sprintf($tooltipLangKey, $this->get('out_of_stock'), $this->get('out_of_stock_variants')); ?>">
			<h5>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_SUMMARY_TOTAL_OUT_OF_STOCK_PRODUCTS'); ?>
				<span class="txt-color-red">
					<i class="fa fa-close"></i>&nbsp;<?php echo $this->get('out_of_stock') . ($isMultiVariant ? ' / ' . $this->get('out_of_stock_variants') : ''); ?>
				</span>
			</h5>
		</a>
	</li>
	<li class="sparks-info span-0">
		<a href="javascript:void(0)" onclick="Joomla.submitTask('hidden_insufficient_stock');" class="hasTooltip" title="<?php echo JText::sprintf($tooltipLangKey, $this->get('insufficient_stock'), $this->get('insufficient_stock_variants')); ?>">
			<h5>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_SUMMARY_TOTAL_INSUFFICIENT_STOCK_PRODUCTS'); ?>
				<span class="txt-color-yellow">
					<i class="fa fa-warning"></i>&nbsp;<?php echo $this->get('insufficient_stock') . ($isMultiVariant ? ' / ' . $this->get('insufficient_stock_variants') : ''); ?>
				</span>
			</h5>
		</a>
	</li>
	<li class="sparks-info span-0">
		<a href="javascript:void(0)" onclick="Joomla.submitTask('hidden_not_listed');" class="hasTooltip" title="<?php echo JText::sprintf($tooltipLangKey, $this->get('non_listed'), $this->get('non_listed_variants')); ?>">
			<h5>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_TOTAL_NON_LISTED_PRODUCTS'); ?>
				<span class="txt-color-red">
					<i class="fa fa-list"></i>&nbsp;<?php echo $this->get('non_listed') . ($isMultiVariant ? ' / ' . $this->get('non_listed_variants') : ''); ?>
				</span>
			</h5>
		</a>
	</li>
	<li class="sparks-info span-0">
		<a href="javascript:void(0)" onclick="Joomla.submitTask('visible');" class="hasTooltip" title="<?php echo JText::sprintf($tooltipLangKey, $this->get('accessible'), $this->get('accessible_variants')); ?>">
			<h5>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_SUMMARY_TOTAL_ACCESSIBLE_PRODUCTS'); ?>
				<span class="txt-color-greenDark">
					<i class="fa fa-eye"></i>&nbsp;<?php echo $this->get('accessible') . ($isMultiVariant ? ' / ' . $this->get('accessible_variants') : ''); ?>
				</span>
			</h5>
		</a>
	</li>
	<li class="sparks-info span-0">
		<a href="javascript:void(0)" style="display: block" onclick="Joomla.submitTask('hidden');" class="hasTooltip" data-placement="left" title="<?php echo JText::sprintf($trashIncludedLangKey, $this->get('not_accessible'), $this->get('trashed'), $this->get('not_accessible_variants'), $this->get('trashed_variants')); ?>">
			<h5>
				<?php echo JText::_('COM_SELLACIOUS_PRODUCT_SUMMARY_TOTAL_NON_ACCESSIBLE_PRODUCTS'); ?>
				<span class="txt-color-red">
					<i class="fa fa-eye-slash"></i>&nbsp;<?php echo $this->get('not_accessible') . ($isMultiVariant ? ' / ' . $this->get('not_accessible_variants') : ''); ?>
				</span>
			</h5>
		</a>
	</li>
</ul>

<div class="clearfix"></div>
<hr class="thin-line">
