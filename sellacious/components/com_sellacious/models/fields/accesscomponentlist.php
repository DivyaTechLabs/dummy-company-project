<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('List');

/**
 * Form Field class.
 *
 * @since   2.4.0
 */
class JFormFieldAccessComponentList extends JFormFieldList
{
	/**
	 * The field type.
	 *
	 * @var   string
	 *
	 * @since   2.4.0
	 */
	protected $type = 'AccessComponentList';

	/**
	 * Method to get the field options.
	 *
	 * @return  array  The field option objects.
	 *
	 * @since   2.4.0
	 */
	protected function getOptions()
	{
		$options    = array();
		$components = JComponentHelper::getComponents();

		foreach ($components as $component)
		{
			if (is_file(JPATH_BASE . '/components/' . $component->option . '/access.xml'))
			{
				JFactory::getLanguage()->load($component->option . '.sys', JPATH_BASE . '/components/' . $component->option);
				JFactory::getLanguage()->load($component->option . '.sys', JPATH_BASE);

				$options[] = JHtml::_('select.option', $component->option, JText::_($component->option));
			}
		}

		return array_merge(parent::getOptions(), $options);
	}
}
