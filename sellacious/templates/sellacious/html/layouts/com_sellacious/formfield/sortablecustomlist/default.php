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

/** @var array $displayData */
extract($displayData);

/**
 * Layout variables
 * -----------------
 * @var   stdClass[] $options           List of dropdown options which can be used to add to the sortable list.
 * @var   stdClass[] $columns           Columns to show for each selected option in the list.
 * @var   string     $name              Name of this field on the form.
 * @var   string     $id                ID of this field on the form.
 * @var   array      $value             Value of this field on the form.
 * @var   string     $preview_separator Separator to generate preview using examples from each row.
 */

JHtml::_('jquery.framework');

// Include JS Files
JHtml::_('script', 'sellacious/vue.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'sellacious/vue-select.js', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('script', 'sellacious/plugins/Sortable/Sortable.min.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'sellacious/plugins/Draggable/vuedraggable.umd.min.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'sellacious/field.sortablecustomlist.js', array('relative' => true, 'version' => S_VERSION_CORE));

// Include CSS files
JHtml::_('stylesheet', 'sellacious/vue-select.css', array('version' => S_VERSION_CORE, 'relative' => true));
JHtml::_('stylesheet', 'sellacious/field.sortablecustomlist.css', array('version' => S_VERSION_CORE, 'relative' => true));

JText::script('COM_SELLACIOUS_FIELD_SORTABLECUSTOMLIST_SELECT');
JText::script('COM_SELLACIOUS_FIELD_SORTABLECUSTOMLIST_ADD');
JText::script('COM_SELLACIOUS_SHOW_MORE');
JText::script('COM_SELLACIOUS_SHOW_LESS');

$params = [
	'field_name'        => $name,
	'field_id'          => $id,
	'preview_separator' => $preview_separator ?: ' '
];
?>
<div class="field-sortablecustomlist" id="field-sortablecustomlist-<?php echo $id; ?>"
     data-options="<?php echo htmlspecialchars(json_encode($options)); ?>"
     data-columns="<?php echo htmlspecialchars(json_encode($columns)); ?>"
     data-params="<?php echo htmlspecialchars(json_encode($params)); ?>"
     data-values="<?php echo htmlspecialchars(json_encode($value)); ?>"
>
	<?php include __DIR__ . '/default.vue'; ?>
</div>
