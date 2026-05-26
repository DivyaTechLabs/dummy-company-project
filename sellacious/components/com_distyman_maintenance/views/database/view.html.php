<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Sellacious\Toolbar\ToolbarHelper;

defined('_JEXEC') or die;

/**
 * List View
 *
 * @since  2.6.0
 */
class DistymanMaintenanceViewDatabase extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   2.6.0
	 */
	protected $action_prefix = 'database';

	/**
	 * @var  string
	 *
	 * @since   2.6.0
	 */
	protected $view_item = 'database';

	/**
	 * @var  string
	 *
	 * @since   2.6.0
	 */
	protected $_option = 'com_distyman_maintenance';

	/**
	 * @var  string
	 *
	 * @since   2.6.0
	 */
	protected $view_list = 'database';

	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  void
	 *
	 * @since   2.6.0
	 */
	protected function prepareDisplay()
	{
		$this->addToolbar();
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since   2.6.0
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		ToolBarHelper::custom($this->view_list . '.rescan', 'search btn-primary', '', 'COM_DISTYMAN_MAINTENANCE_DATABASE_RESCAN_BUTTON', false);
		ToolBarHelper::custom($this->view_list . '.purge', 'delete', '', 'COM_DISTYMAN_MAINTENANCE_DATABASE_PURGE_BUTTON', false);

		if ($this->items)
		{
			ToolBarHelper::custom($this->view_list . '.repair', 'checkmark btn-success', '', 'COM_DISTYMAN_MAINTENANCE_DATABASE_REPAIR_BUTTON', false);
			ToolBarHelper::custom($this->view_list . '.repairAll', 'checkmark btn-danger', '', 'COM_DISTYMAN_MAINTENANCE_DATABASE_REPAIR_ALL_BUTTON', false);
		}
	}

	/**
	 * To set the document page title based on appropriate logic
	 *
	 * @since   2.6.0
	 */
	protected function setPageTitle()
	{
		JToolBarHelper::title(JText::_('COM_DISTYMAN_MAINTENANCE_DATABASE_VIEW_DEFAULT_TITLE'), 'list-alt');
	}
}
