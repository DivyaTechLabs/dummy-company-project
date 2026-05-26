<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @author      Aditya Chakraborty (https://www.codeacious.tech) <hello@codeacious.tech>
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 */

// No direct access
defined('_JEXEC') or die;

use Sellacious\Access\AccessHelper;
use Sellacious\Toolbar\ToolbarHelper;

/**
 * Account Request View
 *
 * @since  2.4.4
 */
class SellaciousViewAccountRequest extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since  2.4.4
	 */
	protected $action_prefix = 'accountrequest';

	/**
	 * @var  string
	 *
	 * @since  2.4.4
	 */
	protected $view_item = 'accountrequest';

	/**
	 * @var  string
	 *
	 * @since  2.4.4
	 */
	protected $view_list = 'accountrequests';

	/**
	 * Add the page title and toolbar.
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	protected function addToolbar()
	{
		$isNew   = ($this->item->get('id') == 0);
		$status  = $this->item->get('status');
		$allowed = AccessHelper::getAllowed('com_sellacious');

		$this->setPageTitle();

		if ($allowed->get('fbp.accountrequest.edit.state') && $status == -1)
		{
			ToolbarHelper::publish($this->view_list . '.publish', 'COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_TOOLBAR_APPROVE');
			ToolbarHelper::unpublish($this->view_list . '.unpublish', 'COM_SELLACIOUS_FBP_ACCOUNT_REQUEST_TOOLBAR_REJECT');
		}

		if ($allowed->get('fbp.accountrequest.delete') && in_array($status, [-1, 0]))
		{
			ToolBarHelper::custom($this->view_list . '.delete', 'delete.png', 'delete.png', 'JTOOLBAR_DELETE', false);
		}

		JToolBarHelper::cancel($this->view_item . '.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
	}
}
