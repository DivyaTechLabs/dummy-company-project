<?php
/**
 * @version     2.6.2
 * @package     Sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     SPL Sellacious Private License; see https://www.sellacious.com/spl.html
 * @author      Sounak Biswas <hello@codeacious.tech> - https://www.codeacious.tech
 */
// No direct access
defined('_JEXEC') or die;

/**
 * List View
 *
 * @since  2.5.5
 */
class DistymanSeoViewUnknowns extends SellaciousViewList
{
	/**
	 * @var  string
	 *
	 * @since   2.5.5
	 */
	protected $action_prefix = 'unknowns';

	/**
	 * @var  string
	 *
	 * @since   2.5.5
	 */
	protected $view_item = 'unknowns';

	/**
	 * @var  string
	 *
	 * @since   2.5.5
	 */
	protected $_option = 'com_distyman_seo';

	/**
	 * @var  string
	 *
	 * @since   2.5.5
	 */
	protected $view_list = null;

	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  void
	 *
	 * @since   2.5.5
	 */
	protected function prepareDisplay()
	{
		$this->addToolbar();
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since   2.5.5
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
	 * @since   2.5.5
	 */
	protected function setPageTitle()
	{
		JToolBarHelper::title(JText::_('COM_DISTYMAN_SEO_UNKNOWNS_VIEW_DEFAULT_TITLE'), 'list-alt');
	}
}
