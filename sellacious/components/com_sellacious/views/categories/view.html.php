<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

// No direct access
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Toolbar\Button\CustomButton;
use Sellacious\Toolbar\Button\StandardButton;
use Sellacious\Toolbar\ButtonGroup;
use Sellacious\Toolbar\Toolbar;
use Sellacious\Toolbar\ToolbarHelper;
use Sellacious\User\User;

/**
 * View class for a list of categories.
 *
 * @since   1.0.0
 */
class SellaciousViewCategories extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   1.0.0
	 */
	protected $action_prefix = 'category';

	/**
	 * @var  string
	 *
	 * @since   1.0.0
	 */
	protected $view_item = 'category';

	/**
	 * @var  string
	 *
	 * @since   1.0.0
	 */
	protected $view_list = 'categories';

	/**
	 * @var  boolean
	 *
	 * @since   1.0.0
	 */
	protected $is_nested = true;

	/**
	 * @var  array
	 *
	 * @since   1.0.0
	 */
	protected $types = array();

	/**
	 * Method to preprocess data before rendering the display.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	protected function prepareDisplay()
	{
		$this->types = $this->helper->category->getTypes(true);

		$table = SellaciousTable::getInstance('Category');

		array_walk($this->items, array($table, 'parseJson'));

		parent::prepareDisplay();
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since   1.0.0
	 */
	protected function addToolbar()
	{
		$allowed       = AccessHelper::getAllowed('com_sellacious');
		$typeFilter    = $this->state->get('filter.type');
		$isProductType = strpos($typeFilter, 'product/') === 0;

		if ($allowed->get('category.create') && $isProductType)
		{
			// Show sync Categories with Menu Button
			$config   = ConfigHelper::getInstance('com_sellacious');
			$syncOpts = $config->getArray('category_menu');
			$syncOpts = array_values($syncOpts);

			if (isset($syncOpts[0]->enable_sync) && $syncOpts[0]->enable_sync)
			{
				ToolBarHelper::custom($this->view_list . '.syncMenus', 'refresh', 'refresh', 'COM_SELLACIOUS_CATEGORIES_SYNC_MENUS', false);
			}
		}

		// Let toolbar title use filter
		$uri     = JUri::getInstance();
		$filters = $uri->getVar('filter');

		$filters['type'] = $this->state->get('filter.type');

		$uri->setVar('filter', $filters);

		if ($isProductType)
		{
			$this->toolbarProduct();
		}
		else
		{
			parent::addToolbar();
		}

		// As we have utilised the URL parameter of type-filter lets remove it
		unset($filters['type']);

		$uri->setVar('filter', $filters);
	}

	/**
	 * Toolbar for product categories list pages
	 *
	 * @return  void
	 *
	 * @since   2.4.1
	 */
	protected function toolbarProduct()
	{
		$user     = User::getInstance();
		$state    = $this->get('State');
		$allowed  = AccessHelper::getAllowed('com_sellacious');
		$toolbar  = Toolbar::getInstance();
		$editable = $this->view_item && file_exists(JPATH_COMPONENT . '/views/' . $this->view_item);

		$gDelete    = new ButtonGroup('delete', 'JTOOLBAR_DELETE', 'btn btn-danger btn-categories-delete');
		$gTrash     = new ButtonGroup('trash', 'JTOOLBAR_TRASH');
		$gUnpublish = new ButtonGroup('unpublish', 'JTOOLBAR_UNPUBLISH');

		$this->setPageTitle();

		if ($editable && $allowed->get($this->action_prefix . '.create'))
		{
			$toolbar->appendButton(new StandardButton('new', 'JTOOLBAR_NEW', $this->view_item . '.add', false));
		}

		if (count($this->items))
		{
			$canDelete       = $allowed->some(array($this->action_prefix . '.delete', $this->action_prefix . '.delete.own'));
			$canEditState    = $allowed->get($this->action_prefix . '.edit.state');
			$canEditStateOwn = $allowed->get($this->action_prefix . '.edit.state.own');

			$dataTrashAll = [
				'iconClass' => 'trash',
				'btnClass'  => 'button-trash-all btn btn-small',
				'task'      => $this->view_list . '.trash',
				'text'      => 'COM_SELLACIOUS_CATEGORIES_TRASH_WITH_PRODUCTS'
			];
			$dataTrash    = [
				'iconClass' => 'trash',
				'btnClass'  => 'button-trash btn btn-small',
				'task'      => $this->view_list . '.trashwop',
				'text'      => 'COM_SELLACIOUS_CATEGORIES_TRASH_WITHOUT_PRODUCTS'
			];
			$dataDelAll   = [
				'iconClass' => 'delete',
				'btnClass'  => 'button-delete-all btn btn-small btn-danger',
				'task'      => $this->view_list . '.delete',
				'text'      => 'COM_SELLACIOUS_CATEGORIES_DELETE_WITH_PRODUCTS'
			];
			$dataDel      = [
				'iconClass' => 'delete',
				'btnClass'  => 'button-delete btn btn-small btn-danger',
				'task'      => $this->view_list . '.deletewop',
				'text'      => 'COM_SELLACIOUS_CATEGORIES_DELETE_WITHOUT_PRODUCTS'
			];
			$dataUnpublishAll = [
				'iconClass' => 'unpublish',
				'btnClass'  => 'button-unpublish-all btn btn-small btn-danger',
				'task'      => $this->view_list . '.unpublish',
				'text'      => 'COM_SELLACIOUS_CATEGORIES_UNPUBLISH_WITH_PRODUCTS'
			];
			$dataUnpublish    = [
				'iconClass' => 'unpublish',
				'btnClass'  => 'button-unpublish btn btn-small btn-danger',
				'task'      => $this->view_list . '.unpublishwop',
				'text'      => 'COM_SELLACIOUS_CATEGORIES_UNPUBLISH_WITHOUT_PRODUCTS'
			];

			if ($canEditState || $canEditStateOwn)
			{
				if (!is_numeric($state->get('filter.state')) || $state->get('filter.state') != '1')
				{
					$toolbar->appendButton(new CustomButton($this->stateButton('publish')));
				}

				if (!is_numeric($state->get('filter.state')) || $state->get('filter.state') != '0')
				{
					$unpublish   = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataUnpublishAll));
					$unpublishWp = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataUnpublish));

					$gUnpublish->appendButton($unpublish);
					$gUnpublish->appendButton($unpublishWp);
				}

				if (!is_numeric($state->get('filter.state')) || $state->get('filter.state') != '-2')
				{
					$trash   = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataTrashAll));
					$trashWp = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataTrash));

					$gTrash->appendButton($trash);
					$gTrash->appendButton($trashWp);
				}
				// If 'edit.state' is granted, then show 'delete' only if filtered on 'trashed' items
				elseif ($state->get('filter.state') == '-2' && $canDelete)
				{
					$del   = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataDelAll));
					$delWp = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataDel));

					$gDelete->appendButton($del);
					$gDelete->appendButton($delWp);
				}
			}
			// We can allow direct 'delete' implicitly for his own items if so permitted.
			elseif ($canDelete)
			{
				$del   = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataDelAll));
				$delWp = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataDel));

				$gDelete->appendButton($del);
				$gDelete->appendButton($delWp);
			}
		}

		$toolbar->appendGroup($gUnpublish);
		$toolbar->appendGroup($gTrash);
		$toolbar->appendGroup($gDelete);

		if ($this->is_nested && $user->authorise('app.admin'))
		{
			ToolBarHelper::custom($this->view_list . '.rebuild', 'refresh.png', 'refresh_f2.png', 'JTOOLBAR_REBUILD', false);
		}
	}

	/**
	 * Custom toolbar button to change the state
	 *
	 * @param   string  $type
	 *
	 * @return  string
	 *
	 * @since   2.4.5
	 */
	public function stateButton($type)
	{
		return '<button type="button" class="button-' . $type . ' btn btn-small">
					<i class="icon-' . $type . '"></i>
					<span class="hidden-xs">' . JText::_('JTOOLBAR_' . strtoupper($type)) . '</span>
				</button>';
	}
}
