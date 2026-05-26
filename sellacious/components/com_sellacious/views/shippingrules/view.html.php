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
use Sellacious\Toolbar\Button\StandardButton;
use Sellacious\Toolbar\ButtonGroup;
use Sellacious\Toolbar\Toolbar;
use Sellacious\Toolbar\ToolbarHelper;

defined('_JEXEC') or die;

/**
 * View class for a list of shippingrules.
 *
 */
class SellaciousViewShippingRules extends SellaciousViewList
{
	/** @var  string */
	protected $action_prefix = 'shippingrule';

	/** @var  string */
	protected $view_item = 'shippingrule';

	/** @var  string */
	protected $view_list = 'shippingrules';

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.7.0
	 */
	protected function addToolbar()
	{
		$state = $this->get('State');
		$canDo = AccessHelper::getAllowed('com_sellacious');

		$this->setPageTitle();

		$toolbar  = Toolbar::getInstance();
		$editable = file_exists(JPATH_COMPONENT . '/views/' . $this->view_item);

		if ($editable && $canDo->get($this->action_prefix . '.create'))
		{
			$toolbar->appendButton(new StandardButton('new', 'JTOOLBAR_NEW', $this->view_item . '.add', false));
		}

		$gState = new ButtonGroup('state', 'COM_SELLACIOUS_BUTTON_GROUP_BULK_OPTIONS');

		if (count($this->items))
		{
			$canDelete    = $canDo->some(array($this->action_prefix . '.delete', $this->action_prefix . '.delete.own'));
			$canChange    = $canDo->some(array($this->action_prefix . '.edit.state', $this->action_prefix . '.edit.state.own'));
			$filter_state = $state->get('filter.state');

			if ($canChange)
			{
				if (!is_numeric($filter_state) || $filter_state != '1')
				{
					$gState->appendButton(new StandardButton('publish', 'JTOOLBAR_PUBLISH', $this->view_list . '.publish', true));
				}

				if (!is_numeric($filter_state) || $filter_state != '0')
				{
					$gState->appendButton(new StandardButton('unpublish', 'JTOOLBAR_UNPUBLISH', $this->view_list . '.unpublish', true));
				}

				if ($canDelete && (!is_numeric($filter_state) || $filter_state != '-2'))
				{
					$gState->appendButton(new StandardButton('trash', 'JTOOLBAR_TRASH', $this->view_list . '.trash', true));
				}
				// If 'edit.state' is granted, then show 'delete' only if filtered on 'trashed' items
				elseif ($filter_state == '-2' && $canDelete)
				{
					ToolBarHelper::deleteList('', $this->view_list . '.delete', 'JTOOLBAR_DELETE');
				}
			}
			// We can allow direct 'delete' implicitly for his (seller) own items if so permitted.
			elseif ($canDelete)
			{
				ToolBarHelper::trash($this->view_list . '.delete', 'JTOOLBAR_DELETE');
			}
		}

		$toolbar->appendGroup($gState);

		if ($this->is_nested && $canDo->get('core.admin'))
		{
			ToolBarHelper::custom($this->view_list . '.rebuild', 'refresh.png', 'refresh_f2.png', 'JTOOLBAR_REBUILD', false);
		}
	}
}
