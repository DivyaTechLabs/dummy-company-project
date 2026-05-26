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
 * Shoprule form view
 */
class SellaciousViewShoprule extends SellaciousViewForm
{
	/** @var  string */
	protected $action_prefix = 'shoprule';

	/** @var  string */
	protected $view_item = 'shoprule';

	/** @var  string */
	protected $view_list = 'shoprules';

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	protected function addToolbar()
	{
		$me    = JFactory::getUser();
		$isNew = ($this->item->get('id') == 0);

		$this->setPageTitle();

		// We must get stored seller_uid, not the current session value
		$seller_uid  = $this->helper->shopRule->getFieldValue($this->item->get('id'), 'seller_uid');
		$allowCreate = $this->helper->access->check($this->action_prefix . '.create');
		$allowEdit   = $this->item->get('protected', 0) ? false : ($this->helper->access->check($this->action_prefix . '.edit') ||
			($this->helper->access->check($this->action_prefix . '.edit.own') && $seller_uid == $me->id));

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
