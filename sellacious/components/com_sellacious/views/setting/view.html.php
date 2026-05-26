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

use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;

/**
 * View to edit
 *
 * @since  2.4.0
 */
class SellaciousViewSetting extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $action_prefix = 'setting';

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $view_item = 'setting';

	/**
	 * @var  string
	 *
	 * @since  2.4.0
	 */
	protected $view_list = null;

	/**
	 * Method to prepare data/view before rendering the display.
	 * Child classes can override this to alter view object before actual display is called.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function prepareDisplay()
	{
		$this->setLayout('edit');

		$this->addToolbar();
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		if (AccessHelper::allow('config.edit'))
		{
			JToolBarHelper::apply('setting.save');
		}
	}

	/**
	 * To set the document page title based on appropriate logic.
	 *
	 * @return  void
	 *
	 * @throws  Exception
	 *
	 * @since   2.4.0
	 */
	protected function setPageTitle()
	{
		$activeUri = JUri::getInstance()->toString(array('path', 'query', 'fragment'));
		$baseUri   = rtrim(JUri::base(true), '/') . '/';
		$url       = str_replace($baseUri, '', $activeUri);

		$menu = $this->app->getMenu();
		$item = $menu->getItems('link', $url, true);
		$ctx  = $this->app->input->getString('subcontext', '');
		$ctx  = $ctx ? '_' . $ctx : '';

		if (isset($item->params))
		{
			if (is_string($item->params))
			{
				$item->params = new Registry($item->params);
			}

			$icon  = $item->params->get('menu-anchor_css');
			$title = $item->params->get('menu-page-title');

			if (empty($title))
			{
				$title = JText::_($item->title);
			}
		}

		$icon  = empty($icon) ? 'list-alt' : $icon;
		$title = empty($title) ? JText::_('COM_SELLACIOUS_TITLE_' . strtoupper($this->getName() . $ctx)) : $title;

		JToolBarHelper::title($title, $icon);
	}
}
