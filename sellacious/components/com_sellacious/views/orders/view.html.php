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
defined('_JEXEC') or die;

/**
 * View class for a list of orders.
 *
 * @since  3.0
 */
class SellaciousViewOrders extends SellaciousViewList
{
	/** @var  string */
	protected $action_prefix = 'order';

	/** @var  string */
	protected $view_item = 'order';

	/** @var  string */
	protected $view_list = 'orders';

	/** @var array */
	protected $lists = array();

	/**
	 * Method to preprocess data before rendering the display.
	 *
	 * @return  void
	 */
	protected function prepareDisplay()
	{
		$statuses              = $this->helper->order->getStatuses(null);
		$this->lists['status'] = $this->helper->core->arrayAssoc($statuses, 'id', 'title');

		parent::prepareDisplay();
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since   1.6
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		$canDo              = AccessHelper::getAllowed('com_sellacious', JFactory::getUser()->id);
		$showExport         = $this->state->get('list.show_export');
		$deleteOrderOptions = $this->state->get('list.delete_order_options');

		if ($showExport)
		{
			JToolBarHelper::custom($this->view_list . '.export', 'export', 'export', 'COM_SELLACIOUS_ORDERS_EXPORT_ORDERS', false);
		}

		$toolbar = Toolbar::getInstance();
		$gDelete = new ButtonGroup('delete', 'JTOOLBAR_DELETE');
		$toolbar->appendGroup($gDelete);

		if ($canDo->some(array($this->action_prefix . '.delete', $this->action_prefix . '.delete.own'))
			&& $deleteOrderOptions)
		{
			if (in_array('delete_with_transaction', $deleteOrderOptions))
			{
				$gDelete->appendButton(new StandardButton('delete', 'COM_SELLACIOUS_ORDERS_DELETE_WITH_TRANSACTIONS', $this->view_list . '.delete', true));
			}

			if (in_array('delete_without_transaction', $deleteOrderOptions))
			{
				$gDelete->appendButton(new StandardButton('delete', 'COM_SELLACIOUS_ORDERS_DELETE_WITHOUT_TRANSACTIONS', $this->view_list . '.deletewot', true));
			}
		}
		// todo: Verify and fix ajax based operations on this view
		// todo: Allow order status changing --> modal + ajax maybe
	}
}
