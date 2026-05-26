<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/** @var  stdClass  $displayData */

use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;

$helper    = SellaciousHelper::getInstance();
$data      = new Registry($displayData);
$variants  = $data->get('variants', array());
$productId = $data->get('product_id', 0);
$sellerUid = $data->get('seller_uid', 0);
$language  = $data->get('language');

$totalVariants = $data->get('total_variants', 0);
$variantCount  = count($variants);
$config        = JFactory::getConfig();
$limit         = $config->get('list_limit', 20);

JHtml::_('jquery.framework');
JHtml::_('script', 'com_sellacious/plugin/serialize-object/jquery.serialize-object.min.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/plugin/jquery.iframe-drawer.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/field.variants.js', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON');
JText::script('COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON_LOADING');
?>
<script>
	jQuery(function ($) {
		$(document).ready(function () {
			window.document.tabVariant = new SellaciousFieldProduct.Variant;
			window.document.tabVariant.init('#tab-variants', '<?php echo JSession::getFormToken() ?>', '<?php echo JUri::root(true) ?>');
		});
	});
</script>
<div class="pull-right margin-bottom-10 margin-top-10">
	<?php
	if ($helper->access->check('variant.create'))
	{
		$edit = 'index.php?option=com_sellacious&view=variant&id=0&product_id=' . $productId . '&seller_uid=' . $sellerUid;
		?><button type="button" class="btn btn-xs btn-success edit-variant" id="add-variant"
		          data-drawer-url="<?php echo htmlspecialchars($edit) ?>"><i class="fa fa-plus-circle"></i> <?php echo JText::_('COM_SELLACIOUS_ADD_VARIANT'); ?></button><?php
	}
	?>
</div>

<div class="variant-drawer-backdrop"></div>
<table class="table table-bordered table-striped table-hover" id="variants-list" style="clear: none;">
	<tbody>
	<?php echo JLayoutHelper::render('com_sellacious.product.variant.rows', $displayData); ?>
	</tbody>
</table>
<div class="clearfix"></div>
<?php if ($totalVariants > $variantCount): ?>
	<div class="ctech-text-center text-center pagination-load-more margin-top-10" data-limit="<?php echo $limit; ?>">
		<div class="pagination-footer ctech-row">
			<div class="ctech-col-12 ctech-col-sm-12 center-xs">
				<button
					type="button"
					class="btn btn-primary btn-md show-more-variants"
					data-product_id="<?php echo $productId; ?>"
					data-seller_uid="<?php echo $sellerUid; ?>"
					data-list_start="<?php echo $variantCount; ?>"
					data-language="<?php echo $language; ?>"
				>
					<i class="fa fa-arrow-down"></i>
					<span><?php echo JText::_('COM_SELLACIOUS_PAGINATION_SHOW_MORE_BUTTON'); ?></span>
				</button>
			</div>
		</div>
		<span class="pagination-count"><?php echo JText::sprintf('COM_SELLACIOUS_PAGINATION_SHOWING_ITEMS', $variantCount, $totalVariants);?></span>
	</div>
<?php endif; ?>
