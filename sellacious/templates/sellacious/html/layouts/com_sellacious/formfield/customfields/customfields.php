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

JHtml::_('jquery.framework');

// Include JS Files
JHtml::_('script', 'sellacious/vue.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'sellacious/vue-select.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'sellacious/plugins/Sortable/Sortable.min.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'sellacious/plugins/Draggable/vuedraggable.umd.min.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'sellacious/field.customfields.js', array('relative' => true, 'version' => S_VERSION_CORE));

// Include CSS files
JHtml::_('stylesheet', 'sellacious/vue-select.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'sellacious/field.customfields.css', array('version' => S_VERSION_CORE, 'relative' => true));

extract($displayData);

$categoryFieldIds = array_keys($value);
$categoryFields   = array_values($value);

JText::script('JYES');
JText::script('JNO');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_SELECT');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_TITLE');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_REQUIRED');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_FILTERABLE');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SORTABLE');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SCOPE');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SCOPE_OPTION_CORE');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SCOPE_OPTION_VARIANT');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_SCOPE_OPTION_GLOBAL');
JText::script('COM_SELLACIOUS_CUSTOM_FIELDS_MIGRATE_BUTTON_LABEL');
JText::script('COM_SELLACIOUS_CUSTOM_FIELDS_MIGRATE_BUTTON_IN_PROGRESS');
JText::script('COM_SELLACIOUS_CUSTOM_FIELDS_SHOW_MORE');
JText::script('COM_SELLACIOUS_CUSTOM_FIELDS_SHOW_LESS');
JText::script('COM_SELLACIOUS_CUSTOM_FIELDS_SHOW_INHERITED_FIELDS');
JText::script('COM_SELLACIOUS_CUSTOM_FIELDS_HIDE_INHERITED_FIELDS');
JText::script('COM_SELLACIOUS_FIELD_CUSTOMFIELDS_FIELD_NOT_APPLICABLE');
?>
<div class="field-customfields" id="field-customfields-<?php echo $id; ?>"
     data-category-fields="<?php echo htmlspecialchars(json_encode($categoryFields)); ?>"
     data-category-fields-ids="<?php echo htmlspecialchars(json_encode($categoryFieldIds)); ?>"
     data-options="<?php echo htmlspecialchars(json_encode($options)); ?>"
>
	<?php include __DIR__ . '/customfields.vue'; ?>
</div>
