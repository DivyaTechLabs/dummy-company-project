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

/** @var  stdClass  $displayData */
$formfield = $displayData;
$helper = SellaciousHelper::getInstance();

$productId     = $formfield->product_id;
$sellerUid     = $formfield->seller_uid;
$priceType     = $formfield->price_type;
$totalVariants = $formfield->total_variants;
$variantCount  = count($formfield->variants);
$config        = JFactory::getConfig();
$limit         = $config->get('list_limit', 20);
?>
<div class="bg-color-white w100p" style="padding: 1px; border: 1px solid #eee;">
	<table id="<?php echo $formfield->id; ?>" class="table table-bordered table-striped table-hover w100p">
		<thead>
		<tr class="v-bottom">
			<th><?php echo JText::_('COM_SELLACIOUS_PRODUCT_VARIANT_HEADING_LABEL') ?></th>
			<th class="text-center"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_VARIANT_PRICE_LABEL') ?></th>
		</tr>
		</thead>
		<tbody><?php
		$layout  = 'com_sellacious.formfield.variantprices.rows';
		$options = array('client' => 2, 'debug' => 0);

		echo JLayoutHelper::render($layout, $formfield, '', $options);
		?></tbody>
		<tfoot class="hidden">
		<tr>
			<td><span class="strong"><?php echo JText::_('COM_SELLACIOUS_PRODUCT_VARIANT_NO_VARIANT_FOR_PRICING') ?></span></td>
		</tr>
		</tfoot>
	</table>
</div>
<div class="clearfix"></div>
<?php if ($totalVariants > $variantCount): ?>
	<div class="ctech-text-center text-center pagination-load-more margin-top-10" data-limit="<?php echo $limit; ?>">
		<div class="pagination-footer ctech-row">
			<div class="ctech-col-12 ctech-col-sm-12 center-xs">
				<button
					type="button"
					class="btn btn-primary btn-md show-more-variant-prices"
					data-field_name="<?php echo $formfield->name; ?>"
					data-field_id="<?php echo $formfield->id; ?>"
					data-product_id="<?php echo $productId; ?>"
					data-seller_uid="<?php echo $sellerUid; ?>"
					data-price_type="<?php echo $priceType; ?>"
					data-list_start="<?php echo $variantCount; ?>"
				>
					<i class="fa fa-arrow-down"></i>
					<span><?php echo JText::_('COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON'); ?></span>
				</button>
			</div>
		</div>
		<span class="pagination-count"><?php echo JText::sprintf('COM_SELLACIOUS_PAGINATION_SHOWING_ITEMS', $variantCount, $totalVariants);?></span>
	</div>
<?php endif; ?>
