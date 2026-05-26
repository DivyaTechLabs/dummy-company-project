<?php
/**
 * @version     2.6.2
 * @package     Sellacious Products Module
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');

use Sellacious\Marketplace\CrossReference\RelatedGroup;

JHtml::_('stylesheet', 'mod_sellacious_products/style.css', array('relative' => true));

$helper  = SellaciousHelper::getInstance();
$groupId = $params->get('group_id');
?>
<div class="mod-product-<?php echo $params->get('class_sfx'); ?>">

	<?php if ($params->get('section_title')): ?>
		<h3 class="mod-products-heading"><?php echo $params->get('section_title'); ?></h3>
	<?php endif; ?>

	<?php if($params->get('section_desc')): ?>
		<p class="mod-products-subheading"><?php echo $params->get('section_desc'); ?></p>
	<?php endif; ?>

	<?php if ($groupId > 0):
		$relatedGroup = RelatedGroup::getInstance($groupId);
		$relatedType  = $params->get('related_type', 'related_to');

		if ($params->get('show_group_title', true) && $relatedGroup->title): ?>
			<h3 class="mod-products-group-title"><?php echo $relatedGroup->title; ?></h3>
		<?php endif;

		if ($params->get('show_group_description', false) && $relatedGroup->description): ?>
			<div class="mod-products-group-description"><?php echo $relatedGroup->description; ?></div>
		<?php endif;

		if ($relatedType == 'related_to' && $params->get('show_related_to_label', true) && $relatedGroup->label_for_related): ?>
			<h4 class="mod-products-group-label"><?php echo $relatedGroup->label_for_related; ?></h4>
		<?php endif;

		if ($relatedType == 'as_related' && $params->get('show_related_from_label', true) && $relatedGroup->label_as_related): ?>
			<h4 class="mod-products-group-label"><?php echo $relatedGroup->label_as_related; ?></h4>
		<?php endif; ?>
	<?php endif; ?>

	<?php
	$args = array(
			'items'       => $products,
			'params'      => $params,
			'context'     => array('module', 'products', 'grid'),
			'id'          => $module->id,
			'layout'      => $params->get('layout', 'grid'),
			'blockLayout' => $params->get('product_block_layout', 'elegant')
	);

	echo JLayoutHelper::render('sellacious.product.grid', $args);

	if ($params->get('viewallproductbtn')):
		$document   = JFactory::getDocument();
		$category   = $params->get('categories');
		$productsBy = $params->get('products_by');
		$seller     = $params->get('sellers');
		$seller     = explode(',', $seller);

		if ($productsBy === 'sid' && count($seller) === 1 && !empty($seller[0]))
		{
			$viewAllUrl = JRoute::_('index.php?option=com_sellacious&view=store&layout=store&id=' . $seller[0]);
		}
		else
		{
			$category = is_string($category) ? array_filter(explode(',', $category)) : (array)$category;
			$catId    = 1;

			if (!empty($category) && count($category) === 1)
			{
				$catId = $category[0];
			}

			$viewAllUrl = JRoute::_('index.php?option=com_sellacious&view=products&category_id=' . $catId, false);
		}
		?>
		<div class="mod-products-view-all-button-area">
			<a href="<?php echo $viewAllUrl ?>" class="mod-products-btn">
				<?php echo JText::_('MOD_SELLACIOUS_PRODUCTS_VIEW_ALL_PRODUCTS'); ?> &nbsp;
				<?php echo ($document->direction === 'ltr') ? '<i class="fa fa-chevron-right"></i>' : '<i class="fa fa-chevron-left"></i>'; ?>
			</a>
		</div>
	<?php endif; ?>
</div>
