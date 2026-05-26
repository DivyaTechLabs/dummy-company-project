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
class SellaciousViewRelatedProductGroup extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $action_prefix = 'relatedproductgroup';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_item = 'relatedproductgroup';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_list = 'relatedproductgroups';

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
