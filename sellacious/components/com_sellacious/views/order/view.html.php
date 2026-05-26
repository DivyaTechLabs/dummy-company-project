<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

/**
 * View to edit
 *
 * @property  int  counter
 *
 * @since   1.2.0
 */
class SellaciousViewOrder extends SellaciousViewForm
{
	/**
	 * @var    array
	 *
	 * @since  2.4.0
	 */
	protected $activeCols = array();

	/**
	 * Display the view
	 *
	 * @param   string  $tpl
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	public function display($tpl = null)
	{
		$this->state           = $this->get('State');
		$this->item            = $this->get('Item');
		$this->form            = false;
		$viewConfig            = $this->helper->order->getViewConfig();
		$this->activeCols      = $viewConfig->get('order_status_change_fields', array('customer_notes', 'notes'));
		$orderStatuses         = $viewConfig->get('order_view_status', array());
		$itemWiseOrderStatuses = array();

		if (count($orderStatuses) > 0)
		{
			$statusTypes           = $this->helper->order->getStatusTypesById($orderStatuses);
			$itemWiseOrderStatuses = $this->helper->order->getStatusIds($statusTypes, null, 'product', false);
		}

		// Order history
		$this->item->history = $this->helper->order->getStatusLog($this->item->id, '', null, $orderStatuses);

		foreach ($this->item->get('items') as $item)
		{
			// Order item history
			$item->history = $this->helper->order->getStatusLog($this->item->id, $item->item_uid, null, $itemWiseOrderStatuses);
		}

		return parent::display($tpl);
	}

	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	protected function prepareDisplay()
	{
		// However currently edit is not supported
		if ($this->getLayout() == 'edit')
		{
			$this->app->input->set('hidemainmenu', true);
		}

		$this->addToolbar();
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @throws  Exception
	 *
	 * @since   1.6
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();
	}

	/**
	 * To set the document page title based on appropriate logic.
	 *
	 * @throws  Exception
	 *
	 * @since   1.2.0
	 */
	protected function setPageTitle()
	{
		if ($this->_layout == 'invoice')
		{
			JToolBarHelper::title(JText::sprintf('COM_SELLACIOUS_TITLE_ORDER_INVOICE_NUM', $this->item->get('order_number')), 'file-text');
		}
		elseif ($this->_layout == 'receipt')
		{
			JToolBarHelper::title(JText::sprintf('COM_SELLACIOUS_TITLE_ORDER_RECEIPT_NUM', $this->item->get('order_number')), 'file-text');
		}
		else
		{
			JToolBarHelper::title(JText::_('COM_SELLACIOUS_TITLE_ORDER'), 'file');
		}
	}
}
