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

/**
 * View to edit
 *
 * @since   2.4.0
 */
class SellaciousViewOrderstatusform extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 *  @since   2.4.0
	 */
	protected $action_prefix = 'orderstatus';

	/**
	 * @var  string
	 *
	 *  @since   2.4.0
	 */
	protected $view_item = 'orderstatus';

	/**
	 * @var  string
	 *
	 *  @since   2.4.0
	 */
	protected $view_list = 'orders';

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	public function display($tpl = null)
	{
		$orderItemId = $this->app->input->getInt('id');
		$cids        = $this->app->getUserStateFromRequest('com_sellacious.orderitems.ids', 'cid', array(), 'array');
		$return      = $this->app->input->get('return', null, 'base64');
		$layout      = $this->app->getUserState('com_sellacious.orderstatusform.layout');

		$this->state           = $this->get('State');
		$this->item            = $this->get('Item');
		$order                 = $this->item->get('order');
		$this->shippedStatuses = $this->helper->order->loadColumn([
			'list.select' => 'id',
			'list.from'   => '#__sellacious_statuses',
			'type'        => 'shipped'
		]);

		if (!$order->order_status_edit && !$orderItemId && !$cids)
		{
			if ($return)
			{
				$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_ORDER_STATUSFORM_ID_MISSING'), 'warning');
				$this->app->redirect(base64_decode($return));
			}
			else
			{
				$this->state   = false;
				$this->item    = false;
				$this->form    = false;
				$this->_layout = 'invalid';

				return parent::display($tpl);
			}
		}

		if ($layout)
		{
			$this->_layout = $layout;
		}

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function addToolbar()
	{
		$this->app->input->set('tmpl', 'component');
	}
}
