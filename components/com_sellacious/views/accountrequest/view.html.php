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

/**
 * View to account request form
 *
 * @since   2.4.4
 */
class SellaciousViewAccountRequest extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $action_prefix = 'request';

	/**
	 * @var  string
	 *
	 * @since  2.4.4
	 */
	protected $view_item = 'request';

	/**
	 * @var  string
	 *
	 * @since   2.4.4
	 */
	protected $view_list = null;

	/**
	 * Add the page title and toolbar.
	 *
	 * @return  void
	 *
	 * @since   2.4.4
	 */
	protected function addToolbar()
	{
		$this->app->input->set('tmpl', 'component');
	}
}
