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
defined('_JEXEC') or die;

/**
 * View to edit
 */
class SellaciousViewTransaction extends SellaciousViewForm
{
	/** @var  string */
	protected $action_prefix = 'transaction';

	/** @var  string */
	protected $view_item = 'transaction';

	/** @var  string */
	protected $view_list = 'transactions';

	/**
	 * Add the page title and toolbar.
	 *
	 * @throws  Exception
	 *
	 * @since   1.6
	 */
	protected function addToolbar()
	{
		if ($this->_layout != 'edit')
		{
			$this->app->input->set('hidemainmenu', 0);

			return;
		}

		$this->setPageTitle();

		if ($this->helper->access->check($this->action_prefix . '.addfund.direct') ||
			$this->helper->access->check($this->action_prefix . '.addfund.gateway') ||
			$this->helper->access->check($this->action_prefix . '.withdraw') ||
			$this->helper->access->check($this->action_prefix . '.withdraw.own')
		)
		{
			JToolBarHelper::apply($this->view_item . '.save', 'JSUBMIT');
		}

		JToolBarHelper::cancel($this->view_item . '.cancel', 'JTOOLBAR_CANCEL');
	}
}
