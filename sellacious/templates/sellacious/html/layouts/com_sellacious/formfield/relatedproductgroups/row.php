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

use Sellacious\Marketplace\CrossReference\RelatedGroup;

extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   RelatedGroup $group          Object for Related product group.
 * @var   int          $product_id     Product Id.
 * @var   string       $field_id       Id of the field.
 * @var   string       $field_name     Name of the field.
 * @var   bool         $allow_edit     Whether editing any group is allowed.
 * @var   bool         $allow_edit_own Whether editing own group is allowed.
 */
$value = implode(',', $group->getChildrenOf($product_id, false));
?>
<tr data-group-id="<?php echo $group->id ?>" id="group-row-<?php echo $group->id ?>" class="group-row group-<?php echo $group->is_active ? 'active' : 'inactive'; ?>">
	<td>
		<?php if ($allow_edit || ($allow_edit_own && $group->created_by == JFactory::getUser()->id)): ?>
			<a href="javascript:void" data-drawer-url="<?php echo 'index.php?option=com_sellacious&task=relatedproductgroup.edit&id=' . $group->id; ?>"><?php echo $group->title; ?></a>
		<?php else: ?>
			<?php echo $group->title; ?>
		<?php endif; ?>
		<?php if ($group->protected): ?>
			<a class="hasTooltip locked-record" title="<?php echo JText::_('COM_SELLACIOUS_PROTECTED_TOOLTIP'); ?>" href="javascript:void"><i class="fa fa-lock"></i></a>
		<?php endif; ?>
		<a href="#" class="btn-remove-group hasTooltip" title="<?php echo JText::_('COM_SELLACIOUS_RELATEDPRODUCTGROUP_REMOVE_HINT'); ?>"><i class="fa fa-trash"></i></a>
	</td>
	<td>
		<input
			class="group_product"
			type="hidden"
			data-exclude="<?php echo $product_id; ?>"
			id="<?php echo $field_id . '_' . $group->id; ?>"
			name="<?php echo $field_name . '['  . $group->id . ']' ; ?>"
			value="<?php echo $value; ?>">
	</td>
	<td>
		<div class="marked_as_related">
			<?php if ($group->is_collection): ?>
				<?php echo JText::_('COM_SELLACIOUS_RELATEDPRODUCTGROUP_AS_RELATED_NOT_APPLICABLE'); ?>
			<?php elseif ($parentProducts = $group->getParentsOf($product_id, false)): ?>
				<table class="w100p table table-bordered table-parent-products">
					<tbody>
					<?php foreach ($parentProducts as $parentProduct): ?>
						<tr>
							<td>
								<div class="parent-product-title"><strong><?php echo $parentProduct->title; ?></strong></div>
								<div class="parent-product-category">
									<em><?php echo JText::_('COM_SELLACIOUS_RELATEDPRODUCTGROUP_PRODUCT_CATEGORY');?>: </em>&nbsp;<?php echo $parentProduct->category_title; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</td>
</tr>
