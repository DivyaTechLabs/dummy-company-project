<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Aditya Chakraborty <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access.
defined('_JEXEC') or die;

/**
 * View class for a list of search results.
 *
 * @since  2.4.0
 */
class SellaciousViewProductSearch extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $action_prefix = 'product';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_item = 'product';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_list = 'productsearch';

	/**
	 * @var  stdClass[]
	 *
	 * @since   2.4.0
	 */
	var $splCategories = false;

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

	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function prepareDisplay()
	{
		$filter        = array('list.select' => 'a.id, a.title', 'list.where' => array('a.state = 1', 'a.level > 0'), 'list.order' => 'a.lft');
		$splCategories = $this->helper->splCategory->loadObjectList($filter, 'id');

		foreach ($splCategories as $id => $splCategory)
		{
			$this->splCategories[$id] = $splCategory->title;
		}

		parent::prepareDisplay();
	}
}
