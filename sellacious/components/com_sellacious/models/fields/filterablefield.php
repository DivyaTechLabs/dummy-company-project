<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
defined('_JEXEC') or die;

JFormHelper::loadFieldClass('Checkboxes');

/**
 * Form Field class for FilterableFields
 *
 * @since   2.4.0
 */
class JFormFieldFilterableField extends JFormFieldCheckboxes
{
	protected $type = 'FilterableField';

	/**
	 * Method to get the field options.
	 *
	 * @return  array  The field option objects.
	 *
	 * @since   3.7.0
	 */
	protected function getOptions()
	{
		$options = parent::getOptions();

		$context = (string) $this->element['context'];
		$items   = $this->getFilterableFields($context);

		foreach ($items as $item)
		{
			$options[] = JHtml::_('select.option', 'f' . $item->id, $item->title, 'value', 'text');
		}

		return $options;
	}

	/**
	 * Method to get the filterable field list
	 *
	 * @param   string  $context
	 *
	 * @return  array
	 *
	 * @since   2.4.0
	 */
	protected function getFilterableFields($context)
	{
		$db    = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query->select('id, title')
			->from('#__sellacious_fields')
			->where('type != ' . $db->q('fieldgroup'))
			->where('filterable = 1')
			->where('state = 1')
			->order('title');

		if ($context)
		{
			$query->where('context = ' . $db->q($context));
		}

		try
		{
			return (array) $db->setQuery($query)->loadObjectList();
		}
		catch (Exception $e)
		{
			JLog::add($e->getMessage(), JLog::WARNING, 'jerror');

			return array();
		}
	}
}
