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
class SellaciousViewAddresspreset extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $action_prefix = 'addresspreset';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_item = 'addresspreset';

	/**
	 * @var  string
	 *
	 * @since   2.4.0
	 */
	protected $view_list = 'addresspresets';

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  2.4.0
	 */
	protected function addToolbar()
	{
		$me    = JFactory::getUser();
		$isNew = ($this->item->get('id') == 0);

		$this->setPageTitle();

		// We must get stored seller_uid, not the current session value
		$allowCreate = $this->helper->access->check($this->action_prefix . '.create');
		$allowEdit   = $this->helper->access->check($this->action_prefix . '.edit') ||
			($this->helper->access->check($this->action_prefix . '.edit.own') && $this->item->get('created_by') == $me->id);

		if ($isNew ? $allowCreate : $allowEdit)
		{
			JToolBarHelper::apply($this->view_item . '.apply', 'JTOOLBAR_APPLY');
			JToolBarHelper::save($this->view_item . '.save', 'JTOOLBAR_SAVE');

			if ($allowCreate)
			{
				JToolBarHelper::custom($this->view_item . '.save2new', 'save-new.png', 'save-new_f2.png', 'JTOOLBAR_SAVE_AND_NEW', false);

				if (!$isNew)
				{
					JToolBarHelper::custom($this->view_item . '.save2copy', 'save-copy.png', 'save-copy_f2.png', 'JTOOLBAR_SAVE_AS_COPY', false);
				}
			}
		}

		JToolBarHelper::cancel($this->view_item . '.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
	}
}
