<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2016. Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

JFormHelper::loadFieldClass('GroupedList');

/**
 * Form Field class for the Joomla Framework.
 *
 * @since   1.5.0
 */
class JFormFieldSellaciousPermissions extends JFormFieldGroupedList
{
	/**
	 * The field type.
	 *
	 * @var  string
	 *
	 * @since   1.5.0
	 */
	protected $type = 'SellaciousPermissions';

	/**
	 * Method to get the field option groups.
	 *
	 * @return  array  The field option objects as a nested array in groups.
	 *
	 * @since   2.4.0
	 *
	 * @throws  UnexpectedValueException
	 */
	protected function getGroups()
	{
		$groups = array();

		$components = JComponentHelper::getComponents();

		foreach ($components as $name => $component)
		{
			$label          = JText::_(strtoupper($name));
			$groups[$label] = array();

			$actions = AccessHelper::getActions($name);

			foreach ($actions as $action)
			{
				$action           = new Registry($action);
				$groups[$label][] = JHtmlSelect::option($action->get('name'), JText::_($action->get('title')));
			}
		}

		$groupsE = parent::getGroups();
		$groups  = array_merge($groupsE, $groups);

		return $groups;
	}
}
