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
 * Shippingrule form view
 *
 * @since   1.0.0
 */
class SellaciousViewShippingRule extends SellaciousViewForm
{
	/**
	 * @var  string
	 *
	 * @since   1.0.0
	 */
	protected $action_prefix = 'shippingrule';

	/**
	 * @var  string
	 *
	 * @since   1.0.0
	 */
	protected $view_item = 'shippingrule';

	/**
	 * @var  string
	 *
	 * @since   1.0.0
	 */
	protected $view_list = 'shippingrules';

	/**
	 * Add the page title and toolbar.
	 *
	 * @throws  Exception
	 *
	 * @since   1.1.0
	 */
	protected function addToolbar()
	{
		$isNew = $this->item->get('id') == 0;

		$this->setPageTitle();

		$canDo = AccessHelper::getAllowed('com_sellacious');

		if ($isNew)
		{
			$b = $canDo->get($this->action_prefix . '.create');
		}
		else
		{
			$b = $canDo->some(array($this->action_prefix . '.edit', $this->action_prefix . '.edit.own'));
		}

		if ($b)
		{
			JToolBarHelper::apply($this->view_item . '.apply', 'JTOOLBAR_APPLY');

			JToolBarHelper::save($this->view_item . '.save', 'JTOOLBAR_SAVE');

			if ($this->helper->access->check($this->action_prefix . '.create'))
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
