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

use Sellacious\Config\ConfigHelper;

/**
 * View class for a seller form.
 */
class SellaciousViewSeller extends SellaciousViewForm
{
	/**
	 * @var  string
	 */
	protected $action_prefix = 'seller';

	/**
	 * @var  string
	 */
	protected $view_item = 'seller';

	/**
	 * @var  string
	 */
	protected $view_list = 'sellers';

	/**
	 * Display the view
	 *
	 * @param  string $tpl
	 *
	 * @return  mixed
	 */
	public function display($tpl = null)
	{
		if (JFactory::getUser()->guest)
		{
			$config = ConfigHelper::getInstance('com_sellacious');

			if (!$config->get('multi_seller'))
			{
				$this->app->enqueueMessage(JText::_('COM_SELLACIOUS_SELLER_REGISTER_NOT_ALLOWED'), 'warning');

				$this->app->redirect(JRoute::_('index.php?option=com_sellacious&view=register'));
			}
		}

		if ($this->helper->seller->is())
		{
			JLog::add(JText::_('COM_SELLACIOUS_SELLER_REGISTER_ALREADY_REGISTERED'), JLog::NOTICE, 'jerror');

            $this->setLayout('existing');
		}

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @since  1.6
	 */
	protected function addToolbar()
	{
	}
}
