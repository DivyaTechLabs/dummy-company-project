<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * View class for a list of custom product buttons
 *
 * @since   1.6.0
 */
class SellaciousViewProductButtons extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   1.6.0
	 */
	protected $action_prefix = 'productbutton';

	/**
	 * @var  string
	 *
	 * @since   1.6.0
	 */
	protected $view_item = 'productbutton';

	/**
	 * @var  string
	 *
	 * @since   1.6.0
	 */
	protected $view_list = 'productbuttons';

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		$canDo = AccessHelper::getAllowed('com_sellacious');

		$editable = file_exists(JPATH_COMPONENT . '/views/' . $this->view_item);

		if ($this->helper->access->check('productbutton.create'))
		{
			JToolBarHelper::addNew($this->view_item . '.add', 'JTOOLBAR_NEW');
		}

		if (count($this->items))
		{
			if ($editable && $canDo->some(array('productbutton.edit', 'productbutton.edit.own')))
			{
				JToolBarHelper::editList($this->view_item . '.edit', 'JTOOLBAR_EDIT');
			}

			if ($canDo->some(array('productbutton.delete', 'productbutton.delete.own')))
			{
				JToolBarHelper::trash($this->view_list . '.delete', 'JTOOLBAR_DELETE');
			}
		}
	}
}
