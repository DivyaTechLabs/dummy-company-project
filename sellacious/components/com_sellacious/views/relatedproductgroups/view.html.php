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

use Sellacious\Access\AccessHelper;
use Sellacious\Marketplace\CrossReference\RelatedGroupMigration;
use Sellacious\Toolbar\Button\StandardButton;
use Sellacious\Toolbar\ButtonGroup;
use Sellacious\Toolbar\Toolbar;
use Sellacious\Toolbar\ToolbarHelper;

/**
 * View class for a list of related product groups.
 *
 * @since   2.4.0
 */
class SellaciousViewRelatedProductGroups extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $action_prefix = 'relatedproductgroup';

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $view_item = 'relatedproductgroup';

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $view_list = 'relatedproductgroups';

	protected function addToolbar()
	{
		$state = $this->get('State');
		$canDo = AccessHelper::getAllowed('com_sellacious');

		$this->setPageTitle();

		$toolbar  = Toolbar::getInstance();
		$editable = $this->view_item && file_exists(JPATH_COMPONENT . '/views/' . $this->view_item);

		if ($editable && $canDo->get($this->action_prefix . '.create'))
		{
			ToolbarHelper::drawer('index.php?option=com_sellacious&task=' . $this->view_item . '.add', 'new', 'JTOOLBAR_NEW', null, 'btn btn-success btn-small');
		}

		$gState = new ButtonGroup('state', 'COM_SELLACIOUS_BUTTON_GROUP_BULK_OPTIONS');

		$toolbar->appendGroup($gState);

		if (count($this->items))
		{
			$canDelete = $canDo->some(array($this->action_prefix . '.delete', $this->action_prefix . '.delete.own'));

			if ($this->helper->access->check($this->action_prefix . '.edit.state') || $this->helper->access->check($this->action_prefix . '.edit.state.own'))
			{
				if (!is_numeric($state->get('filter.state')) || $state->get('filter.state') != '1')
				{
					$gState->appendButton(new StandardButton('publish', 'JTOOLBAR_PUBLISH', $this->view_list . '.publish', true));
				}

				if (!is_numeric($state->get('filter.state')) || $state->get('filter.state') != '0')
				{
					$gState->appendButton(new StandardButton('unpublish', 'JTOOLBAR_UNPUBLISH', $this->view_list . '.unpublish', true));
				}

				if (!is_numeric($state->get('filter.state')) || $state->get('filter.state') != '-2')
				{
					$gState->appendButton(new StandardButton('trash', 'JTOOLBAR_TRASH', $this->view_list . '.trash', true));
				}
				// If 'edit.state' is granted, then show 'delete' only if filtered on 'trashed' items
				elseif ($state->get('filter.state') == '-2' && $canDelete)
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

		if (AccessHelper::allow('core.admin') && RelatedGroupMigration::isMigrationDue())
		{
			JToolbarHelper::custom('relatedproductgroup.migrate', 'shuffle', '', 'COM_SELLACIOUS_RELATEDPRODUCTGROUPS_TOOLBAR_ACTION_MIGRATE', false);
		}
	}
}
