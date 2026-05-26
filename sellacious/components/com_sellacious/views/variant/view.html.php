<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

/**
 * View class for a product variant.
 *
 * @since   2.4.0
 */
class SellaciousViewVariant extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $action_prefix = 'variant';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_item = 'variant';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_list = 'variants';

	/**
	 * Add the page title and toolbar
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function addToolbar()
	{
		$this->app->input->set('tmpl', 'component');
	}
}
