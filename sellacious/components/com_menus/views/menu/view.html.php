<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_menus
 *
 * @copyright   Copyright (C) 2005 - 2017 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * The HTML Menus Menu Item View.
 *
 * @since   1.5.0
 */
class MenusViewMenu extends SellaciousViewForm
{
	/**
	 * Add the page title and toolbar.
	 *
	 * @return  void
	 *
	 * @since   1.5.0
	 */
	protected function addToolbar()
	{
		$input = JFactory::getApplication()->input;
		$input->set('hidemainmenu', true);

		$isNew  = ($this->item->id == 0);
		$access = AccessHelper::getAllowed('com_menus');

		JToolbarHelper::title(JText::_($isNew ? 'COM_MENUS_VIEW_NEW_MENU_TITLE' : 'COM_MENUS_VIEW_EDIT_MENU_TITLE'), 'list menu');

		// If a new item, can save the item.  Allow users with edit permissions to apply changes to prevent returning to grid.
		if ($isNew && $access->get('core.create'))
		{
			if ($access->get('core.edit'))
			{
				JToolbarHelper::apply('menu.apply');
			}

			JToolbarHelper::save('menu.save');
		}

		// If user can edit, can save the item.
		if (!$isNew && $access->get('core.edit'))
		{
			JToolbarHelper::apply('menu.apply');
			JToolbarHelper::save('menu.save');
		}

		// If the user can create new items, allow them to see Save & New
		if ($access->get('core.create'))
		{
			JToolbarHelper::save2new('menu.save2new');
		}

		JToolbarHelper::cancel('menu.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
	}
}
