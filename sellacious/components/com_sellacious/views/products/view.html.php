<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */

use Joomla\Utilities\ArrayHelper;
use Sellacious\Access\AccessHelper;
use Sellacious\Config\ConfigHelper;
use Sellacious\Database\Table\Filter\FilterElement;
use Sellacious\Database\Table\Filter\FilterSet;
use Sellacious\Management\BulkAction\Products\ProductsBulkActionTrashCleanup;
use Sellacious\Management\BulkAction\Products\ProductsBulkActionStatusChange;
use Sellacious\Toolbar\Button\ConfirmButton;
use Sellacious\Toolbar\Button\CustomButton;
use Sellacious\Toolbar\Button\StandardButton;
use Sellacious\Toolbar\ButtonGroup;
use Sellacious\Toolbar\Toolbar;
use Sellacious\Toolbar\ToolbarHelper;

defined('_JEXEC') or die;

/**
 * View class for a list of products.
 *
 * @since  1.0.0
 */
class SellaciousViewProducts extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   1.4.7
	 */
	protected $action_prefix = 'product';

	/**
	 * @var  string
	 *
	 * @since   1.4.7
	 */
	protected $view_item = 'product';

	/**
	 * @var  string
	 *
	 * @since   1.4.7
	 */
	protected $view_list = 'products';

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $total_products = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $trashed = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $out_of_stock = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $insufficient_stock = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $without_mfr = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $non_listed = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $accessible = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $not_accessible = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $duplicates = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $total_variants = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $trashed_variants = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $out_of_stock_variants = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $insufficient_stock_variants = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $non_listed_variants = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $accessible_variants = 0;

	/**
	 * @var  int
	 *
	 * @since   2.5.2
	 */
	protected int $not_accessible_variants = 0;

	/**
	 * @var  string
	 *
	 * @since   1.6.0
	 */
	var $languages = array();

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   1.6.0
	 */
	public function display($tpl = null)
	{
		$defLanguage = JFactory::getLanguage();
		$tag         = $defLanguage->getTag();
		$languages   = JLanguageHelper::getContentLanguages();

		$this->languages = array_filter($languages, function ($item) use ($tag){
			return ($item->lang_code != $tag);
		});

		foreach ($this->helper->product->getCachedCounts() as $key => $count)
		{
			$this->$key = $count;
		}

		return parent::display($tpl);
	}

	/**
	 * Add the page title and the toolbar.
	 *
	 * @since   1.0.0
	 */
	protected function addToolbar()
	{
		$state = $this->get('State');

		$this->setPageTitle();

		$toolbar = Toolbar::getInstance();
		$canDo   = AccessHelper::getAllowed('com_sellacious');

		if ($this->_layout != 'bulk' && $canDo->some(array('product.create', 'product.create.own')))
		{
			ToolBarHelper::addNew('product.add', 'JTOOLBAR_NEW');
		}

		if ($this->_layout != 'bulk' && AccessHelper::allow('app.manage'))
		{
			$toolbar->appendButton(new StandardButton('refresh', 'COM_SELLACIOUS_BUTTON_GROUP_REFRESH_PRODUCTS', 'products.refreshJCache', false), true);
		}

		$config = ConfigHelper::getInstance('com_sellacious');

		if (count($this->items))
		{
			$gState = new ButtonGroup('state', 'COM_SELLACIOUS_BUTTON_GROUP_BULK_OPTIONS');
			$toolbar->appendGroup($gState);

			if ($canDo->some(array('product.create', 'product.create.own')))
			{
				$gState->appendButton(new StandardButton('copy', 'COM_SELLACIOUS_PRODUCT_DUPLICATE_BUTTON', $this->view_list . '.duplicate', true));
			}

			$filter_state = $state->get('filter.state');
			$showU2T      = $filter_state === 0 || in_array(0, ArrayHelper::getColumn($this->items, 'product_active'));

			if ($canDo->some(array('product.edit.state', 'product.edit.state.own')))
			{
				if (!is_numeric($filter_state) || $filter_state != 1)
				{
					$gState->appendButton(new StandardButton('publish', 'JTOOLBAR_PUBLISH', $this->view_list . '.publish', true));
				}

				if (!is_numeric($filter_state) || $filter_state != 0)
				{
					$gState->appendButton(new StandardButton('unpublish', 'JTOOLBAR_UNPUBLISH', $this->view_list . '.unpublish', true));
				}

				if (!is_numeric($filter_state) || $filter_state != -2)
				{
					$gState->appendButton(new StandardButton('trash', 'JTOOLBAR_TRASH', $this->view_list . '.trash', true));
				}
				// If 'edit.state' is granted, then show 'delete' only if filtered on 'trashed' items
				elseif ($canDo->some(array('product.delete', 'product.delete.own')))
				{
					$msg = JText::_('COM_SELLACIOUS_PRODUCTS_CONFIRM_DELETE');

					$gState->appendButton(new ConfirmButton($msg, 'delete', 'JTOOLBAR_DELETE', $this->view_list . '.delete', true));
				}

				if ($showU2T)
				{
					$isRunning = ProductsBulkActionStatusChange::checkStatus();
					$disabled  = $isRunning ? ' disabled' : '';
					$active    = $isRunning ? ' u2t-active' : '';
					$dataU2T   = [
						'iconClass' => 'trash',
						'btnClass'  => 'button-unpublished-2-trash btn btn-small btn-danger' . $disabled . $active,
						'task'      => $this->view_list . '.unpublishToTrash',
						'text'      => 'COM_SELLACIOUS_PRODUCTS_UNPUBLISHED_TO_TRASH'
					];
					$u2t       = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataU2T));

					$gState->appendButton($u2t);
				}
			}
			// We can allow direct 'delete' if trash not allowed but delete is permitted. Sure?
			elseif ($canDo->some(array('product.delete', 'product.delete.own')))
			{
				ToolBarHelper::deleteList(JText::_('COM_SELLACIOUS_PRODUCTS_CONFIRM_DELETE'), 'products.delete', 'JTOOLBAR_DELETE');
			}

			// Approve/Disapprove product from pending approval state
			if($config->get('seller_product_approve') && $canDo->get('product.approve'))
			{
				if (!is_numeric($filter_state) || $filter_state != -1)
				{
					$gState->appendButton(new StandardButton('pending', 'COM_SELLACIOUS_PRODUCTS_PENDING_APPROVAL_BUTTON', 'products.pending', true));
				}

				if (!is_numeric($filter_state) || $filter_state != -3)
				{
					$gState->appendButton(new StandardButton('not-ok', 'COM_SELLACIOUS_PRODUCTS_DISAPPROVED_BUTTON', 'products.disapprove', true));
				}
			}

			$categoryStatus = $state->get('filter.category_status');

			if ($categoryStatus == 'has_trashed')
			{
				$gState->appendButton(new StandardButton('expired', 'COM_SELLACIOUS_PRODUCTS_UNLINK_TRASHED_CATEGORY_RECORDS', 'products.unlinkTrashedCategories', true));
			}
			elseif ($categoryStatus == 'has_deleted')
			{
				$gState->appendButton(new StandardButton('expired', 'COM_SELLACIOUS_PRODUCTS_UNLINK_DELETED_CATEGORY_RECORDS', 'products.unlinkDeletedCategories', true));
			}

			if ($canDo->get('product.delete') && $filter_state == -2)
			{
				$isRunning  = ProductsBulkActionTrashCleanup::checkStatus();
				$tcDisabled = $isRunning ? ' disabled' : '';
				$tcActive   = $isRunning ? ' trash-cleanup-active' : '';
				$dataTc     = [
					'iconClass' => 'delete',
					'btnClass'  => 'button-trash-cleanup btn btn-small btn-danger' . $tcDisabled . $tcActive,
					'task'      => $this->view_list . '.trashCleanup',
					'text'      => 'COM_SELLACIOUS_PRODUCTS_TRASH_CLEANUP_BUTTON'
				];
				$u2t        = new CustomButton(JLayoutHelper::render('sellacious.toolbar.custom_noaction', $dataTc));

				$toolbar->appendButton($u2t);
			}
		}
	}
}
