<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Saurabh Sabharwal <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die('Restricted access');
/** @var  array   $displayData */
/** @var  array   $fields */
/** @var  array   $show_lang_keys */
/** @var  array   $disable_drag */
/** @var  array   $disable_rename */

extract($displayData);

JHtml::_('ctech.bootstrap', array('js' => false));

JHtml::_('script', 'sellacious/vue.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'sellacious/plugins/Sortable/Sortable.min.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('script', 'sellacious/plugins/Draggable/vuedraggable.umd.min.js', array('relative' => true, 'version' => S_VERSION_CORE));

JHtml::_('script', 'sellacious/field.addressfields.js', array('relative' => true, 'version' => S_VERSION_CORE));
JHtml::_('stylesheet', 'sellacious/field.addressfields.css', array('relative' => true, 'version' => S_VERSION_CORE));

JText::script('JSHOW');
JText::script('JHIDE');
JText::script('JYES');
JText::script('JNO');
JText::script('JREQUIRED');
JText::script('COM_SELLACIOUS_ADDRESS_FIELDS_SECTION_FIELDS');
JText::script('COM_SELLACIOUS_ADDRESS_FIELDS_SECTION_LANGUAGE_KEYS');
JText::script('COM_SELLACIOUS_ADDRESS_FIELDS_NUMBER_OF_LINES');
JText::script('COM_SELLACIOUS_ADDRESS_FIELDS_SEPARATOR');
JText::script('COM_SELLACIOUS_ADDRESS_FIELDS_ADDRESS_LINE_2_REQUIRED');
JText::script('COM_SELLACIOUS_ADDRESS_FIELDS_ADDRESS_LINE_3_REQUIRED');

foreach ($fields as &$field)
{
	if ($show_lang_keys)
	{
		$field['labelTxt'] = JText::_($field['label']);
		$field['langUrl'] = JRoute::_('index.php?option=com_languages&view=strings&filter[search]=' . $field['label'] . '&filter[filename]=en-GB.com_sellacious.ini', false);
	}

	JText::script($field['label']);

	foreach ($field['options'] as $option)
	{
		JText::script($option->label);
	}

	JHtml::_('ctech.vueTemplate', "vue-address-field-{$field['type']}", __DIR__ . "/fieldtypes/address-field-{$field['type']}.vue");
}

$helper = SellaciousHelper::getInstance();

$info = array(
	'id'             => $id,
	'name'           => $name,
	'show_lang_keys' => $show_lang_keys,
	'disable_drag'   => $disable_drag,
	'disable_rename' => $disable_rename
);
?>

<div class="addressfields" id="addressfields-<?php echo $id; ?>" data-info="<?php echo htmlspecialchars(json_encode($info)); ?>" data-fields="<?php echo htmlspecialchars(json_encode($fields)); ?>">
	<?php include __DIR__ . '/addressfields.vue'; ?>
</div>
