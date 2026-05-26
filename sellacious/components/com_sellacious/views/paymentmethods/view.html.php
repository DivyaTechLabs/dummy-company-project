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
 * View class for a list of order payment methods.
 */
class SellaciousViewPaymentMethods extends SellaciousViewList
{
	/** @var  string */
	protected $action_prefix = 'paymentmethod';

	/** @var  string */
	protected $view_item = 'paymentmethod';

	/** @var  string */
	protected $view_list = 'paymentmethods';

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	protected function addToolbar()
	{
		parent::addToolbar();

		JToolbarHelper::custom($this->view_list . '.discover', 'refresh', 'refresh', 'COM_SELLACIOUS_TOOLBAR_DISCOVER', false, false);
	}
}
