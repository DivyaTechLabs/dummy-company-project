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
use Sellacious\Access\AccessHelper;

defined('_JEXEC') or die;

/**
 * View class for a list of messages.
 */
class SellaciousViewMessages extends SellaciousViewList
{
	/**
	 * @var  string
	 */
	protected $action_prefix = 'message';

	/**
	 * @var  string
	 */
	protected $view_item = 'message';

	/**
	 * @var  string
	 */
	protected $view_list = 'messages';

	/**
	 * @var  bool
	 */
	protected $is_nested = true;

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	protected function addToolbar()
	{
		$this->setPageTitle();

		$canDo = AccessHelper::getAllowed('com_sellacious');

		if ($canDo->get($this->action_prefix . '.create'))
		{
			JToolBarHelper::addNew($this->view_item . '.add', 'COM_SELLACIOUS_MESSAGE_COMPOSE_TITLE');
		}

		if (count($this->items))
		{
			if ($canDo->some(array($this->action_prefix . '.reply', $this->action_prefix . '.reply.own')))
			{
				JToolBarHelper::custom($this->view_item . '.reply', 'reply', 'reply', 'COM_SELLACIOUS_MESSAGE_REPLY_TITLE', true);
			}

			if ($canDo->get($this->action_prefix . '.delete'))
			{
				JToolBarHelper::deleteList('', $this->view_list . '.delete', 'JTOOLBAR_DELETE');
			}
		}
	}
}
