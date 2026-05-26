<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;

extract($displayData);

/**
 * Layout variables for attribute categories field
 * -----------------
 * @var   string     $autocomplete    Autocomplete attribute for the field.
 * @var   boolean    $autofocus       Is autofocus enabled?
 * @var   string     $class           Classes for the input.
 * @var   string     $description     Description of the field.
 * @var   boolean    $disabled        Is this field disabled?
 * @var   string     $group           Group the field belongs to. <fields> section in form XML.
 * @var   boolean    $hidden          Is this field hidden in the form?
 * @var   string     $hint            Placeholder for the field.
 * @var   string     $id              DOM id of the field.
 * @var   string     $label           Label of the field.
 * @var   string     $labelclass      Classes to apply to the label.
 * @var   boolean    $multiple        Does this field support multiple values?
 * @var   string     $name            Name of the input field.
 * @var   string     $onchange        Onchange attribute for the field.
 * @var   string     $onclick         Onclick attribute for the field.
 * @var   string     $pattern         Pattern (Reg Ex) of value of the form field.
 * @var   boolean    $readonly        Is this field read only?
 * @var   boolean    $repeat          Allows extensions to duplicate elements.
 * @var   boolean    $required        Is this field required?
 * @var   integer    $size            Size attribute of the input.
 * @var   boolean    $spellcheck      Spellcheck state for the form field.
 * @var   string     $validate        Validation rules to apply.
 * @var   stdClass[] $value           Attribute categories.
 * @var   integer    $fieldId         ID of the attribute/field.
 * @var   integer    $totalCategories Total number of categories the attribute is assigned to.
 * @var   boolean    $fullHierarchy   Whether to show full hierarchy of categories or just title.
 */

$categories          = (array) $value;

if ($categories):
	$allowed         = AccessHelper::getAllowed('com_sellacious');
	$canEditCategory = $allowed->get('category.edit');

	foreach ($categories as $category):
		$parents = implode(' > ', $category->parents);
		?>
		<h6 class="assigned-category text-left" id="assigned-category<?php echo $category->category_id; ?>">
			<div class="btn-group margin-right-5">
				<?php if ($canEditCategory): ?>
					<a target="_blank"
					   class="hasTooltip btn btn-success"
					   title="<?php echo JText::_('COM_SELLACIOUS_FIELD_ATTRIBUTECATEGORY_EDIT_TIP'); ?>"
					   href="<?php echo JRoute::_('index.php?option=com_sellacious&task=category.edit&id=' . $category->category_id, false); ?>">
						<i class="fa fa-pencil"></i>&nbsp;
						<?php echo JText::_('COM_SELLACIOUS_FIELD_ATTRIBUTECATEGORY_EDIT_LABEL'); ?>
					</a>
				<?php endif; ?>
				<a target="_blank"
				   class="hasTooltip btn btn-warning"
				   title="<?php echo JText::_('COM_SELLACIOUS_FIELD_ATTRIBUTECATEGORY_VIEW_TIP'); ?>"
				   href="<?php echo JRoute::_('../index.php?option=com_sellacious&view=products&category_id=' . $category->category_id, false); ?>">
					<i class="fa fa-external-link"></i>&nbsp;
					<?php echo JText::_('COM_SELLACIOUS_FIELD_ATTRIBUTECATEGORY_VIEW_LABEL'); ?>
				</a>
			</div>
			<span>
				<?php echo $fullHierarchy ? implode(' > ', $category->parents) : $this->escape($category->category_title); ?>
			</span>
		</h6>
	<?php
	endforeach;

	if ($totalCategories > count($categories)):
		$link = JRoute::_('index.php?option=com_sellacious&view=categories&filter[type]=product/physical&filter[product_field_ids]=' . $fieldId, false);
		?>
		<div class="view_more">
			<a class="btn btn-info w10p" href="<?php echo $link; ?>" target="_blank">
				<?php echo JText::_('COM_SELLACIOUS_FIELD_ATTRIBUTECATEGORY_VIEW_MORE'); ?>
			</a>
		</div>
	<?php endif;
else:
	echo JText::_('COM_SELLACIOUS_FIELD_ATTRIBUTECATEGORY_NONE');
endif;

