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

use Sellacious\Access\AccessHelper;

/**
 * View to edit a sellacious user account
 *
 * @property  int $counter  Used for sub layout calling per record index
 *
 * @since   1.2.0
 */
class SellaciousViewUser extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   1.2.0
	 */
	protected $action_prefix = 'user';

	/**
	 * @var  string
	 *
	 * @since   1.2.0
	 */
	protected $view_item = 'user';

	/**
	 * @var  string
	 *
	 * @since   1.2.0
	 */
	protected $view_list = 'users';

	/**
	 * Add the page title and toolbar.
	 *
	 * @return  void
	 *
	 * @since   2.4.0
	 */
	protected function addToolbar()
	{
		$isNew   = ($this->item->get('id') == 0);
		$allowed = AccessHelper::getAllowed('com_sellacious');
		$canSave = $isNew
			? $allowed->get($this->action_prefix . '.create')
			: $allowed->some([$this->action_prefix . '.edit', $this->action_prefix . '.edit.own']);

		$this->setPageTitle();

		if ($canSave)
		{
			JToolBarHelper::apply($this->view_item . '.apply', 'JTOOLBAR_APPLY');

			JToolBarHelper::save($this->view_item . '.save', 'JTOOLBAR_SAVE');

			if (AccessHelper::allow($this->action_prefix . '.create'))
			{
				JToolBarHelper::custom($this->view_item . '.save2new', 'save-new.png', 'save-new_f2.png', 'JTOOLBAR_SAVE_AND_NEW', false);
			}
		}

		JToolBarHelper::cancel($this->view_item . '.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
	}
}
