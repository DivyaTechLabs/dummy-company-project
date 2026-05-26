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
use Sellacious\Toolbar\Button\StandardButton;
use Sellacious\Toolbar\Toolbar;

/**
 * View class for a list of FBP requests.
 *
 * @since   2.4.4
 */
class SellaciousViewAccountRequests extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $action_prefix = 'accountrequest';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $view_item = 'accountrequest';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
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
		$canDo = AccessHelper::getAllowed('com_sellacious', JFactory::getUser()->id);

		$this->setPageTitle();

		$toolbar  = Toolbar::getInstance();
		$editable = $this->view_item && file_exists(JPATH_COMPONENT . '/views/' . $this->view_item);

		if (count($this->items) && $editable && $canDo->get('fbp.accountrequest.view'))
		{
			$btn = new StandardButton('edit', 'COM_SELLACIOUS_ACCOUNT_REQUESTS_TOOLBAR_MANAGE_REQUEST', $this->view_item . '.edit', true);

			$toolbar->appendButton($btn);
		}
	}
}
