<?php
/**
 * @version     2.6.2
 * @package     sellacious
 *
 * @copyright   Copyright (C) 2012-2025 Codeacious Technologies Pvt Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Izhar Aazmi <hello@codeacious.tech> - https://www.codeacious.tech
 */
// no direct access
defined('_JEXEC') or die;

use Joomla\Registry\Registry;
use Sellacious\Access\AccessHelper;

/**
 * View to edit a sellacious user account
 *
 * @since   1.2.0
 */
class SellaciousViewProfile extends SellaciousViewForm
{
	/**
	 * @var    string
	 *
	 * @since   1.2.0
	 */
	protected $action_prefix = 'user';

	/**
	 * @var    string
	 *
	 * @since   1.2.0
	 */
	protected $view_item = 'profile';

	/**
	 * @var    string
	 *
	 * @since   1.2.0
	 */
	protected $view_list = null;

	/**
	 * A copy of the $item object attribute of this class but in registry format
	 *
	 * @var    Registry
	 *
	 * @since   1.2.0
	 */
	protected $registry;

	/**
	 * @var    JObject
	 *
	 * @since   2.4.0
	 */
	protected $showOptions;

	/**
	 * Display the view
	 *
	 * @return  void
	 *
	 * @since   1.2.0
	 */
	public function prepareDisplay()
	{
		$me = JFactory::getUser();

		if ($me->guest)
		{
			$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=register', false));
		}

		if ($this->_layout == 'edit')
		{
			$canDo = AccessHelper::getAllowed('com_sellacious');

			if (!$canDo->some(array('user.edit', 'user.edit.own')))
			{
				JFactory::getApplication()->enqueueMessage(JText::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), 'error');
				$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=profile', false));
			}
		}

		$this->registry = new Registry($this->item);

		$cidC = $this->registry->get('client.category_id');
		$cidS = $this->registry->get('seller.category_id');
		$cidM = $this->registry->get('manufacturer.category_id');

		$this->showOptions = $this->getModel()->getShowOptions(array($cidC, $cidS, $cidM));
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.2.0
	 */
	protected function addToolbar()
	{
	}

	/**
	 * Check from category params whether to show/hide field
	 *
	 * @param   string  $fieldKey
	 *
	 * @return  bool
	 *
	 * @since   1.6.0
	 */
	public function getShowOption($fieldKey)
	{
		return (bool) $this->showOptions->get($fieldKey);
	}
}
