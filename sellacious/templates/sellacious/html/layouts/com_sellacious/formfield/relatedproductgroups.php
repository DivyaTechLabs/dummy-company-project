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
 * @var   string                         $autocomplete           Autocomplete attribute for the field.
 * @var   boolean                        $autofocus              Is autofocus enabled?
 * @var   string                         $class                  Classes for the input.
 * @var   string                         $description            Description of the field.
 * @var   boolean                        $disabled               Is this field disabled?
 * @var   JFormFieldRelatedProductGroups $field                  The field object
 * @var   string                         $group                  Group the field belongs to. <fields> section in form XML.
 * @var   boolean                        $hidden                 Is this field hidden in the form?
 * @var   string                         $hint                   Placeholder for the field.
 * @var   string                         $id                     DOM id of the field.
 * @var   string                         $label                  Label of the field.
 * @var   string                         $labelclass             Classes to apply to the label.
 * @var   boolean                        $multiple               Does this field support multiple values?
 * @var   string                         $name                   Name of the input field.
 * @var   string                         $onchange               Onchange attribute for the field.
 * @var   string                         $onclick                Onclick attribute for the field.
 * @var   string                         $pattern                Pattern (Reg Ex) of value of the form field.
 * @var   string                         $validationtext         The validation text of invalid value of the form field.
 * @var   boolean                        $readonly               Is this field read only?
 * @var   boolean                        $repeat                 Allows extensions to duplicate elements.
 * @var   boolean                        $required               Is this field required?
 * @var   integer                        $size                   Size attribute of the input.
 * @var   boolean                        $spellcheck             Spellcheck state for the form field.
 * @var   string                         $validate               Validation rules to apply.
 * @var   string                         $value                  Value attribute of the field.
 * @var   bool                           $allow_add              Whether adding new group is allowed.
 * @var   bool                           $allow_edit             Whether editing any group is allowed.
 * @var   bool                           $allow_edit_own         Whether editing own group is allowed.
 * @var   RelatedGroup[]                 $related_product_groups List of related product groups.
 * @var   int                            $product_id             Product Id.
 */

JHtml::_('jquery.framework');
JHtml::_('script', 'com_sellacious/plugin/jquery.iframe-drawer.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'com_sellacious/field.product.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'com_sellacious/field.relatedproductgroups.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'com_sellacious/field.relatedproductgroups.css', array('relative' => true, 'version' => S_VERSION_CORE));

?>
<div class="field-relatedproductgroups" data-product_id="<?php echo $product_id; ?>" data-base_dir="<?php echo JUri::root(true); ?>" data-field_id="<?php echo $field->id; ?>" data-field_name="<?php echo $field->name; ?>">
	<div class="group-selections">
		<input
			class="group_select medium-input"
			type="hidden"
			data-exclude=""
			id="<?php echo $field->id; ?>_group_select"
			name="<?php echo $field->name; ?>[group_select]"
		/>
		<button type="button" class="btn btn-success btn-add-group btn-action">
			<i class="fa fa-plus-circle"></i>&nbsp;
			<?php echo JText::_('COM_SELLACIOUS_FIELD_RELATEDPRODUCTGROUPS_ACTIONS_ADD_EXISTING'); ?>
		</button>
		<?php if ($allow_add): ?>
			<button type="button" class="btn btn-primary btn-action" data-drawer-url="<?php echo 'index.php?option=com_sellacious&task=relatedproductgroup.add'?>">
				<i class="fa fa-plus-circle"></i>&nbsp;
				<?php echo JText::_('COM_SELLACIOUS_FIELD_RELATEDPRODUCTGROUPS_ACTIONS_ADD_NEW'); ?>
			</button>
		<?php endif; ?>
	</div>
	<div class="clearfix"></div>
	<table class="table table-noborder table-hover tab-related-product-groups">
		<thead>
		<tr>
			<th style="width: 20%;"><?php echo JText::_('COM_SELLACIOUS_FIELD_RELATEDPRODUCTGROUPS_HEADING_GROUP'); ?></th>
			<th><?php echo JText::_('COM_SELLACIOUS_FIELD_RELATEDPRODUCTGROUPS_HEADING_PRODUCTS_RELATED_TO'); ?></th>
			<th><?php echo JText::_('COM_SELLACIOUS_FIELD_RELATEDPRODUCTGROUPS_HEADING_PRODUCTS_RELATED_AS'); ?></th>
		</tr>
		</thead>
		<tbody>
		<?php
		$arg = array('related_product_groups' => $related_product_groups, 'product_id' => $product_id, 'field_id' => $field->id, 'field_name' => $field->name, 'allow_edit' => $allow_edit, 'allow_edit_own' => $allow_edit_own);
		echo JLayoutHelper::render('com_sellacious.formfield.relatedproductgroups.rows', $arg); ?>
		</tbody>
	</table>

</div>
